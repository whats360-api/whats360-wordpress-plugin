<?php
/**
 * The store integrations the plugin knows about.
 *
 * @package Notivane_Order_Alerts
 */

defined( 'ABSPATH' ) || exit;

require_once W360N_DIR . 'includes/integrations/class-w360n-integration-base.php';
require_once W360N_DIR . 'includes/integrations/class-w360n-integration-woocommerce.php';
require_once W360N_DIR . 'includes/integrations/class-w360n-integration-edd.php';
require_once W360N_DIR . 'includes/integrations/class-w360n-integration-surecart.php';
require_once W360N_DIR . 'includes/integrations/class-w360n-integration-fluentcart.php';
require_once W360N_DIR . 'includes/integrations/class-w360n-integration-ecwid.php';
require_once W360N_DIR . 'includes/integrations/class-w360n-integration-memberpress.php';
require_once W360N_DIR . 'includes/integrations/class-w360n-integration-simplepay.php';
require_once W360N_DIR . 'includes/integrations/class-w360n-integration-salla.php';
require_once W360N_DIR . 'includes/integrations/class-w360n-integration-zid.php';

/**
 * Loads the integrations and the webhook endpoints.
 */
class W360N_Integrations {

	/**
	 * Singleton instance.
	 *
	 * @var W360N_Integrations|null
	 */
	private static $instance = null;

	/**
	 * Adapter instances.
	 *
	 * @var array
	 */
	private $adapters = array();

	/**
	 * Get the instance.
	 *
	 * @return W360N_Integrations
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Build one adapter per known integration.
	 *
	 * @return array Id => adapter.
	 */
	public function adapters() {
		if ( ! empty( $this->adapters ) ) {
			return $this->adapters;
		}

		$classes = array(
			'woocommerce' => 'W360N_Integration_WooCommerce',
			'edd'         => 'W360N_Integration_EDD',
			'surecart'    => 'W360N_Integration_SureCart',
			'fluentcart'  => 'W360N_Integration_FluentCart',
			'ecwid'       => 'W360N_Integration_Ecwid',
			'memberpress' => 'W360N_Integration_MemberPress',
			'simple_pay'  => 'W360N_Integration_SimplePay',
			'salla'       => 'W360N_Integration_Salla',
			'zid'         => 'W360N_Integration_Zid',
		);

		foreach ( $classes as $id => $class ) {
			if ( class_exists( $class ) ) {
				$this->adapters[ $id ] = new $class();
			}
		}

		return $this->adapters;
	}

	/**
	 * Hook every detected adapter and the webhooks.
	 *
	 * The hooks are registered whether or not the integration is switched on.
	 * A switched-off integration therefore still sees its events, and dispatch()
	 * records each one as skipped with the reason, so nothing disappears
	 * silently when a switch is off.
	 *
	 * @return void
	 */
	public function init() {
		foreach ( $this->adapters() as $id => $adapter ) {
			if ( ! $adapter->is_detected() ) {
				continue;
			}

			$adapter->register();
		}

		add_action( 'rest_api_init', array( $this, 'register_webhooks' ) );
	}

	/**
	 * Label of one integration.
	 *
	 * @param string $id Integration id.
	 * @return string
	 */
	public function label( $id ) {
		$adapters = $this->adapters();
		return isset( $adapters[ $id ] ) ? $adapters[ $id ]->label() : (string) $id;
	}

	/**
	 * Which integrations send one event.
	 *
	 * Used by the Templates tab to show where an event comes from and to warn
	 * when no integration that sends it is switched on.
	 *
	 * @param string $event Event key.
	 * @return array Id => label.
	 */
	public function integrations_for_event( $event ) {
		$found = array();

		foreach ( $this->adapters() as $id => $adapter ) {
			if ( array_key_exists( $event, $adapter->events() ) ) {
				$found[ $id ] = $adapter->label();
			}
		}

		return $found;
	}

	/**
	 * Webhook endpoints for store platforms that push order events.
	 *
	 * @return void
	 */
	public function register_webhooks() {
		foreach ( array( 'salla', 'zid', 'ecwid' ) as $platform ) {
			register_rest_route(
				'w360n/v1',
				'/' . $platform,
				array(
					'methods'             => 'POST',
					'callback'            => function ( $request ) use ( $platform ) {
						return $this->handle_webhook( $platform, $request );
					},
					'permission_callback' => array( $this, 'webhook_permission' ),
				)
			);
		}
	}

