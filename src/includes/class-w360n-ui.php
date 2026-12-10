<?php
/**
 * Shared admin markup helpers.
 *
 * @package Notivane_Order_Alerts
 */

defined( 'ABSPATH' ) || exit;

/**
 * Small pieces of markup that every tab uses: notices, the Response and
 * Errors blocks, the help icons that link into the Guide, device selectors
 * and the simple bar charts.
 */
class W360N_UI {

	/**
	 * URL of one plugin screen.
	 *
	 * @param string $tab  Tab slug.
	 * @param array  $args Extra query arguments.
	 * @return string
	 */
	public static function url( $tab = 'general', array $args = array() ) {
		$args = array_merge(
			array(
				'page' => 'w360n',
				'tab'  => $tab,
			),
			$args
		);

		return add_query_arg( $args, admin_url( 'admin.php' ) );
	}

	/**
	 * URL of one anchored section of the Guide.
	 *
	 * @param string $anchor Anchor id, without the leading hash.
	 * @return string
	 */
	public static function guide_url( $anchor ) {
		return self::url( 'guide', array( 'doc' => $anchor ) ) . '#' . $anchor;
	}

	/**
	 * The question mark icon that links to one Guide section.
	 *
	 * @param string $anchor Anchor id in the Guide.
	 * @param string $label  Accessible label.
	 * @return string
	 */
	public static function help( $anchor, $label = '' ) {
		if ( '' === $label ) {
			$label = __( 'Open this item in the Guide', 'notivane-order-alerts' );
		}

		return sprintf(
			'<a class="w360n-help" href="%1$s" title="%2$s" aria-label="%2$s"><span aria-hidden="true">?</span></a>',
			esc_url( self::guide_url( $anchor ) ),
			esc_attr( $label )
		);
	}

	/**
	 * Store a one-time notice for this user.
	 *
	 * @param string $type    success or error.
	 * @param string $message Message.
	 * @return void
	 */
	public static function flash( $type, $message ) {
		set_transient(
			'w360n_notice_' . get_current_user_id(),
			array( 'success' === $type ? 'success' : 'error', (string) $message ),
			120
		);
	}

	/**
	 * Store the last API result so the tab can show its Response block.
	 *
	 * @param string $title  What was done.
	 * @param array  $result Result of W360N_API::request().
	 * @return void
	 */
	public static function store_result( $title, array $result ) {
		/*
		 * The raw decoded body is dropped before the result is kept. The Response
		 * block is drawn from the redacted fields, so nothing needs it, and a body
		 * that is not stored cannot be read out of the options table later.
		 */
		unset( $result['body'] );

		set_transient(
			'w360n_result_' . get_current_user_id(),
			array(
				'title'  => (string) $title,
				'result' => $result,
			),
			300
		);
	}

	/**
	 * Print and clear the one-time notice.
	 *
	 * @return void
	 */
	public static function print_notice() {
		$key    = 'w360n_notice_' . get_current_user_id();
		$notice = get_transient( $key );

		if ( ! is_array( $notice ) || ! isset( $notice[0], $notice[1] ) ) {
			return;
		}

		delete_transient( $key );

		printf(
			'<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>',
			esc_attr( 'success' === $notice[0] ? 'success' : 'error' ),
			esc_html( (string) $notice[1] )
		);
	}

	/**
	 * Print and clear the stored API result, with its Response and Errors blocks.
	 *
	 * @return void
	 */
	public static function print_last_result() {
		$key   = 'w360n_result_' . get_current_user_id();
		$saved = get_transient( $key );

		if ( ! is_array( $saved ) || ! isset( $saved['result'] ) || ! is_array( $saved['result'] ) ) {
			return;
		}

		delete_transient( $key );

		self::response_block( $saved['result'], isset( $saved['title'] ) ? (string) $saved['title'] : '' );
	}

