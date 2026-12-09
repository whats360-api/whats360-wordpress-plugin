<?php
/**
 * The Campaigns tab.
 *
 * @package Notivane_Order_Alerts
 */

defined( 'ABSPATH' ) || exit;

/**
 * Creates campaigns, adds recipients, and runs the campaign actions.
 */
class W360N_Admin_Campaigns {

	/**
	 * Singleton instance.
	 *
	 * @var W360N_Admin_Campaigns|null
	 */
	private static $instance = null;

	/**
	 * Get the instance.
	 *
	 * @return W360N_Admin_Campaigns
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Hook the handler.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'admin_post_w360n_campaign', array( $this, 'handle' ) );
	}

	/**
	 * The device the tab works on.
	 *
	 * @return string
	 */
	private function current_device() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- choosing which device to show, nothing is changed.
		$device = isset( $_GET['device'] ) ? sanitize_text_field( wp_unslash( $_GET['device'] ) ) : '';

		return '' !== $device ? $device : W360N_Settings::default_device();
	}

	/**
	 * Render the tab.
	 *
	 * @return void
	 */
	public function render() {
		$device    = $this->current_device();
		$settings  = W360N_Settings::get();
		$campaigns = array();
		$list      = array();

		echo '<h2>' . esc_html__( 'Campaigns', 'notivane-order-alerts' ) . ' ' . W360N_UI::help( 'w360n-guide-campaigns' ) . '</h2>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- help() escapes its own output.
		echo '<p class="description">' . esc_html__( 'A campaign sends one message to a list of recipients at a pace the service controls. Campaigns belong to a device, so choose the device first.', 'notivane-order-alerts' ) . '</p>';

		echo '<p>';
		W360N_UI::device_select( 'device_pick', $device, 'w360n-campaign-device', '' );
		printf(
			' <a class="button" href="%1$s">%2$s</a>',
			esc_url( W360N_UI::url( 'campaigns', array( 'device' => $device ) ) ),
			esc_html__( 'Load campaigns', 'notivane-order-alerts' )
		);
		echo '</p>';

		if ( '' !== $device && '' !== (string) $settings['token'] && W360N_Settings::terms_accepted() ) {
			$api  = new W360N_API( (string) $settings['token'], (string) $device, ! empty( $settings['sandbox'] ) );
			$list = $api->campaigns( $device, 20, 0 );

			if ( ! empty( $list['ok'] ) && isset( $list['body']['campaigns'] ) && is_array( $list['body']['campaigns'] ) ) {
				$campaigns = $list['body']['campaigns'];
			}
		}

		echo '<h3>' . esc_html__( 'Campaigns on this device', 'notivane-order-alerts' ) . '</h3>';

		if ( '' === $device ) {
			echo '<p>' . esc_html__( 'Choose a device to see its campaigns.', 'notivane-order-alerts' ) . '</p>';
		} elseif ( '' === (string) $settings['token'] ) {
			echo '<p>' . esc_html__( 'Save an API token on the Connection tab to load the campaigns on this device.', 'notivane-order-alerts' ) . '</p>';
		} elseif ( ! W360N_Settings::terms_accepted() ) {
			echo '<p>' . esc_html__( 'Accept the terms of use on the Connection tab to load the campaigns on this device.', 'notivane-order-alerts' ) . '</p>';
		} elseif ( ! empty( $list ) && empty( $list['ok'] ) ) {
			echo '<p>' . esc_html__( 'The service could not list the campaigns. The response is shown above.', 'notivane-order-alerts' ) . '</p>';
			W360N_UI::response_block( $list, __( 'Campaign list', 'notivane-order-alerts' ), false );
		} elseif ( empty( $campaigns ) ) {
			echo '<p>' . esc_html__( 'This device has no campaigns yet.', 'notivane-order-alerts' ) . '</p>';
		} else {
			echo '<table class="widefat striped w360n-table"><thead><tr>';
			foreach ( array( __( 'Id', 'notivane-order-alerts' ), __( 'Name', 'notivane-order-alerts' ), __( 'Status', 'notivane-order-alerts' ), __( 'Type', 'notivane-order-alerts' ), __( 'Actions', 'notivane-order-alerts' ) ) as $heading ) {
				echo '<th scope="col">' . esc_html( $heading ) . '</th>';
			}
			echo '</tr></thead><tbody>';

			foreach ( $campaigns as $campaign ) {
				if ( ! is_array( $campaign ) ) {
					continue;
				}

				$id     = isset( $campaign['id'] ) ? (string) $campaign['id'] : '';
				$name   = isset( $campaign['name'] ) ? (string) $campaign['name'] : '';
				$status = isset( $campaign['status'] ) ? (string) $campaign['status'] : '';
				$kind   = isset( $campaign['campaign_type'] ) ? (string) $campaign['campaign_type'] : '';

				echo '<tr>';
				echo '<td><code>' . esc_html( $id ) . '</code></td>';
				echo '<td>' . esc_html( $name ) . '</td>';
				echo '<td>' . W360N_UI::badge( $status ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- badge() escapes its own output.
				echo '<td>' . esc_html( $kind ) . '</td>';
				echo '<td class="w360n-actions">';

				foreach ( array( 'status', 'start', 'pause', 'resume', 'stop', 'delete' ) as $action ) {
					$this->button( $action, $device, $id, ucfirst( $action ) );
				}

				echo '</td></tr>';
			}

			echo '</tbody></table>';
		}

		echo '<hr />';
		echo '<h2>' . esc_html__( 'Create a campaign', 'notivane-order-alerts' ) . '</h2>';

		W360N_UI::form_open( 'w360n_campaign', 'w360n_campaign', array( 'op' => 'create' ) );

		echo '<table class="form-table" role="presentation">';

		echo '<tr><th scope="row">' . esc_html__( 'Device', 'notivane-order-alerts' ) . '</th><td>';
		W360N_UI::device_select( 'device', $device, 'w360n-new-campaign-device', '' );
		echo '</td></tr>';

		echo '<tr><th scope="row"><label for="w360n-c-name">' . esc_html__( 'Name', 'notivane-order-alerts' ) . '</label></th><td>';
		echo '<input type="text" class="regular-text" id="w360n-c-name" name="name" required /></td></tr>';

		echo '<tr><th scope="row"><label for="w360n-c-msg">' . esc_html__( 'Message', 'notivane-order-alerts' ) . '</label></th><td>';
		echo '<textarea class="large-text" rows="3" id="w360n-c-msg" name="message_content" required></textarea></td></tr>';

		$numbers = array(
			'daily_limit'      => array( __( 'Daily limit', 'notivane-order-alerts' ), 500, 1, 1000 ),
			'min_delay_ms'     => array( __( 'Shortest delay (ms)', 'notivane-order-alerts' ), 3000, 0, 600000 ),
			'max_delay_ms'     => array( __( 'Longest delay (ms)', 'notivane-order-alerts' ), 7000, 0, 600000 ),
			'batch_size'       => array( __( 'Batch size', 'notivane-order-alerts' ), 20, 1, 50 ),
			'batch_pause_min'  => array( __( 'Batch pause (minutes)', 'notivane-order-alerts' ), 0, 0, 1440 ),
			'send_hour_start'  => array( __( 'Send from hour', 'notivane-order-alerts' ), 8, 0, 23 ),
			'send_hour_end'    => array( __( 'Send until hour', 'notivane-order-alerts' ), 22, 0, 23 ),
		);

		foreach ( $numbers as $name => $meta ) {
			printf(
				'<tr><th scope="row"><label for="w360n-c-%1$s">%2$s</label></th><td><input type="number" class="small-text" id="w360n-c-%1$s" name="%1$s" value="%3$d" min="%4$d" max="%5$d" /></td></tr>',
				esc_attr( $name ),
				esc_html( $meta[0] ),
				(int) $meta[1],
				(int) $meta[2],
				(int) $meta[3]
			);
		}

		echo '<tr><th scope="row"><label for="w360n-c-vars">' . esc_html__( 'Variables', 'notivane-order-alerts' ) . '</label></th><td>';
		echo '<input type="text" class="regular-text" id="w360n-c-vars" name="variables" placeholder="name=value, city=Cairo" />';
		echo '<p class="description">' . esc_html__( 'Optional placeholder values, as name=value pairs separated by commas.', 'notivane-order-alerts' ) . '</p></td></tr>';

		echo '<tr><th scope="row"><label for="w360n-c-type">' . esc_html__( 'Campaign type', 'notivane-order-alerts' ) . '</label></th><td>';
		echo '<select id="w360n-c-type" name="campaign_type">';
		printf( '<option value="transactional">%s</option>', esc_html__( 'Transactional', 'notivane-order-alerts' ) );
		printf( '<option value="promotional">%s</option>', esc_html__( 'Promotional', 'notivane-order-alerts' ) );
		echo '</select></td></tr>';

		echo '</table>';

		submit_button( __( 'Create campaign', 'notivane-order-alerts' ) );
		W360N_UI::form_close();

		echo '<hr />';
		echo '<h2>' . esc_html__( 'Add recipients', 'notivane-order-alerts' ) . '</h2>';

		W360N_UI::form_open( 'w360n_campaign', 'w360n_campaign', array( 'op' => 'recipients' ) );

		echo '<table class="form-table" role="presentation">';

		echo '<tr><th scope="row">' . esc_html__( 'Device', 'notivane-order-alerts' ) . '</th><td>';
		W360N_UI::device_select( 'device', $device, 'w360n-rcpt-device', '' );
		echo '</td></tr>';

		echo '<tr><th scope="row"><label for="w360n-rcpt-campaign">' . esc_html__( 'Campaign id', 'notivane-order-alerts' ) . '</label></th><td>';
		echo '<input type="text" class="regular-text" id="w360n-rcpt-campaign" name="campaign_id" required /></td></tr>';

		echo '<tr><th scope="row"><label for="w360n-rcpt-list">' . esc_html__( 'Recipients', 'notivane-order-alerts' ) . '</label></th><td>';
		echo '<textarea class="large-text" rows="6" id="w360n-rcpt-list" name="recipients" required></textarea>';
		echo '<p class="description">' . esc_html__( 'One recipient per line, as phone or phone,name.', 'notivane-order-alerts' ) . '</p></td></tr>';

		echo '</table>';

		submit_button( __( 'Add recipients', 'notivane-order-alerts' ) );
		W360N_UI::form_close();
	}

	/**
	 * One campaign action button.
	 *
	 * @param string $action Action.
	 * @param string $device Device id.
	 * @param string $id     Campaign id.
	 * @param string $label  Label.
	 * @return void
	 */
	private function button( $action, $device, $id, $label ) {
		$confirm = '';

		if ( 'delete' === $action ) {
			$confirm = __( 'Delete this campaign? This cannot be undone.', 'notivane-order-alerts' );
		} elseif ( 'stop' === $action ) {
			$confirm = __( 'Stop this campaign for good?', 'notivane-order-alerts' );
		}

		W360N_UI::form_open(
			'w360n_campaign',
			'w360n_campaign',
			array(
				'op'          => $action,
				'device'      => $device,
				'campaign_id' => $id,
			),
			'w360n-inline'
		);

		printf(
			'<button type="submit" class="button button-small"%1$s>%2$s</button>',
			'' !== $confirm ? ' data-w360n-confirm="' . esc_attr( $confirm ) . '"' : '',
			esc_html( $label )
		);

		W360N_UI::form_close();
	}

	/**
	 * Run one campaign action.
	 *
	 * @return void
	 */
	public function handle() {
		W360N_UI::require_capability();
		check_admin_referer( 'w360n_campaign' );

		$op     = isset( $_POST['op'] ) ? sanitize_key( wp_unslash( $_POST['op'] ) ) : '';
		$device = isset( $_POST['device'] ) ? sanitize_text_field( wp_unslash( $_POST['device'] ) ) : '';
		$id     = isset( $_POST['campaign_id'] ) ? sanitize_text_field( wp_unslash( $_POST['campaign_id'] ) ) : '';
		$settings = W360N_Settings::get();
		$api      = new W360N_API( (string) $settings['token'], (string) $device, ! empty( $settings['sandbox'] ) );

		if ( ! W360N_Settings::terms_accepted() ) {
			W360N_Events::log_skipped( 'campaign', $op, '', $device, __( 'Terms of use not accepted', 'notivane-order-alerts' ) );
			W360N_UI::flash( 'error', __( 'Accept the terms of use on the Connection tab first.', 'notivane-order-alerts' ) );
			wp_safe_redirect( W360N_UI::url( 'campaigns' ) );
			exit;
		}

		if ( '' === $device ) {
			W360N_UI::flash( 'error', __( 'Choose a device first.', 'notivane-order-alerts' ) );
			wp_safe_redirect( W360N_UI::url( 'campaigns' ) );
			exit;
		}

		$result = array();
		$title  = '';

		switch ( $op ) {
			case 'create':
				$body = array(
					'name'             => isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '',
					'message_content'  => isset( $_POST['message_content'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message_content'] ) ) : '',
					'daily_limit'      => isset( $_POST['daily_limit'] ) ? max( 1, min( 1000, (int) $_POST['daily_limit'] ) ) : 500,
					'min_delay_ms'     => isset( $_POST['min_delay_ms'] ) ? max( 0, (int) $_POST['min_delay_ms'] ) : 3000,
					'max_delay_ms'     => isset( $_POST['max_delay_ms'] ) ? max( 0, (int) $_POST['max_delay_ms'] ) : 7000,
					'batch_size'       => isset( $_POST['batch_size'] ) ? max( 1, min( 50, (int) $_POST['batch_size'] ) ) : 20,
					'batch_pause_min'  => isset( $_POST['batch_pause_min'] ) ? max( 0, (int) $_POST['batch_pause_min'] ) : 0,
					'send_hour_start'  => isset( $_POST['send_hour_start'] ) ? max( 0, min( 23, (int) $_POST['send_hour_start'] ) ) : 8,
					'send_hour_end'    => isset( $_POST['send_hour_end'] ) ? max( 0, min( 23, (int) $_POST['send_hour_end'] ) ) : 22,
					'variables'        => isset( $_POST['variables'] ) ? sanitize_text_field( wp_unslash( $_POST['variables'] ) ) : '',
					'campaign_type'    => isset( $_POST['campaign_type'] ) && 'promotional' === $_POST['campaign_type'] ? 'promotional' : 'transactional',
				);

				$result = $api->campaign_create( $device, $body );
				$title  = __( 'Create campaign', 'notivane-order-alerts' );

				if ( ! empty( $result['ok'] ) ) {
					W360N_Settings::count_campaign();
				}
				break;

			case 'recipients':
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each line is sanitized in the loop below.
				$lines      = isset( $_POST['recipients'] ) ? (string) wp_unslash( $_POST['recipients'] ) : '';
				$recipients = array();

				foreach ( preg_split( '/\r\n|\r|\n/', $lines ) as $line ) {
					$line = trim( $line );

					if ( '' === $line ) {
						continue;
					}

					$parts = array_map( 'trim', explode( ',', $line, 2 ) );
					$item  = array( 'phone' => preg_replace( '/\D+/', '', $parts[0] ) );

					if ( isset( $parts[1] ) && '' !== $parts[1] ) {
						$item['name'] = sanitize_text_field( $parts[1] );
					}

					if ( '' !== $item['phone'] ) {
						$recipients[] = $item;
					}
				}

				$result = $api->campaign_recipients( $device, $id, $recipients );
				$title  = __( 'Add recipients', 'notivane-order-alerts' );
				break;

			case 'status':
				$result = $api->campaign_status( $device, $id );
				$title  = __( 'Campaign status', 'notivane-order-alerts' );
				break;

			case 'start':
			case 'pause':
			case 'resume':
			case 'stop':
			case 'delete':
				$result = $api->campaign_action( $op, $device, $id );
				$title  = sprintf( /* translators: %s: action. */ __( 'Campaign %s', 'notivane-order-alerts' ), $op );
				break;
		}

		if ( empty( $result ) ) {
			W360N_UI::flash( 'error', __( 'Unknown action.', 'notivane-order-alerts' ) );
			wp_safe_redirect( W360N_UI::url( 'campaigns', array( 'device' => $device ) ) );
			exit;
		}

		W360N_UI::store_result( $title, $result );

		if ( ! empty( $result['ok'] ) ) {
			W360N_UI::flash( 'success', '' !== $result['message'] ? $result['message'] : __( 'Done.', 'notivane-order-alerts' ) );
		} else {
			W360N_UI::flash( 'error', '' !== $result['message'] ? $result['message'] : __( 'The service refused the request.', 'notivane-order-alerts' ) );
		}

		wp_safe_redirect( W360N_UI::url( 'campaigns', array( 'device' => $device ) ) );
		exit;
	}
}
