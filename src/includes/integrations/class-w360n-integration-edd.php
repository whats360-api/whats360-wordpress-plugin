<?php
/**
 * Easy Digital Downloads integration.
 *
 * @package Notivane_Order_Alerts
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sends messages for Easy Digital Downloads orders.
 */
class W360N_Integration_EDD extends W360N_Integration_Base {

	/**
	 * Integration id.
	 *
	 * @var string
	 */
	protected $id = 'edd';

	/**
	 * Human label.
	 *
	 * @var string
	 */
	protected $label = 'Easy Digital Downloads';

	/**
	 * Plugin basenames.
	 *
	 * @var array
	 */
	protected $plugin_files = array( 'easy-digital-downloads/easy-digital-downloads.php' );

	/**
	 * Extra detection callbacks.
	 *
	 * @var array
	 */
	protected $detect_callbacks = array( 'W360N_Integration_EDD::detect' );

	/**
	 * Detection helper.
	 *
	 * @return bool
	 */
	public static function detect() {
		return function_exists( 'EDD' ) || class_exists( 'Easy_Digital_Downloads' );
	}

	/**
	 * Events this integration sends.
	 *
	 * @return array
	 */
	public function events() {
		return array(
			'order_placed'    => __( 'Order placed (purchase complete)', 'notivane-order-alerts' ),
			/*
			 * No order_delivered: EDD has no separate delivery step. A payment is
			 * created as pending and its completed state is the same moment
			 * edd_complete_purchase fires, which is order_placed here. Declaring a
			 * delivered event would either never fire or send a second message at
			 * the same instant as the first.
			 */
			'order_cancelled' => __( 'Order revoked', 'notivane-order-alerts' ),
			'order_refunded'  => __( 'Order refunded', 'notivane-order-alerts' ),
			'order_failed'    => __( 'Payment failed', 'notivane-order-alerts' ),
		);
	}

	/**
	 * Hook EDD.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'edd_complete_purchase', array( $this, 'on_placed' ), 10, 1 );
		add_action( 'edd_update_payment_status', array( $this, 'on_status' ), 10, 3 );
	}

	/**
	 * Purchase complete.
	 *
	 * @param int $payment_id Payment id.
	 * @return void
	 */
	public function on_placed( $payment_id ) {
		$this->fire( 'order_placed', $payment_id );
	}

	/**
	 * Status changed.
	 *
	 * @param int    $payment_id Payment id.
	 * @param string $new_status New status.
	 * @param string $old_status Old status.
	 * @return void
	 */
	public function on_status( $payment_id, $new_status, $old_status ) {
		$map = array(
			'refunded' => 'order_refunded',
			'revoked'  => 'order_cancelled',
			'failed'   => 'order_failed',
		);

		$event = isset( $map[ $new_status ] ) ? $map[ $new_status ] : '';
		if ( '' === $event ) {
			return;
		}

		$this->fire( $event, $payment_id );
	}

	/**
	 * Send one event for one payment.
	 *
	 * @param string $event      Event key.
	 * @param int    $payment_id Payment id.
	 * @return void
	 */
	private function fire( $event, $payment_id ) {
		if ( ! function_exists( 'edd_get_payment' ) ) {
			return;
		}

		$payment = edd_get_payment( $payment_id );
		if ( ! $payment ) {
			return;
		}

		// EDD_Payment keeps its number, total and status behind __get() and a
		// private getter, so they are read here by name, not through attr().
		$number = function_exists( 'edd_get_payment_number' ) ? (string) edd_get_payment_number( $payment_id ) : '';
		$number = '' !== $number ? $number : (string) $payment_id;
		$total  = isset( $payment->total ) ? $payment->total : '';
		$status = isset( $payment->status ) ? (string) $payment->status : '';

		$currency = function_exists( 'edd_get_currency' ) ? (string) edd_get_currency() : '';
		$total    = W360N_Templates::money( $total, $currency, 'major' );

		$name    = trim( $this->attr( $payment, array( 'first_name' ) ) . ' ' . $this->attr( $payment, array( 'last_name' ) ) );
		$address = $this->attr( $payment, array( 'address' ) );
		$country = is_array( $address ) && isset( $address['country'] ) ? (string) $address['country'] : '';

		$this->send(
			$event,
			array(
				'{customer_name}'  => $this->text( $name ),
				'{order_number}'   => $this->text( $number ),
				'{order_total}'    => $this->text( $total ),
				'{order_status}'   => $this->text( $status ),
				'{tracking_link}'  => '',
				'{customer_phone}' => '',
			),
			$country
		);
	}
}