	/**
	 * The collapsible Response block, and the Errors block when the request failed.
	 *
	 * @param array  $result Result of W360N_API::request().
	 * @param string $title  What was done.
	 * @param bool   $open   Whether the blocks start open.
	 * @return void
	 */
	public static function response_block( array $result, $title = '', $open = true ) {
		$code    = isset( $result['code'] ) ? (int) $result['code'] : 0;
		$success = ! empty( $result['success'] );
		$ok      = ! empty( $result['ok'] );
		$message = isset( $result['message'] ) ? (string) $result['message'] : '';
		$fields  = isset( $result['fields'] ) && is_array( $result['fields'] ) ? $result['fields'] : array();
		$error   = isset( $result['error'] ) ? (string) $result['error'] : '';
		$url     = isset( $result['request_url'] ) ? (string) $result['request_url'] : '';
		$method  = isset( $result['request_method'] ) ? (string) $result['request_method'] : 'GET';
		$elapsed = isset( $result['duration_ms'] ) ? (int) $result['duration_ms'] : 0;
		$sandbox = ! empty( $result['sandbox'] );

		if ( '' === $title ) {
			$title = __( 'Response', 'notivane-order-alerts' );
		}

		printf(
			'<details class="w360n-block w360n-response"%1$s><summary><strong>%2$s</strong> &middot; HTTP %3$d &middot; %4$s%5$s</summary>',
			$open ? ' open' : '',
			esc_html( $title ),
			(int) $code,
			esc_html( $success ? __( 'success: true', 'notivane-order-alerts' ) : __( 'success: false', 'notivane-order-alerts' ) ),
			$sandbox ? ' &middot; <em>' . esc_html__( 'sandbox', 'notivane-order-alerts' ) . '</em>' : ''
		);

		if ( '' !== $message ) {
			printf( '<p class="w360n-message">%s</p>', esc_html( $message ) );
		}

		echo '<table class="widefat striped w360n-fields"><tbody>';
		printf(
			'<tr><th scope="row">%1$s</th><td><code>%2$s %3$s</code></td></tr>',
			esc_html__( 'Request', 'notivane-order-alerts' ),
			esc_html( $method ),
			esc_html( $url )
		);
		printf(
			'<tr><th scope="row">%1$s</th><td>%2$d ms</td></tr>',
			esc_html__( 'Took', 'notivane-order-alerts' ),
			(int) $elapsed
		);

		if ( empty( $fields ) ) {
			printf(
				'<tr><th scope="row">%1$s</th><td>%2$s</td></tr>',
				esc_html__( 'Body', 'notivane-order-alerts' ),
				esc_html__( 'The response had no fields.', 'notivane-order-alerts' )
			);
		}

		foreach ( $fields as $row ) {
			printf(
				'<tr><th scope="row">%1$s</th><td>%2$s</td></tr>',
				esc_html( (string) $row[0] ),
				esc_html( (string) $row[1] )
			);
		}

		echo '</tbody></table>';
		echo '</details>';

		if ( $ok ) {
			return;
		}

		$explain = W360N_API::explain( $code, $error );

		// No request left the site at all, for example because no token is saved
		// yet. The plugin already recorded the real cause, so the panel repeats it
		// instead of calling a missing setting a hosting or network problem.
		if ( 0 === $code && '' === trim( $url ) ) {
			$explain['meaning'] = W360N_API::failure_reason( $result );
			$explain['action']  = __( 'Fix that, then run the action again.', 'notivane-order-alerts' );
		}

		printf(
			'<details class="w360n-block w360n-errors"%1$s><summary><strong>%2$s</strong> &middot; %3$s %4$d</summary>',
			$open ? ' open' : '',
			esc_html__( 'Errors', 'notivane-order-alerts' ),
			esc_html__( 'code', 'notivane-order-alerts' ),
			(int) $explain['code']
		);

		echo '<table class="widefat striped w360n-fields"><tbody>';
		printf(
			'<tr><th scope="row">%1$s</th><td>%2$s</td></tr>',
			esc_html__( 'Code', 'notivane-order-alerts' ),
			esc_html( (string) $explain['code'] )
		);
		printf(
			'<tr><th scope="row">%1$s</th><td>%2$s</td></tr>',
			esc_html__( 'What the service said', 'notivane-order-alerts' ),
			esc_html( '' !== $error ? $error : __( 'Nothing. The request did not return an error string.', 'notivane-order-alerts' ) )
		);
		printf(
			'<tr><th scope="row">%1$s</th><td>%2$s</td></tr>',
			esc_html__( 'What it means', 'notivane-order-alerts' ),
			esc_html( $explain['meaning'] )
		);
		printf(
			'<tr><th scope="row">%1$s</th><td>%2$s</td></tr>',
			esc_html__( 'What to do', 'notivane-order-alerts' ),
			esc_html( $explain['action'] )
		);
		echo '</tbody></table>';
		echo '</details>';
	}

