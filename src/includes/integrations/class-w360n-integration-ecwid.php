<?php
/**
 * Ecwid integration.
 *
 * @package Notivane_Order_Alerts
 */

defined( 'ABSPATH' ) || exit;

/**
 * Ecwid stores live in Ecwid's cloud and the WordPress plugin does not fire
 * order hooks, so this integration works through the webhook endpoint and the
 * generic hook. Detection and the on/off switch are still per site.
 */
class W360N_Integration_Ecwid extends W360N_Integration_Base {

	/**
	 * Integration id.
	 *
	 * @var string
	 */
	protected $id = 'ecwid';

	/**
	 * Human label.
	 *
	 * @var string
	 */
	protected $label = 'Ecwid by Lightspeed';

	/**
	 * Plugin basenames.
	 *
	 * @var array
	 */
	protected $plugin_files = array( 'ecwid-shopping-cart/ecwid-shopping-cart.php' );

	/**
	 * Extra detection callbacks.
	 *
	 * @var array
	 */
	protected $detect_callbacks = array( 'W360N_Integration_Ecwid::detect' );

	/**
	 * Detection helper.
	 *
	 * @return bool
	 */
	public static function detect() {
		return class_exists( 'Ecwid_Plugin' ) || defined( 'ECWID_PLUGIN_DIR' );
	}

	/**
	 * Events this integration sends.
	 *
	 * @return array
	 */
	public function events() {
		return array(
			'order_placed'    => __( 'Order placed', 'notivane-order-alerts' ),
			'order_shipped'   => __( 'Order shipped', 'notivane-order-alerts' ),
			'order_delivered' => __( 'Order delivered', 'notivane-order-alerts' ),
			'order_cancelled' => __( 'Order cancelled', 'notivane-order-alerts' ),
			'order_refunded'  => __( 'Order refunded', 'notivane-order-alerts' ),
		);
	}

	/**
	 * Nothing to hook: Ecwid order events arrive through the webhook endpoint.
	 *
	 * @return void
	 */
	public function register() {
		// Intentionally empty. The REST endpoint /w360n/v1/ecwid handles the events.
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
