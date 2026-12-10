<?php
/**
 * The Devices tab.
 *
 * @package Notivane_Order_Alerts
 */

defined( 'ABSPATH' ) || exit;

/**
 * Lists and manages the devices on the service account.
 */
class W360N_Admin_Devices {

	/**
	 * Singleton instance.
	 *
	 * @var W360N_Admin_Devices|null
	 */
	private static $instance = null;

	/**
	 * Get the instance.
	 *
	 * @return W360N_Admin_Devices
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
		add_action( 'admin_post_w360n_device', array( $this, 'handle' ) );
	}

	/**
	 * Read the device list from the service and remember it.
	 *
	 * @return array Result of W360N_API::devices().
	 */
	private function refresh() {
		$api    = W360N_API::from_settings();
		$result = $api->devices();

		if ( ! empty( $result['ok'] ) ) {
			W360N_Settings::remember_devices( $result['devices'] );
		}

		return $result;
	}

	/**
	 * Render the tab.
	 *
	 * @return void
	 */
	public function render() {
		$settings = W360N_Settings::get();
		$devices  = $settings['devices'];
		$qr       = get_transient( 'w360n_qr_' . get_current_user_id() );

		echo '<h2>' . esc_html__( 'Devices', 'notivane-order-alerts' ) . ' ' . W360N_UI::help( 'w360n-guide-devices' ) . '</h2>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- help() escapes its own output.
		echo '<p class="description">' . esc_html__( 'The devices on your service account. Every action here is sent to the service, and every destructive one asks for confirmation first.', 'notivane-order-alerts' ) . '</p>';

		W360N_UI::form_open( 'w360n_device', 'w360n_device', array( 'op' => 'refresh' ), 'w360n-inline' );
		submit_button( __( 'Refresh list', 'notivane-order-alerts' ), 'secondary', 'submit', false );
		W360N_UI::form_close();

		if ( is_array( $qr ) ) {
			delete_transient( 'w360n_qr_' . get_current_user_id() );
			$this->render_qr( $qr );
		}

		if ( empty( $devices ) ) {
			echo '<p>' . esc_html__( 'No device list saved yet. Press Refresh list to read it from the service.', 'notivane-order-alerts' ) . '</p>';
		} else {
			echo '<table class="widefat striped w360n-table"><thead><tr>';
			foreach ( array( __( 'Id', 'notivane-order-alerts' ), __( 'Name', 'notivane-order-alerts' ), __( 'Phone', 'notivane-order-alerts' ), __( 'Status', 'notivane-order-alerts' ), __( 'Actions', 'notivane-order-alerts' ) ) as $heading ) {
				echo '<th scope="col">' . esc_html( $heading ) . '</th>';
			}
			echo '</tr></thead><tbody>';

			foreach ( $devices as $device ) {
				echo '<tr>';
				echo '<td><code>' . esc_html( $device['id'] ) . '</code></td>';
				echo '<td>' . esc_html( $device['name'] ) . '</td>';
				echo '<td>' . esc_html( $device['phone'] ) . '</td>';
				echo '<td>' . W360N_UI::badge( $device['status'] ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- badge() escapes its own output.
				echo '<td class="w360n-actions">';
				$this->button( 'connect', $device['id'], __( 'Connect', 'notivane-order-alerts' ), '' );
				$this->button( 'status', $device['id'], __( 'Status', 'notivane-order-alerts' ), '' );
				$this->button( 'qr', $device['id'], __( 'Show pairing code', 'notivane-order-alerts' ), '' );
				$this->button( 'disconnect', $device['id'], __( 'Disconnect', 'notivane-order-alerts' ), __( 'Disconnect this device? Messages will stop until it is connected again.', 'notivane-order-alerts' ) );
				$this->button( 'delete', $device['id'], __( 'Delete', 'notivane-order-alerts' ), __( 'Delete this device from the account? This cannot be undone.', 'notivane-order-alerts' ) );
				echo '</td>';
				echo '</tr>';
			}

			echo '</tbody></table>';
		}

		echo '<hr />';
		echo '<h2>' . esc_html__( 'Create a device', 'notivane-order-alerts' ) . '</h2>';

		W360N_UI::form_open( 'w360n_device', 'w360n_device', array( 'op' => 'create' ), 'w360n-inline' );
		echo '<input type="text" name="device_id" class="regular-text" placeholder="' . esc_attr__( 'Device id', 'notivane-order-alerts' ) . '" required /> ';
		echo '<input type="text" name="device_name" class="regular-text" placeholder="' . esc_attr__( 'Name (optional)', 'notivane-order-alerts' ) . '" /> ';
		submit_button( __( 'Create device', 'notivane-order-alerts' ), 'secondary', 'submit', false );
		W360N_UI::form_close();

		echo '<p class="description">' . esc_html__( 'The id is what this plugin uses to send. Use letters and digits without spaces.', 'notivane-order-alerts' ) . '</p>';
	}

	/**
	 * One action button, wrapped in its own form.
	 *
	 * @param string $op      Operation.
	 * @param string $id      Device id.
	 * @param string $label   Button label.
	 * @param string $confirm Confirmation text, or ''.
	 * @return void
	 */
	private function button( $op, $id, $label, $confirm ) {
		W360N_UI::form_open(
			'w360n_device',
			'w360n_device',
			array(
				'op'        => $op,
				'device_id' => $id,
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
	 * Show the pairing code that was just fetched.
	 *
	 * @param array $qr Stored pairing data.
	 * @return void
	 */
	private function render_qr( array $qr ) {
		echo '<div class="w360n-card w360n-qr">';
		printf(
			'<h2>%1$s <code>%2$s</code></h2>',
			esc_html__( 'Pairing code for', 'notivane-order-alerts' ),
			esc_html( isset( $qr['id'] ) ? (string) $qr['id'] : '' )
		);

		if ( ! empty( $qr['image'] ) ) {
			printf(
				'<p><img src="%1$s" alt="%2$s" width="260" height="260" /></p>',
				esc_attr( $qr['image'] ),
				esc_attr__( 'Pairing code', 'notivane-order-alerts' )
			);
			echo '<p class="description">' . esc_html__( 'Open the chat app on the phone, choose the linked devices screen, and scan this code.', 'notivane-order-alerts' ) . '</p>';
		} elseif ( ! empty( $qr['text'] ) ) {
			printf( '<pre class="w360n-code">%s</pre>', esc_html( (string) $qr['text'] ) );
			echo '<p class="description">' . esc_html__( 'The service answered with a code instead of an image. Enter it in the phone app, or press Show pairing code again for a fresh one.', 'notivane-order-alerts' ) . '</p>';
		} else {
			echo '<p>' . esc_html__( 'The service did not return a code. The device may already be connected: press Status to check.', 'notivane-order-alerts' ) . '</p>';
		}

		echo '</div>';
	}

	/**
	 * Find an image in the pairing response.
	 *
	 * @param array $result Result of W360N_API::device_qr().
	 * @return array array( 'image' => string, 'text' => string ).
	 */
	private function read_qr( array $result ) {
		$image = '';
		$text  = '';
		$body  = isset( $result['body'] ) && is_array( $result['body'] ) ? $result['body'] : array();

		$candidates = array();

		foreach ( array( 'qr', 'qrcode', 'qr_code', 'image', 'data', 'base64' ) as $key ) {
			if ( isset( $body[ $key ] ) && is_scalar( $body[ $key ] ) ) {
				$candidates[] = (string) $body[ $key ];
			}
		}

		if ( isset( $body['response'] ) && is_array( $body['response'] ) ) {
			foreach ( array( 'qr', 'qrcode', 'qr_code', 'image', 'data', 'base64' ) as $key ) {
				if ( isset( $body['response'][ $key ] ) && is_scalar( $body['response'][ $key ] ) ) {
					$candidates[] = (string) $body['response'][ $key ];
				}
			}
		}

		foreach ( $candidates as $value ) {
			/*
			 * Only the four image types a QR code is actually returned in. The
			 * generic "data:image" prefix also matches data:image/svg+xml, which is
			 * a document that can carry script; it has no business in an img tag
			 * built from a service answer.
			 */
			if ( preg_match( '#^data:image/(?:png|jpe?g|gif|webp);base64,#i', $value ) ) {
				$image = $value;
				break;
			}

			$decoded = base64_decode( preg_replace( '/\s+/', '', $value ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- decoding an image the service returned.

			if ( is_string( $decoded ) && ( 0 === strpos( $decoded, "\x89PNG" ) || 0 === strpos( $decoded, "\xFF\xD8" ) ) ) {
				$mime  = 0 === strpos( $decoded, "\x89PNG" ) ? 'image/png' : 'image/jpeg';
				$image = 'data:' . $mime . ';base64,' . preg_replace( '/\s+/', '', $value );
				break;
			}

			if ( '' === $text && strlen( $value ) < 600 ) {
				$text = $value;
			}
		}

		return array(
			'image' => $image,
			'text'  => $image ? '' : $text,
		);
	}

	/**
	 * Run one device action.
	 *
	 * @return void
	 */
	public function handle() {
		W360N_UI::require_capability();
		check_admin_referer( 'w360n_device' );

		$op     = isset( $_POST['op'] ) ? sanitize_key( wp_unslash( $_POST['op'] ) ) : '';
		$id     = isset( $_POST['device_id'] ) ? sanitize_text_field( wp_unslash( $_POST['device_id'] ) ) : '';

		if ( ! W360N_Settings::terms_accepted() ) {
			W360N_Events::log_skipped( 'device', $op, '', $id, __( 'Terms of use not accepted', 'notivane-order-alerts' ) );
			W360N_UI::flash( 'error', __( 'Accept the terms of use on the Connection tab first, then use the devices.', 'notivane-order-alerts' ) );
			wp_safe_redirect( W360N_UI::url( 'devices' ) );
			exit;
		}

		$api    = W360N_API::from_settings();
		$result = array();
		$title  = '';

		switch ( $op ) {
			case 'refresh':
				$result = $this->refresh();
				$title  = __( 'Device list', 'notivane-order-alerts' );
				break;
			case 'create':
				$name   = isset( $_POST['device_name'] ) ? sanitize_text_field( wp_unslash( $_POST['device_name'] ) ) : '';
				$result = $api->device_create( sanitize_key( $id ), $name );
				$title  = __( 'Create device', 'notivane-order-alerts' );
				break;
			case 'connect':
				$result = $api->device_connect( $id );
				$title  = __( 'Connect device', 'notivane-order-alerts' );
				break;
			case 'disconnect':
				$result = $api->device_disconnect( $id );
				$title  = __( 'Disconnect device', 'notivane-order-alerts' );
				break;
			case 'status':
				$result = $api->device_status( $id );
				$title  = __( 'Device status', 'notivane-order-alerts' );
				break;
			case 'delete':
				$result = $api->device_delete( $id );
				$title  = __( 'Delete device', 'notivane-order-alerts' );
				break;
			case 'qr':
				$result = $api->device_qr( $id );
				$title  = __( 'Pairing code', 'notivane-order-alerts' );

				if ( ! empty( $result['ok'] ) ) {
					$qr = $this->read_qr( $result );
					set_transient(
						'w360n_qr_' . get_current_user_id(),
						array(
							'id'    => $id,
							'image' => $qr['image'],
							'text'  => $qr['text'],
						),
						300
					);
				}
				break;
		}

		if ( empty( $result ) ) {
			W360N_UI::flash( 'error', __( 'Unknown action.', 'notivane-order-alerts' ) );
			wp_safe_redirect( W360N_UI::url( 'devices' ) );
			exit;
		}

		W360N_UI::store_result( $title, $result );

		if ( ! empty( $result['ok'] ) ) {
			W360N_UI::flash( 'success', '' !== $result['message'] ? $result['message'] : __( 'Done.', 'notivane-order-alerts' ) );

			if ( in_array( $op, array( 'create', 'connect', 'disconnect', 'delete', 'refresh' ), true ) ) {
				$this->refresh();
			}
		} else {
			W360N_UI::flash( 'error', '' !== $result['message'] ? $result['message'] : __( 'The service refused the request.', 'notivane-order-alerts' ) );
		}

		wp_safe_redirect( W360N_UI::url( 'devices' ) );
		exit;
	}
}
