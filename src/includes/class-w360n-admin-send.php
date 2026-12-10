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
				array( 'msg', __( 'Message', 'notivane-order-alerts' ), 'textarea', true, W360N_Templates::direct_message_example() ),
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
	 * @param array  $fields List of array( name, label, input type, required, placeholder ).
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

		if ( 'text' === $type ) {
			$ready = W360N_Templates::ready_messages();

			echo '<tr><th scope="row"><label for="w360n-text-ready">' . esc_html__( 'Ready-made message', 'notivane-order-alerts' ) . '</label></th><td>';
			echo '<select id="w360n-text-ready" data-w360n-ready>';
			echo '<option value="">' . esc_html__( 'Choose a message to fill the box', 'notivane-order-alerts' ) . '</option>';

			foreach ( $ready as $ready_key => $ready_item ) {
				printf( '<option value="%1$s">%2$s</option>', esc_attr( $ready_key ), esc_html( $ready_item['label'] ) );
			}

			echo '</select>';
			echo '<p class="description">' . esc_html__( 'The text goes into the box with its variables in place. Replace what is between braces with the customer details before sending.', 'notivane-order-alerts' ) . '</p>';
			echo '</td></tr>';
		}

		foreach ( $fields as $field ) {
			$name     = $field[0];
			$label    = $field[1];
			$input    = $field[2];
			$required = ! empty( $field[3] );
			$hint     = isset( $field[4] ) ? (string) $field[4] : '';
			$id       = 'w360n-' . $type . '-' . $name;

			printf(
				'<tr><th scope="row"><label for="%1$s">%2$s</label></th><td>',
				esc_attr( $id ),
				esc_html( $label )
			);

			if ( 'textarea' === $input ) {
				printf(
					'<textarea class="large-text" rows="3" id="%1$s" name="%2$s"%3$s placeholder="%4$s"></textarea>',
					esc_attr( $id ),
					esc_attr( $name ),
					$required ? ' required' : '',
					esc_attr( $hint )
				);
			} else {
				printf(
					'<input type="%1$s" class="regular-text" id="%2$s" name="%3$s"%4$s placeholder="%5$s" />',
					esc_attr( 'url' === $input ? 'url' : 'text' ),
					esc_attr( $id ),
					esc_attr( $name ),
					$required ? ' required' : '',
					esc_attr( $hint )
				);
			}

			if ( 'url' === $input ) {
				echo '<p class="description">' . esc_html__( 'A public http or https address the service can download. The plugin checks it before sending: it must answer, and it must not point at this machine or at a private network.', 'notivane-order-alerts' ) . '</p>';
			}

			echo '</td></tr>';
		}

		echo '</table>';

		if ( 'text' === $type ) {
			$texts = array();

			foreach ( W360N_Templates::ready_messages() as $ready_key => $ready_item ) {
				$texts[ $ready_key ] = $ready_item['text'];
			}

			printf(
				'<script type="application/json" id="w360n-ready-%1$s">%2$s</script>',
				esc_attr( $type ),
				wp_json_encode( $texts )
			);
		}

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

		/*
		 * What was typed, before the variables were filled, so a message that turns
		 * out to be one variable and a stand-in word can be told apart from a real
		 * message that happens to read the same way.
		 */
		$raw_text = isset( $_POST['msg'] ) ? sanitize_textarea_field( wp_unslash( $_POST['msg'] ) ) : '';

		switch ( $type ) {
			case 'text':
				$args['msg'] = W360N_Templates::fill_variables( $raw_text );
				break;
			case 'image':
				$args['imageurl'] = isset( $_POST['imageurl'] ) ? esc_url_raw( wp_unslash( $_POST['imageurl'] ) ) : '';
				$args['caption']  = isset( $_POST['caption'] ) ? W360N_Templates::fill_variables( sanitize_text_field( wp_unslash( $_POST['caption'] ) ) ) : '';
				break;
			case 'video':
				$args['videourl'] = isset( $_POST['videourl'] ) ? esc_url_raw( wp_unslash( $_POST['videourl'] ) ) : '';
				$args['caption']  = isset( $_POST['caption'] ) ? W360N_Templates::fill_variables( sanitize_text_field( wp_unslash( $_POST['caption'] ) ) ) : '';
				break;
			case 'audio':
				$args['audiourl'] = isset( $_POST['audiourl'] ) ? esc_url_raw( wp_unslash( $_POST['audiourl'] ) ) : '';
				break;
			case 'doc':
				$args['docurl']  = isset( $_POST['docurl'] ) ? esc_url_raw( wp_unslash( $_POST['docurl'] ) ) : '';
				$args['caption'] = isset( $_POST['caption'] ) ? W360N_Templates::fill_variables( sanitize_text_field( wp_unslash( $_POST['caption'] ) ) ) : '';
				break;
		}

		/*
		 * The service downloads the file itself, so the address is judged here,
		 * before the request is built. Until this check the four media fields
		 * accepted any address, including one that points back into this site's
		 * own network, and the hint under the field promised a check that never
		 * happened. The campaign screen has always refused such an address; both
		 * screens now ask the same class, so the two cannot drift apart.
		 */
		if ( in_array( $type, array( 'image', 'video', 'audio', 'doc' ), true ) ) {
			$field = $type . 'url';
			$media = isset( $args[ $field ] ) ? (string) $args[ $field ] : '';
			$check = W360N_Media_URL::check_public_url( $media );

			if ( is_wp_error( $check ) ) {
				W360N_Events::log_skipped(
					'send',
					$type,
					'',
					(string) $device,
					sprintf(
						/* translators: %s: the reason the address was refused. */
						__( 'Rejected: the file address was refused, so nothing was sent. %s', 'notivane-order-alerts' ),
						$check->get_error_message()
					)
				);
				W360N_UI::flash( 'error', $check->get_error_message() );
				wp_safe_redirect( W360N_UI::url( 'send' ) );
				exit;
			}
		}

		/*
		 * A body of variables alone fills to nothing, and the service answers such
		 * a request with success, so the customer would get nothing while the log
		 * said sent. The message is checked here, before the request is built.
		 */
		if ( 'text' === $type ) {
			$typed   = isset( $args['msg'] ) ? (string) $args['msg'] : '';
			$problem = W360N_Templates::problem( $typed, $raw_text );

			if ( '' !== $problem ) {
				if ( 'unresolved' === $problem ) {
					$why  = __( 'Rejected: the message still holds a variable that was never filled, so nothing was sent.', 'notivane-order-alerts' );
					$note = __( 'One of the variables in the message has no value, so the message would arrive with a blank where the value belongs. Write the text, or remove the variable.', 'notivane-order-alerts' );
				} elseif ( 'only_variables' === $problem ) {
					$why  = __( 'Rejected: the message is made of variables only, so it would say nothing once they were filled, and nothing was sent.', 'notivane-order-alerts' );
					$note = __( 'The message is one or more variables with no words of their own. Write the words you want the customer to read.', 'notivane-order-alerts' );
				} elseif ( 'no_words' === $problem ) {
					$why  = __( 'Rejected: the message has no words in it once the variables were filled, so nothing was sent.', 'notivane-order-alerts' );
					$note = __( 'What is left of the message is punctuation or spaces only. Write the words you want the customer to read.', 'notivane-order-alerts' );
				} else {
					$why  = __( 'Rejected: the message is empty once the variables were filled, so nothing was sent.', 'notivane-order-alerts' );
					$note = __( 'The message is made of variables only and none of them had a value. Write the text you want the customer to receive.', 'notivane-order-alerts' );
				}

				W360N_Events::log_skipped( 'send', $type, $typed, $device, $why );
				W360N_UI::flash( 'error', $note );
				wp_safe_redirect( W360N_UI::url( 'send' ) );
				exit;
			}
		}

		$settings = W360N_Settings::get();
		$api      = new W360N_API( (string) $settings['token'], (string) $device, ! empty( $settings['sandbox'] ) );

		/*
		 * A manual send is outside the claim that stops an order event going
		 * out twice, so two presses of the button used to send the same message
		 * twice. The exact send is remembered for a minute: a second press
		 * inside that minute is refused with the reason, and the log says so
		 * instead of the row looking like a normal send.
		 */
		$press = 'w360n_press_' . md5( (string) $device . '|' . (string) $jid . '|' . (string) $type . '|' . (string) wp_json_encode( $args ) );

		if ( false !== get_transient( $press ) ) {
			$why = __( 'Skipped: the same message was sent to this number from this screen less than a minute ago, so this press was not sent again.', 'notivane-order-alerts' );

			W360N_Events::log_skipped( 'send', $type, '', (string) $device, $why );
			W360N_UI::flash( 'error', $why );
			wp_safe_redirect( W360N_UI::url( 'send' ) );
			exit;
		}

		set_transient( $press, 1, MINUTE_IN_SECONDS );

		$body = array_merge( array( 'jid' => $jid ), $args );

		$result = $api->send_message( $type, $body );

		W360N_UI::store_result( sprintf( /* translators: %s: message type. */ __( 'Send %s', 'notivane-order-alerts' ), $type ), $result );

		$summary = isset( $args['msg'] ) ? $args['msg'] : ( isset( $args['caption'] ) ? $args['caption'] : ( isset( $args[ $type . 'url' ] ) ? $args[ $type . 'url' ] : '' ) );

		W360N_Log::add(
			array(
				'integration' => 'send',
				'event'       => $type,
				'recipient'   => $jid,
				'status'      => W360N_API::outcome( $result ),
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
