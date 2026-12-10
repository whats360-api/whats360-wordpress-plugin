<?php
/**
 * WooCommerce integration.
 *
 * @package Notivane_Order_Alerts
 */

defined( 'ABSPATH' ) || exit;

// Tell WooCommerce the integration is safe with High-Performance Order Storage.
add_action(
	'before_woocommerce_init',
	function () {
		if ( ! class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			return;
		}

		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', 'notivane-order-alerts/notivane-order-alerts.php', true );
	}
);

/**
 * Sends messages for WooCommerce orders.
 */
class W360N_Integration_WooCommerce extends W360N_Integration_Base {

	/**
	 * Integration id.
	 *
	 * @var string
	 */
	protected $id = 'woocommerce';

	/**
	 * Human label.
	 *
	 * @var string
	 */
	protected $label = 'WooCommerce';

	/**
	 * Plugin basenames.
	 *
	 * @var array
	 */
	protected $plugin_files = array( 'woocommerce/woocommerce.php' );

	/**
	 * Extra detection callbacks.
	 *
	 * @var array
	 */
	protected $detect_callbacks = array( 'W360N_Integration_WooCommerce::detect' );

	/**
	 * Orders this request already announced as placed, keyed by order id.
	 *
	 * An order typed into the admin is usually created and given its status in
	 * the same request, so Order placed and Order processing would both go out,
	 * back to back, for one order. The status event is skipped for an order this
	 * request has just announced. A checkout order is not affected: it keeps the
	 * two separate moments it always had.
	 *
	 * @var array
	 */
	private static $announced = array();

	/**
	 * Detection helper.
	 *
	 * @return bool
	 */
	public static function detect() {
		return class_exists( 'WooCommerce' );
	}

	/**
	 * Events this integration sends.
	 *
	 * @return array
	 */
	public function events() {
		return array(
			'order_placed'     => __( 'Order placed', 'notivane-order-alerts' ),
			'order_processing' => __( 'Order processing', 'notivane-order-alerts' ),
			'order_shipped'    => __( 'Order shipped (shipped status)', 'notivane-order-alerts' ),
			'order_delivered'  => __( 'Order completed', 'notivane-order-alerts' ),
			'order_cancelled'  => __( 'Order cancelled', 'notivane-order-alerts' ),
			'order_refunded'   => __( 'Order refunded', 'notivane-order-alerts' ),
			'order_failed'     => __( 'Payment failed', 'notivane-order-alerts' ),
		);
	}

	/**
	 * Hook WooCommerce.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'woocommerce_new_order', array( $this, 'on_new_order' ), 10, 2 );
		add_action( 'woocommerce_checkout_order_processed', array( $this, 'on_placed' ), 10, 1 );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( $this, 'on_placed' ), 10, 1 );
		add_action( 'woocommerce_order_status_processing', array( $this, 'on_processing' ), 10, 1 );

		/*
		 * The shipped status is read on init, not here. register() runs on
		 * plugins_loaded, and reading the settings builds the default templates,
		 * which are translated, while the suggested status asks WooCommerce for
		 * its status list, which translates WooCommerce's own strings. A
		 * translation call before init makes WordPress report "Translation
		 * loading for the ... domain was triggered too early" for both domains.
		 */
		add_action( 'init', array( $this, 'register_shipped_status' ) );

