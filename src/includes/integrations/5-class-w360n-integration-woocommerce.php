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
		add_action( 'woocommerce_checkout_order_processed', array( $this, 'on_placed' ), 10, 1 );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( $this, 'on_placed' ), 10, 1 );
		add_action( 'woocommerce_order_status_processing', array( $this, 'on_processing' ), 10, 1 );
		$shipped = self::shipped_status();

		if ( '' !== $shipped && 'shipped' !== $shipped ) {
			add_action( 'woocommerce_order_status_' . $shipped, array( $this, 'on_shipped' ), 10, 1 );
		}

		add_action( 'woocommerce_order_status_shipped', array( $this, 'on_shipped' ), 10, 1 );
		add_action( 'woocommerce_order_status_completed', array( $this, 'on_delivered' ), 10, 1 );
		add_action( 'woocommerce_order_status_cancelled', array( $this, 'on_cancelled' ), 10, 1 );
		add_action( 'woocommerce_order_status_refunded', array( $this, 'on_refunded' ), 10, 1 );
		add_action( 'woocommerce_order_status_failed', array( $this, 'on_failed' ), 10, 1 );
	}

	/**
	 * Order placed.
	 *
	 * @param int $order_id Order id.
	 * @return void
	 */
	public function on_placed( $order_id ) {
		$this->fire( 'order_placed', $order_id );
	}

	/**
	 * Order processing.
	 *
	 * @param int $order_id Order id.
	 * @return void
	 */
	public function on_processing( $order_id ) {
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
	 * @param string $event    Event key.
	 * @param int    $order_id Order id.
	 * @return void
	 */
	private function fire( $event, $order_id ) {
		if ( ! function_exists( 'wc_get_order' ) ) {
			return;
		}

		$order = wc_get_order( $order_id );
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
				'{order_total}'    => $this->text( html_entity_decode( wp_strip_all_tags( $order->get_formatted_order_total() ), ENT_QUOTES, 'UTF-8' ) ),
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