	/**
	 * A device selector.
	 *
	 * @param string $name        Field name.
	 * @param string $current     Selected device id.
	 * @param string $id          Element id.
	 * @param string $empty_label Label for the empty option, or '' for none.
	 * @return void
	 */
	public static function device_select( $name, $current, $id = '', $empty_label = '' ) {
		$devices = W360N_Settings::devices();
		$current = (string) $current;

		if ( '' === $id ) {
			$id = 'w360n-device-' . sanitize_key( $name );
		}

		printf( '<select name="%1$s" id="%2$s">', esc_attr( $name ), esc_attr( $id ) );

		if ( '' !== $empty_label ) {
			printf(
				'<option value=""%1$s>%2$s</option>',
				'' === $current ? ' selected' : '',
				esc_html( $empty_label )
			);
		}

		$found = false;

		foreach ( $devices as $device ) {
			$label = '' !== $device['name'] ? $device['name'] : $device['id'];

			if ( '' !== $device['phone'] ) {
				$label .= ' · ' . $device['phone'];
			}

			$label .= ' (' . $device['id'] . ')';

			if ( '' !== $device['status'] ) {
				$label .= ' · ' . $device['status'];
			}

			printf(
				'<option value="%1$s"%2$s>%3$s</option>',
				esc_attr( $device['id'] ),
				$device['id'] === $current ? ' selected' : '',
				esc_html( $label )
			);

			if ( $device['id'] === $current ) {
				$found = true;
			}
		}

		if ( '' !== $current && ! $found ) {
			printf(
				'<option value="%1$s" selected>%1$s</option>',
				esc_attr( $current )
			);
		}

		if ( empty( $devices ) ) {
			printf(
				'<option value=""%1$s>%2$s</option>',
				'' === $current ? ' selected' : '',
				esc_html__( 'No device list yet. Open the Devices tab and refresh it.', 'notivane-order-alerts' )
			);
		}

		echo '</select>';
	}

	/**
	 * A coloured status label.
	 *
	 * @param string $status Status.
	 * @return string
	 */
	public static function badge( $status ) {
		$status = strtolower( (string) $status );
		$map    = array(
			'sent'      => '#00a32a',
			'failed'    => '#d63638',
			'unknown'   => '#dba617',
			'skipped'   => '#996800',
			'queued'    => '#2271b1',
			'connected' => '#00a32a',
			'pending'   => '#996800',
			'offline'   => '#787c82',
			'closed'    => '#787c82',
		);

		$color = isset( $map[ $status ] ) ? $map[ $status ] : '#50575e';

		return sprintf(
			'<span class="w360n-badge" style="background:%1$s">%2$s</span>',
			esc_attr( $color ),
			esc_html( '' !== $status ? $status : '—' )
		);
	}

