<?php
/**
 * Zid integration.
 *
 * @package Notivane_Order_Alerts
 */

defined( 'ABSPATH' ) || exit;

/**
 * Zid stores run in Zid's cloud. Orders reach WordPress through the webhook
 * endpoint /w360n/v1/zid, which Zid can call on each order event.
 */
class W360N_Integration_Zid extends W360N_Integration_Base {

	/**
	 * Integration id.
	 *
	 * @var string
	 */
	protected $id = 'zid';

	/**
	 * Human label.
	 *
	 * @var string
	 */
	protected $label = 'Zid';

	/**
	 * Plugin basenames of the Zid WordPress plugins, when one is installed.
	 *
	 * @var array
	 */
	protected $plugin_files = array( 'zid/zid.php', 'zid-app/zid-app.php' );

	/**
	 * Extra detection callbacks.
	 *
	 * @var array
	 */
	protected $detect_callbacks = array( 'W360N_Integration_Zid::detect' );

	/**
	 * Detection helper.
	 *
	 * @return bool
	 */
	public static function detect() {
		return defined( 'ZID_PLUGIN_VERSION' ) || class_exists( 'Zid_Plugin' );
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
	 * Nothing to hook: Zid events arrive through the webhook endpoint.
	 *
	 * @return void
	 */
	public function register() {
		// Intentionally empty. The REST endpoint /w360n/v1/zid handles the events.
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