		add_action( 'woocommerce_order_status_shipped', array( $this, 'on_shipped' ), 10, 1 );
		add_action( 'woocommerce_order_status_completed', array( $this, 'on_delivered' ), 10, 1 );
		add_action( 'woocommerce_order_status_cancelled', array( $this, 'on_cancelled' ), 10, 1 );
		add_action( 'woocommerce_order_status_refunded', array( $this, 'on_refunded' ), 10, 1 );
		add_action( 'woocommerce_order_status_failed', array( $this, 'on_failed' ), 10, 1 );
	}

	/**
	 * Hook the status the shop chose as its shipped status.
	 *
	 * Registered on init so the settings and the WooCommerce status list are read
	 * after translations are loaded.
	 *
	 * @return void
	 */
	public function register_shipped_status() {
		$shipped = self::shipped_status();

		if ( '' !== $shipped && 'shipped' !== $shipped ) {
			add_action( 'woocommerce_order_status_' . $shipped, array( $this, 'on_shipped' ), 10, 1 );
		}
	}

	/**
	 * Order created somewhere other than a checkout.
	 *
	 * A shop that takes orders on the phone or on WhatsApp records them in the
	 * admin, and an import creates them through the REST API. Neither goes
	 * through the checkout, so neither raised the hook Order placed hung on and
	 * the customer never got the confirmation. This closes that gap.
	 *
	 * A checkout order is skipped here on purpose: the classic checkout and the
	 * block checkout each already fire their own hook for Order placed, and one
	 * order must not be announced twice.
	 *
	 * @param int           $order_id Order id.
	 * @param WC_Order|null $order    Order WooCommerce passed with the hook.
	 * @return void
	 */
	public function on_new_order( $order_id, $order = null ) {
		if ( ! $order instanceof WC_Order ) {
			if ( ! function_exists( 'wc_get_order' ) ) {
				return;
			}

			$order = wc_get_order( $order_id );
		}

		if ( ! $order instanceof WC_Order ) {
			return;
		}

		if ( ! self::created_outside_checkout( $order ) ) {
			return;
		}

		// An order created in the admin or by an import is still empty when this hook runs: no items, no total, no name. A confirmation with a zero total is worse than none, so it is skipped, and the status event that follows is sent as usual.
		if ( 0 === count( $order->get_items() ) && 0 === count( $order->get_items( 'fee' ) ) && (float) $order->get_total() <= 0 ) {
			return;
		}

		$this->fire( 'order_placed', $order_id, $order );

		/*
		 * Only an order that was actually announced is remembered. When Order
		 * placed is switched off, or nothing could be sent, the status event that
		 * follows must still go out on its own.
		 */
		$result = W360N_Events::last_result();

		if ( (int) $result['queued'] > 0 || (int) $result['sent'] > 0 ) {
			self::$announced[ (int) $order_id ] = true;
		}
	}

	/**
	 * Whether an order was created somewhere other than a checkout.
	 *
	 * WooCommerce records how each order was created: `checkout` for the classic
	 * checkout, `store-api` for the block checkout and `rest-api` for the REST
	 * API. An order typed into the admin carries nothing. Only the first two are
	 * already announced by the checkout hooks.
	 *
	 * @param WC_Order $order Order.
	 * @return bool
	 */
	public static function created_outside_checkout( $order ) {
		if ( ! is_object( $order ) || ! method_exists( $order, 'get_created_via' ) ) {
			return false;
		}

		return ! in_array( (string) $order->get_created_via(), array( 'checkout', 'store-api' ), true );
	}

	/**
	 * Order placed.
	 *
	 * The block checkout hook passes the order itself, the classic checkout hook
	 * passes its id. Both are accepted here: an id is not the only shape this
	 * hook arrives in, and reading an order object as an id used to load the
	 * wrong order.
	 *
	 * @param int|WC_Order $order_id Order id, or the order.
	 * @return void
	 */
	public function on_placed( $order_id ) {
		if ( $order_id instanceof WC_Order ) {
			$this->fire( 'order_placed', (int) $order_id->get_id(), $order_id );

			return;
		}

		$this->fire( 'order_placed', $order_id );
	}

	/**
	 * Order processing.
	 *
	 * @param int $order_id Order id.
	 * @return void
	 */
	public function on_processing( $order_id ) {
		/*
		 * The order was created in this same request and Order placed has just
		 * gone out for it: a second message about the same order, a moment later,
		 * is noise, not news. Only an order the creation hook announced is in the
		 * list, so a checkout order and a later status change are untouched.
		 */
		if ( isset( self::$announced[ (int) $order_id ] ) ) {
			unset( self::$announced[ (int) $order_id ] );

			return;
		}

		$this->fire( 'order_processing', $order_id );
	}

	/**
	 * Order shipped.
	 *
	 * @param int $order_id Order id.
	 * @return void
	 */
	public function on_shipped( $order_id ) {
		$status = self::shipped_status();

		/*
		 * No shipped status on this store, so there is nothing to fire on. The
		 * hook is still registered for the literal "shipped" slug, and without
		 * this guard an order reaching it would send a message the shop never
		 * asked for.
		 */
		if ( '' === $status ) {
			return;
		}

		if ( function_exists( 'wc_get_order' ) ) {
			$order = wc_get_order( $order_id );

			// The status is stored as its slug, never as a translated label.
			if ( $order && $order->get_status() !== $status ) {
				return;
			}
		}

		$this->fire( 'order_shipped', $order_id );
	}

	/**
	 * The status that means shipped on this store, as a slug.
	 *
	 * @return string Empty when the store has no such status.
	 */
	public static function shipped_status() {
		$settings = W360N_Settings::get();
		$stored   = isset( $settings['integrations']['woocommerce'] ) ? $settings['integrations']['woocommerce'] : array();

		if ( array_key_exists( 'shipped_status', $stored ) ) {
			return (string) $stored['shipped_status'];
		}

		return self::suggested_shipped_status();
	}

	/**
	 * The status to suggest: the first one whose slug mentions shipping.
	 *
	 * @return string Empty when WooCommerce cannot list its statuses or none matches.
	 */
	public static function suggested_shipped_status() {
		if ( ! function_exists( 'wc_get_order_statuses' ) ) {
			return '';
		}

		foreach ( array_keys( wc_get_order_statuses() ) as $slug ) {
			$slug = (string) preg_replace( '/^wc-/', '', (string) $slug );

			if ( false !== strpos( $slug, 'ship' ) ) {
				return $slug;
			}
		}

		return '';
	}

	/**
	 * Order completed.
	 *
	 * @param int $order_id Order id.
	 * @return void
	 */
	public function on_delivered( $order_id ) {
		$this->fire( 'order_delivered', $order_id );
	}

	/**
	 * Order cancelled.
	 *
	 * @param int $order_id Order id.
	 * @return void
	 */
	public function on_cancelled( $order_id ) {
		$this->fire( 'order_cancelled', $order_id );
	}

	/**
	 * Order refunded.
	 *
	 * @param int $order_id Order id.
	 * @return void
	 */
	public function on_refunded( $order_id ) {
		$this->fire( 'order_refunded', $order_id );
	}

	/**
	 * Payment failed.
	 *
	 * @param int $order_id Order id.
	 * @return void
	 */
	public function on_failed( $order_id ) {
		$this->fire( 'order_failed', $order_id );
	}

	/**
	 * Send one event for one order.
	 *
	 * @param string        $event    Event key.
	 * @param int           $order_id Order id.
	 * @param WC_Order|null $order    Order already read by the caller, when it has
	 *                                one. An order that was just created is read
	 *                                from the object it was created as, because a
	 *                                second read can come back before the order is
	 *                                fully written.
	 * @return void
	 */
	private function fire( $event, $order_id, $order = null ) {
		if ( ! $order instanceof WC_Order ) {
			if ( ! function_exists( 'wc_get_order' ) ) {
				return;
			}

			$order = wc_get_order( $order_id );
		}

		if ( ! $order ) {
			return;
		}

		/*
		 * No duplicate check here on purpose. The one dedupe layer is
		 * W360N_Guard inside W360N_Events::dispatch(), which keys on the order,
		 * the event, the new status and the recipient. A second, stricter check
		 * in this adapter (it used to key on the event name alone, in the
		 * _w360n_sent_events order meta) would win before the guard was consulted
		 * and would suppress a legitimate second event for the same order.
		 */
		$name = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );

		$this->send(
			$event,
			array(
				'{customer_name}'  => $this->text( $name ),
				'{order_number}'   => $this->text( $order->get_order_number() ),
				'{order_total}'    => W360N_Templates::money( $order->get_total(), $order->get_currency(), 'major' ),
				'{order_status}'   => $this->text( $order->get_status() ),
				'{tracking_link}'  => $this->tracking_link( $order ),
				'{customer_phone}' => $this->text( $order->get_billing_phone() ),
			),
			(string) $order->get_billing_country()
		);

		// Nothing is written to the order: the guard has already recorded what was
		// delivered, so the order meta is no longer part of deduplication.
	}

	/**
	 * Read a tracking link from the order meta when the site stores one.
	 *
	 * Only a link the store itself stored is used. The plugin never builds a
	 * link to another service.
	 *
	 * @param WC_Order $order Order.
	 * @return string
	 */
	private function tracking_link( $order ) {
		$candidates = array();

		foreach ( array( '_tracking_link', '_tracking_url' ) as $key ) {
			$value = $order->get_meta( $key );

			if ( is_string( $value ) && '' !== trim( $value ) ) {
				$candidates[] = trim( $value );
			}
		}

		// Shipment tracking plugins keep a list of shipments, each with its own link.
		$items = $order->get_meta( '_wc_shipment_tracking_items' );

		if ( is_array( $items ) ) {
			foreach ( $items as $item ) {
				$link = '';

				if ( is_array( $item ) && isset( $item['tracking_link'] ) ) {
					$link = (string) $item['tracking_link'];
				} elseif ( is_object( $item ) && isset( $item->tracking_link ) ) {
					$link = (string) $item->tracking_link;
				}

				if ( '' !== trim( $link ) ) {
					$candidates[] = trim( $link );
				}
			}
		}

		foreach ( $candidates as $candidate ) {
			$url = esc_url_raw( $candidate );

			if ( '' !== $url ) {
				return $url;
			}
		}

		return '';
	}
}
