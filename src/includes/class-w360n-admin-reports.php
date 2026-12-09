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
		$total  = (int) $counts['sent'] + (int) $counts['failed'] + (int) $counts['skipped'];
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
			__( 'Skipped', 'notivane-order-alerts' )      => (int) $counts['skipped'],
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
		echo '<h2>' . esc_html__( 'Messages per day', 'notivane-order-alerts' ) . '</h2>';
		$daily = W360N_Log::daily( $period['from'], $period['to'] );
		$rows  = array();

		foreach ( $daily as $day ) {
			$rows[] = array(
				'label' => $day['day'],
				'value' => $day['sent'] + $day['failed'] + $day['skipped'],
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