	/**
	 * A webhook is allowed only with the shared key from the settings. The
	 * header is read first, then the key parameter, because Salla, Zid and Ecwid
	 * do not all let a merchant add a header to the address they paste in.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return bool
	 */
	public function webhook_permission( $request ) {
		$settings = W360N_Settings::get();
		$expected = (string) $settings['webhook_key'];
		$given    = (string) $request->get_header( 'x_w360n_key' );

		if ( '' === $given ) {
			$given = (string) $request->get_param( 'key' );
		}

		if ( '' === $expected || '' === $given ) {
			return false;
		}

		return hash_equals( $expected, $given );
	}

	/**
	 * Read the first non-empty scalar at any of the given paths.
	 *
	 * @param array $body  Decoded webhook body.
	 * @param array $paths List of key paths, each an array of steps.
	 * @return string Sanitized value, or '' when no path holds one.
	 */
	private function pick( array $body, array $paths ) {
		foreach ( $paths as $path ) {
			$value = $body;

			foreach ( $path as $step ) {
				if ( ! is_array( $value ) || ! isset( $value[ $step ] ) ) {
					$value = null;
					break;
				}

				$value = $value[ $step ];
			}

			if ( is_scalar( $value ) && '' !== trim( (string) $value ) ) {
				return sanitize_text_field( (string) $value );
			}
		}

		return '';
	}

	/**
	 * A webhook value as text, whatever shape it arrived in.
	 *
	 * Salla sends the event and the order id as plain values in some payloads and
	 * as objects in others. Casting an object to a string wrote "Array" in the log
	 * and raised a conversion warning, which is no use to anyone reading the row:
	 * the readable field is taken when there is one, and an object with nothing
	 * readable in it is marked as an array instead of pretending to be text.
	 *
	 * @param mixed $value Value from the webhook body.
	 * @return string Readable text, or '' when there is nothing to read.
	 */
	private function readable( $value ) {
		if ( is_scalar( $value ) ) {
			return (string) $value;
		}

		if ( is_array( $value ) ) {
			foreach ( array( 'name', 'slug', 'id', 'code', 'value' ) as $key ) {
				if ( isset( $value[ $key ] ) && is_scalar( $value[ $key ] ) && '' !== trim( (string) $value[ $key ] ) ) {
					return (string) $value[ $key ];
				}
			}

			return '[' . implode( ',', array_map( 'strval', array_keys( $value ) ) ) . ']';
		}

		return '';
	}

	/**
	 * The status a store sent, as text, whether it sent a word or an object.
	 *
	 * Salla sends order.status as an object ({"id":2,"name":"...","slug":"delivered"})
	 * in some payloads and as a plain word in others. Reading scalars only made
	 * every object-shaped status fall through as "no status", so each order event
	 * was skipped as unknown and the customer got nothing. The slug is read first
	 * because it is the English key the status map is written in; name, id, value
	 * and code follow, and a status the map has no message for is still skipped.
	 *
	 * @param array $body  Webhook body.
	 * @param array $paths Paths to try, in order.
	 * @return string Lowercase status text, or '' when the body carries none.
	 */
	private function pick_status( array $body, array $paths ) {
		foreach ( $paths as $path ) {
			$value = $body;

			foreach ( $path as $step ) {
				if ( ! is_array( $value ) || ! isset( $value[ $step ] ) ) {
					$value = null;
					break;
				}

				$value = $value[ $step ];
			}

			if ( is_array( $value ) ) {
				foreach ( array( 'slug', 'name', 'id', 'value', 'code' ) as $key ) {
					if ( isset( $value[ $key ] ) && is_scalar( $value[ $key ] ) && '' !== trim( (string) $value[ $key ] ) ) {
						return strtolower( trim( sanitize_text_field( (string) $value[ $key ] ) ) );
					}
				}

				continue;
			}

			if ( is_scalar( $value ) && '' !== trim( (string) $value ) ) {
				return strtolower( trim( sanitize_text_field( (string) $value ) ) );
			}
		}

		return '';
	}

