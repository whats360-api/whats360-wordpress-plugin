<?php
/**
 * Salla integration.
 *
 * @package Notivane_Order_Alerts
 */

defined( 'ABSPATH' ) || exit;

/**
 * Salla stores run in Salla's cloud. Orders reach WordPress through the
 * webhook endpoint /w360n/v1/salla, which Salla can call on each order event.
 */
class W360N_Integration_Salla extends W360N_Integration_Base {

	/**
	 * Integration id.
	 *
	 * @var string
	 */
	protected $id = 'salla';

	/**
	 * Human label.
	 *
	 * @var string
	 */
	protected $label = 'Salla';

	/**
	 * Plugin basenames of the Salla WordPress plugins, when one is installed.
	 *
	 * @var array
	 */
	protected $plugin_files = array( 'salla/salla.php', 'salla-app/salla-app.php' );

	/**
	 * Extra detection callbacks.
	 *
	 * @var array
	 */
	protected $detect_callbacks = array( 'W360N_Integration_Salla::detect' );

	/**
	 * Detection helper.
	 *
	 * @return bool
	 */
	public static function detect() {
		return defined( 'SALLA_PLUGIN_VERSION' ) || class_exists( 'Salla_Plugin' );
	}

	/**
	 * Events this integration sends.
	 *
	 * @return array
	 */
	public function events() {
		return array(
			'order_placed'    => __( 'Order created', 'notivane-order-alerts' ),
			'order_shipped'   => __( 'Order shipped', 'notivane-order-alerts' ),
			'order_delivered' => __( 'Order delivered', 'notivane-order-alerts' ),
			'order_cancelled' => __( 'Order cancelled', 'notivane-order-alerts' ),
			'order_refunded'  => __( 'Order refunded', 'notivane-order-alerts' ),
		);
	}

	/**
	 * Nothing to hook: Salla events arrive through the webhook endpoint.
	 *
	 * @return void
	 */
	public function register() {
		// Intentionally empty. The REST endpoint /w360n/v1/salla handles the events.
	}

	/**
	 * Whether this integration is fed by a webhook.
	 *
	 * @return bool
	 */
	public function is_webhook_based() {
		return true;
	}
}
