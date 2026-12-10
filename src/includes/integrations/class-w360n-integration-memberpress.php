<?php
/**
 * MemberPress integration.
 *
 * @package Notivane_Order_Alerts
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sends messages for MemberPress memberships and payments.
 */
class W360N_Integration_MemberPress extends W360N_Integration_Base {

	/**
	 * Integration id.
	 *
	 * @var string
	 */
	protected $id = 'memberpress';

	/**
	 * Human label.
	 *
	 * @var string
	 */
	protected $label = 'MemberPress';

	/**
	 * Plugin basenames.
	 *
	 * @var array
	 */
	protected $plugin_files = array( 'memberpress/memberpress.php' );

	/**
	 * Extra detection callbacks.
	 *
	 * @var array
	 */
	protected $detect_callbacks = array( 'W360N_Integration_MemberPress::detect' );

	/**
	 * Detection helper.
	 *
	 * @return bool
	 */
	public static function detect() {
		return defined( 'MEPR_PLUGIN_NAME' ) || class_exists( 'MeprAppCtrl' );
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
			'membership_created'   => __( 'Membership created', 'notivane-order-alerts' ),
			'membership_cancelled' => __( 'Membership stopped', 'notivane-order-alerts' ),
			'payment_received'     => __( 'Payment completed', 'notivane-order-alerts' ),
		);
	}

	/**
	 * Hook MemberPress events.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'mepr-event-subscription-created', array( $this, 'on_membership_created' ), 10, 1 );
		add_action( 'mepr-event-subscription-stopped', array( $this, 'on_membership_cancelled' ), 10, 1 );
		add_action( 'mepr-event-transaction-completed', array( $this, 'on_payment' ), 10, 1 );
	}

	/**
	 * Membership created.
	 *
	 * @param mixed $event MemberPress event.
	 * @return void
	 */
	public function on_membership_created( $event ) {
		$this->fire( 'membership_created', $event );
	}

	/**
	 * Membership stopped.
	 *
	 * @param mixed $event MemberPress event.
	 * @return void
	 */
	public function on_membership_cancelled( $event ) {
		$this->fire( 'membership_cancelled', $event );
	}

	/**
	 * Payment completed.
	 *
	 * @param mixed $event MemberPress event.
	 * @return void
	 */
	public function on_payment( $event ) {
		$this->fire( 'payment_received', $event );
	}

	/**
	 * Send one event.
	 *
	 * @param string $event_key Event key.
	 * @param mixed  $event     MemberPress event object.
	 * @return void
	 */
	private function fire( $event_key, $event ) {
		$data = array();

		if ( is_object( $event ) && method_exists( $event, 'get_data' ) ) {
			$data = $event->get_data();
		}

		$user = $this->attr( $data, array( 'user', 'member' ) );

		$name = $this->attr( $user, array( 'display_name', 'user_login' ) );
		$mail = $this->attr( $user, array( 'user_email' ) );

		$this->send(
			$event_key,
			array(
				'{customer_name}'  => $this->text( $name ),
				'{order_number}'   => $this->text( $this->attr( $data, array( 'id', 'trans_num' ) ) ),
				/*
				 * MemberPress's unit is not confirmed: total may be in the
				 * smallest unit. The digits are taken as MemberPress sends them
				 * and the currency goes beside them, so the message never
				 * carries a bare number.
				 */
				'{order_total}'    => W360N_Templates::money_display( $this->attr( $data, array( 'total', 'amount' ) ), $this->attr( $data, array( 'currency', 'currency_code' ) ) ),
				'{order_status}'   => $this->text( $this->attr( $data, array( 'status' ) ) ),
				'{tracking_link}'  => '',
				'{customer_phone}' => '',
				'{user_email}'     => $this->text( $mail ),
			)
		);
	}
}