	/**
	 * A webhook total, with the currency the store sent next to it.
	 *
	 * Salla puts the currency beside the amount at amounts.total.currency, and Zid
	 * sends one for the order. Neither is a WordPress store, so there is no shop
	 * currency to fall back on: the amount used to arrive bare, and "250" tells the
	 * customer nothing. The code is added only when the total is a plain number and
	 * the code is three letters, so a total that already carries its currency is
	 * left as it came.
	 *
	 * @param array $body  Decoded webhook body.
	 * @param array $paths Paths to try for the amount.
	 * @return string Total, with the currency code when the store sent one.
	 */
	private function total_with_currency( array $body, array $paths ) {
		/*
		 * The value is read as the store sent it, before anything turns it into
		 * text: a store that writes "12.00" keeps its two decimals, and a store
		 * that sends a number has none of its own, so the currency decides.
		 */
		$total = $this->pick_raw( $body, $paths );

		if ( ! is_scalar( $total ) || '' === trim( (string) $total ) ) {
			return '';
		}

		$currency = strtoupper(
			$this->pick(
				$body,
				array(
					array( 'data', 'order', 'amounts', 'total', 'currency' ),
					array( 'data', 'order', 'currency' ),
					array( 'data', 'order', 'currency_code' ),
					array( 'data', 'currency' ),
					array( 'currency' ),
					array( 'currency_code' ),
				)
			)
		);

		/*
		 * The code is not judged by its shape here: "sar" is a currency written in
		 * lower case, and "SRA" is three capital letters that are not a currency at
		 * all. money() decides, against the ISO 4217 table, and names what it cannot
		 * use in the Log, so one rule covers every store.
		 */
		return W360N_Templates::money( $total, $currency, 'major' );
	}

	/**
	 * The value at the first path that holds one, untouched.
	 *
	 * pick() turns a value into text for the fields that are words. A money
	 * value needs its own type kept, because "12.00" and 12.00 are not the same
	 * thing once one of them has been through a cast.
	 *
	 * @param array $body  Decoded webhook body.
	 * @param array $paths Paths to try.
	 * @return mixed
	 */
	private function pick_raw( array $body, array $paths ) {
		foreach ( $paths as $path ) {
			$value = $body;

			foreach ( $path as $step ) {
				if ( ! is_array( $value ) || ! isset( $value[ $step ] ) ) {
					$value = null;
					break;
				}

				$value = $value[ $step ];
			}

			if ( is_scalar( $value ) && '' !== trim( (string) $value ) ) {
				return $value;
			}
		}

		return '';
	}

