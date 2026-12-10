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

		$this->protection_notice();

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
				echo '<td>' . W360N_UI::badge( $status ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- badge() escapes its own output.

				// Counts come from the service's own answer, so a campaign never looks different here than on the platform.
				$counts = array();

				foreach ( array( 'sent' => __( 'sent', 'notivane-order-alerts' ), 'failed' => __( 'failed', 'notivane-order-alerts' ), 'total' => __( 'total', 'notivane-order-alerts' ) ) as $key => $word ) {
					if ( isset( $campaign[ $key ] ) && is_numeric( $campaign[ $key ] ) ) {
						$counts[] = (int) $campaign[ $key ] . ' ' . $word;
					}
				}

				if ( $counts ) {
					echo '<br /><span class="description">' . esc_html( implode( ' / ', $counts ) ) . '</span>';
				}

				if ( in_array( 'pause', self::actions_for( $campaign ), true ) === false && in_array( strtolower( (string) ( isset( $campaign['status'] ) ? $campaign['status'] : '' ) ), array( 'running', 'active', 'sending', 'in_progress' ), true ) ) {
					echo '<br /><span class="description">' . esc_html__( 'Every recipient was handled, but the service still shows this campaign as running.', 'notivane-order-alerts' ) . '</span>';
				}

				/*
				 * A campaign that has been running for over two minutes with nothing sent and nothing
				 * failed is almost never still working: the account protections are holding it.
				 */
				$started = isset( $campaign['started_at'] ) ? (int) $campaign['started_at'] : 0;
				$sent    = isset( $campaign['sent'] ) ? (int) $campaign['sent'] : 0;
				$failed  = isset( $campaign['failed'] ) ? (int) $campaign['failed'] : 0;
				$total   = isset( $campaign['total'] ) ? (int) $campaign['total'] : 0;

				if ( $started > 0 && $total > 0 && 0 === $sent && 0 === $failed && ( time() - $started ) > 120 ) {
					printf(
						'<br /><span class="description w360n-stalled">%1$s <a href="%2$s" target="_blank" rel="noopener noreferrer">%3$s</a></span>',
						esc_html__( 'Nothing has been sent and nothing has failed, so this campaign is most likely held by your account protections: the duplicate-send window, the number check, or the delay before the first message.', 'notivane-order-alerts' ),
						esc_url( 'https://whats360.live/user/settings' ),
						esc_html__( 'Check the protection settings', 'notivane-order-alerts' )
					);
				}

				if ( ! empty( $campaign['error'] ) && is_scalar( $campaign['error'] ) ) {
					echo '<br /><span class="description">' . esc_html( (string) $campaign['error'] ) . '</span>';
				}

				echo '</td>';
				echo '<td>' . esc_html( $kind ) . '</td>';
				echo '<td class="w360n-actions">';

				$labels = array(
					'status' => __( 'Refresh status', 'notivane-order-alerts' ),
					'start'  => __( 'Start', 'notivane-order-alerts' ),
					'pause'  => __( 'Pause', 'notivane-order-alerts' ),
					'resume' => __( 'Resume', 'notivane-order-alerts' ),
					'stop'   => __( 'Stop for good', 'notivane-order-alerts' ),
					'delete' => __( 'Delete', 'notivane-order-alerts' ),
				);

				foreach ( self::actions_for( $campaign ) as $action ) {
					$this->button( $action, $device, $id, $labels[ $action ] );
				}

				if ( in_array( 'start', self::actions_for( $campaign ), true ) ) {
					echo '<br /><span class="description">' . esc_html__( 'If it stays at zero for more than two minutes, check the duplicate-send window and the delay before the first message in your account settings.', 'notivane-order-alerts' ) . '</span>';
				}

				echo '</td></tr>';
			}

			echo '</tbody></table>';
		}

		echo '<hr />';
		echo '<h2>' . esc_html__( 'Create a campaign', 'notivane-order-alerts' ) . '</h2>';

		W360N_UI::form_open( 'w360n_campaign', 'w360n_campaign', array( 'op' => 'create' ), '', 'multipart/form-data' );

		echo '<table class="form-table" role="presentation">';

		echo '<tr><th scope="row">' . esc_html__( 'Device', 'notivane-order-alerts' ) . '</th><td>';
		W360N_UI::device_select( 'device', $device, 'w360n-new-campaign-device', '' );
		echo '</td></tr>';

		echo '<tr><th scope="row"><label for="w360n-c-name">' . esc_html__( 'Name', 'notivane-order-alerts' ) . '</label></th><td>';
		echo '<input type="text" class="regular-text" id="w360n-c-name" name="name" required /></td></tr>';

		echo '<tr><th scope="row"><label for="w360n-c-msg">' . esc_html__( 'Message', 'notivane-order-alerts' ) . '</label></th><td>';
		echo '<textarea class="large-text" rows="3" id="w360n-c-msg" name="message_content" maxlength="' . esc_attr( (string) W360N_Admin::TEMPLATE_LIMIT ) . '" required placeholder="' . esc_attr( W360N_Templates::campaign_example() ) . '"></textarea>';
		echo '<p class="description">' . esc_html__( 'Two kinds of variable. {{name}} and {{phone}} are read by the platform for every recipient, so each one gets their own name and number: leave them as they are. Everything else, like {{site_name}} or {{var1}}, is filled by the plugin before the message is sent, so no recipient ever sees a brace.', 'notivane-order-alerts' ) . '</p>';
		$w360n_groups = W360N_Templates::campaign_placeholders();
		foreach ( $w360n_groups as $w360n_group_key => $w360n_group ) {
			printf(
				'<p class="w360n-vars-title"><strong>%s</strong> — %s</p>',
				'platform' === $w360n_group_key
					? esc_html__( 'Platform variables (the platform reads them for each recipient)', 'notivane-order-alerts' )
					: esc_html__( 'Plugin variables (filled before sending)', 'notivane-order-alerts' ),
				'platform' === $w360n_group_key
					? esc_html__( 'Leave them exactly as they are. The service fills each recipient\'s own name and number.', 'notivane-order-alerts' )
					: esc_html__( 'The plugin fills them here, so no recipient ever sees a brace.', 'notivane-order-alerts' )
			);
			echo '<ul class="w360n-vars">';
			foreach ( $w360n_group as $token => $description ) {
				printf( '<li><code>%1$s</code> — %2$s</li>', esc_html( $token ), esc_html( $description ) );
			}
			echo '</ul>';
		}
		echo '</td></tr>';

		$numbers = array(
			'daily_limit'      => array( __( 'Daily limit', 'notivane-order-alerts' ), 500, 1, 1000 ),
			'min_delay_ms'     => array( __( 'Shortest delay (ms)', 'notivane-order-alerts' ), 3000, 0, 600000 ),
			'max_delay_ms'     => array( __( 'Longest delay (ms)', 'notivane-order-alerts' ), 7000, 0, 600000 ),
			'batch_size'       => array( __( 'Batch size', 'notivane-order-alerts' ), 20, 1, 50 ),
			'batch_pause_min'  => array( __( 'Batch pause, shortest (the service reads this number itself)', 'notivane-order-alerts' ), 0, 0, 1440 ),
			'batch_pause_max'  => array( __( 'Batch pause, longest (the service reads this number itself)', 'notivane-order-alerts' ), 300, 0, 1440 ),
			'rate_limit_global'    => array( __( 'Message rate limit, all campaigns', 'notivane-order-alerts' ), 15, 0, 1000 ),
			'rate_limit_per_device' => array( __( 'Message rate limit, per device', 'notivane-order-alerts' ), 10, 0, 1000 ),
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

		echo '<tr><th scope="row"><label for="w360n-c-when">' . esc_html__( 'Start', 'notivane-order-alerts' ) . '</label></th><td>';
		echo '<input type="datetime-local" id="w360n-c-when" name="scheduled_at_local" />';
		echo '<p class="description">' . esc_html__( 'Leave it empty to start as soon as you press start. A date and time here is read in the timezone below and sent to the service as a Unix timestamp, which is the only form it accepts.', 'notivane-order-alerts' ) . '</p></td></tr>';

		echo '<tr><th scope="row"><label for="w360n-c-excl">' . esc_html__( 'Excluded numbers', 'notivane-order-alerts' ) . '</label></th><td>';
		echo '<input type="text" class="regular-text" id="w360n-c-excl" name="exclusions" placeholder="201000000000, 201000000001" />';
		echo '<p class="description">' . esc_html__( 'Optional. Numbers the campaign must never message, separated by commas.', 'notivane-order-alerts' ) . '</p></td></tr>';

		echo '<tr><th scope="row"><label for="w360n-c-cv">' . esc_html__( 'Content variants', 'notivane-order-alerts' ) . '</label></th><td>';
		echo '<textarea class="large-text code" rows="2" id="w360n-c-cv" name="content_variants">[]</textarea>';
		echo '<p class="description">' . esc_html__( 'The service stores this as JSON text and its own panel writes the variants. Leave the empty list unless you know the shape the service expects.', 'notivane-order-alerts' ) . '</p></td></tr>';

		echo '<tr><th scope="row">' . esc_html__( 'Keep in inbox', 'notivane-order-alerts' ) . '</th><td>';
		echo '<label><input type="checkbox" checked disabled /> ' . esc_html__( 'Campaign messages are kept in the inbox', 'notivane-order-alerts' ) . '</label>';
		echo '<p class="description">' . esc_html__( 'The service keeps campaign messages in the inbox. Sending the opposite value was tested and the service still stored it as kept, so this is shown rather than offered as a switch.', 'notivane-order-alerts' ) . '</p></td></tr>';

		echo '<tr><th scope="row"><label for="w360n-c-vars">' . esc_html__( 'Variables', 'notivane-order-alerts' ) . '</label></th><td>';
		echo '<input type="text" class="regular-text" id="w360n-c-vars" name="variables" placeholder="name=value, city=Cairo" />';
		echo '<p class="description">' . esc_html__( 'Optional placeholder values, as name=value pairs separated by commas, for example name=منى, city=Cairo. site_name and site_url are filled from the site without being listed here.', 'notivane-order-alerts' ) . '</p></td></tr>';

		/*
		 * The service takes a public URL, not a file: media_url plus media_type.
		 * A file is uploaded to the media library here and its direct address is
		 * what travels. The service does not check the address, so a wrong one
		 * reaches the customer as a broken attachment, which is why the type, the
		 * size and the public reach of the address are all checked before saving.
		 */
		echo '<tr><th scope="row"><label for="w360n-c-media">' . esc_html__( 'Attachment', 'notivane-order-alerts' ) . '</label></th><td>';
		echo '<input type="file" id="w360n-c-media" name="campaign_media" accept="image/*,video/*,audio/*,application/pdf" />';
		echo '<p class="description">' . esc_html__( 'Optional. The file is added to the media library and its public address is sent with the campaign. Limits: image 5 MB, audio or video 16 MB, document 100 MB.', 'notivane-order-alerts' ) . '</p>';
		echo '<p><label for="w360n-c-media-url">' . esc_html__( 'Or a public address', 'notivane-order-alerts' ) . '</label> ';
		echo '<input type="url" class="regular-text" id="w360n-c-media-url" name="campaign_media_url" placeholder="https://example.com/file.pdf" /></p>';
		echo '<p class="description">' . esc_html__( 'An address that is reachable from the internet. A local or private address is refused, because the service cannot download it.', 'notivane-order-alerts' ) . '</p></td></tr>';

		echo '<tr><th scope="row"><label for="w360n-c-type">' . esc_html__( 'Campaign type', 'notivane-order-alerts' ) . '</label></th><td>';
		echo '<select id="w360n-c-type" name="campaign_type">';
		printf( '<option value="transactional">%s</option>', esc_html__( 'Transactional', 'notivane-order-alerts' ) );
		printf( '<option value="promotional">%s</option>', esc_html__( 'Promotional', 'notivane-order-alerts' ) );
		echo '</select></td></tr>';

		echo '<tr><th scope="row"><label for="w360n-c-tz">' . esc_html__( 'Timezone', 'notivane-order-alerts' ) . '</label></th><td>';
		printf( '<input type="text" class="regular-text" id="w360n-c-tz" name="timezone" value="%s" />', esc_attr( self::site_timezone() ) );
		echo '<p class="description">' . esc_html__( 'The send hours above are read in this timezone on the service, the same way the service panel reads them.', 'notivane-order-alerts' ) . '</p></td></tr>';

		echo '<tr><th scope="row">' . esc_html__( 'Account protections', 'notivane-order-alerts' ) . '</th><td>';
		echo '<label><input type="checkbox" name="bypass_all_protection" value="1" /> ' . esc_html__( 'Ask the service to ignore its protections for this campaign', 'notivane-order-alerts' ) . '</label>';
		echo '<p class="description">' . esc_html__( 'This is the panel switch that drops the duplicate-send window, the number check, the failure stop and the content variations for one campaign. The service currently ignores the field when a campaign is created through the API, so treat it as a request, not a guarantee: if the campaign stays at zero, change the protection settings on the account.', 'notivane-order-alerts' ) . '</p></td></tr>';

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
	 * The actions that make sense for one campaign, from the status the service reports.
	 *
	 * @param array $campaign One row of the service's campaign list.
	 * @return string[]
	 */
	private static function actions_for( array $campaign ) {
		$status = isset( $campaign['status'] ) ? strtolower( (string) $campaign['status'] ) : '';
		$total  = isset( $campaign['total'] ) ? (int) $campaign['total'] : 0;
		$done   = ( isset( $campaign['sent'] ) ? (int) $campaign['sent'] : 0 ) + ( isset( $campaign['failed'] ) ? (int) $campaign['failed'] : 0 ) + ( isset( $campaign['skipped'] ) ? (int) $campaign['skipped'] : 0 );

		if ( in_array( $status, array( 'running', 'active', 'sending', 'in_progress' ), true ) ) {
			// Everyone was already handled but the service still says running: only closing it makes sense.
			return ( $total > 0 && $done >= $total ) ? array( 'status', 'stop' ) : array( 'status', 'pause', 'stop' );
		}

		if ( in_array( $status, array( 'paused', 'pause' ), true ) ) {
			return array( 'status', 'resume', 'stop' );
		}

		if ( in_array( $status, array( 'draft', 'created', 'new', 'ready', 'pending', 'scheduled' ), true ) ) {
			return array( 'status', 'start', 'delete' );
		}

		if ( in_array( $status, array( 'completed', 'complete', 'finished', 'done', 'stopped', 'cancelled', 'canceled', 'failed', 'blocked' ), true ) ) {
			return array( 'status', 'delete' );
		}

		// A status this plugin does not know: offer only the safe ways out.
		return array( 'status', 'stop', 'delete' );
	}

	/**
	 * Whether a status result says the campaign is still running but has nothing left to do.
	 *
	 * @param array $result Result of W360N_API::campaign_status().
	 * @return bool
	 */
	private static function is_finished_but_running( array $result ) {
		$map = array();

		foreach ( ( isset( $result['fields'] ) && is_array( $result['fields'] ) ) ? $result['fields'] : array() as $pair ) {
			if ( is_array( $pair ) && isset( $pair[0] ) ) {
				$map[ (string) preg_replace( '/^campaign\./', '', (string) $pair[0] ) ] = isset( $pair[1] ) ? (string) $pair[1] : '';
			}
		}

		$status = isset( $map['status'] ) ? strtolower( $map['status'] ) : '';
		$total  = isset( $map['total'] ) ? (int) $map['total'] : 0;
		$done   = ( isset( $map['sent'] ) ? (int) $map['sent'] : 0 ) + ( isset( $map['failed'] ) ? (int) $map['failed'] : 0 ) + ( isset( $map['skipped'] ) ? (int) $map['skipped'] : 0 );

		return in_array( $status, array( 'running', 'active', 'sending' ), true ) && $total > 0 && $done >= $total;
	}

	/**
	 * The account settings on the service that decide whether a campaign sends at all.
	 *
	 * None of these has an endpoint, so the plugin can only point at them.
	 *
	 * @return array
	 */
	private static function protection_settings() {
		return array(
			array(
				__( 'Duplicate-send window', 'notivane-order-alerts' ),
				__( 'While it is on, one number receives at most one message in the period, even from different campaigns. The campaign is accepted, stays at zero and reports no failure at all.', 'notivane-order-alerts' ),
			),
			array(
				__( 'Number check before the campaign starts', 'notivane-order-alerts' ),
				__( 'Numbers that are not on WhatsApp are excluded without a word.', 'notivane-order-alerts' ),
			),
			array(
				__( 'Skip unknown numbers', 'notivane-order-alerts' ),
				__( 'Any number the device has never talked to is skipped instead of sent, which is how error 463 is avoided.', 'notivane-order-alerts' ),
			),
			array(
				__( 'Delay before the first message', 'notivane-order-alerts' ),
				__( '60 seconds by default, with a random addition, so a healthy campaign can sit at zero for up to two minutes before the first message leaves.', 'notivane-order-alerts' ),
			),
			array(
				__( 'Stop after N failures in a row', 'notivane-order-alerts' ),
				__( 'The campaign stops itself after this many consecutive failures.', 'notivane-order-alerts' ),
			),
			array(
				__( 'Media hash, typing and message-content variations', 'notivane-order-alerts' ),
				__( 'These shape how a send looks rather than block it: an invisible marker in media, the typing indicator, and invisible characters between words. The message that arrives is not byte-for-byte the text that was sent.', 'notivane-order-alerts' ),
			),
		);
	}

	/**
	 * The site timezone, as the service expects it.
	 *
	 * @return string
	 */
	private static function site_timezone() {
		$tz = wp_timezone_string();

		return '' !== $tz ? $tz : 'Africa/Cairo';
	}

	/**
	 * The fixed notice at the top of the tab, collapsible once the user has read it.
	 *
	 * @return void
	 */
	private function protection_notice() {
		$closed = 'closed' === get_user_meta( get_current_user_id(), 'w360n_campaign_notice', true );
		$url    = 'https://whats360.live/user/settings';

		if ( $closed ) {
			W360N_UI::form_open( 'w360n_campaign', 'w360n_campaign', array( 'op' => 'notice_on' ), 'w360n-notice-reopen' );
			echo '<p><button type="submit" class="button-link">' . esc_html__( 'Show the account protection notice again', 'notivane-order-alerts' ) . '</button></p>';
			echo '</form>';
			return;
		}

		echo '<div class="notice notice-warning w360n-protection-notice">';
		echo '<p><strong>' . esc_html__( 'Before you start a campaign: your WhatsApp 360 account has protection settings that decide whether it sends, and they are not part of this plugin.', 'notivane-order-alerts' ) . '</strong></p>';
		echo '<p>' . esc_html__( 'The most important one is the duplicate-send window. While it is on, a number receives at most one message in the period, even from different campaigns, and the campaign is accepted, stays at zero and reports no failure at all.', 'notivane-order-alerts' ) . '</p>';
		echo '<ul class="w360n-protection-list">';
		foreach ( self::protection_settings() as $row ) {
			printf(
				'<li><strong>%1$s</strong> %2$s <a href="%3$s" target="_blank" rel="noopener noreferrer">%4$s</a></li>',
				esc_html( $row[0] ),
				esc_html( $row[1] ),
				esc_url( $url ),
				esc_html__( 'Change it in the account settings', 'notivane-order-alerts' )
			);
		}
		echo '</ul>';
		printf(
			'<p>%1$s <a href="%2$s" target="_blank" rel="noopener noreferrer">%2$s</a></p>',
			esc_html__( 'These settings have no endpoint: change them on the account itself, in the protection section of the settings page on whats360.live.', 'notivane-order-alerts' ),
			esc_url( $url )
		);
		W360N_UI::form_open( 'w360n_campaign', 'w360n_campaign', array( 'op' => 'notice_off' ), 'w360n-notice-close' );
		echo '<p><button type="submit" class="button">' . esc_html__( 'I have read it, hide this notice', 'notivane-order-alerts' ) . '</button></p>';
		echo '</form>';
		echo '</div>';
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

		if ( 'notice_off' === $op || 'notice_on' === $op ) {
			update_user_meta( get_current_user_id(), 'w360n_campaign_notice', 'notice_off' === $op ? 'closed' : 'open' );
			wp_safe_redirect( W360N_UI::url( 'campaigns' ) );
			exit;
		}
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
				/*
				 * The timezone field is typed by hand, so it is checked against the
				 * list PHP knows before it is used: an unknown name would make
				 * DateTimeZone throw and leave the screen blank instead of saving.
				 */
				$tz_input = isset( $_POST['timezone'] ) ? trim( (string) wp_unslash( $_POST['timezone'] ) ) : '';
				$timezone = '' === $tz_input ? self::site_timezone() : $tz_input;

				if ( ! in_array( $timezone, timezone_identifiers_list(), true ) && 'UTC' !== $timezone && ! preg_match( '/^[+-]\d{2}:\d{2}$/', $timezone ) ) {
					W360N_UI::flash( 'error', __( 'The timezone could not be read, so nothing was created. Use a name like Africa/Cairo or Asia/Riyadh.', 'notivane-order-alerts' ) );
					wp_safe_redirect( W360N_UI::url( 'campaigns' ) );
					exit;
				}

				/*
				 * A campaign message is a message, so it carries the same ceiling as
				 * a template, enforced here and not only in the browser: the field
				 * has a maxlength, and a form posted without one is refused rather
				 * than stored and sent.
				 */
				$campaign_text = isset( $_POST['message_content'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message_content'] ) ) : '';

				if ( mb_strlen( $campaign_text ) > W360N_Admin::TEMPLATE_LIMIT ) {
					$campaign_name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';

					W360N_Events::log_skipped(
						'campaigns',
						'create',
						$campaign_name,
						'',
						sprintf(
							/* translators: %s: maximum number of characters. */
							__( 'The campaign message is longer than %s characters, so the campaign was not created. A campaign message carries the same ceiling as a template.', 'notivane-order-alerts' ),
							number_format_i18n( W360N_Admin::TEMPLATE_LIMIT )
						)
					);

					W360N_UI::flash( 'error', sprintf(
						/* translators: %s: maximum number of characters. */
						__( 'The message is longer than %s characters, so nothing was created. Shorten it and try again.', 'notivane-order-alerts' ),
						number_format_i18n( W360N_Admin::TEMPLATE_LIMIT )
					) );

					wp_safe_redirect( W360N_UI::url( 'campaigns' ) );
					exit;
				}

				$body = array(
					'name'             => isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '',
					'message_content'  => W360N_Templates::fill_variables( $campaign_text, isset( $_POST['variables'] ) ? sanitize_text_field( wp_unslash( $_POST['variables'] ) ) : '', '', '', true ),
					'daily_limit'      => isset( $_POST['daily_limit'] ) ? max( 1, min( 1000, (int) $_POST['daily_limit'] ) ) : 500,
					'min_delay_ms'     => isset( $_POST['min_delay_ms'] ) ? max( 0, min( 600000, (int) $_POST['min_delay_ms'] ) ) : 3000,
					'max_delay_ms'     => isset( $_POST['max_delay_ms'] ) ? max( 0, min( 600000, (int) $_POST['max_delay_ms'] ) ) : 7000,
					'batch_size'       => isset( $_POST['batch_size'] ) ? max( 1, min( 50, (int) $_POST['batch_size'] ) ) : 20,
					'batch_pause_min'  => isset( $_POST['batch_pause_min'] ) ? max( 0, min( 1440, (int) $_POST['batch_pause_min'] ) ) : 0,
					'send_hour_start'  => isset( $_POST['send_hour_start'] ) ? max( 0, min( 23, (int) $_POST['send_hour_start'] ) ) : 8,
					'send_hour_end'    => isset( $_POST['send_hour_end'] ) ? max( 0, min( 23, (int) $_POST['send_hour_end'] ) ) : 22,
					'variables'        => isset( $_POST['variables'] ) ? sanitize_text_field( wp_unslash( $_POST['variables'] ) ) : '',
					'batch_pause_max'  => isset( $_POST['batch_pause_max'] ) ? max( 0, min( 1440, (int) $_POST['batch_pause_max'] ) ) : 300,
					'rate_limit_global' => isset( $_POST['rate_limit_global'] ) ? max( 0, min( 1000, (int) $_POST['rate_limit_global'] ) ) : 15,
					'rate_limit_per_device' => isset( $_POST['rate_limit_per_device'] ) ? max( 0, min( 1000, (int) $_POST['rate_limit_per_device'] ) ) : 10,
					'campaign_type'    => isset( $_POST['campaign_type'] ) && 'promotional' === $_POST['campaign_type'] ? 'promotional' : 'transactional',
					'timezone'         => $timezone,
				);

				/*
				 * Each number is capped on its own above, which leaves pairs that
				 * contradict each other: a shortest delay longer than the longest,
				 * a pause that opens wider than it closes, a sending window that
				 * ends before it starts. A campaign like that would reach the
				 * service and fail there with nothing to explain it, so it is
				 * refused here with the reason.
				 */
				$mismatch = '';

				if ( $body['min_delay_ms'] > $body['max_delay_ms'] ) {
					$mismatch = __( 'Rejected: the shortest delay is longer than the longest delay, so nothing was created. Make the shortest delay smaller than the longest one.', 'notivane-order-alerts' );
				} elseif ( $body['batch_pause_min'] > $body['batch_pause_max'] ) {
					$mismatch = __( 'Rejected: the shortest pause between batches is longer than the longest pause, so nothing was created. Make the shortest pause smaller than the longest one.', 'notivane-order-alerts' );
				}

				/*
				 * The sending hours are a circular window, not a straight one:
				 * 20 to 6 is a night window that runs past midnight, so a start
				 * later than the end is valid and is not refused. Two things are
				 * still refused, because the two boxes cap themselves silently
				 * and a window that says nothing is not a window: an hour outside
				 * 0 to 23, and a start equal to the end.
				 */
				$raw_start = isset( $_POST['send_hour_start'] ) ? (int) wp_unslash( $_POST['send_hour_start'] ) : (int) $body['send_hour_start']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cast to an integer on the spot.
				$raw_end   = isset( $_POST['send_hour_end'] ) ? (int) wp_unslash( $_POST['send_hour_end'] ) : (int) $body['send_hour_end']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cast to an integer on the spot.

				if ( '' === $mismatch ) {
					if ( $raw_start < 0 || $raw_start > 23 || $raw_end < 0 || $raw_end > 23 ) {
						$mismatch = __( 'Rejected: the sending window has an hour outside 0 to 23, so nothing was created. Pick an hour between 0 and 23.', 'notivane-order-alerts' );
					} elseif ( $raw_start === $raw_end ) {
						$mismatch = __( 'Rejected: the sending window starts and ends at the same hour, so nothing was created. Pick a start and an end that differ.', 'notivane-order-alerts' );
					}
				}

				if ( '' !== $mismatch ) {
					W360N_Events::log_skipped( 'campaign', 'create', (string) $body['message_content'], $device, $mismatch );
					W360N_UI::flash( 'error', $mismatch );
					wp_safe_redirect( W360N_UI::url( 'campaigns' ) );
					exit;
				}

				// The service reads the send hours in this timezone, so one always travels with the campaign.
				if ( ! empty( $_POST['bypass_all_protection'] ) ) {
					$body['bypass_all_protection'] = 1;
				}

				// A campaign always goes out with a name: an empty field becomes the date and the running count.
				if ( '' === trim( $body['name'] ) ) {
					$body['name'] = sprintf( /* translators: 1: date and time, 2: number of campaigns created from this site so far. */ __( 'Campaign %1$s #%2$d', 'notivane-order-alerts' ), wp_date( 'Y-m-d H:i' ), ( isset( W360N_Settings::usage()['campaigns'] ) ? (int) W360N_Settings::usage()['campaigns'] : 0 ) + 1 );
				}

				$schedule = isset( $_POST['scheduled_at_local'] ) ? trim( (string) wp_unslash( $_POST['scheduled_at_local'] ) ) : '';

				if ( '' !== $schedule ) {
					try {
						$zone = new DateTimeZone( $body['timezone'] );
					} catch ( Exception $e ) {
						$zone = wp_timezone();
					}

					$when = DateTime::createFromFormat( 'Y-m-d\TH:i', $schedule, $zone );

					if ( ! $when ) {
						W360N_UI::flash( 'error', __( 'The start time could not be read. Use the date and time picker.', 'notivane-order-alerts' ) );
						wp_safe_redirect( W360N_UI::url( 'campaigns' ) );
						exit;
					}

					if ( $when->getTimestamp() <= time() ) {
						W360N_UI::flash( 'error', __( 'The start time is in the past. Pick a time in the future, or leave it empty to start at once.', 'notivane-order-alerts' ) );
						wp_safe_redirect( W360N_UI::url( 'campaigns' ) );
						exit;
					}

					$body['scheduled_at'] = $when->getTimestamp();
				}

				$excluded = isset( $_POST['exclusions'] ) ? trim( (string) wp_unslash( $_POST['exclusions'] ) ) : '';

				if ( '' !== $excluded ) {
					$numbers_only = array();

					foreach ( preg_split( '/[,\s]+/', $excluded ) as $maybe ) {
						$digits = preg_replace( '/[^0-9]/', '', (string) $maybe );

						if ( '' !== $digits ) {
							$numbers_only[] = $digits;
						}
					}

					if ( $numbers_only ) {
						$body['exclusions'] = implode( ',', $numbers_only );
					}
				}

				$variants = isset( $_POST['content_variants'] ) ? trim( (string) wp_unslash( $_POST['content_variants'] ) ) : '';

				if ( '' !== $variants ) {
					json_decode( $variants );

					if ( JSON_ERROR_NONE !== json_last_error() ) {
						W360N_UI::flash( 'error', __( 'Content variants must be JSON text. Leave the empty list if you are not sure.', 'notivane-order-alerts' ) );
						wp_safe_redirect( W360N_UI::url( 'campaigns' ) );
						exit;
					}

					$body['content_variants'] = $variants;
				}

				/*
				 * The message is judged before the file is touched. Uploading first
				 * left an attachment in the media library for every campaign that was
				 * then refused, with nothing pointing at it. The file that would come
				 * with the campaign is what the checks below look at, and it is
				 * uploaded only once the message has passed.
				 */
				$has_file = isset( $_FILES['campaign_media']['name'] ) && '' !== (string) $_FILES['campaign_media']['name']
					&& isset( $_FILES['campaign_media']['error'] ) && UPLOAD_ERR_NO_FILE !== (int) $_FILES['campaign_media']['error'];

				$has_url = isset( $_POST['campaign_media_url'] ) && '' !== trim( (string) wp_unslash( $_POST['campaign_media_url'] ) );

				/*
				 * The same check the event path and the Send screen make, made here
				 * before a campaign leaves the site: a campaign whose text is one
				 * variable with no value, or a variable that was never filled, would
				 * reach every recipient with nothing in it, and the service answers
				 * such a request with success. A campaign of media only is allowed,
				 * because its message is the picture or the file, so an empty text
				 * passes when a file or an address comes with it.
				 */
				$raw_content = isset( $_POST['message_content'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message_content'] ) ) : '';
				$problem     = W360N_Templates::problem( (string) $body['message_content'], $raw_content );

				if ( 'empty' === $problem && ( $has_file || $has_url ) ) {
					$problem = '';
				}

				if ( '' !== $problem ) {
					if ( 'unresolved' === $problem ) {
						$why  = __( 'Rejected: the campaign message still holds a variable that was never filled, so nothing was created.', 'notivane-order-alerts' );
						$note = __( 'One of the variables in the campaign message has no value. Fill it, or remove it, then create the campaign again.', 'notivane-order-alerts' );
					} elseif ( 'only_variables' === $problem ) {
						$why  = __( 'Rejected: the campaign message is made of variables only, so it would say nothing once they were filled, and nothing was created.', 'notivane-order-alerts' );
						$note = __( 'The campaign message is one or more variables with no words of their own, so every recipient would get a bare value. Write the words you want them to read.', 'notivane-order-alerts' );
					} elseif ( 'no_words' === $problem ) {
						$why  = __( 'Rejected: the campaign message has no words in it, so nothing was created.', 'notivane-order-alerts' );
						$note = __( 'What is left of the campaign message is punctuation or spaces only. Write the words you want the recipients to read.', 'notivane-order-alerts' );
					} else {
						$why  = __( 'Rejected: the campaign message is empty, so nothing was created.', 'notivane-order-alerts' );
						$note = __( 'A campaign needs a message or a file. Write the text you want the recipients to receive.', 'notivane-order-alerts' );
					}

					W360N_Events::log_skipped( 'campaign', 'create', (string) $body['message_content'], $device, $why );
					W360N_UI::flash( 'error', $note );
					wp_safe_redirect( W360N_UI::url( 'campaigns' ) );
					exit;
				}

				$media = self::resolve_media();

				if ( is_wp_error( $media ) ) {
					/*
					 * The reason is written on the campaign screen where the other
					 * attachment errors appear, and the same reason and its code go
					 * to the log, so a host problem is not read as a bad link.
					 */
					W360N_Events::log_skipped(
						'campaign',
						'create',
						(string) $body['message_content'],
						$device,
						sprintf( '%1$s (%2$s)', $media->get_error_message(), $media->get_error_code() )
					);
					W360N_UI::flash( 'error', $media->get_error_message() );
					wp_safe_redirect( W360N_UI::url( 'campaigns' ) );
					exit;
				}

				if ( $media ) {
					$body['media_type'] = $media['media_type'];
					$body['media_url']  = $media['media_url'];
				}

				$result = $api->campaign_create( $device, $body );
				$title  = __( 'Create campaign', 'notivane-order-alerts' );

				if ( ! empty( $result['ok'] ) ) {
					W360N_Settings::count_campaign();
				} elseif ( $media && ! empty( $media['id'] ) ) {
					/*
					 * The file was stored for a campaign that was never created, so
					 * nothing points at it any more. Only a failed create removes it:
					 * a campaign that exists keeps the file it uses.
					 */
					wp_delete_attachment( (int) $media['id'], true );
				}
				break;

			case 'recipients':
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each line is sanitized in the loop below.
				$lines      = isset( $_POST['recipients'] ) ? (string) wp_unslash( $_POST['recipients'] ) : '';
				$recipients = array();
				$skipped    = 0;
				$fallback   = W360N_Templates::name_fallback();

				foreach ( preg_split( '/\r\n|\r|\n/', $lines ) as $line ) {
					$line = trim( $line );

					if ( '' === $line ) {
						continue;
					}

					$parts = array_map( 'trim', explode( ',', $line, 2 ) );
					$jid   = W360N_API::to_jid( $parts[0] );

					// A local number (01030741766) becomes international using the country code in the settings.
					if ( '' === $jid ) {
						++$skipped;
						continue;
					}

					$item = array( 'phone' => substr( $jid, 0, strpos( $jid, '@' ) ) );
					$name = isset( $parts[1] ) ? sanitize_text_field( $parts[1] ) : '';

					// An empty name must not leave a literal {name} in the message, so it gets the same fallback as {customer_name}.
					$item['name'] = '' !== $name ? $name : $fallback;
					$recipients[] = $item;
				}

				if ( ! $recipients ) {
					W360N_UI::flash( 'error', __( 'No valid phone number was found, so nothing was sent to the service. Write one recipient per line, like 201012345678 or 01012345678, optionally followed by a comma and a name.', 'notivane-order-alerts' ) );
					wp_safe_redirect( W360N_UI::url( 'campaigns', array( 'device' => $device ) ) );
					exit;
				}

				$result = $api->campaign_recipients( $device, $id, $recipients );
				$title  = __( 'Add recipients', 'notivane-order-alerts' );
				break;

			case 'status':
				$result = $api->campaign_status( $device, $id );
				$title  = __( 'Campaign status', 'notivane-order-alerts' );

				// Read only. Nothing here changes a campaign: stopping is an explicit button the user presses.
				if ( ! empty( $result['ok'] ) && self::is_finished_but_running( $result ) ) {
					$title = __( 'Campaign status (every recipient was handled, but the service still reports it as running; nothing was changed)', 'notivane-order-alerts' );
				}
				break;

			case 'start':
			case 'pause':
			case 'resume':
			case 'stop':
			case 'delete':
				// The service answers "stopped" even for an id it does not know, so ask it first and refuse here.
				$current = $api->campaign_status( $device, $id );

				if ( empty( $current['ok'] ) ) {
					$reason = '' !== $current['error'] ? $current['error'] : $current['message'];
					$result = $current;
					$result['message'] = sprintf( /* translators: %s: reason from the service. */ __( 'Nothing was changed. The service could not find this campaign: %s', 'notivane-order-alerts' ), $reason );
					$title  = __( 'Campaign action refused', 'notivane-order-alerts' );
					break;
				}

				$known  = isset( $current['body']['campaign'] ) && is_array( $current['body']['campaign'] ) ? $current['body']['campaign'] : array();

				if ( $known && ! in_array( $op, self::actions_for( $known ), true ) ) {
					$result            = $current;
					$result['ok']      = false;
					$result['message'] = sprintf( /* translators: 1: action, 2: campaign status. */ __( 'Nothing was changed. "%1$s" is not possible while the campaign is "%2$s".', 'notivane-order-alerts' ), $op, isset( $known['status'] ) ? (string) $known['status'] : '' );
					$title             = __( 'Campaign action refused', 'notivane-order-alerts' );
					break;
				}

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
			$done = '' !== $result['message'] ? $result['message'] : __( 'Done.', 'notivane-order-alerts' );

			if ( ! empty( $skipped ) ) {
				/* translators: %d: number of phone numbers left out. */
				$done .= ' ' . sprintf( __( '%d number(s) were not valid and were left out.', 'notivane-order-alerts' ), (int) $skipped );
			}

			W360N_UI::flash( 'success', $done );
		} else {
			$why = '' !== $result['message'] ? $result['message'] : ( ! empty( $result['error'] ) ? (string) $result['error'] : __( 'The service refused the request.', 'notivane-order-alerts' ) );
			W360N_UI::flash( 'error', $why );
		}

		wp_safe_redirect( W360N_UI::url( 'campaigns', array( 'device' => $device ) ) );
		exit;
	}

	/**
	 * Turn the posted attachment into the two fields the service reads.
	 *
	 * @return array|WP_Error|null Array with media_type and media_url, null when
	 *                             no attachment was posted, WP_Error on refusal.
	 */
	private static function resolve_media() {
		$limits = array(
			'image'    => 5 * MB_IN_BYTES,
			'audio'    => 16 * MB_IN_BYTES,
			'video'    => 16 * MB_IN_BYTES,
			'document' => 100 * MB_IN_BYTES,
		);

		$file = isset( $_FILES['campaign_media'] ) ? $_FILES['campaign_media'] : array();

		if ( ! empty( $file['name'] ) && isset( $file['error'] ) && UPLOAD_ERR_NO_FILE !== (int) $file['error'] ) {
			if ( UPLOAD_ERR_OK !== (int) $file['error'] ) {
				return new WP_Error( 'w360n_media_upload', __( 'The file did not finish uploading. Try again.', 'notivane-order-alerts' ) );
			}

			$check = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'] );

			if ( empty( $check['type'] ) ) {
				return new WP_Error( 'w360n_media_type', __( 'This file type is not accepted. Use an image, a video, an audio file or a PDF.', 'notivane-order-alerts' ) );
			}

			$mime  = (string) $check['type'];
			$group = self::media_group( $mime );

			if ( '' === $group ) {
				return new WP_Error( 'w360n_media_type', __( 'This file type is not accepted. Use an image, a video, an audio file or a PDF.', 'notivane-order-alerts' ) );
			}

			if ( (int) $file['size'] > $limits[ $group ] ) {
				$labels = array(
					'image'    => __( 'an image', 'notivane-order-alerts' ),
					'video'    => __( 'a video', 'notivane-order-alerts' ),
					'audio'    => __( 'an audio file', 'notivane-order-alerts' ),
					'document' => __( 'a document', 'notivane-order-alerts' ),
				);

				return new WP_Error(
					'w360n_media_size',
					sprintf(
						/* translators: 1: the kind of file, 2: the size limit. */
						__( 'The file is too large: %1$s may be at most %2$s.', 'notivane-order-alerts' ),
						$labels[ $group ],
						size_format( $limits[ $group ] )
					)
				);
			}

			$stored = self::store_attachment( (string) $file['tmp_name'], (string) $file['name'] );

			if ( is_wp_error( $stored ) ) {
				return $stored;
			}

			$public = W360N_Media_URL::check_public_url( $stored['url'] );

			if ( is_wp_error( $public ) ) {
				/*
				 * The file was stored for a campaign that will not be created, so
				 * nothing points at it any more. Removing it here is the same rule as
				 * the failed create below: a campaign that does not exist leaves no
				 * attachment behind.
				 */
				if ( ! empty( $stored['id'] ) ) {
					wp_delete_attachment( (int) $stored['id'], true );
				}

				return $public;
			}

			return array(
				'media_type' => $group,
				'media_url'  => $stored['url'],
				'id'         => isset( $stored['id'] ) ? (int) $stored['id'] : 0,
			);
		}

		$url = isset( $_POST['campaign_media_url'] ) ? trim( (string) wp_unslash( $_POST['campaign_media_url'] ) ) : '';

		if ( '' === $url ) {
			return null;
		}

		$url = esc_url_raw( $url );

		if ( '' === $url ) {
			return new WP_Error( 'w360n_media_url', __( 'That is not a valid address.', 'notivane-order-alerts' ) );
		}

		$public = W360N_Media_URL::check_public_url( $url );

		if ( is_wp_error( $public ) ) {
			return $public;
		}

		$path = (string) wp_parse_url( $url, PHP_URL_PATH );
		$ext  = strtolower( (string) pathinfo( $path, PATHINFO_EXTENSION ) );
		$map  = array(
			'jpg'  => 'image',
			'jpeg' => 'image',
			'png'  => 'image',
			'gif'  => 'image',
			'webp' => 'image',
			'mp4'  => 'video',
			'3gp'  => 'video',
			'mov'  => 'video',
			'mp3'  => 'audio',
			'ogg'  => 'audio',
			'm4a'  => 'audio',
			'aac'  => 'audio',
			'pdf'  => 'document',
			'doc'  => 'document',
			'docx' => 'document',
			'xls'  => 'document',
			'xlsx' => 'document',
			'ppt'  => 'document',
			'pptx' => 'document',
			'txt'  => 'document',
		);

		if ( ! isset( $map[ $ext ] ) ) {
			return new WP_Error( 'w360n_media_type', __( 'The address must end with a known file extension: an image, a video, an audio file or a PDF.', 'notivane-order-alerts' ) );
		}

		return array(
			'media_type' => $map[ $ext ],
			'media_url'  => $url,
		);
	}

	/**
	 * Which of the service's media kinds a mime type belongs to.
	 *
	 * @param string $mime Mime type.
	 * @return string image, video, audio, document, or an empty string.
	 */
	private static function media_group( $mime ) {
		$mime = strtolower( (string) $mime );

		if ( 0 === strpos( $mime, 'image/' ) ) {
			return 'image';
		}

		if ( 0 === strpos( $mime, 'video/' ) ) {
			return 'video';
		}

		if ( 0 === strpos( $mime, 'audio/' ) ) {
			return 'audio';
		}

		if ( in_array( $mime, array( 'application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/vnd.ms-powerpoint', 'application/vnd.openxmlformats-officedocument.presentationml.presentation', 'text/plain' ), true ) ) {
			return 'document';
		}

		return '';
	}


	/**
	 * Put a file in the media library and give back its address.
	 *
	 * A sideload is used rather than media_handle_upload so the same code runs
	 * whether the file arrives from the browser or from a test in the same
	 * request; the browser part itself is WordPress core.
	 *
	 * @param string $tmp_path  Path to the file on disk.
	 * @param string $file_name The name the file should keep.
	 * @return array|WP_Error Array with id, url and type.
	 */
	private static function store_attachment( $tmp_path, $file_name ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$file_array = array(
			'name'     => $file_name,
			'tmp_name' => $tmp_path,
		);

		$moved = wp_handle_sideload(
			$file_array,
			array(
				'test_form' => false,
				'test_type' => true,
			)
		);

		if ( ! empty( $moved['error'] ) ) {
			return new WP_Error( 'w360n_media_upload', (string) $moved['error'] );
		}

		$attachment_id = wp_insert_attachment(
			array(
				'post_mime_type' => isset( $moved['type'] ) ? $moved['type'] : '',
				'post_title'     => sanitize_file_name( $file_name ),
				'post_status'    => 'inherit',
			),
			$moved['file']
		);

		if ( is_wp_error( $attachment_id ) || ! $attachment_id ) {
			return new WP_Error( 'w360n_media_upload', __( 'The file was saved but could not be added to the media library.', 'notivane-order-alerts' ) );
		}

		wp_update_attachment_metadata( $attachment_id, wp_generate_attachment_metadata( $attachment_id, $moved['file'] ) );

		$url = wp_get_attachment_url( $attachment_id );

		if ( ! $url ) {
			return new WP_Error( 'w360n_media_upload', __( 'The file was saved but has no address, so it was not attached.', 'notivane-order-alerts' ) );
		}

		return array(
			'id'   => (int) $attachment_id,
			'url'  => $url,
			'type' => isset( $moved['type'] ) ? $moved['type'] : '',
		);
	}
}
