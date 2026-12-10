<?php
/**
 * SureCart integration.
 *
 * @package Notivane_Order_Alerts
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sends messages for SureCart purchases.
 */
class W360N_Integration_SureCart extends W360N_Integration_Base {

	/**
	 * Integration id.
	 *
	 * @var string
	 */
	protected $id = 'surecart';

	/**
	 * Human label.
	 *
	 * @var string
	 */
	protected $label = 'SureCart';

	/**
	 * Plugin basenames.
	 *
	 * @var array
	 */
	protected $plugin_files = array( 'surecart/surecart.php' );

	/**
	 * Extra detection callbacks.
	 *
	 * @var array
	 */
	protected $detect_callbacks = array( 'W360N_Integration_SureCart::detect' );

	/**
	 * Detection helper.
	 *
	 * @return bool
	 */
	public static function detect() {
		return defined( 'SURECART_PLUGIN_FILE' ) || class_exists( 'SureCart' );
	}

	/**
	 * Events this integration sends.
	 *
	 * @return array
	 */
	public function events() {
		return array(
			'order_placed'    => __( 'Purchase created', 'notivane-order-alerts' ),
			'order_delivered' => __( 'Order paid', 'notivane-order-alerts' ),
			'order_cancelled' => __( 'Purchase revoked', 'notivane-order-alerts' ),
		);
	}

	/**
	 * Hook SureCart.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'surecart/purchase_created', array( $this, 'on_created' ), 10, 1 );
		add_action( 'surecart/purchase_revoked', array( $this, 'on_revoked' ), 10, 1 );
		/*
		 * The paid event comes from the confirmed checkout (the order), not from
		 * purchase_invoked. There is no order_updated action in SureCart, so the
		 * checkout_confirmed action is the one that fires. SureCart
		 * fires purchase_invoked when access is granted - a subscription being
		 * restored or access granted by hand - so it does not prove a payment, and
		 * hanging a "paid" notification on it would message the shop on a
		 * restoration. Their own documentation reads the order status for this.
		 */
		add_action( 'surecart/checkout_confirmed', array( $this, 'on_order_updated' ), 10, 2 );
	}

	/**
	 * Purchase created.
	 *
	 * @param mixed $purchase Purchase model.
	 * @return void
	 */
	public function on_created( $purchase ) {
		$this->fire( 'order_placed', $purchase );
	}

	/**
	 * Order updated: fire the paid event only when the order is actually paid.
	 *
	 * @param mixed $order Order model.
	 * @param mixed $data  Event data.
	 * @return void
	 */
	public function on_order_updated( $order, $data = null ) {
		$status = (string) $this->attr( $order, array( 'status' ) );

		if ( 'paid' !== $status ) {
			return;
		}

		// The order carries the purchase; fall back to the order itself when it
		// does not, so a missing relation still sends a message rather than a fatal.
		$purchase = $this->attr( $order, array( 'purchase' ) );

		$this->fire( 'order_delivered', $purchase ? $purchase : $order );
	}

	/**
	 * Purchase revoked.
	 *
	 * @param mixed $purchase Purchase model.
	 * @return void
	 */
	public function on_revoked( $purchase ) {
		$this->fire( 'order_cancelled', $purchase );
	}

	/**
	 * Send one event for one purchase.
	 *
	 * @param string $event    Event key.
	 * @param mixed  $purchase Purchase model.
	 * @return void
	 */
	private function fire( $event, $purchase ) {
		$customer = $this->attr( $purchase, array( 'customer' ) );

		$name = $this->attr( $customer, array( 'name' ) );
		if ( '' === $name ) {
			$name = trim( $this->attr( $customer, array( 'first_name' ) ) . ' ' . $this->attr( $customer, array( 'last_name' ) ) );
		}

		$billing = $this->attr( $customer, array( 'billing_address' ) );
		$country = (string) $this->attr( $billing, array( 'country' ) );

		$this->send(
			$event,
			array(
				'{customer_name}'  => $this->text( $name ),
				'{order_number}'   => $this->text( $this->attr( $purchase, array( 'number' ) ) ?: $this->attr( $this->attr( $purchase, array( 'initial_order', 'order' ) ), array( 'number' ) ) ),
				'{order_total}'    => $this->order_total( $purchase ),
				'{order_status}'   => $this->text( $this->attr( $purchase, array( 'status' ) ) ),
				'{tracking_link}'  => '',
				'{customer_phone}' => $this->text( $this->attr( $customer, array( 'phone' ) ) ),
			),
			$country,
			(string) $this->attr( $purchase, array( 'id' ) )
		);
	}
	/**
	 * The order total, from whichever field SureCart sent.
	 *
	 * The two kinds of field are not the same unit and must not be read the same
	 * way. amount is the smallest unit: SureCart's own documentation says "The
	 * amount in cents to be charged ... 9900 is equivalent to $99", so it goes to
	 * money() with minor units and the currency divides it. total_display_amount
	 * and display_amount are strings already written for display, such as
	 * $25.00, so they go to money_display() and are never divided.
	 *
	 * @param mixed $purchase Purchase object or array.
	 * @return string
	 */
	private function order_total( $purchase ) {
		$currency = $this->attr( $purchase, array( 'currency', 'currency_code' ) );
		$display  = $this->attr( $purchase, array( 'total_display_amount', 'display_amount' ) );

		if ( is_scalar( $display ) && '' !== trim( (string) $display ) ) {
			return W360N_Templates::money_display( $display, $currency );
		}

		return W360N_Templates::money( $this->attr( $purchase, array( 'amount' ) ), $currency, 'minor' );
	}

}