	/**
	 * A block with a heading and a help icon.
	 *
	 * @param string $title  Heading.
	 * @param string $anchor Guide anchor for the help icon.
	 * @param string $body   Already escaped HTML.
	 * @param string $class  Extra class.
	 * @return void
	 */
	public static function section( $title, $anchor, $body, $class = '' ) {
		$help = self::help( $anchor, $title );

		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- the class, the title and the help link are escaped above; the body is built and escaped by the caller.
		printf(
			'<div class="w360n-card %1$s"><h2>%2$s %3$s</h2>%4$s</div>',
			esc_attr( $class ),
			esc_html( $title ),
			$help,
			$body
		);
		// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * A simple bar chart built from divs, so it needs no library and no request.
	 *
	 * @param array  $rows  List of array( 'label' => string, 'value' => int ).
	 * @param string $color Bar colour.
	 * @return void
	 */
	public static function bars( array $rows, $color = '#2271b1' ) {
		$max = 0;

		foreach ( $rows as $row ) {
			$max = max( $max, (int) $row['value'] );
		}

		if ( 0 === $max ) {
			printf( '<p class="description">%s</p>', esc_html__( 'Nothing to chart for this period.', 'notivane-order-alerts' ) );
			return;
		}

		echo '<div class="w360n-chart">';

		foreach ( $rows as $row ) {
			$value = (int) $row['value'];
			$width = $max > 0 ? round( ( $value / $max ) * 100, 1 ) : 0;

			printf(
				'<div class="w360n-bar-row"><span class="w360n-bar-label">%1$s</span><span class="w360n-bar-track"><span class="w360n-bar-fill" style="width:%2$s%%;background:%3$s"></span></span><span class="w360n-bar-value">%4$d</span></div>',
				esc_html( (string) $row['label'] ),
				esc_attr( (string) $width ),
				esc_attr( $color ),
				(int) $value
			);
		}

		echo '</div>';
	}

	/**
	 * A table of grouped counts with a success rate column.
	 *
	 * @param string $heading First column heading.
	 * @param array  $rows    Rows from W360N_Log::group_by().
	 * @param array  $labels  Optional map of raw label to display label.
	 * @return void
	 */
	public static function counts_table( $heading, array $rows, array $labels = array() ) {
		if ( empty( $rows ) ) {
			printf( '<p class="description">%s</p>', esc_html__( 'No entries for this period.', 'notivane-order-alerts' ) );
			return;
		}

		echo '<table class="widefat striped w360n-table"><thead><tr>';
		printf( '<th scope="col">%s</th>', esc_html( $heading ) );
		printf( '<th scope="col">%s</th>', esc_html__( 'Sent', 'notivane-order-alerts' ) );
		printf( '<th scope="col">%s</th>', esc_html__( 'Failed', 'notivane-order-alerts' ) );
		printf( '<th scope="col">%s</th>', esc_html__( 'Unknown', 'notivane-order-alerts' ) );
		printf( '<th scope="col">%s</th>', esc_html__( 'Skipped', 'notivane-order-alerts' ) );
		printf( '<th scope="col">%s</th>', esc_html__( 'Total', 'notivane-order-alerts' ) );
		printf( '<th scope="col">%s</th>', esc_html__( 'Success rate', 'notivane-order-alerts' ) );
		echo '</tr></thead><tbody>';

		foreach ( $rows as $row ) {
			$label = (string) $row['label'];
			$shown = isset( $labels[ $label ] ) ? $labels[ $label ] : ( '' !== $label ? $label : __( 'Not set', 'notivane-order-alerts' ) );
			$rate  = $row['total'] > 0 ? round( ( $row['sent'] / $row['total'] ) * 100, 1 ) : 0;

			printf(
				'<tr><td>%1$s</td><td>%2$d</td><td>%3$d</td><td>%4$d</td><td>%5$d</td><td>%6$d</td><td>%7$s%%</td></tr>',
				esc_html( $shown ),
				(int) $row['sent'],
				(int) $row['failed'],
				isset( $row['unknown'] ) ? (int) $row['unknown'] : 0,
				(int) $row['skipped'],
				(int) $row['total'],
				esc_html( (string) $rate )
			);
		}

		echo '</tbody></table>';
	}

	/**
	 * Open a settings form that posts to admin-post.php.
	 *
	 * @param string $action       admin_post action.
	 * @param string $nonce_action Nonce action.
	 * @param array  $hidden       Extra hidden fields.
	 * @param string $class        Form class.
	 * @return void
	 */
	public static function form_open( $action, $nonce_action, array $hidden = array(), $class = '', $enctype = '' ) {
		printf(
			'<form method="post" action="%1$s" class="%2$s"%3$s>',
			esc_url( admin_url( 'admin-post.php' ) ),
			esc_attr( $class ),
			'' !== $enctype ? ' enctype="' . esc_attr( $enctype ) . '"' : ''
		);

		printf( '<input type="hidden" name="action" value="%s" />', esc_attr( $action ) );

		foreach ( $hidden as $name => $value ) {
			printf(
				'<input type="hidden" name="%1$s" value="%2$s" />',
				esc_attr( $name ),
				esc_attr( (string) $value )
			);
		}

		wp_nonce_field( $nonce_action );
	}

	/**
	 * Close a form.
	 *
	 * @return void
	 */
	public static function form_close() {
		echo '</form>';
	}

	/**
	 * The payment methods the service accepts, as one row of badges.
	 *
	 * Each badge is an icon and the method's name at one height, so the row
	 * reads as a payment row rather than a row of logos. The badges follow the
	 * page direction and every name stays left to right.
	 *
	 * @return void
	 */
	public static function payment_methods() {
		$methods = array(
			array( __( 'Visa', 'notivane-order-alerts' ), 'card' ),
			array( __( 'MasterCard', 'notivane-order-alerts' ), 'card' ),
			array( __( 'Vodafone Cash', 'notivane-order-alerts' ), 'phone' ),
			array( __( 'InstaPay', 'notivane-order-alerts' ), 'bolt' ),
			array( __( 'E-wallets', 'notivane-order-alerts' ), 'wallet' ),
		);

		echo '<ul class="w360n-pay">';

		foreach ( $methods as $method ) {
			echo '<li class="w360n-pay-badge">';
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup written here, no user input.
			echo self::payment_icon( $method[1] );
			printf( '<span class="w360n-pay-name">%s</span>', esc_html( $method[0] ) );
			echo '</li>';
		}

		echo '</ul>';
	}

	/**
	 * One icon for a payment badge.
	 *
	 * @param string $icon Icon name.
	 * @return string SVG markup, empty when the name is unknown.
	 */
	private static function payment_icon( $icon ) {
		$open = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">';

		switch ( $icon ) {
			case 'card':
				$path = '<rect x="2.5" y="5" width="19" height="14" rx="2.5"/><path d="M2.5 10h19"/><path d="M6 15h4"/>';
				break;
			case 'phone':
				$path = '<rect x="6" y="2.5" width="12" height="19" rx="2.5"/><path d="M11 18.5h2"/>';
				break;
			case 'bolt':
				$path = '<path d="M13 2.5 4.5 13.5H11l-1 8 8.5-11H12l1-8Z"/>';
				break;
			case 'wallet':
				$path = '<path d="M3 7.5A2.5 2.5 0 0 1 5.5 5H18a3 3 0 0 1 3 3v9a2.5 2.5 0 0 1-2.5 2.5h-13A2.5 2.5 0 0 1 3 17V7.5Z"/><path d="M16 12.5h2"/>';
				break;
			default:
				return '';
		}

		return $open . $path . '</svg>';
	}

	/**
	 * Whether the current user may change the plugin settings.
	 *
	 * @return bool
	 */
	public static function can_manage() {
		return current_user_can( W360N_Admin::CAP );
	}

	/**
	 * Stop the request when the user may not change the plugin settings.
	 *
	 * @return void
	 */
	public static function require_capability() {
		if ( ! self::can_manage() ) {
			wp_die( esc_html__( 'You are not allowed to change these settings.', 'notivane-order-alerts' ), '', array( 'response' => 403 ) );
		}
	}
}
