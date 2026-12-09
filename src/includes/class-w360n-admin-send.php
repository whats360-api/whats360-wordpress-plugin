<?php
/**
 * The Send tab.
 *
 * @package Notivane_Order_Alerts
 */

defined( 'ABSPATH' ) || exit;

/**
 * One form per message type, each with its own device selector.
 */
class W360N_Admin_Send {

	/**
	 * Singleton instance.
	 *
	 * @var W360N_Admin_Send|null
	 */
	private static $instance = null;

	/**
	 * Get the instance.
	 *
	 * @return W360N_Admin_Send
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
		add_action( 'admin_post_w360n_send', array( $this, 'handle' ) );
	}

	/**
	 * Render the tab.
	 *
	 * @return void
	 */
	public function render() {
		$device = W360N_Settings::default_device();

		echo '<h2>' . esc_html__( 'Send a message', 'notivane-order-alerts' ) . ' ' . W360N_UI::help( 'w360n-guide-send' ) . '</h2>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- help() escapes its own output.
		echo '<p class="description">' . esc_html__( 'Send one message now, from the device you choose. A recipient is a phone number with the country code and no plus sign.', 'notivane-order-alerts' ) . '</p>';

		if ( W360N_Settings::sandbox() ) {
			echo '<p class="w360n-note">' . esc_html__( 'Sandbox mode is on, so nothing you send here reaches a real recipient.', 'notivane-order-alerts' ) . '</p>';
		}

		$this->form(
			'text',
			__( 'Text', 'notivane-order-alerts' ),
			$device,
			array(
				array( 'msg', __( 'Message', 'notivane-order-alerts' ), 'textarea', true ),
			)
		);

		$this->form(
			'image',
			__( 'Image', 'notivane-order-alerts' ),
			$device,
			array(
				array( 'imageurl', __( 'Image URL', 'notivane-order-alerts' ), 'url', true ),
				array( 'caption', __( 'Caption', 'notivane-order-alerts' ), 'text', false ),
			)
		);

		$this->form(
			'video',
			__( 'Video', 'notivane-order-alerts' ),
			$device,
			array(
				array( 'videourl', __( 'Video URL', 'notivane-order-alerts' ), 'url', true ),
				array( 'caption', __( 'Caption', 'notivane-order-alerts' ), 'text', false ),
			)
		);

		$this->form(
			'audio',
			__( 'Audio', 'notivane-order-alerts' ),
			$device,
			array(
				array( 'audiourl', __( 'Audio URL', 'notivane-order-alerts' ), 'url', true ),
			)
		);

		$this->form(
			'doc',
			__( 'Document', 'notivane-order-alerts' ),
			$device,
			array(
				array( 'docurl', __( 'Document URL', 'notivane-order-alerts' ), 'url', true ),
				array( 'caption', __( 'Caption', 'notivane-order-alerts' ), 'text', false ),
			)
		);
	}

	/**
	 * One message form.
	 *
	 * @param string $type   Message type.
	 * @param string $title  Heading.
	 * @param string $device Default device.
	 * @param array  $fields List of array( name, label, input type, required ).
	 * @return void
	 */
	private function form( $type, $title, $device, array $fields ) {
		echo '<div class="w360n-card">';
		printf( '<h2>%s</h2>', esc_html( $title ) );

		W360N_UI::form_open(
			'w360n_send',
			'w360n_send_' . $type,
			array(
				'type' => $type,
			)
		);

		echo '<table class="form-table" role="presentation">';

		echo '<tr><th scope="row"><label for="w360n-' . esc_attr( $type ) . '-device">' . esc_html__( 'Device', 'notivane-order-alerts' ) . '</label></th><td>';
		W360N_UI::device_select( 'device', $device, 'w360n-' . $type . '-device', '' );
		echo '</td></tr>';

		echo '<tr><th scope="row"><label for="w360n-' . esc_attr( $type ) . '-phone">' . esc_html__( 'Recipient', 'notivane-order-alerts' ) . '</label></th><td>';
		printf(
			'<input type="text" class="regular-text" id="w360n-%1$s-phone" name="phone" placeholder="201030741766" required />',
			esc_attr( $type )
		);
		echo '</td></tr>';

		foreach ( $fields as $field ) {
			$name     = $field[0];
			$label    = $field[1];
			$input    = $field[2];
			$required = ! empty( $field[3] );
			$id       = 'w360n-' . $type . '-' . $name;

			printf(
				'<tr><th scope="row"><label for="%1$s">%2$s</label></th><td>',
				esc_attr( $id ),
				esc_html( $label )
			);

			if ( 'textarea' === $input ) {
				printf(
					'<textarea class="large-text" rows="3" id="%1$s" name="%2$s"%3$s></textarea>',
					esc_attr( $id ),
					esc_attr( $name ),
					$required ? ' required' : ''
				);
			} else {
				printf(
					'<input type="%1$s" class="regular-text" id="%2$s" name="%3$s"%4$s />',
					esc_attr( 'url' === $input ? 'url' : 'text' ),
					esc_attr( $id ),
					esc_attr( $name ),
					$required ? ' required' : ''
				);
			}

			if ( 'url' === $input ) {
				echo '<p class="description">' . esc_html__( 'A public https address the service can download.', 'notivane-order-alerts' ) . '</p>';
			}

			echo '</td></tr>';
		}

		echo '</table>';

		submit_button( sprintf( /* translators: %s: message type. */ __( 'Send %s', 'notivane-order-alerts' ), strtolower( $title ) ) );
		W360N_UI::form_close();
		echo '</div>';
	}

