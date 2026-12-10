<?php
/**
 * FluentCart integration.
 *
 * @package Notivane_Order_Alerts
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sends messages for FluentCart orders.
 */
class W360N_Integration_FluentCart extends W360N_Integration_Base {

	/**
	 * Integration id.
	 *
	 * @var string
	 */
	protected $id = 'fluentcart';

	/**
	 * Human label.
	 *
	 * @var string
	 */
	protected $label = 'FluentCart';

	/**
	 * Plugin basenames.
	 *
	 * @var array
	 */
	protected $plugin_files = array( 'fluent-cart/fluent-cart.php' );

	/**
	 * Extra detection callbacks.
	 *
	 * @var array
	 */
	protected $detect_callbacks = array( 'W360N_Integration_FluentCart::detect' );

	/**
	 * Detection helper.
	 *
	 * @return bool
	 */
	public static function detect() {
		return defined( 'FLUENTCART_PLUGIN_PATH' ) || class_exists( 'FluentCart\App\App' );
	}

	/**
	 * Events this integration sends.
	 *
	 * @return array
	 */
	public function events() {
		return array(
			'order_placed'     => __( 'Order paid', 'notivane-order-alerts' ),
			'order_processing' => __( 'Order placed offline', 'notivane-order-alerts' ),
			'order_shipped'    => __( 'Order shipped', 'notivane-order-alerts' ),
			'order_cancelled'  => __( 'Order cancelled', 'notivane-order-alerts' ),
			'order_refunded'   => __( 'Order refunded', 'notivane-order-alerts' ),
		);
	}

	/**
	 * Hook FluentCart.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'fluent_cart/order_paid_done', array( $this, 'on_paid' ), 10, 1 );
		add_action( 'fluent_cart/order_placed_offline', array( $this, 'on_offline' ), 10, 1 );
		/*
		 * fluent_cart/order_shipment_created is not a FluentCart hook. Their
		 * documented shipping hooks are fluent_cart/shipping_status_changed and
		 * the dynamic fluent_cart/shipping_status_changed_to_{status}, so the
		 * shipped event hangs on the documented one.
		 */
		add_action( 'fluent_cart/shipping_status_changed_to_shipped', array( $this, 'on_shipped' ), 10, 1 );
		add_action( 'fluent_cart/order_canceled', array( $this, 'on_cancelled' ), 10, 1 );
		add_action( 'fluent_cart/order_refunded', array( $this, 'on_refunded' ), 10, 1 );
	}

	/**
	 * Order paid.
	 *
	 * @param mixed $data Event data.
	 * @return void
	 */
	public function on_paid( $data ) {
		$this->fire( 'order_placed', $data );
	}

	/**
	 * Order placed offline.
	 *
	 * @param mixed $data Event data.
	 * @return void
	 */
	public function on_offline( $data ) {
		$this->fire( 'order_processing', $data );
	}

	/**
	 * Shipping status changed to shipped.
	 *
	 * @param mixed $data Event data.
	 * @return void
	 */
	public function on_shipped( $data ) {
		$this->fire( 'order_shipped', $data );
	}

	/**
	 * Order cancelled.
	 *
	 * @param mixed $data Event data.
	 * @return void
	 */
	public function on_cancelled( $data ) {
		$this->fire( 'order_cancelled', $data );
	}

	/**
	 * Order refunded.
	 *
	 * @param mixed $data Event data.
	 * @return void
	 */
	public function on_refunded( $data ) {
		$this->fire( 'order_refunded', $data );
	}

	/**
	 * Send one event for one order.
	 *
	 * @param string $event Event key.
	 * @param mixed  $data  Event data with an order key.
	 * @return void
	 */
	private function fire( $event, $data ) {
		$order = $this->attr( $data, array( 'order' ) );
		if ( empty( $order ) ) {
			return;
		}

		$customer = $this->attr( $order, array( 'customer' ) );

		$name = $this->attr( $customer, array( 'full_name', 'name' ) );
		if ( '' === $name ) {
			$name = trim( $this->attr( $customer, array( 'first_name' ) ) . ' ' . $this->attr( $customer, array( 'last_name' ) ) );
		}

		$country = (string) $this->attr( $order, array( 'billing_country', 'country' ) );

		$raw_total = $this->attr( $order, array( 'total_amount', 'total' ) );
		$currency  = strtoupper( (string) $this->attr( $order, array( 'currency' ) ) );
		$total     = '';

		/*
		 * The unit is read from the value itself by the formatter, which is the
		 * one place that rule lives: an integer is the smallest unit and is
		 * divided, a separator with the currency's digit count is major units
		 * and is not divided, and a group of three is a thousands separator.
		 * What the formatter cannot read comes back in three shapes, not one:
		 * text that is not a number at all is written as it came, with no code
		 * beside it and no Log line; a number whose separators cannot be read is
		 * written as it came with the code beside it and one Log line; a missing
		 * or non-ISO currency is written as it came with the code the store sent
		 * beside it and one Log line.
		 */
		if ( is_scalar( $raw_total ) ) {
			$total = W360N_Templates::money_from_value( $raw_total, $currency );
		}

		$this->send(
			$event,
			array(
				'{customer_name}'  => $this->text( $name ),
				'{order_number}'   => $this->text( $this->attr( $order, array( 'invoice_no', 'id' ) ) ),
				'{order_total}'    => $this->text( $total ),
				'{order_status}'   => $this->text( $this->attr( $order, array( 'status' ) ) ),
				'{tracking_link}'  => '',
				'{customer_phone}' => $this->text( $this->attr( $customer, array( 'phone' ) ) ),
			),
			$country
		);
	}
}
