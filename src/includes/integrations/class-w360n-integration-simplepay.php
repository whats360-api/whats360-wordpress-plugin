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
		add_action( 'simpay_webhook_payment_complete', array( $this, 'on_paid' ), 10, 1 );
		add_action( 'simpay_webhook_payment_failed', array( $this, 'on_failed' ), 10, 1 );
	}

	/**
	 * Payment complete.
	 *
	 * @param mixed $payment Payment data.
	 * @return void
	 */
	public function on_paid( $payment ) {
		$this->fire( 'order_placed', $payment );
	}

	/**
	 * Payment failed.
	 *
	 * @param mixed $payment Payment data.
	 * @return void
	 */
	public function on_failed( $payment ) {
		$this->fire( 'order_failed', $payment );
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

		$this->send(
			$event,
			array(
				'{customer_name}'  => $this->text( $name ),
				'{order_number}'   => $this->text( $this->attr( $payment, array( 'id', 'number' ) ) ),
				'{order_total}'    => $this->text( $this->attr( $payment, array( 'amount', 'total' ) ) ),
				'{order_status}'   => $this->text( $this->attr( $payment, array( 'status' ) ) ),
				'{tracking_link}'  => '',
				'{customer_phone}' => $this->text( $this->attr( $customer, array( 'phone' ) ) ),
			)
		);
	}
}
