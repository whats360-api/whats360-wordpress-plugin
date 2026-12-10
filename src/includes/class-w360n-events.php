<?php
/**
 * Site events and the shared send path.
 *
 * @package Notivane_Order_Alerts
 */

defined( 'ABSPATH' ) || exit;

/**
 * Turns WordPress events into notification messages.
 *
 * Every detected event goes through dispatch(), which decides whether it is
 * sent and, when it is not, records why. A dropped event is therefore always
 * visible in the Log with its reason instead of disappearing.
 */
class W360N_Events {

	/**
	 * The Action Scheduler hook a queued send runs on.
	 */
	const QUEUE_HOOK = 'w360n_send_queued';

	/**
	 * Sends one event may make when the service answers 429.
	 *
	 * The first answer, then at most two scheduled retries. After that the claim
	 * is held as unknown: the service kept refusing, and guessing that nothing
	 * was delivered is no longer safe to act on.
	 */
	const RATE_LIMIT_ATTEMPTS = 3;

	/**
	 * Prefix of the temporary record a queued send reads its payload from.
	 *
	 * The queue row itself carries only this reference, the integration and the
	 * event key. An Action Scheduler row outlives the action that ran it and is
	 * kept in its own table, so the message text and the recipient numbers are
	 * never written into it.
	 */
	const QUEUE_REF_PREFIX = 'w360n_q_';

	/**
	 * Seconds a queued payload waits for the queue to run it.
	 *
	 * Long enough for a queue that is delayed by a busy site, and short enough
	 * that an action that never runs does not leave the text behind for long.
	 */
	const QUEUE_REF_TTL = 604800;

	/**
	 * Singleton instance.
	 *
	 * @var W360N_Events|null
	 */
	private static $instance = null;

	/**
	 * Get the instance.
	 *
	 * @return W360N_Events
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Hook the site events.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'transition_post_status', array( $this, 'on_post' ), 10, 3 );
		add_action( 'comment_post', array( $this, 'on_comment' ), 10, 2 );
		add_action( 'transition_comment_status', array( $this, 'on_comment_status' ), 10, 3 );
		add_action( 'user_register', array( $this, 'on_user' ) );

		// The generic hooks other plugins and custom code can call.
		add_action( self::QUEUE_HOOK, array( $this, 'run_queued' ), 10, 3 );

		add_action( 'w360n_send', array( $this, 'hook_send' ), 10, 2 );
		add_action( 'w360n_notify', array( $this, 'hook_notify' ), 10, 1 );
	}

	/**
	 * Show a link the way a person reads it.
	 *
	 * WordPress builds the permalink of a post with a non-Latin title from
	 * percent-encoded bytes, so an Arabic slug reaches the phone as %d9%85...
	 * Only the multi-byte UTF-8 sequences are decoded. A reserved character
	 * such as %20, %29 or %2F stays encoded, because decoding it would cut the
	 * link in two. A byte run that is not valid UTF-8 is left as it was.
	 *
	 * @param string $url Link as WordPress built it.
	 * @return string Link with readable letters.
	 */
	public static function readable_url( $url ) {
		$url = (string) $url;

		if ( false === strpos( $url, '%' ) ) {
			return $url;
		}

		$decoded = preg_replace_callback(
			'/(?:%[89A-Fa-f][0-9A-Fa-f])+/',
			function ( $match ) {
				$bytes = rawurldecode( $match[0] );

				return preg_match( '//u', $bytes ) ? $bytes : $match[0];
			},
			$url
		);

		return is_string( $decoded ) ? $decoded : $url;
	}

	/**
	 * New post published.
	 *
	 * @param string  $new_status New status.
	 * @param string  $old_status Old status.
	 * @param WP_Post $post       Post.
	 * @return void
	 */
	public function on_post( $new_status, $old_status, $post ) {
		if ( 'publish' !== $new_status || 'publish' === $old_status ) {
			return;
		}

		if ( ! $post instanceof WP_Post || 'post' !== $post->post_type ) {
			return;
		}

		self::dispatch(
			'core',
			'new_post',
			array(
				'{post_title}'  => get_the_title( $post ),
				'{post_url}'    => self::readable_url( (string) get_permalink( $post ) ),
				'{author_name}' => get_the_author_meta( 'display_name', (int) $post->post_author ),
			),
			'',
			'',
			'post:' . (int) $post->ID
		);
	}

	/**
	 * Comment posted.
	 *
	 * @param int        $comment_id Comment id.
	 * @param int|string $approved   1 when approved, 0 when held for moderation, 'spam' when spam.
	 * @return void
	 */
	public function on_comment( $comment_id, $approved ) {
		if ( 'spam' === $approved ) {
			return;
		}

		/*
		 * The moderation gate runs first: a comment held for approval is never
		 * sent, so it must not count against the hourly ceiling either. The
		 * ceiling itself lives in dispatch(), after every gate that decides
		 * whether a message will actually go out.
		 */
		$settings = W360N_Settings::get();
		$mode     = isset( $settings['events']['new_comment']['moderation'] ) ? $settings['events']['new_comment']['moderation'] : 'approved';

		if ( 'any' !== $mode && 1 !== (int) $approved ) {
			return;
		}

		$this->send_comment( (int) $comment_id );
	}

	/**
	 * Comment approved later.
	 *
	 * @param string     $new_status New status.
	 * @param string     $old_status Old status.
	 * @param WP_Comment $comment    Comment.
	 * @return void
	 */
	public function on_comment_status( $new_status, $old_status, $comment ) {
		if ( 'approved' !== $new_status || 'approved' === $old_status ) {
			return;
		}

		if ( ! $comment instanceof WP_Comment ) {
			return;
		}

		$this->send_comment( (int) $comment->comment_ID );
	}

	/**
	 * Build and send the comment message.
	 *
	 * @param int $comment_id Comment id.
	 * @return void
	 */
	private function send_comment( $comment_id ) {
		$comment = get_comment( $comment_id );
		if ( ! $comment instanceof WP_Comment ) {
			return;
		}

		self::dispatch(
			'core',
			'new_comment',
			array(
				'{comment_author}'  => $comment->comment_author,
				'{comment_content}' => wp_trim_words( $comment->comment_content, 40 ),
				'{post_title}'      => get_the_title( (int) $comment->comment_post_ID ),
			),
			'',
			'',
			'comment:' . (int) $comment->comment_ID
		);
	}