	/**
	 * Send one message.
	 *
	 * @return void
	 */
	public function handle() {
		W360N_UI::require_capability();

		$type = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : 'text';
		$type = in_array( $type, array( 'text', 'image', 'video', 'audio', 'doc' ), true ) ? $type : 'text';

		check_admin_referer( 'w360n_send_' . $type );

		if ( ! W360N_Settings::terms_accepted() ) {
			W360N_Events::log_skipped( 'send', $type, '', '', __( 'Terms of use not accepted', 'notivane-order-alerts' ) );
			W360N_UI::flash( 'error', __( 'Accept the terms of use on the Connection tab first, then send again.', 'notivane-order-alerts' ) );
			wp_safe_redirect( W360N_UI::url( 'send' ) );
			exit;
		}

		$phone  = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
		$device = isset( $_POST['device'] ) ? sanitize_text_field( wp_unslash( $_POST['device'] ) ) : '';
		$jid    = W360N_API::to_jid( $phone );

		if ( '' === $jid ) {
			W360N_Events::log_skipped(
				'send',
				$type,
				'',
				$device,
				'' === trim( $phone )
					? __( 'Rejected: no phone number was typed, so nothing was sent.', 'notivane-order-alerts' )
					/* translators: %s: phone number. */
					: sprintf( __( 'Rejected: %s is not a usable phone number, so nothing was sent.', 'notivane-order-alerts' ), $phone )
			);
			W360N_UI::flash( 'error', __( 'Enter a phone number with the country code, for example 201030741766.', 'notivane-order-alerts' ) );
			wp_safe_redirect( W360N_UI::url( 'send' ) );
			exit;
		}

		if ( '' === $device ) {
			W360N_Events::log_skipped(
				'send',
				$type,
				'',
				'',
				__( 'Rejected: no device was chosen, so nothing was sent.', 'notivane-order-alerts' )
			);
			W360N_UI::flash( 'error', __( 'Choose a device first.', 'notivane-order-alerts' ) );
			wp_safe_redirect( W360N_UI::url( 'send' ) );
			exit;
		}

		$args = array();

		switch ( $type ) {
			case 'text':
				$args['msg'] = isset( $_POST['msg'] ) ? sanitize_textarea_field( wp_unslash( $_POST['msg'] ) ) : '';
				break;
			case 'image':
				$args['imageurl'] = isset( $_POST['imageurl'] ) ? esc_url_raw( wp_unslash( $_POST['imageurl'] ) ) : '';
				$args['caption']  = isset( $_POST['caption'] ) ? sanitize_text_field( wp_unslash( $_POST['caption'] ) ) : '';
				break;
			case 'video':
				$args['videourl'] = isset( $_POST['videourl'] ) ? esc_url_raw( wp_unslash( $_POST['videourl'] ) ) : '';
				$args['caption']  = isset( $_POST['caption'] ) ? sanitize_text_field( wp_unslash( $_POST['caption'] ) ) : '';
				break;
			case 'audio':
				$args['audiourl'] = isset( $_POST['audiourl'] ) ? esc_url_raw( wp_unslash( $_POST['audiourl'] ) ) : '';
				break;
			case 'doc':
				$args['docurl']  = isset( $_POST['docurl'] ) ? esc_url_raw( wp_unslash( $_POST['docurl'] ) ) : '';
				$args['caption'] = isset( $_POST['caption'] ) ? sanitize_text_field( wp_unslash( $_POST['caption'] ) ) : '';
				break;
		}

		$settings = W360N_Settings::get();
		$api      = new W360N_API( (string) $settings['token'], (string) $device, ! empty( $settings['sandbox'] ) );

		$body = array_merge( array( 'jid' => $jid ), $args );

		$result = $api->send_message( $type, $body );

		W360N_UI::store_result( sprintf( /* translators: %s: message type. */ __( 'Send %s', 'notivane-order-alerts' ), $type ), $result );

		$summary = isset( $args['msg'] ) ? $args['msg'] : ( isset( $args['caption'] ) ? $args['caption'] : ( isset( $args[ $type . 'url' ] ) ? $args[ $type . 'url' ] : '' ) );

		W360N_Log::add(
			array(
				'integration' => 'send',
				'event'       => $type,
				'recipient'   => $jid,
				'status'      => ! empty( $result['ok'] ) ? 'sent' : 'failed',
				'attempts'    => 1,
				'message'     => (string) $summary,
				'response'    => ! empty( $result['ok'] ) ? (string) $result['message'] : W360N_API::failure_reason( $result ),
				'device'      => $device,
				'http_code'   => (int) $result['code'],
				'context'     => wp_json_encode(
					array(
						'request'       => $result['request_url'],
						'success'       => $result['success'],
						'response'      => $result['fields'],
						'sandbox'       => $result['sandbox'],
						'recipient_raw' => $phone,
					)
				),
			)
		);

		if ( ! empty( $result['ok'] ) ) {
			W360N_UI::flash( 'success', '' !== $result['message'] ? $result['message'] : __( 'The service accepted the message.', 'notivane-order-alerts' ) );
		} else {
			W360N_UI::flash( 'error', W360N_API::failure_reason( $result ) );
		}

		wp_safe_redirect( W360N_UI::url( 'send' ) );
		exit;
	}
}
