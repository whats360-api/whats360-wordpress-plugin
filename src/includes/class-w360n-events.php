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
		add_action( self::QUEUE_HOOK, array( $this, 'run_queued' ), 10, 1 );

		add_action( 'w360n_send', array( $this, 'hook_send' ), 10, 2 );
		add_action( 'w360n_notify', array( $this, 'hook_notify' ), 10, 1 );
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
				'{post_url}'    => get_permalink( $post ),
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

		$message = W360N_Templates::render( W360N_Settings::template( $event ), $data );

		if ( '' === $message ) {
			self::log_skipped(
				$integration,
				$event,
				'',
				$device,
				__( 'Skipped: the template for this event is empty.', 'notivane-order-alerts' )
			);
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
				);
				continue;
			}

			$fingerprint = W360N_Guard::fingerprint( $order_key, $event, $status, $jid, $integration );
			$claim       = W360N_Guard::reserve( $fingerprint );

			if ( 'error' === $claim['state'] ) {
				$blocked = 'guard_error';
				W360N_Log::add(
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
						'context'     => '',
					)
				);
				continue;
			}

			if ( 'reserved' !== $claim['state'] ) {
				$blocked = '' !== $blocked ? $blocked : ( 'sent' === $claim['state'] ? 'already_sent' : 'in_progress' );
				self::log_skipped(
					$integration,
					$event,
					$message,
					$device,
					'sent' === $claim['state']
						? __( 'Skipped: this event was already sent for this order, this status and this number.', 'notivane-order-alerts' )
						: __( 'Skipped: this event is being sent right now for this order, this status and this number.', 'notivane-order-alerts' )
				);
				continue;
			}

			$targets[] = array(
				'jid'         => $jid,
				'raw'         => $number,
				'fingerprint' => $fingerprint,
				'token'       => (string) $claim['token'],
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
		 * bounded by the six-second timeout and ten-second deadline below.
		 */
		if ( function_exists( 'as_enqueue_async_action' ) ) {
			$payload['bounded'] = false;

			$queued = 0;

			try {
				$queued = (int) as_enqueue_async_action( self::QUEUE_HOOK, array( $payload ), 'notivane-order-alerts' );
			} catch ( \Throwable $e ) {
				$queued = 0;
			}

			if ( $queued > 0 ) {
				self::$result['queued'] = count( $targets );

				return count( $targets );
			}

			/*
			 * The queue refused the action. The claim is still pending, so the
			 * message is sent here instead of being left reserved and silent.
			 * Nothing is sent twice: no action was created.
			 *
			 * No row is written here. A row written before the attempt would say
			 * "failed" for a message that then goes out, and the log would show a
			 * failure that never happened. The refusal travels with the send and is
			 * noted on the row deliver() writes from the real result.
			 */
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
	 * Run a send that was queued through Action Scheduler.
	 *
	 * @param array $payload Payload built by dispatch().
	 * @return void
	 */
	public function run_queued( $payload ) {
		if ( ! is_array( $payload ) || empty( $payload['recipients'] ) ) {
			return;
		}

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
			// of the pending TTL.
			foreach ( $payload['recipients'] as $recipient ) {
				if ( '' !== (string) $recipient['fingerprint'] ) {
					W360N_Guard::release( $recipient['fingerprint'] );
				}
			}

			self::log_skipped(
				(string) $payload['integration'],
				(string) $payload['event'],
				(string) $payload['message'],
				$device,
				__( 'Skipped: the service is not configured any more, so this message was not sent.', 'notivane-order-alerts' )
			);

			return 0;
		}

		$api = new W360N_API( (string) $settings['token'], $device, ! empty( $settings['sandbox'] ) );

		/*
		 * Inside the request that placed the order the shop must not wait on a
		 * service that is slow or down. From the queue nobody is waiting, so the
		 * normal timeout applies.
		 */
		if ( ! empty( $payload['bounded'] ) ) {
			$api->set_timeout( 6 );
			$api->set_deadline( 10 );
		}

		$sent = 0;

		/*
		 * The deadline is a wall, not a hint: inside the request that placed the
		 * order no number is started once the time allowed for the whole send is
		 * gone, and the claim of a number that was not reached goes back so a
		 * retry can still send it.
		 */
		$deadline = ! empty( $payload['bounded'] ) ? ( microtime( true ) + 10 ) : 0;

		foreach ( $payload['recipients'] as $recipient ) {
			$fingerprint = isset( $recipient['fingerprint'] ) ? (string) $recipient['fingerprint'] : '';
			$token       = isset( $recipient['token'] ) ? (string) $recipient['token'] : '';

			if ( $deadline > 0 && microtime( true ) >= $deadline ) {
				if ( '' !== $fingerprint ) {
					W360N_Guard::release( $fingerprint );
				}

				self::log_skipped(
					(string) $payload['integration'],
					(string) $payload['event'],
					(string) $payload['message'],
					$device,
					__( 'Skipped: the time allowed for this send ran out before this number was reached. The message can be retried.', 'notivane-order-alerts' )
				);
				continue;
			}

			if ( '' !== $fingerprint ) {
				$state = W360N_Guard::claim_state( $fingerprint, $token );

				if ( 'pending' !== $state ) {
					$reason = __( 'Skipped: the claim on this message had expired before it was sent.', 'notivane-order-alerts' );

					if ( 'sent' === $state ) {
						$reason = __( 'Skipped: this event was already sent for this order, this status and this number.', 'notivane-order-alerts' );
					} elseif ( 'taken' === $state ) {
						$reason = __( 'Skipped: another run took this message over after its claim expired, so this one did not send it again.', 'notivane-order-alerts' );
					}

					self::log_skipped(
						(string) $payload['integration'],
						(string) $payload['event'],
						(string) $payload['message'],
						$device,
						$reason
					);
					continue;
				}
			}

			$result = $api->send_with_retry( $recipient['jid'], (string) $payload['message'], (int) $settings['retries'] );

			$detail       = $result['result'];
			$log_response = $result['ok'] ? (string) $detail['message'] : W360N_API::failure_reason( $detail );

			if ( ! empty( $payload['queue_refused'] ) ) {
				$log_response = __( 'The queue did not accept this message, so it was sent straight away.', 'notivane-order-alerts' ) . ' ' . $log_response;
			}

			if ( ! empty( $payload['to_defaults'] ) ) {
				$log_response = __( 'Sent to the default recipients because there was no customer phone number for this event.', 'notivane-order-alerts' ) . ' ' . $log_response;
			}

			W360N_Log::add(
				array(
					'integration' => (string) $payload['integration'],
					'event'       => (string) $payload['event'],
					'recipient'   => $recipient['jid'],
					'status'      => $result['ok'] ? 'sent' : 'failed',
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
							'recipient_raw' => $recipient['raw'],
						)
					),
				)
			);

			if ( $result['ok'] ) {
				++$sent;

				// Delivered: keep the record, so this event never goes to this number again.
				if ( '' !== $fingerprint ) {
					W360N_Guard::mark_sent( $fingerprint );
				}
			} elseif ( '' !== $fingerprint ) {
				// Nothing went out: give the claim back, so this number can be retried at once.
				W360N_Guard::release( $fingerprint );
			}
		}

		W360N_Guard::maybe_cleanup();

		return $sent;
	}
}
