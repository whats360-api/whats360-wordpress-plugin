<?php
/**
 * The Subscription tab.
 *
 * @package Notivane_Order_Alerts
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shows the plan the admin entered, the four limits and the live usage.
 *
 * The limits are settings, never fixed numbers, because the service changes
 * its plans. There is no pricing table and no tier list here: the plan page on
 * the service is one link.
 */
class W360N_Admin_Subscription {

	/**
	 * Hook the handler.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_post_w360n_save_plan', array( __CLASS__, 'handle_save' ) );
	}

	/**
	 * Render the tab.
	 *
	 * @return void
	 */
	public static function render() {
		$settings = W360N_Settings::get();
		$usage    = W360N_Settings::usage();
		$devices  = count( $settings['devices'] );
		/*
		 * The site's own month, not UTC: every log row is written with
		 * current_time( 'mysql' ), so a UTC boundary counted the first hours of a
		 * month in UTC and left the messages sent in those hours out of both
		 * months. The usage counters in Settings use the same boundary.
		 */
		$month    = current_time( 'Y-m-01 00:00:00' );
		$messages = W360N_Log::sent_since( $month );

		echo '<h2>' . esc_html__( 'Subscription and limits', 'notivane-order-alerts' ) . ' ' . W360N_UI::help( 'w360n-guide-subscription' ) . '</h2>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- help() escapes its own output.
		echo '<p class="description">' . esc_html__( 'The plan you are on, the limits of that plan and the usage against each. The limits are settings, so change them here when your plan changes.', 'notivane-order-alerts' ) . '</p>';

		W360N_UI::payment_methods();
		echo '<p class="description">' . esc_html__( 'Payment methods: the service accepts Visa, MasterCard, Vodafone Cash, InstaPay and e-wallets.', 'notivane-order-alerts' ) . '</p>';

		W360N_UI::form_open( 'w360n_save_plan', 'w360n_save_plan' );

		echo '<table class="form-table" role="presentation">';

		echo '<tr><th scope="row"><label for="w360n-plan-name">' . esc_html__( 'Current plan', 'notivane-order-alerts' ) . '</label></th><td>';
		printf(
			'<input type="text" class="regular-text" id="w360n-plan-name" name="plan_name" value="%s" />',
			esc_attr( $settings['plan_name'] )
		);
		echo '<p class="description">' . esc_html__( 'The plan name as your service account shows it.', 'notivane-order-alerts' ) . '</p></td></tr>';

		$limits = array(
			'limit_devices'   => array( __( 'Devices', 'notivane-order-alerts' ), $devices, $settings['limit_devices'] ),
			'limit_messages'  => array( __( 'Messages per month', 'notivane-order-alerts' ), $messages, $settings['limit_messages'] ),
			'limit_requests'  => array( __( 'API requests per month', 'notivane-order-alerts' ), $usage['requests'], $settings['limit_requests'] ),
			'limit_campaigns' => array( __( 'Campaigns per month', 'notivane-order-alerts' ), $usage['campaigns'], $settings['limit_campaigns'] ),
		);

		foreach ( $limits as $name => $row ) {
			$label   = $row[0];
			$used    = (int) $row[1];
			$limit   = (int) $row[2];
			$percent = $limit > 0 ? min( 100, round( ( $used / $limit ) * 100, 1 ) ) : 0;
			$colour  = $percent >= 90 ? '#d63638' : ( $percent >= 70 ? '#996800' : '#00a32a' );

			printf(
				'<tr><th scope="row"><label for="w360n-%1$s">%2$s</label></th><td>',
				esc_attr( $name ),
				esc_html( $label )
			);

			// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- the name is escaped and the value is an integer.
			printf(
				'<input type="number" min="0" class="small-text" id="w360n-%1$s" name="%1$s" value="%2$d" /> ',
				esc_attr( $name ),
				$limit
			);
			// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped

			// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- the label and the percentage are escaped, the counts are integers.
			printf(
				'<p class="w360n-usage"><strong>%1$s</strong> %2$d / %3$d (%4$s%%)</p>',
				esc_html__( 'Used this month:', 'notivane-order-alerts' ),
				$used,
				$limit,
				esc_html( (string) $percent )
			);
			// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped

			printf(
				'<span class="w360n-bar-track w360n-bar-wide"><span class="w360n-bar-fill" style="width:%1$s%%;background:%2$s"></span></span>',
				esc_attr( (string) $percent ),
				esc_attr( $colour )
			);

			echo '</td></tr>';
		}

		echo '</table>';

		submit_button( __( 'Save plan and limits', 'notivane-order-alerts' ) );
		W360N_UI::form_close();

		echo '<p class="description">' . esc_html(
			sprintf(
				/* translators: %s: month. */
				__( 'The message and request counters reset on the first day of each month. The current counters belong to %s.', 'notivane-order-alerts' ),
				$usage['month']
			)
		) . '</p>';

		printf(
			'<p><a class="button button-secondary" href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a></p>',
			esc_url( W360N_API::go_url( 'plan' ) ),
			esc_html__( 'Open your plan page on the service', 'notivane-order-alerts' )
		);
	}

	/**
	 * Save the plan name and the four limits.
	 *
	 * @return void
	 */
	public static function handle_save() {
		W360N_UI::require_capability();
		check_admin_referer( 'w360n_save_plan' );

		$settings = W360N_Settings::get();

		$settings['plan_name'] = isset( $_POST['plan_name'] ) ? sanitize_text_field( wp_unslash( $_POST['plan_name'] ) ) : '';

		/*
		 * Each limit has a ceiling as well as a floor: zero means unlimited, and
		 * a value above the ceiling is stored as the ceiling so a mistyped number
		 * cannot become a limit nothing will ever reach.
		 */
		$ceilings = array(
			'limit_devices'   => 1000,
			'limit_messages'  => 1000000,
			'limit_requests'  => 1000000,
			'limit_campaigns' => 100000,
		);

		foreach ( $ceilings as $key => $ceiling ) {
			$settings[ $key ] = isset( $_POST[ $key ] ) ? max( 0, min( $ceiling, (int) $_POST[ $key ] ) ) : 0;
		}

		W360N_Settings::save( $settings );

		W360N_UI::flash( 'success', __( 'Plan and limits saved.', 'notivane-order-alerts' ) );
		wp_safe_redirect( W360N_UI::url( 'subscription' ) );
		exit;
	}
}