	/**
	 * Turn a store webhook into a message.
	 *
	 * @param string          $platform salla, zid or ecwid.
	 * @param WP_REST_Request $request  Request.
	 * @return WP_REST_Response
	 */
	public function handle_webhook( $platform, $request ) {
		$raw = (string) $request->get_body();

		// A store webhook body is small. A larger one is refused before it is
		// parsed, so a flood cannot grow memory, the log table or a transient.
		if ( strlen( $raw ) > 65536 ) {
			return new WP_REST_Response( array( 'ok' => false, 'reason' => 'too_large' ), 413 );
		}

		if ( ! $this->webhook_rate_ok() ) {
			return new WP_REST_Response( array( 'ok' => false, 'reason' => 'too_many_requests' ), 429 );
		}

		if ( $this->webhook_is_replay( $platform, $raw ) ) {
			W360N_Events::log_skipped( $platform, 'webhook', '', '', __( 'Skipped: this webhook was already received in the last ten minutes, so it was not sent twice.', 'notivane-order-alerts' ) );

			return new WP_REST_Response( array( 'ok' => false, 'reason' => 'duplicate' ), 200 );
		}

		if ( ! W360N_Settings::terms_accepted() ) {
			W360N_Events::log_skipped( $platform, 'webhook', '', '', __( 'Terms of use not accepted', 'notivane-order-alerts' ) );

			return new WP_REST_Response( array( 'ok' => false, 'reason' => 'terms_not_accepted' ), 200 );
		}

		$body = $request->get_json_params();
		if ( ! is_array( $body ) ) {
			$body = $request->get_params();
		}

		/*
		 * The event name as the stores actually send it. Salla sends
		 * "order.created", Zid "order.create", and ExpandCart sends "eventType"
		 * rather than "event". sanitize_key() alone drops the dot, so
		 * "order.created" became "ordercreated" and matched nothing; the name is
		 * therefore lowercased, trimmed and its separators turned into
		 * underscores before it is sanitized.
		 */
		$raw_event = '';

		foreach ( array( 'event', 'eventType', 'event_type' ) as $key ) {
			if ( ! isset( $body[ $key ] ) ) {
				continue;
			}

			$candidate = $this->readable( $body[ $key ] );

			if ( '' !== trim( $candidate ) ) {
				$raw_event = $candidate;
				break;
			}
		}

		$raw_event = strtolower( trim( $raw_event ) );
		$raw_event = str_replace( array( '.', '-', ' ' ), '_', $raw_event );
		$event     = sanitize_key( $raw_event );

		$map = array(
			'order_created'                => 'order_placed',
			'order_create'                 => 'order_placed',
			'order_placed'                 => 'order_placed',
			'order_paid'                   => 'order_placed',
			'order_shipped'                => 'order_shipped',
			'order_delivered'              => 'order_delivered',
			'order_completed'              => 'order_delivered',
			'order_cancelled'              => 'order_cancelled',
			'order_canceled'               => 'order_cancelled',
			'order_cancelled_by_customer'  => 'order_cancelled',
			'order_refunded'               => 'order_refunded',
		);

		/*
		 * Salla reports a status change as order.status.updated or
		 * order.payment_status.updated rather than one event per status, so the
		 * event name alone does not say what happened: the status in the body
		 * does. The status is read with the same multi-path helper, and a status
		 * this plugin has no message for is skipped rather than guessed at.
		 */
		$status_events = array(
			'order_status_updated',
			'order_payment_status_updated',
			'order_shipping_status_updated',
			'order_updated',
		);

		$canonical = isset( $map[ $event ] ) ? $map[ $event ] : '';

		if ( '' === $canonical && in_array( $event, $status_events, true ) ) {
			$status_text = $this->pick_status(
				$body,
				array(
					array( 'data', 'order', 'status' ),
					array( 'data', 'status' ),
					array( 'data', 'order', 'payment_status' ),
					array( 'data', 'payment_status' ),
					array( 'status' ),
				)
			);

			$by_status = array(
				'shipped'    => 'order_shipped',
				'delivered'  => 'order_delivered',
				'completed'  => 'order_delivered',
				'cancelled'  => 'order_cancelled',
				'canceled'   => 'order_cancelled',
				'refunded'   => 'order_refunded',
				'paid'       => 'order_placed',
				'processing' => 'order_placed',
			);

			$canonical = isset( $by_status[ $status_text ] ) ? $by_status[ $status_text ] : '';

			if ( '' === $canonical ) {
				W360N_Events::log_skipped(
					$platform,
					'webhook',
					'',
					'',
					sprintf(
						/* translators: %s: the status the store sent, or a dash when it sent none. */
						__( 'Skipped: this webhook reported a status the plugin has no message for (%s), so nothing was sent.', 'notivane-order-alerts' ),
						'' === $status_text ? '-' : $status_text
					)
				);

				return new WP_REST_Response( array( 'ok' => false, 'reason' => 'unknown_status' ), 200 );
			}
		}

		/*
		 * An event this plugin does not know is never guessed at. Sending an
		 * unknown event as an order confirmation would tell the shop something
		 * that did not happen, so it is logged as skipped and nothing leaves.
		 */
		if ( '' === $canonical ) {
			W360N_Events::log_skipped(
				$platform,
				'webhook',
				'',
				'',
				sprintf(
					/* translators: %s: the event name the store sent, or a dash when it sent none. */
					__( 'Skipped: this webhook named an event the plugin does not handle (%s), so nothing was sent.', 'notivane-order-alerts' ),
					'' === $event ? '-' : $event
				)
			);

			return new WP_REST_Response( array( 'ok' => false, 'reason' => 'unknown_event' ), 200 );
		}

		/*
		 * The order identity, under every name the platforms actually use:
		 * Salla and Zid send order_number or order_id, and some of their payloads
		 * carry it only inside data.order.id. Without this the fingerprint is
		 * empty and the webhook event is not deduplicated at all.
		 */
		$order_number = '';

		foreach ( array( 'order_number', 'order_id', 'orderId' ) as $key ) {
			if ( ! isset( $body[ $key ] ) ) {
				continue;
			}

			$candidate = $this->readable( $body[ $key ] );

			if ( '' !== trim( $candidate ) ) {
				$order_number = sanitize_text_field( $candidate );
				break;
			}
		}

		if ( '' === $order_number ) {
			$paths = array(
				array( 'data', 'order', 'id' ),
				array( 'data', 'orderId' ),
				array( 'data', 'order_id' ),
				array( 'data', 'id' ),
			);

			foreach ( $paths as $path ) {
				$value = $body;

				foreach ( $path as $step ) {
					if ( ! is_array( $value ) || ! isset( $value[ $step ] ) ) {
						$value = null;
						break;
					}

					$value = $value[ $step ];
				}

				$candidate = null === $value ? '' : $this->readable( $value );

				if ( '' !== trim( $candidate ) ) {
					$order_number = sanitize_text_field( $candidate );
					break;
				}
			}
		}

		/*
		 * Salla, Zid, Ecwid and ExpandCart all put the customer inside the order,
		 * so a single top-level key produced an empty greeting, an empty total and
		 * an empty number - and an empty number is why a webhook that carried the
		 * customer's phone still went to the default recipients. Each placeholder
		 * therefore walks the shapes the platforms actually send, top-level names
		 * last.
		 */
		/*
		 * Salla sends the customer as first_name and last_name with no full
		 * name anywhere, so a name read only from the single-value paths came
		 * out empty on a real Salla webhook. The two halves are joined when no
		 * path already holds a whole name.
		 */
		$customer_name = $this->pick(
			$body,
			array(
				array( 'data', 'order', 'customer', 'full_name' ),
				array( 'data', 'order', 'customer', 'name' ),
				array( 'data', 'order', 'customer_name' ),
				array( 'data', 'customer', 'full_name' ),
				array( 'data', 'customer', 'name' ),
				array( 'data', 'customer_name' ),
				array( 'customer', 'full_name' ),
				array( 'customer', 'name' ),
				array( 'billing', 'name' ),
				array( 'customer_name' ),
			)
		);

		if ( '' === $customer_name ) {
			$name_first = $this->pick(
				$body,
				array(
					array( 'data', 'order', 'customer', 'first_name' ),
					array( 'data', 'customer', 'first_name' ),
					array( 'billing', 'first_name' ),
					array( 'first_name' ),
				)
			);
			$name_last  = $this->pick(
				$body,
				array(
					array( 'data', 'order', 'customer', 'last_name' ),
					array( 'data', 'customer', 'last_name' ),
					array( 'billing', 'last_name' ),
					array( 'last_name' ),
				)
			);
			$customer_name = trim( $name_first . ' ' . $name_last );
		}

		$data = array(
			'{customer_name}'  => $customer_name,
			'{order_number}'   => $order_number,
			'{order_total}'    => $this->total_with_currency(
				$body,
				array(
					/*
					 * Salla sends the total as an object with no order level, at
					 * data.amounts.total, and its own documentation shows
					 * data.amounts.total.amount beside data.currency. Both shapes
					 * are read, the order one first because it costs nothing to
					 * try it, so a payload either way fills the placeholder.
					 */
					array( 'data', 'amounts', 'total', 'amount' ),
					array( 'data', 'amounts', 'total', 'value' ),
					array( 'data', 'order', 'amounts', 'total', 'amount' ),
					array( 'data', 'order', 'amounts', 'total', 'value' ),
					array( 'data', 'order', 'amounts', 'total' ),
					array( 'data', 'order', 'total' ),
					array( 'data', 'order', 'total_amount' ),
					array( 'data', 'order', 'total_price' ),
					array( 'data', 'order', 'amount' ),
					array( 'data', 'total' ),
					array( 'data', 'order_total' ),
					array( 'data', 'totals', 'total' ),
					array( 'order_total' ),
					array( 'total_amount' ),
					array( 'total' ),
				)
			),
			'{order_status}'   => $this->pick(
				$body,
				array(
					/*
					 * Salla sends the status as an object with a slug and a name,
					 * at data.status, the same shape pick_status() already reads
					 * for the event name. The slug at that level is read here too.
					 */
					array( 'data', 'status', 'slug' ),
					array( 'data', 'order', 'status', 'slug' ),
					array( 'data', 'order', 'status', 'name' ),
					array( 'data', 'order', 'status' ),
					array( 'status', 'slug' ),
					array( 'status', 'name' ),
					array( 'status' ),
				)
			),
			'{tracking_link}'  => esc_url_raw(
				$this->pick(
					$body,
					array(
						array( 'data', 'order', 'tracking_url' ),
						array( 'tracking_url' ),
						array( 'tracking_link' ),
					)
				)
			),
			'{customer_phone}' => $this->pick(
				$body,
				array(
					array( 'data', 'order', 'customer', 'phone' ),
					array( 'data', 'order', 'customer', 'mobile' ),
					array( 'data', 'order', 'customer', 'phone_number' ),
					array( 'data', 'order', 'customer_phone' ),
					array( 'data', 'order', 'phone' ),
					array( 'data', 'customer', 'phone' ),
					array( 'data', 'customer', 'mobile' ),
					array( 'data', 'customer', 'phone_number' ),
					array( 'data', 'customer_phone' ),
					array( 'customer', 'phone' ),
					array( 'customer', 'mobile' ),
					array( 'customer_phone' ),
					array( 'phone' ),
					array( 'mobile' ),
				)
			),
		);

		$country = $this->pick(
			$body,
			array(
				array( 'data', 'order', 'customer', 'country' ),
				array( 'data', 'customer', 'country' ),
				array( 'data', 'order', 'country' ),
				array( 'customer_country' ),
				array( 'country' ),
				array( 'shipping_country' ),
			)
		);

		W360N_Events::dispatch( $platform, $canonical, $data, '', $country );

		/*
		 * The answer says what actually happened, not what was attempted.
		 *
		 * A message handed to Action Scheduler has been accepted, not sent: the
		 * send happens later, in its own request, and its real result is the row
		 * in the Log. So a queued message reports queued, and only a send that
		 * came back from the service reports sent. A message the service refused
		 * reports failed. When none of the three happened the answer says the
		 * message was skipped and carries the reason code the Log explains in words.
		 */
		$result   = W360N_Events::last_result();
		$response = array(
			'ok'     => true,
			'event'  => $canonical,
			'sent'   => (int) $result['sent'],
			'queued' => (int) $result['queued'],
			'failed' => (int) $result['failed'],
		);

		if ( 0 === $response['sent'] && 0 === $response['queued'] && 0 === $response['failed'] ) {
			$response['skipped'] = true;
			$response['reason']  = '' !== (string) $result['skipped'] ? (string) $result['skipped'] : 'not_sent';
		}

		return new WP_REST_Response( $response, 200 );
	}

