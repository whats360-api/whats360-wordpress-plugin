<?php
/**
 * Plugin Name:       Notivane Order Alerts
 * Description:       Sends store and site notifications as chat messages through your own messaging account.
 * Version:           1.1.10
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Notivane
 * Author URI:        https://profiles.wordpress.org/notivane/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       notivane-order-alerts
 *
 * @package Notivane_Order_Alerts
 */

defined( 'ABSPATH' ) || exit;

define( 'W360N_VERSION', '1.1.10' );
define( 'W360N_DB_VERSION', '1.1.0' );
define( 'W360N_FILE', __FILE__ );
define( 'W360N_DIR', plugin_dir_path( __FILE__ ) );
define( 'W360N_URL', plugin_dir_url( __FILE__ ) );

require_once W360N_DIR . 'includes/class-w360n-settings.php';
require_once W360N_DIR . 'includes/class-w360n-api.php';
require_once W360N_DIR . 'includes/class-w360n-log.php';
require_once W360N_DIR . 'includes/class-w360n-media-url.php';
require_once W360N_DIR . 'includes/class-w360n-queue.php';
require_once W360N_DIR . 'includes/class-w360n-guard.php';
require_once W360N_DIR . 'includes/class-w360n-templates.php';
require_once W360N_DIR . 'includes/class-w360n-events.php';
require_once W360N_DIR . 'includes/class-w360n-integrations.php';
require_once W360N_DIR . 'includes/class-w360n-ui.php';
require_once W360N_DIR . 'includes/class-w360n-guide.php';
require_once W360N_DIR . 'includes/class-w360n-admin.php';
require_once W360N_DIR . 'includes/class-w360n-admin-devices.php';
require_once W360N_DIR . 'includes/class-w360n-admin-send.php';
require_once W360N_DIR . 'includes/class-w360n-admin-campaigns.php';
require_once W360N_DIR . 'includes/class-w360n-admin-reports.php';
require_once W360N_DIR . 'includes/class-w360n-admin-subscription.php';

/**
 * Create the log table and store the defaults on activation.
 *
 * Activation never touches an existing option: defaults are only written when
 * no settings row exists yet, so a reactivation keeps every saved value.
 *
 * @return void
 */
function w360n_activate() {
	W360N_Log::install();
	W360N_Settings::install_defaults();
	W360N_Log::schedule_cleanup();
	update_option( 'w360n_db_version', W360N_DB_VERSION );
}
register_activation_hook( __FILE__, 'w360n_activate' );

/**
 * Remove the scheduled cleanup on deactivation.
 *
 * The log table, the settings and the log rows are left in place: a
 * deactivation is not an uninstall, and switching the plugin back on has to
 * find everything as it was.
 *
 * @return void
 */
function w360n_deactivate() {
	W360N_Log::clear_schedule();
}
register_deactivation_hook( __FILE__, 'w360n_deactivate' );

/**
 * Start the plugin.
 *
 * @return void
 */
function w360n_boot() {
	W360N_Settings::maybe_upgrade();
	W360N_Events::instance()->init();
	W360N_Integrations::instance()->init();

	// The log cleanup runs from WP-Cron, so its hook is registered on every
	// request, not only in the admin. Registered here and nowhere else.
	add_action( W360N_Log::CRON_HOOK, array( 'W360N_Log', 'cleanup' ) );

	if ( ! wp_next_scheduled( W360N_Log::CRON_HOOK ) ) {
		W360N_Log::schedule_cleanup();
	}

	if ( is_admin() ) {
		W360N_Admin::instance()->init();
		W360N_Admin_Devices::instance()->init();
		W360N_Admin_Send::instance()->init();
		W360N_Admin_Campaigns::instance()->init();
		W360N_Admin_Subscription::init();
	}
}
add_action( 'plugins_loaded', 'w360n_boot' );