	/**
	 * New user registered.
	 *
	 * @param int $user_id User id.
	 * @return void
	 */
	public function on_user( $user_id ) {
		$user = get_userdata( (int) $user_id );
		if ( ! $user ) {
			return;
		}

		self::dispatch(
			'core',
			'new_user',
			array(
				'{user_name}'  => $user->display_name,
				'{user_email}' => $user->user_email,
			),
			'',
			'',
			'user:' . (int) $user_id
		);
	}

	/**
	 * Generic hook: do_action( 'w360n_send', $message, $recipients ).
	 *
	 * @param string       $message    Message text.
	 * @param string|array $recipients Optional phone numbers, comma separated or array.
	 * @return void
	 */
	public function hook_send( $message, $recipients = '' ) {
		$message = trim( (string) $message );
		if ( '' === $message ) {
			return;
		}

		$numbers = $recipients;
		if ( is_array( $numbers ) ) {
			$numbers = implode( ',', array_map( 'strval', $numbers ) );
		}

		self::dispatch(
			'generic',
			'generic',
			array(
				'{message}' => $message,
			),
			(string) $numbers
		);
	}

	/**
	 * Generic hook: do_action( 'w360n_notify', array( ... ) ).
	 *
	 * Accepts message, recipients, event and data.
	 *
	 * @param array $args Hook arguments.
	 * @return void
	 */
	public function hook_notify( $args ) {
		if ( ! is_array( $args ) || empty( $args['message'] ) ) {
			return;
		}

		$data = isset( $args['data'] ) && is_array( $args['data'] ) ? $args['data'] : array();

		$data['{message}'] = (string) $args['message'];

		$recipients = isset( $args['recipients'] ) ? $args['recipients'] : '';
		if ( is_array( $recipients ) ) {
			$recipients = implode( ',', array_map( 'strval', $recipients ) );
		}

		self::dispatch( 'generic', 'generic', $data, (string) $recipients );
	}

	/**
	 * Whether a site event is still under its hourly ceiling.
	 *
	 * Only the two events a visitor can trigger in a loop are throttled: a new
	 * comment and a new user. Order events are never throttled, because a
	 * suppressed order notification is worse than a flood.
	 *
	 * It fails open on purpose: a missing or broken counter sends the message.
	 * The guard against a flood must never be the reason a real notification is
	 * lost.
	 *
	 * @param string $event Event key.
	 * @return bool
	 */
	private static function site_event_allowed( $event ) {
		$limit = 20;
		$key   = 'w360n_site_thr_' . md5( (string) $event );
		$hits  = get_transient( $key );

		if ( false === $hits ) {
			set_transient( $key, 1, HOUR_IN_SECONDS );

			return true;
		}

		$hits = (int) $hits;

		if ( $hits >= $limit ) {
			return false;
		}

		set_transient( $key, $hits + 1, HOUR_IN_SECONDS );

		return true;
	}

	/**
	 * Record an event that was not sent, with the reason.
	 *
	 * @param string $integration Integration id.
	 * @param string $event       Event key.
	 * @param string $message     Rendered message, or an empty string.
	 * @param string $device      Device id that would have sent it.
	 * @param string $reason      Why it was skipped.
	 * @return void
	 */
	public static function log_skipped( $integration, $event, $message, $device, $reason ) {
		W360N_Log::add(
			array(
				'integration' => $integration,
				'event'       => $event,
				'recipient'   => '',
				'status'      => 'skipped',
				'attempts'    => 1,
				'message'     => $message,
				'response'    => $reason,
				'device'      => $device,
			)
		);
	}

	/**
	 * What the last dispatch() did.
	 *
	 * dispatch() still returns the number of messages that went out, because
	 * every existing caller reads it that way. This record carries the part the
	 * return value cannot: how many were only handed to the queue, and the reason
	 * code when nothing was sent at all.
	 *
	 * @var array
	 */
	private static $result = array(
		'sent'    => 0,
		'queued'  => 0,
		'failed'  => 0,
		'skipped' => '',
	);

	/**
	 * What the last dispatch() did: messages sent, messages queued, and the
	 * reason code when neither happened.
	 *
	 * @return array{sent:int,queued:int,failed:int,skipped:string}
	 */
	public static function last_result() {
		return self::$result;
	}

	/**
	 * Record why a dispatch sent nothing, and return the count it reports.
	 *
	 * @param string $reason Machine-readable reason code.
	 * @return int
	 */
	private static function stop( $reason ) {
		self::$result['skipped'] = (string) $reason;

		return 0;
	}

	/**
	 * Render one event and send it to its recipients.
	 *
	 * @param string $integration Integration id, or core or generic.
	 * @param string $event       Event key.
	 * @param array  $data        Placeholder values, keys include the braces.
	 * @param string $recipients  Optional recipient override.
	 * @param string $country     Country of the order, used to complete a local number.
	 * @param string $identity    Identity for an event that has no order number
	 *                            (a post id, a comment id, a user id). It becomes
	 *                            the order part of the fingerprint so those events
	 *                            are deduplicated too. Empty means no dedupe.
	 * @return int Number of messages handed to the API successfully.
	 */
	public static function dispatch( $integration, $event, array $data = array(), $recipients = '', $country = '', $identity = '' ) {
		self::$result = array(
			'sent'    => 0,
			'queued'  => 0,
			'failed'  => 0,
			'skipped' => '',
		);

		$settings = W360N_Settings::get();

		if ( ! W360N_Settings::terms_accepted() ) {
			self::log_skipped( $integration, $event, '', '', __( 'Terms of use not accepted', 'notivane-order-alerts' ) );

			return self::stop( 'terms_not_accepted' );
		}

		$device   = W360N_Settings::device_for_event( $event );

		if ( empty( $settings['events'][ $event ]['enabled'] ) ) {
			self::log_skipped(
				$integration,
				$event,
				'',
				$device,
				__( 'Skipped: this event is switched off in the Templates tab.', 'notivane-order-alerts' )
			);
			return self::stop( 'event_disabled' );
		}

		if ( ! in_array( $integration, array( 'core', 'generic' ), true ) ) {
			if ( ! W360N_Settings::integration_enabled( $integration ) ) {
				self::log_skipped(
					$integration,
					$event,
					'',
					$device,
					__( 'Skipped: the integration is switched off in its own tab.', 'notivane-order-alerts' )
				);
				return self::stop( 'integration_disabled' );
			}

			if ( ! W360N_Settings::integration_event_enabled( $integration, $event ) ) {
				self::log_skipped(
					$integration,
					$event,
					'',
					$device,
					__( 'Skipped: this event is switched off for this integration.', 'notivane-order-alerts' )
				);
				return self::stop( 'integration_event_disabled' );
			}
		}

		$data['{site_name}'] = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );

