<?php
/**
 * The Reports tab.
 *
 * @package Notivane_Order_Alerts
 */

defined( 'ABSPATH' ) || exit;

/**
 * Builds the report from this site's own log.
 */
class W360N_Admin_Reports {

	/**
	 * Resolve the selected period into a start and an end moment.
	 *
	 * @return array array( 'key' => string, 'label' => string, 'from' => string, 'to' => string ).
	 */
	private static function period() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading a filter, nothing is changed.
		$key = isset( $_GET['period'] ) ? sanitize_key( wp_unslash( $_GET['period'] ) ) : '7';
		$key = in_array( $key, array( 'today', '7', '30', 'custom' ), true ) ? $key : '7';

		$now   = current_time( 'timestamp' ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested -- the log stores site local time, so the ranges must use it too.
		$today = gmdate( 'Y-m-d', $now );

		switch ( $key ) {
			case 'today':
				$from  = $today . ' 00:00:00';
				$to    = $today . ' 23:59:59';
				$label = __( 'Today', 'notivane-order-alerts' );
				break;
			case '30':
				$from  = gmdate( 'Y-m-d', $now - ( 29 * DAY_IN_SECONDS ) ) . ' 00:00:00';
				$to    = $today . ' 23:59:59';
				$label = __( 'Last 30 days', 'notivane-order-alerts' );
				break;
			case 'custom':
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading a filter, nothing is changed.
				$start = isset( $_GET['from'] ) ? sanitize_text_field( wp_unslash( $_GET['from'] ) ) : $today;
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading a filter, nothing is changed.
				$end   = isset( $_GET['to'] ) ? sanitize_text_field( wp_unslash( $_GET['to'] ) ) : $today;

				$start = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $start ) ? $start : $today;
				$end   = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $end ) ? $end : $today;

