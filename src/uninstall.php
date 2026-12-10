<?php
/**
 * Remove everything the plugin stored.
 *
 * @package Notivane_Order_Alerts
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Remove the plugin data for the current site.
 *
 * @return void
 */
function w360n_uninstall_site() {
	global $wpdb;

	$settings = get_option( 'w360n_settings', array() );

	if ( ! is_array( $settings ) ) {
		return;
	}

	/*
	 * The shop decides what an uninstall removes. With the option off nothing
	 * goes, the API token and the webhook key included: they are part of the
	 * settings the shop asked to keep, and a reinstall carries on with them
	 * instead of asking for them again. With the option on everything goes,
	 * and the credentials go with the settings array below.
	 */
	if ( empty( $settings['delete_data_on_uninstall'] ) ) {
		return;
	}

	delete_option( 'w360n_settings' );
	delete_option( 'w360n_usage' );
	delete_option( 'w360n_db_version' );
	delete_option( 'w360n_miss' );

	// Remove the per-user dismissal of the setup notice.
	delete_metadata( 'user', 0, 'w360n_setup_notice_dismissed', '', true );

	wp_clear_scheduled_hook( 'w360n_cleanup_log' );

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- removing this plugin's own table on uninstall, the name comes from $wpdb->prefix.
	$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'w360n_log' );
	// The one-send-per-order-event records are options, not a table, so they are
	// removed by name prefix. The anchored LIKE uses the index on option_name.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- removing this plugin's own options, prefix is a constant.
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
			$wpdb->esc_like( 'w360n_seen_' ) . '%'
		)
	);
	// The per-record miss counters an earlier version wrote one option at a time.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- removing this plugin's own options, prefix is a constant.
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
			$wpdb->esc_like( 'w360n_miss_' ) . '%'
		)
	);

	/*
	 * The 1.1.5 build kept its own per-order sent list in the order meta. Nothing
	 * reads it now, so it goes with the rest of the plugin's data. WooCommerce
	 * stores order meta in postmeta on a classic store and in its own orders meta
	 * table under HPOS, so both are cleared when they exist. Batches, not one big
	 * delete: a busy shop has an order meta row for every order it ever sent.
	 */
	$w360n_meta_key = '_w360n_sent_events';

	do {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- removing this plugin's own order meta key.
		$w360n_deleted = $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->postmeta} WHERE meta_key = %s LIMIT 500", $w360n_meta_key ) );
	} while ( is_numeric( $w360n_deleted ) && $w360n_deleted >= 500 );

	$w360n_hpos_table = $wpdb->prefix . 'wc_orders_meta';
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the table name comes from $wpdb->prefix.
	$w360n_hpos_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $w360n_hpos_table ) ) );

	if ( $w360n_hpos_exists === $w360n_hpos_table ) {
		do {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the table name comes from $wpdb->prefix, the key is prepared.
			$w360n_deleted = $wpdb->query( $wpdb->prepare( "DELETE FROM {$w360n_hpos_table} WHERE meta_key = %s LIMIT 500", $w360n_meta_key ) );
		} while ( is_numeric( $w360n_deleted ) && $w360n_deleted >= 500 );
	}

	// Queued sends go too, so a deleted plugin cannot run one more message.
	if ( function_exists( 'as_unschedule_all_actions' ) ) {
		as_unschedule_all_actions( 'w360n_send_queued' );
	}

	/*
	 * A finished action stays in the queue table, and unscheduling only clears
	 * the pending ones. Since 1.1.8 a row holds a reference, the integration and
	 * the event, never the message, but a row queued by an earlier version still
	 * carries the text and the number, so every row this plugin owns is removed
	 * here whatever its state.
	 */
	$w360n_actions_table = $wpdb->prefix . 'actionscheduler_actions';

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the table name comes from $wpdb->prefix, the hook name is prepared.
	$w360n_actions_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $w360n_actions_table ) ) );

	if ( $w360n_actions_exists === $w360n_actions_table ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the table name comes from $wpdb->prefix, the hook name is prepared.
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$w360n_actions_table} WHERE hook = %s", 'w360n_send_queued' ) );
	}

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- removing this plugin's own transients.
	$w360n_transient = $wpdb->esc_like( '_transient_w360n_' ) . '%';
	$w360n_timeout   = $wpdb->esc_like( '_transient_timeout_w360n_' ) . '%';
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $w360n_transient, $w360n_timeout ) );
}

if ( is_multisite() ) {
	// A network delete has to clear every site, not only the one the request
	// happens to run on.
	$w360n_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( (array) $w360n_sites as $w360n_site_id ) {
		switch_to_blog( (int) $w360n_site_id );
		w360n_uninstall_site();
		restore_current_blog();
	}
} else {
	w360n_uninstall_site();
}