		/*
		 * An order event with no real order number (a Stripe payment, a SureCart
		 * purchase) must not read "your order ," so it uses a template that
		 * does not mention one. The switches above stay those of the event itself.
		 */
		$template = W360N_Settings::template( $event, $integration );

		if ( in_array( $event, array( 'order_placed', 'order_processing', 'order_shipped', 'order_delivered', 'order_cancelled', 'order_refunded', 'order_failed' ), true ) && '' === trim( isset( $data['{order_number}'] ) ? (string) $data['{order_number}'] : 'x' ) ) {
			$language = W360N_Templates::language();
			$stock    = W360N_Templates::defaults( $event );
			$stock    = isset( $stock[ $language ] ) ? $stock[ $language ] : $stock['en'];

			if ( trim( $template ) === trim( $stock ) ) {
				// The stock wording is used as shipped: swap in the stock wording that has no number.
				$alts     = W360N_Templates::defaults( $event . '_noref' );
				$template = isset( $alts[ $language ] ) ? $alts[ $language ] : $alts['en'];
			} else {
				// The user's own wording always wins: only the order number, with the word in front of it, is taken out of it.
				$template = (string) preg_replace( '/[ \t]*(?:رقم|number|no\.?|#)?[ \t]*\{order_number\}/iu', '', $template );
			}
		}

		$message = W360N_Templates::render( $template, $data );

		$problem = W360N_Templates::problem( $message, $template );

		if ( '' !== $problem ) {
			if ( 'unresolved' === $problem ) {
				$why = __( 'Skipped: the message still holds a variable that was never filled, so it was not sent.', 'notivane-order-alerts' );
			} elseif ( 'only_variables' === $problem ) {
				$why = __( 'Skipped: the template is made of variables only, so the message would say nothing once they were filled. Write the words you want the customer to read.', 'notivane-order-alerts' );
			} elseif ( 'no_words' === $problem ) {
				$why = __( 'Skipped: the message has no words in it once the variables were filled, so it was not sent.', 'notivane-order-alerts' );
			} else {
				$why = __( 'Skipped: the message is empty once the variables were filled, so it was not sent.', 'notivane-order-alerts' );
			}

			/*
			 * A template of variables only is logged as the merchant wrote it: the
			 * finished text is the stand-in word or the bare amount, and what has to
			 * be edited is the template.
			 */
			$shown = 'only_variables' === $problem ? (string) $template : (string) $message;

			self::log_skipped( $integration, $event, $shown, $device, $why );
			return self::stop( 'empty_template' );
		}

		/*
		 * The hourly ceiling for the two events a visitor can trigger in a loop
		 * lives here, after every gate that decides whether a message will be
		 * sent: switched off, moderation, empty template. A comment held for
		 * approval therefore costs nothing, and twenty held comments cannot
		 * silence the event. Order events never reach this line.
		 */
		if ( in_array( $event, array( 'new_comment', 'new_user' ), true ) && ! self::site_event_allowed( $event ) ) {
			self::log_skipped(
				$integration,
				$event,
				'',
				$device,
				__( 'Skipped: more than 20 of these notifications in an hour, so this one was not sent.', 'notivane-order-alerts' )
			);
			return self::stop( 'hourly_limit' );
		}

		$customer_phone  = isset( $data['{customer_phone}'] ) ? trim( (string) $data['{customer_phone}'] ) : '';
		$event_numbers   = isset( $settings['events'][ $event ]['recipients'] ) ? trim( (string) $settings['events'][ $event ]['recipients'] ) : '';
		$default_numbers = trim( (string) $settings['recipients'] );
		$to_defaults     = false;

		/*
		 * The order of precedence: numbers set on the event itself, then the
		 * default recipients when the owner asked for them to win, then the
		 * customer, then the default recipients as a last resort.
		 */
		if ( '' !== trim( (string) $recipients ) ) {
			$source = (string) $recipients;
		} elseif ( '' !== $event_numbers ) {
			$source = $event_numbers;
		} elseif ( ! empty( $settings['send_to_default'] ) && '' !== $default_numbers ) {
			$source = $default_numbers;
		} elseif ( '' !== $customer_phone ) {
			$source = $customer_phone;
		} elseif ( array_key_exists( '{customer_phone}', $data ) && ! empty( $settings['skip_without_customer_phone'] ) ) {
			// The owner asked for no fallback: an order without a customer number is not sent at all.
			self::log_skipped(
				$integration,
				$event,
				$message,
				$device,
				__( 'Skipped: the order has no customer phone number, and the setting says not to send to the default recipients instead.', 'notivane-order-alerts' )
			);
			return self::stop( 'no_customer_phone' );
		} else {
			$source      = $default_numbers;
			$to_defaults = ( '' !== $default_numbers );
		}

		$source = W360N_Templates::render( $source, $data );

		$numbers = array();
		foreach ( explode( ',', (string) $source ) as $number ) {
			$number = trim( $number );
			if ( '' !== $number ) {
				$numbers[] = $number;
			}
		}

		if ( empty( $numbers ) ) {
			self::log_skipped(
				$integration,
				$event,
				$message,
				$device,
				__( 'Skipped: no recipient number is set for this event, the order has no customer phone number, and no default recipients are set.', 'notivane-order-alerts' )
			);
			return self::stop( 'no_recipients' );
		}

		// The same number reached in two ways is sent to once, not twice.
		$unique = array();
		foreach ( $numbers as $number ) {
			$key = W360N_API::to_jid( $number, $country );
			$key = '' !== $key ? $key : $number;

			if ( isset( $unique[ $key ] ) ) {
				continue;
			}

			$unique[ $key ] = $number;
		}

		$numbers = array_values( $unique );

		if ( '' === (string) $settings['token'] ) {
			self::log_skipped(
				$integration,
				$event,
				$message,
				$device,
				__( 'Skipped: the service is not configured, no API token is saved.', 'notivane-order-alerts' )
			);
			return self::stop( 'no_token' );
		}

		if ( '' === (string) $device ) {
			self::log_skipped(
				$integration,
				$event,
				$message,
				'',
				__( 'Skipped: the service is not configured, no device is selected.', 'notivane-order-alerts' )
			);
			return self::stop( 'no_device' );
		}