	/**
	 * How many webhook calls one address may make in a minute.
	 */
	const WEBHOOK_RATE_LIMIT = 600;

	/**
	 * Whether this store is still under the per-minute webhook limit.
	 *
	 * The counter belongs to the store, not to the address the request came from:
	 * a request without the correct key is rejected with 401 by the permission
	 * callback before this runs, so every request counted here is an
	 * authenticated one, and a CDN or proxy putting many stores behind one address
	 * must not put them all in one bucket. The key carries the minute, so there is
	 * nothing to clean up and no race between two requests.
	 *
	 * @return bool
	 */
	private function webhook_rate_ok() {
		$key  = 'w360n_wh_rate_' . md5( home_url( '/' ) . '|' . gmdate( 'YmdHi' ) );
		$hits = (int) get_transient( $key );

		if ( $hits >= self::WEBHOOK_RATE_LIMIT ) {
			return false;
		}

		set_transient( $key, $hits + 1, 2 * MINUTE_IN_SECONDS );

		return true;
	}

	/**
	 * Whether this exact webhook was already handled a moment ago.
	 *
	 * A captured webhook address can be replayed as often as the sender likes,
	 * and every replay would message the shop again. Only a body that names an
	 * order is remembered, so two different orders with the same text are both
	 * sent.
	 *
	 * @param string $platform salla, zid or ecwid.
	 * @param string $raw      Raw request body.
	 * @return bool True when the same body already arrived in the last ten minutes.
	 */
	private function webhook_is_replay( $platform, $raw ) {
		if ( '' === $raw ) {
			return false;
		}

		$body = json_decode( $raw, true );

		if ( ! is_array( $body ) ) {
			return false;
		}

		$source = $body;

		if ( isset( $body['data'] ) && is_array( $body['data'] ) ) {
			$source = $body['data'];
		}

		$order = '';

		foreach ( array( 'order_number', 'order_id', 'id' ) as $field ) {
			if ( isset( $source[ $field ] ) && is_scalar( $source[ $field ] ) && '' !== trim( (string) $source[ $field ] ) ) {
				$order = trim( (string) $source[ $field ] );
				break;
			}
		}

		/*
		 * A body with no order number still has to be caught when the provider
		 * repeats it, so the key is built from the whole body as well and the
		 * check is never skipped.
		 */
		$key = 'w360n_wh_seen_' . md5( $platform . '|' . $order . '|' . $raw );

		if ( false !== get_transient( $key ) ) {
			return true;
		}

		set_transient( $key, 1, 10 * MINUTE_IN_SECONDS );

		return false;
	}
}