				$from  = $start . ' 00:00:00';
				$to    = $end . ' 23:59:59';
				$label = sprintf(
					/* translators: 1: start date, 2: end date. */
					__( 'From %1$s to %2$s', 'notivane-order-alerts' ),
					$start,
					$end
				);
				break;
			default:
				$from  = gmdate( 'Y-m-d', $now - ( 6 * DAY_IN_SECONDS ) ) . ' 00:00:00';
				$to    = $today . ' 23:59:59';
				$label = __( 'Last 7 days', 'notivane-order-alerts' );
				break;
		}

		return array(
			'key'   => $key,
			'label' => $label,
			'from'  => $from,
			'to'    => $to,
		);
	}

	/**
	 * Render the tab.
	 *
	 * @return void
	 */
	public static function render() {
		$period = self::period();
		$counts = W360N_Log::counts( $period['from'], $period['to'] );
		$total  = (int) $counts['sent'] + (int) $counts['failed'] + (int) $counts['unknown'] + (int) $counts['skipped'];
		$rate   = $total > 0 ? round( ( (int) $counts['sent'] / $total ) * 100, 1 ) : 0;

		echo '<h2>' . esc_html__( 'Reports', 'notivane-order-alerts' ) . ' ' . W360N_UI::help( 'w360n-guide-reports' ) . '</h2>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- help() escapes its own output.
		echo '<p class="description">' . esc_html__( 'Built from this site\'s own log, because the service has no statistics endpoint. The period covers the site clock.', 'notivane-order-alerts' ) . '</p>';

		echo '<form method="get" action="' . esc_url( admin_url( 'admin.php' ) ) . '" class="w360n-inline">';
		echo '<input type="hidden" name="page" value="w360n" />';
		echo '<input type="hidden" name="tab" value="reports" />';
		echo '<select name="period" id="w360n-period">';
		foreach ( array( 'today' => __( 'Today', 'notivane-order-alerts' ), '7' => __( 'Last 7 days', 'notivane-order-alerts' ), '30' => __( 'Last 30 days', 'notivane-order-alerts' ), 'custom' => __( 'Custom range', 'notivane-order-alerts' ) ) as $value => $label ) {
			printf(
				'<option value="%1$s"%2$s>%3$s</option>',
				esc_attr( $value ),
				$period['key'] === $value ? ' selected' : '',
				esc_html( $label )
			);
		}
		echo '</select> ';
		echo '<label for="w360n-from">' . esc_html__( 'From', 'notivane-order-alerts' ) . '</label> <input type="date" id="w360n-from" name="from" value="' . esc_attr( substr( $period['from'], 0, 10 ) ) . '" /> ';
		echo '<label for="w360n-to">' . esc_html__( 'To', 'notivane-order-alerts' ) . '</label> <input type="date" id="w360n-to" name="to" value="' . esc_attr( substr( $period['to'], 0, 10 ) ) . '" /> ';
		submit_button( __( 'Show', 'notivane-order-alerts' ), 'secondary', 'submit', false );
		echo '</form>';

		printf( '<p class="w360n-period">%s</p>', esc_html( $period['label'] ) );

		echo '<div class="w360n-stats">';

		$cards = array(
			__( 'Messages sent', 'notivane-order-alerts' ) => (int) $counts['sent'],
			__( 'Failed', 'notivane-order-alerts' )       => (int) $counts['failed'],
			__( 'Unknown', 'notivane-order-alerts' )      => (int) $counts['unknown'],
			__( 'Skipped', 'notivane-order-alerts' )      => (int) $counts['skipped'],
			__( 'Queued', 'notivane-order-alerts' )       => isset( $counts['queued'] ) ? (int) $counts['queued'] : 0,
			__( 'Success rate', 'notivane-order-alerts' ) => $rate . '%',
		);

		foreach ( $cards as $label => $value ) {
			printf(
				'<div class="w360n-stat"><span class="w360n-stat-value">%1$s</span><span class="w360n-stat-label">%2$s</span></div>',
				esc_html( (string) $value ),
				esc_html( (string) $label )
			);
		}

		echo '</div>';

		echo '<div class="w360n-card">';
		echo '<h2>' . esc_html__( 'Queue health', 'notivane-order-alerts' ) . '</h2>';
		echo '<p class="description">' . esc_html__( 'A message gets its log row the moment the plugin decides to send it, with the status queued, and that row becomes the real outcome when the send runs. This block shows whether the queue that runs those sends is moving.', 'notivane-order-alerts' ) . '</p>';

		$queue = W360N_Queue::health();

		$store_text = array(
			'action-scheduler' => __( 'This site sends through Action Scheduler, the queue WooCommerce brings.', 'notivane-order-alerts' ),
			'wp-cron'          => __( 'This site has no Action Scheduler, so a delayed send waits on WP-Cron.', 'notivane-order-alerts' ),
			'none'             => __( 'This site has no queue: every message is sent straight away, in the request that saw the event.', 'notivane-order-alerts' ),
		);

		$oldest_due = (int) $queue['oldest_due'] > 0
			/* translators: %s: how long ago. */
			? sprintf( __( '%s ago', 'notivane-order-alerts' ), human_time_diff( time() - (int) $queue['oldest_due'], time() ) )
			: __( 'Nothing is due', 'notivane-order-alerts' );

		$next_at = '' !== (string) $queue['next_at']
			? get_date_from_gmt( (string) $queue['next_at'], 'Y-m-d H:i' )
			: '';

		echo '<table class="widefat striped w360n-table" style="max-width:820px;"><tbody>';

		printf(
			'<tr><th scope="row">%1$s</th><td>%2$s</td></tr>',
			esc_html__( 'How sends leave this site', 'notivane-order-alerts' ),
			esc_html( isset( $store_text[ (string) $queue['store'] ] ) ? $store_text[ (string) $queue['store'] ] : $store_text['none'] )
		);
		printf(
			'<tr><th scope="row">%1$s</th><td>%2$s</td></tr>',
			esc_html__( 'Waiting to run', 'notivane-order-alerts' ),
			esc_html( (string) (int) $queue['pending'] )
		);
		printf(
			'<tr><th scope="row">%1$s</th><td>%2$s</td></tr>',
			esc_html__( 'Running right now', 'notivane-order-alerts' ),
			esc_html( (string) (int) $queue['in_progress'] )
		);
		printf(
			'<tr><th scope="row">%1$s</th><td>%2$s</td></tr>',
			esc_html__( 'Due already and not run', 'notivane-order-alerts' ),
			esc_html( (string) (int) $queue['due'] )
		);
		printf(
			'<tr><th scope="row">%1$s</th><td>%2$s</td></tr>',
			esc_html__( 'Oldest of those was due', 'notivane-order-alerts' ),
			esc_html( $oldest_due )
		);

		if ( '' !== $next_at ) {
			printf(
				'<tr><th scope="row">%1$s</th><td>%2$s</td></tr>',
				esc_html__( 'Next delayed send is due', 'notivane-order-alerts' ),
				esc_html( $next_at )
			);
		}

		printf(
			'<tr><th scope="row">%1$s</th><td>%2$s</td></tr>',
			esc_html__( 'Messages the log still shows as queued', 'notivane-order-alerts' ),
			esc_html( (string) ( isset( $counts['queued'] ) ? (int) $counts['queued'] : 0 ) )
		);

		echo '</tbody></table>';

		/*
		 * The alarm is the overdue count alone. A delayed send scheduled for a
		 * minute from now is a message doing what it was told, so it is counted
		 * as waiting and never as a problem: a warning that fires on every
		 * delayed message is a warning a shop owner switches off.
		 */
		if ( (int) $queue['due'] > 0 ) {
			printf(
				'<p class="description" style="color:#d63638">%s</p>',
				esc_html(
					sprintf(
						/* translators: 1: number of actions, 2: how long ago the oldest was due. */
						__( '%1$d queued action(s) were due already and have not run. The oldest was due %2$s. Nothing that is waiting is sent until WP-Cron runs, so check that the site gets traffic or that the host runs cron from the server.', 'notivane-order-alerts' ),
						(int) $queue['due'],
						human_time_diff( time() - (int) $queue['oldest_due'], time() )
					)
				)
			);
		} else {
			echo '<p class="description">' . esc_html__( 'No queued action is due yet, so the queue is not behind. An action scheduled for a later time is a delayed send doing what it was told.', 'notivane-order-alerts' ) . '</p>';
		}

		echo '</div>';

		echo '<div class="w360n-card">';
		echo '<h2>' . esc_html__( 'Messages per day', 'notivane-order-alerts' ) . '</h2>';
		$daily = W360N_Log::daily( $period['from'], $period['to'] );
		$rows  = array();

		foreach ( $daily as $day ) {
			$rows[] = array(
				'label' => $day['day'],
				'value' => $day['sent'] + $day['failed'] + $day['unknown'] + $day['skipped'],
			);
		}

		W360N_UI::bars( $rows );
		echo '</div>';

		echo '<div class="w360n-card">';
		echo '<h2>' . esc_html__( 'Per device', 'notivane-order-alerts' ) . '</h2>';
		$device_rows = W360N_Log::group_by( $period['from'], $period['to'], 'device' );
		$labels      = array();

		foreach ( $device_rows as $row ) {
			$labels[ $row['label'] ] = W360N_Settings::device_label( $row['label'] );
		}

		W360N_UI::counts_table( __( 'Device', 'notivane-order-alerts' ), $device_rows, $labels );
		echo '</div>';

		echo '<div class="w360n-card">';
		echo '<h2>' . esc_html__( 'Per event type', 'notivane-order-alerts' ) . '</h2>';
		W360N_UI::counts_table( __( 'Event', 'notivane-order-alerts' ), W360N_Log::group_by( $period['from'], $period['to'], 'event' ) );
		echo '</div>';

		echo '<div class="w360n-card">';
		echo '<h2>' . esc_html__( 'Per campaign', 'notivane-order-alerts' ) . '</h2>';
		W360N_UI::counts_table( __( 'Campaign', 'notivane-order-alerts' ), W360N_Log::group_by( $period['from'], $period['to'], 'campaign_id' ) );
		echo '</div>';
	}
}