		$order_key = isset( $data['{order_number}'] ) ? trim( (string) $data['{order_number}'] ) : '';
		$status    = isset( $data['{order_status}'] ) ? trim( (string) $data['{order_status}'] ) : '';

		/*
		 * An event that is not about an order - a new post, a comment, a user, the
		 * generic hooks - has no {order_number}. The caller passes an identity
		 * instead, so those events get their own fingerprint and are still sent
		 * once per object. With no identity at all the fingerprint stays empty and
		 * the guard steps aside, which is what the generic hooks need.
		 */
		if ( '' === $order_key && '' !== trim( (string) $identity ) ) {
			$order_key = trim( (string) $identity );
		}

		$window = '';

		/*
		 * The generic hook keeps its own, short window and does not touch the
		 * guard at all.
		 *
		 * A reminder or a report that says the same thing to the same numbers
		 * every hour is a legitimate message. Guard rows live 48 hours, so
		 * putting this hook through Guard silenced a shop's own reminders for two
		 * days. A transient that lives ten minutes stops the same call fired
		 * twice in a row without ever writing a guard row, and the next one after
		 * the window goes out normally.
		 */
		if ( 'generic' === $event ) {
			$window = 'w360n_gen_' . md5( (string) $message . '|' . implode( ',', $numbers ) );

			if ( false !== get_transient( $window ) ) {
				self::log_skipped(
					$integration,
					$event,
					$message,
					$device,
					__( 'Skipped: the same notification with the same text went to the same numbers less than ten minutes ago.', 'notivane-order-alerts' )
				);
				W360N_Guard::maybe_cleanup();

				return self::stop( 'duplicate' );
			}

			set_transient( $window, 1, 10 * MINUTE_IN_SECONDS );
		} else {
			$window = '';
		}

		/*
		 * One order, one event, one status, one recipient: sent once. The key
		 * carries all four, so "order placed" followed by "order shipped" on the
		 * same order are two different keys and both go out, an order that returns
		 * to an earlier status is a new event too, a reload or a retry of the same
		 * event is not sent twice, and a second number for the same event is its
		 * own key and still receives the message.
		 *
		 * The claim is taken here, before anything is queued or sent, so two
		 * concurrent requests cannot both hand the same message on. The claim is
		 * an INSERT IGNORE into the options table, so the database decides which
		 * request wins.
		 */
		$targets = array();
		$blocked = '';

		/*
		 * The reference is made here, before any row is written, so every row of
		 * this dispatch carries the same one. A row that still says "queued" can
		 * then be found again from the queue action that was supposed to run it,
		 * even when the temporary record it reads is gone.
		 */
		$queue_ref = self::QUEUE_REF_PREFIX . strtolower( wp_generate_password( 32, false, false ) );

		foreach ( $numbers as $number ) {
			$jid = W360N_API::to_jid( $number, $country );

			if ( '' === $jid ) {
				$blocked = '' !== $blocked ? $blocked : 'invalid_recipient';
				self::log_skipped(
					$integration,
					$event,
					$message,
					$device,
					/* translators: %s: phone number. */
					sprintf( __( 'Skipped: %s is not a usable phone number, even after the country code was added.', 'notivane-order-alerts' ), $number )
				);
				continue;
			}

			/*
			 * The generic hook is deduplicated by its own transient, so it goes
			 * out with no guard claim at all: no row is created for it and the
			 * 48-hour keep window never applies to it.
			 */
			if ( 'generic' === $event ) {
				$targets[] = array(
					'jid'         => $jid,
					'raw'         => $number,
					'fingerprint' => '',
					'token'       => '',
					'row'         => self::note_waiting( $integration, $event, $jid, $message, $device, $queue_ref ),
				);
				continue;
			}

			$fingerprint = W360N_Guard::fingerprint( $order_key, $event, $status, $jid, $integration );

			/*
			 * The row is written before the claim is taken, never after it. The
			 * claim is what stops a second attempt from doing anything at all, so
			 * a row written after the claim would be missing in exactly the case
			 * it exists for: an event whose claim was taken by a send that was
			 * handed to a queue which never ran it. Written here, the attempt has
			 * a row from the moment it starts, and that same row is finished with
			 * the real outcome by deliver(), or with the reason below.
			 */
			$row_id = self::note_waiting( $integration, $event, $jid, $message, $device, $queue_ref );

			$claim = W360N_Guard::reserve( $fingerprint );

			if ( 'error' === $claim['state'] ) {
				$blocked = 'guard_error';
				W360N_Log::finish(
					$row_id,
					array(
						'integration' => $integration,
						'event'       => $event,
						'recipient'   => $jid,
						'status'      => 'failed',
						'attempts'    => 0,
						'message'     => $message,
						'response'    => __( 'Not sent: the record that stops a message going twice could not be written, because the database refused it. Nothing was sent, so nothing can be sent twice; the event can be retried once the database answers.', 'notivane-order-alerts' ),
						'device'      => (string) $device,
						'http_code'   => 0,
					)
				);
				continue;
			}

			if ( 'reserved' !== $claim['state'] ) {
				$blocked = '' !== $blocked ? $blocked : ( 'sent' === $claim['state'] ? 'already_sent' : 'in_progress' );

				$reason = __( 'Skipped: this event is already claimed for this order, this status and this number. A send is running now, or it is waiting in the queue. It is not sent a second time.', 'notivane-order-alerts' );

				if ( 'sent' === $claim['state'] ) {
					$reason = __( 'Skipped: this event was already sent for this order, this status and this number.', 'notivane-order-alerts' );
				} elseif ( 'unknown' === $claim['state'] ) {
					$reason = __( 'Skipped: it is not known whether the earlier message arrived, so this event is not sent again for this order, this status and this number.', 'notivane-order-alerts' );
				}

				W360N_Log::finish(
					$row_id,
					array(
						'integration' => $integration,
						'event'       => $event,
						'recipient'   => $jid,
						'status'      => 'skipped',
						'attempts'    => 1,
						'message'     => $message,
						'response'    => $reason,
						'device'      => (string) $device,
						'http_code'   => 0,
					)
				);
				continue;
			}

			$targets[] = array(
				'jid'         => $jid,
				'raw'         => $number,
				'fingerprint' => $fingerprint,
				'token'       => (string) $claim['token'],
				'row'         => $row_id,
			);
		}

		if ( empty( $targets ) ) {
			W360N_Guard::maybe_cleanup();

			return self::stop( '' !== $blocked ? $blocked : 'no_usable_recipient' );
		}

