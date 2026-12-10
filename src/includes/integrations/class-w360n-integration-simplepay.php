<?php
/**
 * WP Simple Pay integration.
 *
 * @package Notivane_Order_Alerts
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sends messages for WP Simple Pay payments.
 */
class W360N_Integration_SimplePay extends W360N_Integration_Base {

	/**
	 * Integration id.
	 *
	 * @var string
	 */
	protected $id = 'simple_pay';

	/**
	 * Human label.
	 *
	 * @var string
	 */
	protected $label = 'WP Simple Pay';

	/**
	 * Plugin basenames.
	 *
	 * @var array
	 */
	protected $plugin_files = array( 'wp-simple-pay/wp-simple-pay.php', 'wp-simple-pay-lite/wp-simple-pay.php', 'stripe/wp-simple-pay.php' );

	/**
	 * Extra detection callbacks.
	 *
	 * @var array
	 */
	protected $detect_callbacks = array( 'W360N_Integration_SimplePay::detect' );

	/**
	 * Detection helper.
	 *
	 * @return bool
	 */
	public static function detect() {
		return defined( 'SIMPLE_PAY_VERSION' ) || function_exists( 'simpay_get_plugin_url' );
	}

	/**
	 * These hooks come from the plugin's documentation and were not checked
	 * against a running copy, so the tab says so.
	 *
	 * @return bool
	 */
	public function is_verified() {
		return false;
	}

	/**
	 * Events this integration sends.
	 *
	 * @return array
	 */
	public function events() {
		return array(
			'order_placed' => __( 'Payment completed', 'notivane-order-alerts' ),
			'order_failed' => __( 'Payment failed', 'notivane-order-alerts' ),
		);
	}

	/**
	 * Hook WP Simple Pay.
	 *
	 * @return void
	 */
	public function register() {
		/*
		 * These two actions come from WP Simple Pay's own documentation and have
		 * not been checked against a running copy, which is what is_verified()
		 * reports and what the tab says. They pass the Stripe event first and the
		 * Stripe object second, which is what the handlers below read.
		 */
		add_action( 'simpay_webhook_payment_intent_succeeded', array( $this, 'on_paid' ), 10, 2 );
		add_action( 'simpay_webhook_charge_failed', array( $this, 'on_failed' ), 10, 2 );
	}

	/**
	 * Payment complete.
	 *
	 * @param mixed $stripe_event Stripe event.
	 * @param mixed $payment      Stripe object.
	 * @return void
	 */
	public function on_paid( $stripe_event, $payment = null ) {
		$this->fire( 'order_placed', null === $payment ? $stripe_event : $payment );
	}

	/**
	 * Payment failed.
	 *
	 * @param mixed $payment Payment data.
	 * @return void
	 */
	public function on_failed( $stripe_event, $payment = null ) {
		$this->fire( 'order_failed', null === $payment ? $stripe_event : $payment );
	}

	/**
	 * Send one event for one payment.
	 *
	 * @param string $event   Event key.
	 * @param mixed  $payment Payment data.
	 * @return void
	 */
	private function fire( $event, $payment ) {
		$customer = $this->attr( $payment, array( 'customer', 'customer_details' ) );

		$name = $this->attr( $customer, array( 'name' ) );
		if ( '' === $name ) {
			$name = trim( $this->attr( $customer, array( 'first_name' ) ) . ' ' . $this->attr( $customer, array( 'last_name' ) ) );
		}

		// A Stripe charge names the payer under billing_details.
		if ( '' === $name ) {
			$name = (string) $this->attr( $this->attr( $payment, array( 'billing_details' ) ), array( 'name' ) );
		}

		// Stripe amounts are in the smallest currency unit, so 1250 USD is 12.50.
		$amount   = $this->attr( $payment, array( 'amount', 'total' ) );
		$currency = strtoupper( (string) $this->attr( $payment, array( 'currency' ) ) );

		if ( is_numeric( $amount ) ) {
			/*
			 * The same currency table the message is written with decides the unit.
			 * A charge with no currency still goes through the formatter: it is
			 * written as it came, with a line in the Log naming the missing code,
			 * instead of a bare number in the smallest unit that no one can read.
			 */
			$amount = W360N_Templates::money( $amount, $currency, 'minor' );
		}

		$this->send(
			$event,
			array(
				'{customer_name}'  => $this->text( $name ),
				// A Stripe id (pi_..., ch_...) is not an order number and is never shown to a customer.
				'{order_number}'   => '',
				'{order_total}'    => $this->text( $amount ),
				'{order_status}'   => $this->text( $this->attr( $payment, array( 'status' ) ) ),
				'{tracking_link}'  => '',
				'{customer_phone}' => $this->text( $this->attr( $customer, array( 'phone' ) ) ),
			),
			'',
			(string) $this->attr( $payment, array( 'id' ) )
		);
	}
}
