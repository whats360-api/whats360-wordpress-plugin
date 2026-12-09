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
			if ( isset( $body[ $key ] ) && '' !== trim( (string) $body[ $key ] ) ) {
				$raw_event = (string) $body[ $key ];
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
			$status_text = strtolower(
				$this->pick(
					$body,
					array(
						array( 'data', 'order', 'status' ),
						array( 'data', 'status' ),
						array( 'data', 'order', 'payment_status' ),
						array( 'data', 'payment_status' ),
						array( 'status' ),
					)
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
			if ( isset( $body[ $key ] ) && '' !== trim( (string) $body[ $key ] ) ) {
				$order_number = sanitize_text_field( (string) $body[ $key ] );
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

				if ( null !== $value && '' !== trim( (string) $value ) ) {
					$order_number = sanitize_text_field( (string) $value );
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
		$data = array(
			'{customer_name}'  => $this->pick(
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
			),
			'{order_number}'   => $order_number,
			'{order_total}'    => $this->pick(
				$body,
				array(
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
			'{order_status}'   => $this->pick( $body, array( array( 'data', 'order', 'status' ), array( 'status' ) ) ),
			'{tracking_link}'  => esc_url_raw( $this->pick( $body, array( array( 'data', 'order', 'tracking_url' ), array( 'tracking_url' ), array( 'tracking_link' ) ) ) ),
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

		if ( '' === $order ) {
			return false;
		}

		$key = 'w360n_wh_seen_' . md5( $platform . '|' . $order . '|' . $raw );

		if ( false !== get_transient( $key ) ) {
			return true;
		}

		set_transient( $key, 1, 10 * MINUTE_IN_SECONDS );

		return false;
	}
}