		$payload = array(
			'integration'    => $integration,
			'event'          => $event,
			'generic_window' => $window,
			'message'     => $message,
			'device'      => (string) $device,
			'to_defaults' => (bool) $to_defaults,
			'recipients'  => $targets,
		);

		/*
		 * A site that ships Action Scheduler (WooCommerce brings it) gets the send
		 * off the order request entirely, so the checkout does not wait on the
		 * messaging service at all. Every other site keeps the synchronous path,
		 * bounded by the fifteen-second timeout and twenty-second deadline below.
		 */
		if ( function_exists( 'as_enqueue_async_action' ) ) {
			$payload['bounded'] = false;

			/*
			 * The queue row keeps a reference, never the message: the text and the
			 * recipient numbers sit in a temporary record that is deleted the moment
			 * the queued send reads it. An Action Scheduler row outlives the action
			 * that ran it, so anything put in its arguments stays in the queue table
			 * until somebody deletes the row.
			 */
			$reference = self::stash( $payload, $queue_ref );
			$action_id    = 0;

			if ( '' !== $reference ) {
				try {
					$action_id = (int) as_enqueue_async_action( self::QUEUE_HOOK, array( $reference, (string) $integration, (string) $event ), 'notivane-order-alerts' );
				} catch ( \Throwable $e ) {
					$action_id = 0;
				}
			}

			if ( $action_id > 0 ) {
				/*
				 * Each claim now names the action it is waiting in, so a claim
				 * whose action failed, was cancelled or disappeared can be
				 * released at once instead of locking the event out for the whole
				 * pending window.
				 */
				foreach ( $targets as $target ) {
					if ( '' !== (string) $target['fingerprint'] ) {
						W360N_Guard::note_queue( (string) $target['fingerprint'], (string) $target['token'], $action_id );
					}
				}

				self::$result['queued'] = count( $targets );

				return count( $targets );
			}

			/*
			 * The queue refused the action, or the temporary record could not be
			 * written at all. Nothing is waiting to run, so the stored copy goes and
			 * the message is sent here instead of being left reserved and silent.
			 * Nothing is sent twice: no action was created.
			 *
			 * No row is written here. A row written before the attempt would say
			 * "failed" for a message that then goes out, and the log would show a
			 * failure that never happened. The refusal travels with the send and is
			 * noted on the row deliver() writes from the real result.
			 */
			if ( '' !== $reference ) {
				self::unstash( $reference );
			}

			$payload['queue_refused'] = true;
		}

		$payload['bounded'] = true;

		$sent = self::deliver( $payload );

		self::$result['sent']   = (int) $sent;
		self::$result['failed'] = max( 0, count( $payload['recipients'] ) - (int) $sent );

		if ( 0 === (int) $sent && '' !== $window ) {
			delete_transient( $window );
		}

		return $sent;
	}

	/**
	 * Write the row that says a message is on its way, and give back its id.
	 *
	 * Written before the claim is taken, so the row exists even when the claim
	 * refuses the attempt. It carries the queue reference, so a send that is
	 * queued and never runs can be found and closed by that reference, and a
	 * shop owner reading the Log sees a message that is waiting instead of
	 * nothing at all.
	 *
	 * @param string $integration Integration id.
	 * @param string $event       Event key.
	 * @param string $jid         Recipient the row is about.
	 * @param string $message     Message text.
	 * @param string $device      Device the send uses.
	 * @param string $queue_ref   Reference every row of this dispatch carries.
	 * @return int Row id, or 0 when the table refused the row.
	 */
	private static function note_waiting( $integration, $event, $jid, $message, $device, $queue_ref ) {
		return W360N_Log::add(
			array(
				'integration' => (string) $integration,
				'event'       => (string) $event,
				'recipient'   => (string) $jid,
				'status'      => 'queued',
				'attempts'    => 1,
				'message'     => (string) $message,
				'response'    => __( 'Waiting: the message is written and waiting to be sent. This row is replaced by the real outcome when the send runs. If it stays here, the send never ran: open the Reports tab and read Queue health.', 'notivane-order-alerts' ),
				'device'      => (string) $device,
				'http_code'   => 0,
				'context'     => wp_json_encode( array( 'queue_ref' => (string) $queue_ref ) ),
			)
		);
	}

	/**
	 * Keep a queued payload until the queue runs it.
	 *
	 * @param array  $payload   Payload built by dispatch().
	 * @param string $reference Reference the log rows of this send were written
	 *                          with, so the rows can be found again from it.
	 * @return string Reference for the queue, or an empty string when nothing
	 *                could be stored.
	 */
	private static function stash( array $payload, $reference = '' ) {
		$reference = (string) $reference;

		if ( '' === $reference ) {
			$reference = self::QUEUE_REF_PREFIX . strtolower( wp_generate_password( 32, false, false ) );
		}

		return set_transient( $reference, $payload, self::QUEUE_REF_TTL ) ? $reference : '';
	}

	/**
	 * Delete a stored payload.
	 *
	 * Only a name this class created is touched, so a value that is not a
	 * reference of ours is never deleted.
	 *
	 * @param string $reference Reference returned by stash().
	 * @return void
	 */
	private static function unstash( $reference ) {
		$reference = (string) $reference;

		if ( '' !== $reference && 0 === strpos( $reference, self::QUEUE_REF_PREFIX ) ) {
			delete_transient( $reference );
		}
	}

	/**
	 * Queue one more attempt for the numbers the service rate limited.
	 *
	 * The claim stays with its owner and is marked as a retry, so nothing else can
	 * send this event while the retry waits, and the retry itself still owns the
	 * claim when it runs. The delay is what the service asked for, or a backoff
	 * when it asked for nothing.
	 *
	 * A 429 is never left as unknown: if a retry cannot be scheduled, or the
	 * attempts are used up, the message is logged as a final failure and the claim
	 * is released, because the request never left the service.
	 *
	 * @param array $payload     Payload the send ran with.
	 * @param array $targets     Recipients the service rate limited.
	 * @param int   $retry_after Seconds the service asked to wait, or 0.
	 * @return void
	 */
	private static function queue_rate_limit_retry( array $payload, array $targets, $retry_after = 0 ) {
		$attempt = isset( $payload['rate_limit_attempt'] ) ? (int) $payload['rate_limit_attempt'] : 0;
		$next    = $attempt + 1;

		$delay = (int) $retry_after;

		if ( $delay <= 0 ) {
			/*
			 * Two waits, because two retries can be queued: the first retry runs
			 * after a minute, the second after three. A third value could never be
			 * reached, because the attempt counter stops the queue at
			 * RATE_LIMIT_ATTEMPTS, so it was removed instead of being left there
			 * looking like a third retry that exists.
			 */
			$backoff = array( 60, 180 );
			$delay   = isset( $backoff[ $attempt ] ) ? (int) $backoff[ $attempt ] : 180;
		}

		$can_queue = ( $next < self::RATE_LIMIT_ATTEMPTS )
			&& $delay > 0
			&& $delay <= W360N_Guard::PENDING_TTL;

		if ( $can_queue ) {
			$retry = $payload;
			unset( $retry['queue_refused'], $retry['generic_window'] );

			$retry['bounded']            = false;
			$retry['rate_limit_attempt'] = $next;

			$retry_ref = self::QUEUE_REF_PREFIX . strtolower( wp_generate_password( 32, false, false ) );

			foreach ( $targets as $index => $target ) {
				W360N_Guard::mark_retry( $target['fingerprint'], (string) $target['token'] );

				/*
				 * The retry is a message waiting to go out like any other, so it
				 * gets a row of its own before it is scheduled. A retry whose
				 * scheduled action never runs is then visible instead of looking
				 * like a message that was simply lost.
				 */
				$targets[ $index ]['row'] = self::note_waiting(
					(string) $payload['integration'],
					(string) $payload['event'],
					(string) $target['jid'],
					(string) $payload['message'],
					(string) $payload['device'],
					$retry_ref
				);
			}

			$retry['recipients'] = $targets;

			$reference = self::stash( $retry, $retry_ref );
			$scheduled = 0;

			if ( '' !== $reference ) {
				$args = array( $reference, (string) $payload['integration'], (string) $payload['event'] );

				try {
					if ( function_exists( 'as_schedule_single_action' ) ) {
						$scheduled = (int) as_schedule_single_action( time() + $delay, self::QUEUE_HOOK, $args, 'notivane-order-alerts' );
					} else {
						// No Action Scheduler on this site: WP-Cron runs the same hook.
						$scheduled = false !== wp_schedule_single_event( time() + $delay, self::QUEUE_HOOK, $args ) ? 1 : 0;
					}
				} catch ( \Throwable $e ) {
					$scheduled = 0;
				}
			}

			if ( $scheduled > 0 ) {
				return;
			}

			if ( '' !== $reference ) {
				self::unstash( $reference );
			}
		}

		/*
		 * A 429 means the request never left the service's door: the message was
		 * not sent. When the retries are used up, or none can be scheduled, that
		 * is a confirmed failure, not an unknown. The claim is released so the
		 * event can be sent again, and the log says it was never sent.
		 */
		foreach ( $targets as $target ) {
			W360N_Guard::release( $target['fingerprint'], (string) $target['token'] );
			W360N_Log::finish(
				isset( $target['row'] ) ? (int) $target['row'] : 0,
				array(
					'integration' => (string) $payload['integration'],
					'event'       => (string) $payload['event'],
					'recipient'   => (string) $target['jid'],
					'status'      => 'failed',
					'attempts'    => $next,
					'message'     => (string) $payload['message'],
					'response'    => __( 'Final failure: the service kept answering 429 (too many requests), so the message was not sent. Nothing reached the recipient and no claim is held, so this event can be sent again.', 'notivane-order-alerts' ),
					'device'      => (string) $payload['device'],
					'http_code'   => 429,
				)
			);
		}
	}

	/**
	 * Run a send that was queued through Action Scheduler.
	 *
	 * @param mixed  $payload     Reference returned by stash(), or the whole
	 *                            payload from a version that queued it inline.
	 * @param string $integration Integration the action was queued for.
	 * @param string $event       Event key the action was queued for.
	 * @return void
	 */
	public function run_queued( $payload, $integration = '', $event = '' ) {
		/*
		 * An action queued by 1.1.7 or earlier carries the whole payload in its
		 * arguments, because that is how it was queued. It still runs the same
		 * way, so an update does not drop a message that was already waiting.
		 */
		if ( is_string( $payload ) ) {
			$reference = $payload;
			$payload   = get_transient( $reference );

			if ( ! is_array( $payload ) || empty( $payload['recipients'] ) ) {
				/*
				 * The temporary record is gone: the message text and the numbers went
				 * with it, so there is nothing to send and nothing left to look up. The
				 * row says so instead of the action failing silently. The claim on the
				 * message is left to expire, which is what lets a later attempt send
				 * the event once the pending window has passed.
				 */
				self::log_skipped(
					(string) $integration,
					(string) $event,
					'',
					'',
					__( 'Skipped: the temporary record a queued message reads was gone before the queue ran it, so nothing was sent.', 'notivane-order-alerts' )
				);

				/*
				 * The rows written when this send was queued still say "queued".
				 * They are closed here with the reason, so a message that can
				 * never go out does not sit in the Log looking like one that is
				 * about to.
				 */
				W360N_Log::close_queued(
					$reference,
					__( 'Failed: the temporary record a queued message reads was gone before the queue ran it, so this message was never sent.', 'notivane-order-alerts' )
				);

				return;
			}

			self::unstash( $reference );
		}

		if ( ! is_array( $payload ) || empty( $payload['recipients'] ) ) {
			return;
		}

		/*
		 * The run is marked as coming from the queue: the claim on a message
		 * waits thirty minutes and the queued payload waits seven days, so a
		 * queue that runs late finds its own claim expired and must be allowed
		 * to take it again instead of logging the message as skipped.
		 */
		$payload['from_queue'] = true;

		$sent = self::deliver( $payload );

		/*
		 * Only a run that delivered nothing clears the generic hook's window. A
		 * partial success must leave it alone: clearing it would let the same text
		 * go out again to the numbers that already received it.
		 */
		if ( 0 === (int) $sent && ! empty( $payload['generic_window'] ) ) {
			delete_transient( (string) $payload['generic_window'] );
		}
	}

	/**
	 * Send one payload's recipients, promoting or releasing each claim.
	 *
	 * The claim was taken in dispatch(), before the send was queued or started.
	 * Here only a claim that is still pending, and still this run's own, is sent:
	 * a claim already marked sent means the message went out, a claim taken over
	 * by another run means that run owns it now, and an expired claim is left to
	 * the next attempt.
	 *
	 * @param array $payload Payload built by dispatch().
	 * @return int Messages the API accepted.
	 */
	private static function deliver( array $payload ) {
		$settings = W360N_Settings::get();
		$device   = isset( $payload['device'] ) ? (string) $payload['device'] : '';

		if ( '' === (string) $settings['token'] || '' === $device ) {
			/*
			 * Nothing can be sent now, so the generic hook's window is cleared
			 * too: a message that never left must not be blocked for ten minutes
			 * by the attempt that could not happen.
			 */
			if ( ! empty( $payload['generic_window'] ) ) {
				delete_transient( (string) $payload['generic_window'] );
			}

			// Every claim goes back rather than blocking the event for the length
			// of the pending TTL, and every waiting row is closed with the reason,
			// so nothing is left saying "queued" for a message that cannot go out.
			foreach ( $payload['recipients'] as $recipient ) {
				if ( '' !== (string) $recipient['fingerprint'] ) {
					W360N_Guard::release( $recipient['fingerprint'], (string) $recipient['token'] );
				}

				W360N_Log::finish(
					isset( $recipient['row'] ) ? (int) $recipient['row'] : 0,
					array(
						'integration' => (string) $payload['integration'],
						'event'       => (string) $payload['event'],
						'recipient'   => isset( $recipient['jid'] ) ? (string) $recipient['jid'] : '',
						'status'      => 'skipped',
						'attempts'    => 1,
						'message'     => (string) $payload['message'],
						'response'    => __( 'Skipped: the service is not configured any more, so this message was not sent.', 'notivane-order-alerts' ),
						'device'      => $device,
						'http_code'   => 0,
					)
				);
			}

			return 0;
		}

		$api = new W360N_API( (string) $settings['token'], $device, ! empty( $settings['sandbox'] ) );

		/*
		 * Inside the request that placed the order the shop must not wait on a
		 * service that is slow or down. From the queue nobody is waiting, so the
		 * normal timeout applies.
		 */
		/*
		 * The service is measured answering a slow request in about 13.7 seconds
		 * with a 504 and error:upstream_timeout. A six-second timeout ended the
		 * request before that answer could arrive, so a slow send was recorded as
		 * unknown while the real answer, and its reason, was never seen. The
		 * timeout is now longer than the slowest answer known, and the deadline
		 * still bounds the whole send inside the order request.
		 */
		if ( ! empty( $payload['bounded'] ) ) {
			$api->set_timeout( 15 );
			$api->set_deadline( 20 );
		}

		$sent = 0;

		$rate_targets = array();
		$retry_after  = 0;

		/*
		 * The deadline is a wall, not a hint: inside the request that placed the
		 * order no number is started once the time allowed for the whole send is
		 * gone, and the claim of a number that was not reached goes back so a
		 * retry can still send it.
		 */
		$deadline = ! empty( $payload['bounded'] ) ? ( microtime( true ) + 20 ) : 0;

		foreach ( $payload['recipients'] as $recipient ) {
			$fingerprint = isset( $recipient['fingerprint'] ) ? (string) $recipient['fingerprint'] : '';
			$token       = isset( $recipient['token'] ) ? (string) $recipient['token'] : '';

			if ( $deadline > 0 && microtime( true ) >= $deadline ) {
				if ( '' !== $fingerprint ) {
					W360N_Guard::release( $fingerprint, $token );
				}

				W360N_Log::finish(
					isset( $recipient['row'] ) ? (int) $recipient['row'] : 0,
					array(
						'integration' => (string) $payload['integration'],
						'event'       => (string) $payload['event'],
						'recipient'   => (string) $recipient['jid'],
						'status'      => 'skipped',
						'attempts'    => 1,
						'message'     => (string) $payload['message'],
						'response'    => __( 'Skipped: the time allowed for this send ran out before this number was reached. The message can be retried.', 'notivane-order-alerts' ),
						'device'      => $device,
						'http_code'   => 0,
					)
				);
				continue;
			}

			if ( '' !== $fingerprint ) {
				$state = W360N_Guard::claim_state( $fingerprint, $token );

				/*
				 * A queued send may run after the claim's thirty minutes are up:
				 * the payload itself waits seven days, so an expired claim with
				 * the text still here is a message that was never sent, not a
				 * duplicate. The queued run takes the claim again through the
				 * same conditional update a first claim uses, so exactly one run
				 * can win it, and a late queue sends instead of losing the
				 * message. A claim marked unknown or taken by another run is
				 * still refused below, so this cannot produce a second send.
				 */
				if ( 'expired' === $state && ! empty( $payload['from_queue'] ) ) {
					$again = W360N_Guard::reserve( $fingerprint );

					if ( 'reserved' === $again['state'] ) {
						$state = 'pending';
						$token = (string) $again['token'];
					}
				}

				if ( 'pending' !== $state ) {
					$reason = __( 'Skipped: the claim on this message had expired before it was sent.', 'notivane-order-alerts' );

					if ( 'sent' === $state ) {
						$reason = __( 'Skipped: this event was already sent for this order, this status and this number.', 'notivane-order-alerts' );
					} elseif ( 'taken' === $state ) {
						$reason = __( 'Skipped: another run took this message over after its claim expired, so this one did not send it again.', 'notivane-order-alerts' );
					} elseif ( 'unknown' === $state ) {
						$reason = __( 'Skipped: it is not known whether this message arrived, so it will not be sent again for this event.', 'notivane-order-alerts' );
					}

					W360N_Log::finish(
						isset( $recipient['row'] ) ? (int) $recipient['row'] : 0,
						array(
							'integration' => (string) $payload['integration'],
							'event'       => (string) $payload['event'],
							'recipient'   => (string) $recipient['jid'],
							'status'      => 'skipped',
							'attempts'    => 1,
							'message'     => (string) $payload['message'],
							'response'    => $reason,
							'device'      => $device,
							'http_code'   => 0,
						)
					);
					continue;
				}
			}

			/*
			 * The same hash the claim uses, without the option-name prefix, goes out as
			 * the service's idempotency key. It is derived from the claim, not from the
			 * attempt, so every retry carries the same value and the service can answer
			 * a repeat with the answer it already gave.
			 */
			$result = $api->send_with_retry( $recipient['jid'], (string) $payload['message'], (int) $settings['retries'], 'text', array(), W360N_Guard::idempotency_key( $fingerprint ) );

			$detail       = $result['result'];
			$log_response = $result['ok'] ? (string) $detail['message'] : W360N_API::failure_reason( $detail );
			$message_id   = $result['ok'] ? W360N_API::message_id( $detail ) : '';

			// A send the service accepted but gave no id for is still a send, but it
			// cannot be traced on the service side, and the log row says so.
			if ( $result['ok'] && '' === $message_id ) {
				$log_response = trim( $log_response . ' ' . __( 'Sent. The service did not return a message id, so this message cannot be traced on the service side.', 'notivane-order-alerts' ) );
			}

			// The service's own error text is the useful part of a failure, so it
			// is put first in the log row instead of a general sentence alone.
			$error_shown = W360N_API::error_text( (string) $detail['error'] );

			if ( '' === $error_shown ) {
				$error_shown = (string) $detail['error'];
			}

			if ( ! $result['ok'] && '' !== (string) $detail['error'] && false === strpos( $log_response, $error_shown ) ) {
				/* translators: %s: the error text the service returned. */
				$log_response = sprintf( __( 'The service said: %s', 'notivane-order-alerts' ), $error_shown ) . ' ' . $log_response;
			}

			/*
			 * What the claim does next is decided here, so the log row can say it.
			 * The status comes from the answer itself: a 4xx or a request that
			 * never left the site is a failure, a 5xx or a timeout is unknown, and
			 * only a confirmed answer is a send.
			 */
			$claim_code   = (int) $detail['code'];
			$status       = W360N_API::outcome( $detail );
			$rate_limited = ( 429 === $claim_code );
			/*
			 * A code of 0 means the request never left the site: there was no
			 * answer to refuse. Calling that a refusal next to the network
			 * sentence gave the row two diagnoses at once.
			 */
			$refused      = ( 'failed' === $status && ! $rate_limited && $claim_code > 0 );

			/*
			 * The sentence has to name what the code actually means: a 401 is a
			 * token problem, a 403 is the plan limit, and any other 4xx (404, 422,
			 * 463) is a parameter the service rejected. Telling a shop owner to
			 * check the token for a 463 sends them to the wrong place.
			 */
			if ( $refused ) {
				if ( 401 === $claim_code ) {
					$log_response = __( 'Final failure: the service refused the request (401), so the message was not sent. The API token is wrong or has expired.', 'notivane-order-alerts' ) . ' ' . $log_response;
				} elseif ( 403 === $claim_code ) {
					$log_response = __( 'Final failure: the service refused the request (403), so the message was not sent. The account has reached a limit of its plan.', 'notivane-order-alerts' ) . ' ' . $log_response;
				} else {
					/* translators: %d: HTTP status code the service answered with. */
					$log_response = sprintf( __( 'Final failure: the service refused the request (%d), so the message was not sent. The error text below names what it rejected.', 'notivane-order-alerts' ), $claim_code ) . ' ' . $log_response;
				}
			}

			if ( 'unknown' === $status ) {
				$log_response = __( 'Outcome unknown: the service did not confirm this message, so it may already have reached the recipient. It is not sent again automatically, so nobody receives it twice. Check the conversation with this number on the service before you send it again.', 'notivane-order-alerts' ) . ' ' . $log_response;
			}

			if ( $rate_limited && isset( $detail['headers']['retry-after'] ) ) {
				$retry_after = max( $retry_after, (int) $detail['headers']['retry-after'] );
			}

			if ( ! empty( $payload['queue_refused'] ) ) {
				$log_response = __( 'The queue did not accept this message, so it was sent straight away.', 'notivane-order-alerts' ) . ' ' . $log_response;
			}

			if ( ! empty( $payload['to_defaults'] ) ) {
				$log_response = __( 'Sent to the default recipients because there was no customer phone number for this event.', 'notivane-order-alerts' ) . ' ' . $log_response;
			}

			/*
			 * The row was written before the claim was taken, so the outcome is
			 * written onto that same row. A second row here would leave the first
			 * one saying "queued" for ever.
			 */
			W360N_Log::finish(
				isset( $recipient['row'] ) ? (int) $recipient['row'] : 0,
				array(
					'integration' => (string) $payload['integration'],
					'event'       => (string) $payload['event'],
					'recipient'   => $recipient['jid'],
					'status'      => $status,
					'attempts'    => $result['attempts'],
					'message'     => (string) $payload['message'],
					'response'    => $log_response,
					'device'      => $device,
					'http_code'   => (int) $detail['code'],
					'context'     => wp_json_encode(
						array(
							'request'       => $detail['request_url'],
							'success'       => $detail['success'],
							'response'      => $detail['fields'],
							'sandbox'       => $detail['sandbox'],
							'message_id'    => $message_id,
							'recipient_raw' => $recipient['raw'],
						)
					),
				)
			);

			if ( 'sent' === $status ) {
				++$sent;

				// Delivered: keep the record, so this event never goes to this number again.
				if ( '' !== $fingerprint ) {
					W360N_Guard::mark_sent( $fingerprint, $token );
				}
			} elseif ( '' !== $fingerprint ) {
				/*
				 * The claim goes back only when nothing can have been sent: a refusal
				 * (4xx) or a request that never left the site. A rate limit keeps the
				 * claim for its retry. Anything else is unknown, and the claim stays
				 * marked unknown so the same event cannot go out a second time.
				 */
				if ( 'unknown' === $status ) {
					W360N_Guard::mark_unknown( $fingerprint, $token );
				} elseif ( $rate_limited ) {
					/*
					 * Rate limited: the service refused the request before it reached
					 * the recipient, so the message was not delivered and a later
					 * attempt can still send it. The claim stays, marked as a retry,
					 * and the retry is queued after the loop. Giving the claim back
					 * would let a second copy out now; marking it unknown would lose
					 * the message for the whole keep window.
					 */
					$rate_targets[] = array(
						'jid'         => $recipient['jid'],
						'raw'         => $recipient['raw'],
						'fingerprint' => $fingerprint,
						'token'       => $token,
					);
				} else {
					/*
					 * A confirmed failure: the service refused the request outright, or
					 * the request never left the site, so nothing was sent and nothing
					 * can be duplicated by letting go. The claim goes back at once. The
					 * usual cause of a refusal is a token that expired or was removed,
					 * and holding the claim would lose the message for good even after
					 * the shop owner fixes the token.
					 */
					W360N_Guard::release( $fingerprint, $token );
				}
			}
		}

		if ( ! empty( $rate_targets ) ) {
			self::queue_rate_limit_retry( $payload, $rate_targets, $retry_after );
		}

		W360N_Guard::maybe_cleanup();

		return $sent;
	}
}
