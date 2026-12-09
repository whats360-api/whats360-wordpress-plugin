<?php
/**
 * The admin screens.
 *
 * @package Notivane_Order_Alerts
 */

defined( 'ABSPATH' ) || exit;

/**
 * Builds the settings screens and handles the form posts of the shell tabs.
 */
class W360N_Admin {

	/**
	 * Capability needed to change anything.
	 */
	const CAP = 'manage_options';

	/**
	 * User meta that remembers the setup notice was dismissed.
	 */
	const NOTICE_META = 'w360n_setup_notice_dismissed';

	/**
	 * Singleton instance.
	 *
	 * @var W360N_Admin|null
	 */
	private static $instance = null;

	/**
	 * Get the instance.
	 *
	 * @return W360N_Admin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Hook the admin screens.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'admin_post_w360n_save', array( $this, 'handle_save' ) );
		add_action( 'admin_post_w360n_test_send', array( $this, 'handle_test_send' ) );
		add_action( 'admin_post_w360n_test_connection', array( $this, 'handle_test_connection' ) );
		add_action( 'admin_post_w360n_clear_log', array( $this, 'handle_clear_log' ) );
		add_action( 'admin_init', array( $this, 'privacy_content' ) );
		add_action( 'admin_notices', array( $this, 'setup_notice' ) );
		add_action( 'admin_post_w360n_dismiss_notice', array( $this, 'handle_dismiss_notice' ) );
	}

	/**
	 * Load the plugin styles and the small script.
	 *
	 * @param string $hook_suffix Current admin page.
	 * @return void
	 */
	public function enqueue( $hook_suffix ) {
		if ( 'toplevel_page_w360n' !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style( 'w360n-admin', W360N_URL . 'assets/css/admin.css', array(), W360N_VERSION );
		wp_enqueue_script( 'w360n-admin', W360N_URL . 'assets/js/admin.js', array(), W360N_VERSION, true );
	}

	/**
	 * Suggest privacy policy text.
	 *
	 * @return void
	 */
	public function privacy_content() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}

		$content = '<p>' . esc_html__( 'This site uses the notification service to send chat messages. When a message is sent, the recipient phone number, the message text, the event that triggered it and the delivery result are sent to the service API at ', 'notivane-order-alerts' ) . esc_html( W360N_API::base_url() ) . esc_html__( ' The same details are stored in this site\'s database for the message log. Nothing else is sent.', 'notivane-order-alerts' ) . '</p>';

		wp_add_privacy_policy_content( 'Notivane Order Alerts', $content );
	}

	/**
	 * A one-time setup notice, shown until the plugin is configured.
	 *
	 * It is shown only to users who can change the settings, never on the
	 * plugin's own screens, and it stops on its own once a token is saved and
	 * an event is switched on. Dismissing it is stored per user, for good.
	 *
	 * @return void
	 */
	public function setup_notice() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( $screen && 'toplevel_page_w360n' === $screen->id ) {
			return;
		}

		if ( '' !== (string) get_user_meta( get_current_user_id(), self::NOTICE_META, true ) ) {
			return;
		}

		$settings  = W360N_Settings::get();
		$has_token = '' !== (string) $settings['token'];
		$has_event = false;

		foreach ( (array) $settings['events'] as $row ) {
			if ( ! empty( $row['enabled'] ) ) {
				$has_event = true;
				break;
			}
		}

		if ( $has_token && $has_event ) {
			return;
		}

		$message = sprintf(
			/* translators: 1: link to the Templates tab, 2: link to the Connection tab. */
			esc_html__( 'Notivane Order Alerts is installed but is not sending anything yet. Switch on the event you want in the %1$s, then add your API token on the %2$s.', 'notivane-order-alerts' ),
			'<a href="' . esc_url( W360N_UI::url( 'templates' ) ) . '">' . esc_html__( 'Templates tab', 'notivane-order-alerts' ) . '</a>',
			'<a href="' . esc_url( W360N_UI::url( 'general' ) ) . '">' . esc_html__( 'Connection tab', 'notivane-order-alerts' ) . '</a>'
		);

		$dismiss = wp_nonce_url(
			add_query_arg( array( 'action' => 'w360n_dismiss_notice' ), admin_url( 'admin-post.php' ) ),
			'w360n_dismiss_notice'
		);

		echo '<div class="notice notice-info is-dismissible w360n-setup-notice"><p>' . $message . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from esc_html__(), esc_url() and esc_html__() above.
		printf(
			'<a class="notice-dismiss" href="%1$s"><span class="screen-reader-text">%2$s</span></a></div>',
			esc_url( $dismiss ),
			esc_html__( 'Dismiss this notice.', 'notivane-order-alerts' )
		);
	}

	/**
	 * Remember that one user dismissed the setup notice.
	 *
	 * @return void
	 */
	public function handle_dismiss_notice() {
		W360N_UI::require_capability();
		check_admin_referer( 'w360n_dismiss_notice' );

		update_user_meta( get_current_user_id(), self::NOTICE_META, 1 );

		$back = wp_get_referer();

		wp_safe_redirect( $back ? $back : admin_url() );
		exit;
	}

	/**
	 * Add the menu entry.
	 *
	 * @return void
	 */
	public function add_menu() {
		add_menu_page(
			__( 'Notivane Order Alerts', 'notivane-order-alerts' ),
			__( 'Notivane Order Alerts', 'notivane-order-alerts' ),
			self::CAP,
			'w360n',
			array( $this, 'render_page' ),
			'dashicons-format-chat'
		);
	}

	/**
	 * Tabs on the screen.
	 *
	 * @return array Slug => label.
	 */
	public function tabs() {
		$tabs = array(
			'general'      => __( 'Connection', 'notivane-order-alerts' ),
			'devices'      => __( 'Devices', 'notivane-order-alerts' ),
			'send'         => __( 'Send', 'notivane-order-alerts' ),
			'campaigns'    => __( 'Campaigns', 'notivane-order-alerts' ),
			'templates'    => __( 'Templates', 'notivane-order-alerts' ),
		);

		foreach ( W360N_Integrations::instance()->adapters() as $id => $adapter ) {
			$tabs[ $id ] = $adapter->label();
		}

		$tabs['reports']      = __( 'Reports', 'notivane-order-alerts' );
		$tabs['log']          = __( 'Log', 'notivane-order-alerts' );
		$tabs['subscription'] = __( 'Subscription', 'notivane-order-alerts' );
		$tabs['guide']        = __( 'Guide', 'notivane-order-alerts' );
		$tabs['terms']        = __( 'Terms of Use', 'notivane-order-alerts' );

		return $tabs;
	}

	/**
	 * The tab being shown.
	 *
	 * @return string
	 */
	private function current_tab() {
		$tabs = $this->tabs();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading which tab to show, nothing is changed.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general';

		return isset( $tabs[ $tab ] ) ? $tab : 'general';
	}

	/**
	 * Render the screen.
	 *
	 * @return void
	 */
	public function render_page() {
		W360N_UI::require_capability();

		$tabs = $this->tabs();
		$tab  = $this->current_tab();

		echo '<div class="wrap w360n-wrap">';

		printf(
			'<h1>%1$s <span class="w360n-version">%2$s</span>%3$s</h1>',
			esc_html__( 'Notivane Order Alerts', 'notivane-order-alerts' ),
			esc_html( W360N_VERSION ),
			$this->header_links() // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built and escaped in header_links().
		);

		if ( W360N_Settings::sandbox() ) {
			printf(
				'<div class="w360n-sandbox-banner"><strong>%1$s</strong> %2$s</div>',
				esc_html__( 'Sandbox mode is on.', 'notivane-order-alerts' ),
				esc_html__( 'Every request carries sandbox=true, so the service answers without sending anything to anyone. Switch it off on the Connection tab when you are done testing.', 'notivane-order-alerts' )
			);
		}

		W360N_UI::print_notice();
		W360N_UI::print_last_result();

		echo '<h2 class="nav-tab-wrapper">';
		foreach ( $tabs as $slug => $label ) {
			printf(
				'<a href="%1$s" class="nav-tab%2$s">%3$s</a>',
				esc_url( W360N_UI::url( $slug ) ),
				$slug === $tab ? ' nav-tab-active' : '',
				esc_html( $label )
			);
		}
		echo '</h2>';

		switch ( $tab ) {
			case 'general':
				$this->render_general();
				break;
			case 'templates':
				$this->render_templates();
				break;
			case 'log':
				$this->render_log();
				break;
			case 'guide':
				W360N_Guide::render();
				break;
			case 'terms':
				W360N_Guide::render_terms();
				break;
			case 'devices':
				W360N_Admin_Devices::instance()->render();
				break;
			case 'send':
				W360N_Admin_Send::instance()->render();
				break;
			case 'campaigns':
				W360N_Admin_Campaigns::instance()->render();
				break;
			case 'reports':
				W360N_Admin_Reports::render();
				break;
			case 'subscription':
				W360N_Admin_Subscription::render();
				break;
			default:
				$this->render_integration( $tab );
				break;
		}

		echo '</div>';
	}

	/**
	 * The Contact support button and the tutorial link.
	 *
	 * @return string
	 */
	private function header_links() {
		$settings = W360N_Settings::get();
		$number   = preg_replace( '/\D+/', '', (string) $settings['support_number'] );

		$message = sprintf(
			/* translators: 1: site name, 2: site address, 3: plugin version, 4: page. */
			__( "Hello, I need help with Notivane Order Alerts.\nSite name: %1\$s\nSite address: %2\$s\nPlugin version: %3\$s\nPage: %4\$s", 'notivane-order-alerts' ),
			wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			home_url( '/' ),
			W360N_VERSION,
			$this->page_label()
		);

		$support = '' !== $number
			? 'https://wa.me/' . $number . '?text=' . rawurlencode( $message )
			: '';

		$html = '<span class="w360n-header-links">';

		if ( '' !== $support ) {
			$html .= sprintf(
				'<a class="button button-secondary" href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a>',
				esc_url( $support ),
				esc_html__( 'Contact support', 'notivane-order-alerts' )
			);
		}

		$html .= sprintf(
			'<a class="w360n-tutorial" href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a>',
			esc_url( 'https://www.youtube.com/playlist?list=PLYCgFoF0S_CxJu0cP_uflzBYnt1RHJZ0a' ),
			esc_html__( 'Watch the tutorial', 'notivane-order-alerts' )
		);

		$html .= '</span>';

		return $html;
	}

	/**
	 * The label of the page the admin is on, used in the support message.
	 *
	 * @return string
	 */
	private function page_label() {
		$tabs = $this->tabs();
		$tab  = $this->current_tab();

		return isset( $tabs[ $tab ] ) ? $tabs[ $tab ] : $tab;
	}

	/**
	 * The connection tab.
	 *
	 * @return void
	 */
	private function render_general() {
		$settings  = W360N_Settings::get();
		$languages = W360N_Templates::languages();
		$has_token = '' !== (string) $settings['token'];

		W360N_UI::form_open( 'w360n_save', 'w360n_save_general', array( 'tab' => 'general' ) );

		echo '<h2>' . esc_html__( 'Service connection', 'notivane-order-alerts' ) . ' ' . W360N_UI::help( 'w360n-guide-connection' ) . '</h2>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- help() escapes its own output.
		echo '<table class="form-table" role="presentation">';

		echo '<tr><th scope="row"><label for="w360n-token">' . esc_html__( 'API token', 'notivane-order-alerts' ) . '</label></th><td>';
		printf(
			'<input type="password" class="regular-text" id="w360n-token" name="token" value="" autocomplete="new-password" placeholder="%s" />',
			esc_attr( $has_token ? __( 'A token is saved. Paste a new one to replace it.', 'notivane-order-alerts' ) : __( 'Paste your API token', 'notivane-order-alerts' ) )
		);
		echo '<p class="description">' . esc_html__( 'The saved token is never shown on this page. Leave the field empty to keep the token you already saved.', 'notivane-order-alerts' ) . '</p>';

		printf(
			'<p class="description"><a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a></p>',
			esc_url( W360N_API::signup_url() ),
			esc_html__( 'Create an account with the service', 'notivane-order-alerts' )
		);

		if ( $has_token ) {
			printf(
				'<p><label><input type="checkbox" name="clear_token" value="1" /> %s</label></p>',
				esc_html__( 'Remove the saved token', 'notivane-order-alerts' )
			);
		}

		echo '</td></tr>';

		echo '<tr><th scope="row"><label for="w360n-instance">' . esc_html__( 'Device id', 'notivane-order-alerts' ) . '</label></th><td>';
		printf(
			'<input type="text" class="regular-text" id="w360n-instance" name="instance_id" value="%s" />',
			esc_attr( $settings['instance_id'] )
		);

		if ( ! empty( $settings['devices'] ) ) {
			echo '<p>';
			W360N_UI::device_select( 'instance_id_pick', $settings['instance_id'], 'w360n-instance-pick', __( 'Keep the id typed above', 'notivane-order-alerts' ) );
			echo '</p>';
			echo '<p class="description">' . esc_html__( 'Pick a device from the list to replace the id above, or leave the list on "Keep the id typed above".', 'notivane-order-alerts' ) . '</p>';
		} else {
			echo '<p class="description">' . esc_html__( 'The device that sends the messages. Use Test connection below to list the devices on the account.', 'notivane-order-alerts' ) . '</p>';
		}

		if ( '' === W360N_Settings::default_device() ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'No device yet: the account has no device listed, so every event message is logged as skipped. Save the token and run Test connection below, or type the device id above.', 'notivane-order-alerts' ) . '</p></div>';
		}
		echo '</td></tr>';

		echo '<tr><th scope="row"><label for="w360n-default-device">' . esc_html__( 'Default device for events', 'notivane-order-alerts' ) . '</label></th><td>';
		W360N_UI::device_select( 'device', $settings['device'], 'w360n-default-device', __( 'Use the device id above', 'notivane-order-alerts' ) );
		echo '<p class="description">' . esc_html__( 'Used by every event that has no device of its own. Leave it on the device id above to keep one device for everything.', 'notivane-order-alerts' ) . '</p></td></tr>';

		echo '<tr><th scope="row"><label for="w360n-recipients">' . esc_html__( 'Default recipients', 'notivane-order-alerts' ) . '</label></th><td>';
		printf(
			'<input type="text" class="regular-text" id="w360n-recipients" name="recipients" value="%s" />',
			esc_attr( $settings['recipients'] )
		);
		echo '<p class="description">' . esc_html__( 'Phone numbers with the country code, separated by commas. Used when an event has no recipients of its own and the order carries no customer phone number, and by every event while the switch below is on. Order events can use {customer_phone} instead.', 'notivane-order-alerts' ) . '</p></td></tr>';

		echo '<tr><th scope="row">' . esc_html__( 'Send to', 'notivane-order-alerts' ) . '</th><td>';
		printf(
			'<label><input type="checkbox" name="send_to_default" value="1"%1$s /> %2$s</label>',
			! empty( $settings['send_to_default'] ) ? ' checked' : '',
			esc_html__( 'Send every event to the default recipients instead of the customer', 'notivane-order-alerts' )
		);
		echo '<p class="description">' . esc_html__( 'Off by default: an order message goes to the customer\'s phone number when the order has one. Tick this to keep every message on the shop\'s own numbers.', 'notivane-order-alerts' ) . '</p></td></tr>';

		echo '<tr><th scope="row">' . esc_html__( 'Orders without a customer phone', 'notivane-order-alerts' ) . '</th><td>';
		printf(
			'<label><input type="checkbox" name="skip_without_customer_phone" value="1"%1$s /> %2$s</label>',
			! empty( $settings['skip_without_customer_phone'] ) ? ' checked' : '',
			esc_html__( 'Do not send when the order has no customer phone', 'notivane-order-alerts' )
		);
		echo '<p class="description">' . esc_html__( 'Off by default: such a message goes to the default recipients. Tick this to skip it instead, with the reason written in the Log.', 'notivane-order-alerts' ) . '</p></td></tr>';

		echo '<tr><th scope="row"><label for="w360n-country-code">' . esc_html__( 'Country code', 'notivane-order-alerts' ) . '</label></th><td>';
		printf(
			'<span class="w360n-plus" style="font-weight:600">+</span> <input type="text" inputmode="numeric" class="small-text" id="w360n-country-code" name="default_country_code" value="%s" />',
			esc_attr( (string) $settings['default_country_code'] )
		);
		echo '<p class="description">' . esc_html__( 'Added in front of a local phone number when the order does not say which country it is in. Type the digits only: the plus sign in front of the box is fixed. A number that already starts with + or 00 is used as it is.', 'notivane-order-alerts' ) . '</p>';

		if ( '' === (string) $settings['default_country_code'] ) {
			echo '<p class="description"><strong>' . esc_html__( 'No country code is set, so a local number on an order with no country cannot be completed: that message is skipped and the Log says why.', 'notivane-order-alerts' ) . '</strong></p>';
		}

		echo '</td></tr>';

		echo '<tr><th scope="row">' . esc_html__( 'Deleting the plugin', 'notivane-order-alerts' ) . '</th><td>';
		printf(
			'<label><input type="checkbox" name="delete_data_on_uninstall" value="1"%1$s /> %2$s</label>',
			! empty( $settings['delete_data_on_uninstall'] ) ? ' checked' : '',
			esc_html__( 'Delete all plugin data when the plugin is deleted', 'notivane-order-alerts' )
		);
		echo '<p class="description">' . esc_html__( 'Off by default: deleting or replacing the plugin keeps the settings, the token, the devices, the templates and the log, so a reinstall carries on where you left off. Tick this to have the plugin remove all of it from the database when it is deleted. Replacing the plugin with a newer zip never removes anything.', 'notivane-order-alerts' ) . '</p></td></tr>';

		echo '<tr><th scope="row">' . esc_html__( 'Terms of use', 'notivane-order-alerts' ) . '</th><td>';
		printf(
			'<label><input type="checkbox" name="terms_accepted" value="1"%1$s /> %2$s</label>',
			W360N_Settings::terms_accepted() ? ' checked disabled' : '',
			esc_html__( 'I have read and accept the terms of use of the service', 'notivane-order-alerts' )
		);
		printf(
			' <a href="%1$s">%2$s</a>',
			esc_url( W360N_UI::url( 'terms' ) ),
			esc_html__( 'Read the terms', 'notivane-order-alerts' )
		);
		echo '<p class="description">' . esc_html__( 'Nothing is sent until this is ticked. Ticking it once is enough.', 'notivane-order-alerts' ) . '</p></td></tr>';

		echo '<tr><th scope="row"><label for="w360n-language">' . esc_html__( 'Message language', 'notivane-order-alerts' ) . '</label></th><td>';
		echo '<select id="w360n-language" name="language">';
		printf(
			'<option value="auto"%1$s>%2$s</option>',
			'auto' === $settings['language'] ? ' selected' : '',
			esc_html__( 'Follow the site language', 'notivane-order-alerts' )
		);
		foreach ( $languages as $code => $label ) {
			printf(
				'<option value="%1$s"%2$s>%3$s</option>',
				esc_attr( $code ),
				$settings['language'] === $code ? ' selected' : '',
				esc_html( $label )
			);
		}
		echo '</select></td></tr>';

		echo '<tr><th scope="row"><label for="w360n-retries">' . esc_html__( 'Tries per message', 'notivane-order-alerts' ) . '</label></th><td>';
		printf(
			'<input type="number" min="1" max="5" id="w360n-retries" name="retries" value="%d" class="small-text" />',
			(int) $settings['retries']
		);
		echo '<p class="description">' . esc_html__( 'A message is retried when the network or the notification service fails, not when the API rejects it.', 'notivane-order-alerts' ) . '</p></td></tr>';

		echo '<tr><th scope="row"><label for="w360n-retention">' . esc_html__( 'Keep log entries for', 'notivane-order-alerts' ) . '</label></th><td>';
		printf(
			'<input type="number" min="1" max="365" id="w360n-retention" name="retention_days" value="%d" class="small-text" /> %s',
			(int) $settings['retention_days'],
			esc_html__( 'days', 'notivane-order-alerts' )
		);
		echo '<p class="description">' . esc_html__( 'A daily task deletes log entries older than this, so customer numbers and message texts are not kept forever. Between 1 and 365 days.', 'notivane-order-alerts' ) . '</p></td></tr>';

		echo '<tr><th scope="row"><label for="w360n-webhook">' . esc_html__( 'Webhook key', 'notivane-order-alerts' ) . '</label></th><td>';
		printf(
			'<input type="text" class="regular-text" id="w360n-webhook" name="webhook_key" value="%s" />',
			esc_attr( $settings['webhook_key'] )
		);
		echo '<p class="description">' . esc_html__( 'A shared secret that Salla, Zid or Ecwid must send with their webhook. Leave it empty to keep the webhook endpoints closed: a request that arrives without the key is rejected with 401 before the plugin reads anything.', 'notivane-order-alerts' ) . '</p>';
		printf(
			' <button type="submit" class="button button-secondary" name="w360n_generate_key" value="1">%s</button>',
			esc_html__( 'Generate a key', 'notivane-order-alerts' )
		);
		echo '<p class="description">' . esc_html__( 'Generating a new key replaces the old one, so any address already pasted into Salla, Zid or Ecwid has to be updated with the new key.', 'notivane-order-alerts' ) . '</p></td></tr>';

		echo '<tr><th scope="row">' . esc_html__( 'Sandbox mode', 'notivane-order-alerts' ) . ' ' . W360N_UI::help( 'w360n-guide-sandbox' ) . '</th><td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- help() escapes its own output.
		printf(
			'<label><input type="checkbox" name="sandbox" value="1"%1$s /> %2$s</label>',
			! empty( $settings['sandbox'] ) ? ' checked' : '',
			esc_html__( 'Add sandbox=true to every request', 'notivane-order-alerts' )
		);
		echo '<p class="description">' . esc_html__( 'The service answers without sending anything. A banner stays visible on every plugin screen while this is on.', 'notivane-order-alerts' ) . '</p></td></tr>';

		echo '<tr><th scope="row"><label for="w360n-support">' . esc_html__( 'Support number', 'notivane-order-alerts' ) . '</label></th><td>';
		printf(
			'<input type="text" class="regular-text" id="w360n-support" name="support_number" value="%s" />',
			esc_attr( $settings['support_number'] )
		);
		echo '<p class="description">' . esc_html__( 'The number the Contact support button opens, with the country code and no plus sign. Change it here when support moves to another number.', 'notivane-order-alerts' ) . '</p></td></tr>';

		echo '</table>';

		submit_button( __( 'Save connection', 'notivane-order-alerts' ) );
		W360N_UI::form_close();

		echo '<hr />';
		echo '<h2>' . esc_html__( 'Test', 'notivane-order-alerts' ) . '</h2>';
		echo '<p class="description">' . esc_html__( 'Save the token first. Test connection reads the device list and saves it for the selectors.', 'notivane-order-alerts' ) . '</p>';

		echo '<div class="w360n-row">';

		W360N_UI::form_open( 'w360n_test_connection', 'w360n_test_connection', array(), 'w360n-inline' );
		submit_button( __( 'Test connection', 'notivane-order-alerts' ), 'secondary', 'submit', false );
		W360N_UI::form_close();

		W360N_UI::form_open( 'w360n_test_send', 'w360n_test_send', array(), 'w360n-inline' );
		echo '<input type="text" name="phone" class="regular-text" placeholder="201030741766" aria-label="' . esc_attr__( 'Phone number', 'notivane-order-alerts' ) . '" /> ';
		W360N_UI::device_select( 'device', W360N_Settings::default_device(), 'w360n-test-device', '' );
		echo ' ';
		submit_button( __( 'Send test message', 'notivane-order-alerts' ), 'secondary', 'submit', false );
		W360N_UI::form_close();

		echo '</div>';

		echo '<hr />';
		echo '<h2>' . esc_html__( 'The generic hook', 'notivane-order-alerts' ) . '</h2>';
		echo '<p>' . esc_html__( 'Any plugin, form plugin or custom code can send a message through the notification service with one call:', 'notivane-order-alerts' ) . '</p>';
		echo '<pre>' . esc_html( "do_action( 'w360n_send', 'Your message text', '201030741766' );" ) . '</pre>';
		echo '<p>' . esc_html__( 'Recipients are optional: leave them out to use the default recipients. The message text supports the placeholder {site_name}.', 'notivane-order-alerts' ) . '</p>';
		echo '<p>' . esc_html__( 'For more control, pass an array. Any extra key becomes a placeholder:', 'notivane-order-alerts' ) . '</p>';
		echo '<pre>' . esc_html( "do_action( 'w360n_notify', array(\n    'message'    => 'Order {order_number} is ready for pickup.',\n    'recipients' => '201030741766',\n    'data'       => array( '{order_number}' => '1042' ),\n) );" ) . '</pre>';
		echo '<p>' . esc_html__( 'The custom message event has to be switched on in the Templates tab.', 'notivane-order-alerts' ) . '</p>';
	}

	/**
	 * The templates tab.
	 *
	 * @return void
	 */
	private function render_templates() {
		$settings  = W360N_Settings::get();
		$languages = W360N_Templates::languages();
		$events    = W360N_Templates::all_events();

		W360N_UI::form_open( 'w360n_save', 'w360n_save_templates', array( 'tab' => 'templates' ) );

		echo '<h2>' . esc_html__( 'Events and templates', 'notivane-order-alerts' ) . ' ' . W360N_UI::help( 'w360n-guide-events' ) . '</h2>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- help() escapes its own output.
		echo '<p class="description">' . esc_html__( 'Switch on the events you want. Each event keeps one template per language; the language in use is chosen in the Connection tab. A switched-off event is still recorded in the Log as skipped, with the reason.', 'notivane-order-alerts' ) . '</p>';

		foreach ( $events as $event => $label ) {
			$values       = isset( $settings['events'][ $event ] ) ? $settings['events'][ $event ] : array( 'enabled' => 0, 'templates' => array(), 'recipients' => '', 'device' => '' );
			$placeholders = W360N_Templates::placeholders( $event );
			$preview      = W360N_Templates::render( W360N_Settings::template( $event ), W360N_Templates::sample_data( $event ) );

			echo '<details class="w360n-card">';
			printf(
				'<summary><label><input type="checkbox" name="events[%1$s][enabled]" value="1"%2$s /> %3$s</label></summary>',
				esc_attr( $event ),
				! empty( $values['enabled'] ) ? ' checked' : '',
				esc_html( $label )
			);

			echo '<table class="form-table" role="presentation">';

			echo '<tr><th scope="row">' . esc_html__( 'Recipients', 'notivane-order-alerts' ) . '</th><td>';
			printf(
				'<input type="text" class="regular-text" name="events[%1$s][recipients]" value="%2$s" />',
				esc_attr( $event ),
				esc_attr( isset( $values['recipients'] ) ? $values['recipients'] : '' )
			);
			echo '<p class="description">' . esc_html__( 'Leave empty to use the default recipients.', 'notivane-order-alerts' ) . '</p></td></tr>';

			echo '<tr><th scope="row">' . esc_html__( 'Device', 'notivane-order-alerts' ) . '</th><td>';
			W360N_UI::device_select( 'events[' . $event . '][device]', isset( $values['device'] ) ? $values['device'] : '', 'w360n-event-device-' . $event, __( 'Use the default device', 'notivane-order-alerts' ) );
			echo '<p class="description">' . esc_html__( 'Which device sends this event. Leave it on the default to use the Connection tab setting.', 'notivane-order-alerts' ) . '</p></td></tr>';

			if ( 'new_comment' === $event ) {
				$mode = isset( $values['moderation'] ) ? $values['moderation'] : 'approved';
				echo '<tr><th scope="row">' . esc_html__( 'When to send', 'notivane-order-alerts' ) . '</th><td>';
				printf(
					'<label><input type="radio" name="events[%1$s][moderation]" value="approved"%2$s /> %3$s</label><br />',
					esc_attr( $event ),
					'approved' === $mode ? ' checked' : '',
					esc_html__( 'Only when the comment is approved', 'notivane-order-alerts' )
				);
				printf(
					'<label><input type="radio" name="events[%1$s][moderation]" value="any"%2$s /> %3$s</label>',
					esc_attr( $event ),
					'any' === $mode ? ' checked' : '',
					esc_html__( 'As soon as the comment is submitted, including comments held for moderation', 'notivane-order-alerts' )
				);
				echo '</td></tr>';
			}

			foreach ( $languages as $code => $language_label ) {
				$template = isset( $values['templates'][ $code ] ) ? $values['templates'][ $code ] : '';
				echo '<tr><th scope="row"><label for="w360n-tpl-' . esc_attr( $event . '-' . $code ) . '">' . esc_html( $language_label ) . '</label></th><td>';
				printf(
					'<textarea class="large-text" rows="2" id="w360n-tpl-%1$s" name="events[%2$s][templates][%3$s]">%4$s</textarea>',
					esc_attr( $event . '-' . $code ),
					esc_attr( $event ),
					esc_attr( $code ),
					esc_textarea( $template )
				);
				echo '</td></tr>';
			}

			echo '<tr><th scope="row">' . esc_html__( 'Placeholders', 'notivane-order-alerts' ) . '</th><td><code>';
			echo esc_html( implode( ' ', array_keys( $placeholders ) ) );
			echo '</code></td></tr>';

			echo '<tr><th scope="row">' . esc_html__( 'Preview', 'notivane-order-alerts' ) . '</th><td><em>';
			echo esc_html( $preview );
			echo '</em></td></tr>';

			$senders = W360N_Integrations::instance()->integrations_for_event( $event );

			if ( ! empty( $senders ) ) {
				$states = array();
				$any_on = false;

				foreach ( $senders as $sender_id => $sender_label ) {
					$on = W360N_Settings::integration_enabled( $sender_id ) && W360N_Settings::integration_event_enabled( $sender_id, $event );

					if ( $on ) {
						$any_on = true;
					}

					$states[] = sprintf(
						'%1$s (%2$s)',
						$sender_label,
						$on ? __( 'switched on', 'notivane-order-alerts' ) : __( 'switched off', 'notivane-order-alerts' )
					);
				}

				echo '<tr><th scope="row">' . esc_html__( 'Sent by', 'notivane-order-alerts' ) . '</th><td>';
				echo esc_html( implode( ', ', $states ) );

				if ( ! $any_on ) {
					echo '<p class="description"><strong>' . esc_html__( 'Nothing will be sent for this event yet: every integration that sends it is switched off in its own tab. Switch the integration on there, or switch this event off.', 'notivane-order-alerts' ) . '</strong></p>';
				}

				echo '</td></tr>';
			}

			echo '</table>';
			echo '</details>';
		}

		submit_button( __( 'Save templates', 'notivane-order-alerts' ) );
		W360N_UI::form_close();
	}

	/**
	 * One integration tab.
	 *
	 * @param string $id Integration id.
	 * @return void
	 */
	private function render_integration( $id ) {
		$adapters = W360N_Integrations::instance()->adapters();

		if ( ! isset( $adapters[ $id ] ) ) {
			echo '<p>' . esc_html__( 'Unknown integration.', 'notivane-order-alerts' ) . '</p>';
			return;
		}

		$adapter  = $adapters[ $id ];
		$settings = W360N_Settings::get();
		$detected = $adapter->is_detected();
		$enabled  = ! empty( $settings['integrations'][ $id ]['enabled'] );

		printf(
			'<h2>%1$s <span class="w360n-badge" style="background:%2$s">%3$s</span></h2>',
			esc_html( $adapter->label() ),
			$detected ? '#00a32a' : '#787c82',
			esc_html( $detected ? __( 'Detected on this site', 'notivane-order-alerts' ) : __( 'Not detected on this site', 'notivane-order-alerts' ) )
		);

		if ( ! $adapter->is_verified() ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Unverified integration: the hooks this tab uses come from the plugin\'s own documentation and have not been checked against a running copy. Switch it on, then trigger one real event in that plugin and check the Log tab for the row; if nothing appears, the hook name does not match your version and the generic hook still works.', 'notivane-order-alerts' ) . '</p></div>';
		}

		if ( ! $detected ) {
			echo '<p>' . esc_html__( 'The plugin behind this tab is not active on this site. The tab stays available so you can see what it supports, and nothing breaks while it is missing.', 'notivane-order-alerts' ) . '</p>';
		}

		W360N_UI::form_open( 'w360n_save', 'w360n_save_' . $id, array( 'tab' => $id ) );

		echo '<table class="form-table" role="presentation">';
		echo '<tr><th scope="row">' . esc_html__( 'Send through this integration', 'notivane-order-alerts' ) . '</th><td>';
		/*
		 * The label states the state, not a wish. It used to read "Switched on"
		 * whatever the value was, so an integration that was off looked on and a
		 * merchant could spend an afternoon looking for a save bug that was not
		 * there.
		 */
		printf(
			'<label><input type="checkbox" name="enabled" value="1"%1$s /> %2$s</label> <strong class="w360n-state">%3$s</strong>',
			$enabled ? ' checked' : '',
			esc_html__( 'Yes, send through this integration', 'notivane-order-alerts' ),
			$enabled
				? esc_html__( 'Currently switched on', 'notivane-order-alerts' )
				: esc_html__( 'Currently switched off: nothing is sent through this integration', 'notivane-order-alerts' )
		);
		echo '</td></tr>';

		if ( 'woocommerce' === $id ) {
			$statuses = function_exists( 'wc_get_order_statuses' ) ? wc_get_order_statuses() : array();
			$current  = W360N_Integration_WooCommerce::shipped_status();

			echo '<tr><th scope="row"><label for="w360n-shipped-status">' . esc_html__( 'Shipped status', 'notivane-order-alerts' ) . '</label></th><td>';
			echo '<select id="w360n-shipped-status" name="shipped_status">';
			printf( '<option value="">%s</option>', esc_html__( 'No shipped status on this store', 'notivane-order-alerts' ) );

			foreach ( $statuses as $slug => $label ) {
				$slug = (string) preg_replace( '/^wc-/', '', (string) $slug );
				printf(
					'<option value="%1$s"%2$s>%3$s</option>',
					esc_attr( $slug ),
					$current === $slug ? ' selected' : '',
					esc_html( $label )
				);
			}

			echo '</select>';

			if ( '' === $current ) {
				echo '<p class="description">' . esc_html__( 'WooCommerce has no shipped status of its own. Order shipped fires only when an order reaches the status you pick here. With no shipped status on the store the event stays quiet and sends nothing, which is why the list shows the status this store already treats as shipped first.', 'notivane-order-alerts' ) . '</p>';
			} else {
				echo '<p class="description">' . esc_html__( 'Order shipped fires when an order moves to this status. The status is stored by its key, so renaming its label changes nothing.', 'notivane-order-alerts' ) . '</p>';
			}

			echo '</td></tr>';
		}

		echo '</table>';

		echo '<h3>' . esc_html__( 'Events', 'notivane-order-alerts' ) . '</h3>';
		echo '<p class="description">' . esc_html__( 'An event also has to be switched on in the Templates tab, where its text lives. A switched-off event is still recorded in the Log as skipped, with the reason.', 'notivane-order-alerts' ) . '</p>';
		echo '<table class="widefat striped w360n-table" style="max-width:820px;"><tbody>';

		foreach ( $adapter->events() as $event => $label ) {
			$checked = W360N_Settings::integration_event_enabled( $id, $event );
			$master  = W360N_Settings::event_enabled( $event );

			printf(
				'<tr><td style="width:36px;"><input type="checkbox" id="w360n-%1$s-%2$s" name="events[%2$s]" value="1"%3$s /></td><td><label for="w360n-%1$s-%2$s">%4$s</label>%5$s</td></tr>',
				esc_attr( $id ),
				esc_attr( $event ),
				$checked ? ' checked' : '',
				esc_html( $label ),
				$master ? '' : ' <em>(' . esc_html__( 'switched off in Templates', 'notivane-order-alerts' ) . ')</em>'
			);
		}

		echo '</tbody></table>';

		if ( $adapter->is_webhook_based() ) {
			$endpoint = rest_url( 'w360n/v1/' . $id );
			echo '<h3>' . esc_html__( 'Webhook', 'notivane-order-alerts' ) . ' ' . W360N_UI::help( 'w360n-guide-integrations' ) . '</h3>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- help() escapes its own output.
			$webhook_settings = W360N_Settings::get();
			$webhook_key      = isset( $webhook_settings['webhook_key'] ) ? (string) $webhook_settings['webhook_key'] : '';

			if ( '' === $webhook_key ) {
				echo '<p>' . esc_html__( 'This store runs in its own platform, so it sends its order events to this site. There is no webhook key yet, so these endpoints answer 401 and nothing is accepted. Generate a key on the Connection tab, then come back here for the address:', 'notivane-order-alerts' ) . '</p>';
				echo '<pre>' . esc_html( $endpoint ) . '</pre>';
			} else {
				echo '<p>' . esc_html__( 'This store runs in its own platform, so it sends its order events to this site. Point the webhook at the address below. It already carries the shared key; when the platform can send a header instead, use the address without ?key= and send the key in the X-W360n-Key header:', 'notivane-order-alerts' ) . '</p>';
				echo '<pre>' . esc_html( $endpoint . '?key=' . $webhook_key ) . '</pre>';
				echo '<p class="description">' . esc_html__( 'Shared key: ', 'notivane-order-alerts' ) . '<code>' . esc_html( $webhook_key ) . '</code> ' . esc_html__( 'Keep it secret. A request that arrives without it is rejected with 401 before the plugin reads or writes anything.', 'notivane-order-alerts' ) . '</p>';
			}
			echo '<p class="description">' . esc_html__( 'The body is JSON with: event (order_created, order_shipped, order_delivered, order_cancelled, order_refunded), order_number, customer_name, customer_phone, total, status and tracking_url.', 'notivane-order-alerts' ) . '</p>';
			printf(
				'<p><a class="button button-secondary" href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a></p>',
				esc_url( W360N_API::go_url( 'webhooks' ) ),
				esc_html__( 'Open the webhooks page on the service', 'notivane-order-alerts' )
			);
		}

		submit_button( __( 'Save', 'notivane-order-alerts' ) );
		W360N_UI::form_close();

		printf(
			'<p><a class="button button-link" href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a></p>',
			esc_url( W360N_API::go_url( 'hookurl' ) ),
			esc_html__( 'Open HookURL on the service', 'notivane-order-alerts' )
		);
	}

	/**
	 * The log tab.
	 *
	 * @return void
	 */
	private function render_log() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading a filter, nothing is changed.
		$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
		$status = in_array( $status, array( 'sent', 'failed', 'skipped' ), true ) ? $status : '';

		$rows   = W360N_Log::recent( 100, $status );
		$counts = W360N_Log::counts();

		echo '<h2>' . esc_html__( 'Message log', 'notivane-order-alerts' ) . ' ' . W360N_UI::help( 'w360n-guide-log' ) . '</h2>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- help() escapes its own output.

		printf(
			'<p class="description">%s</p>',
			esc_html(
				sprintf(
					/* translators: %d: number of days. */
					__( 'Entries older than %d days are deleted automatically by a daily task. The retention period is set on the Connection tab. The token never appears in a log row.', 'notivane-order-alerts' ),
					(int) W360N_Log::retention_days()
				)
			)
		);

		echo '<p class="w360n-filters">';
		printf(
			'<a class="button%1$s" href="%2$s">%3$s</a> ',
			'' === $status ? ' button-primary' : '',
			esc_url( W360N_UI::url( 'log' ) ),
			esc_html__( 'All', 'notivane-order-alerts' )
		);

		foreach ( array( 'sent', 'failed', 'skipped' ) as $key ) {
			printf(
				'<a class="button%1$s" href="%2$s">%3$s (%4$d)</a> ',
				$status === $key ? ' button-primary' : '',
				esc_url( W360N_UI::url( 'log', array( 'status' => $key ) ) ),
				esc_html( ucfirst( $key ) ),
				isset( $counts[ $key ] ) ? (int) $counts[ $key ] : 0
			);
		}
		echo '</p>';

		if ( empty( $rows ) ) {
			echo '<p>' . esc_html__( 'Nothing recorded yet.', 'notivane-order-alerts' ) . '</p>';
		} else {
			echo '<table class="widefat striped w360n-table"><thead><tr>';
			foreach ( array( __( 'When', 'notivane-order-alerts' ), __( 'Integration', 'notivane-order-alerts' ), __( 'Event', 'notivane-order-alerts' ), __( 'Device', 'notivane-order-alerts' ), __( 'Recipient', 'notivane-order-alerts' ), __( 'Status', 'notivane-order-alerts' ), __( 'Tries', 'notivane-order-alerts' ), __( 'HTTP', 'notivane-order-alerts' ), __( 'Message', 'notivane-order-alerts' ), __( 'Detail', 'notivane-order-alerts' ) ) as $heading ) {
				echo '<th scope="col">' . esc_html( $heading ) . '</th>';
			}
			echo '</tr></thead><tbody>';

			foreach ( $rows as $row ) {
				$context = isset( $row['context'] ) ? json_decode( (string) $row['context'], true ) : null;

				echo '<tr>';
				echo '<td>' . esc_html( (string) $row['created_at'] ) . '</td>';
				echo '<td>' . esc_html( (string) $row['integration'] ) . '</td>';
				echo '<td>' . esc_html( (string) $row['event'] ) . '</td>';
				echo '<td>' . esc_html( W360N_Settings::device_label( (string) $row['device'] ) ) . '</td>';
				echo '<td>' . esc_html( (string) $row['recipient'] ) . '</td>';
				echo '<td>' . W360N_UI::badge( (string) $row['status'] ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- badge() escapes its own output.
				echo '<td>' . esc_html( (string) $row['attempts'] ) . '</td>';
				echo '<td>' . esc_html( (string) $row['http_code'] ) . '</td>';
				echo '<td>' . esc_html( wp_trim_words( (string) $row['message'], 20 ) ) . '</td>';
				echo '<td>';

				if ( 'skipped' === (string) $row['status'] ) {
					echo esc_html( (string) $row['response'] );
				} elseif ( is_array( $context ) ) {
					echo '<details class="w360n-row-detail"><summary>' . esc_html__( 'Show response', 'notivane-order-alerts' ) . '</summary>';
					echo '<p><code>' . esc_html( isset( $context['request'] ) ? (string) $context['request'] : '' ) . '</code></p>';

					if ( isset( $context['response'] ) && is_array( $context['response'] ) ) {
						echo '<table class="widefat striped"><tbody>';
						foreach ( $context['response'] as $field ) {
							printf(
								'<tr><th scope="row">%1$s</th><td>%2$s</td></tr>',
								esc_html( (string) $field[0] ),
								esc_html( (string) $field[1] )
							);
						}
						echo '</tbody></table>';
					}

					echo '</details>';
				} else {
					echo esc_html( (string) $row['response'] );
				}

				echo '</td>';
				echo '</tr>';
			}

			echo '</tbody></table>';
		}

		echo '<div class="w360n-row" style="margin-top:1em;">';

		W360N_UI::form_open( 'w360n_clear_log', 'w360n_clear_log', array(), 'w360n-inline' );
		printf(
			'<button type="submit" class="button button-secondary" data-w360n-confirm="%s">%2$s</button>',
			esc_attr__( 'This deletes every log row. Continue?', 'notivane-order-alerts' ),
			esc_html__( 'Clear the log', 'notivane-order-alerts' )
		);
		W360N_UI::form_close();

		echo '</div>';
	}

	/**
	 * Save one tab.
	 *
	 * @return void
	 */
	public function handle_save() {
		W360N_UI::require_capability();

		$tab = isset( $_POST['tab'] ) ? sanitize_key( wp_unslash( $_POST['tab'] ) ) : '';

		check_admin_referer( 'w360n_save_' . $tab );

		/*
		 * The Generate a key button is a submit button inside this form, so the
		 * key is created by a POST that already carries the form nonce - never by
		 * a GET link, which any other page could point at.
		 */
		if ( isset( $_POST['w360n_generate_key'] ) ) {
			W360N_Settings::generate_webhook_key();

			W360N_UI::flash( 'success', __( 'A new webhook key was generated. The webhook endpoints accept it from now on, and any address already pasted into Salla, Zid or Ecwid has to be updated.', 'notivane-order-alerts' ) );
			wp_safe_redirect( W360N_UI::url( 'general' ) );
			exit;
		}

		$settings = W360N_Settings::get();

		if ( 'general' === $tab ) {
			// The field is always empty on screen, so an empty value keeps the token
			// that is already stored and only a typed token replaces it.
			$posted_token = isset( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '';

			if ( '' !== $posted_token ) {
				$settings['token'] = $posted_token;
			}

			if ( ! empty( $_POST['clear_token'] ) ) {
				$settings['token'] = '';
			}

			$settings['instance_id'] = isset( $_POST['instance_id'] ) ? sanitize_text_field( wp_unslash( $_POST['instance_id'] ) ) : '';

			if ( ! empty( $_POST['instance_id_pick'] ) ) {
				$settings['instance_id'] = sanitize_text_field( wp_unslash( $_POST['instance_id_pick'] ) );
			}

			$settings['device']         = isset( $_POST['device'] ) ? sanitize_text_field( wp_unslash( $_POST['device'] ) ) : '';
			$settings['recipients']     = isset( $_POST['recipients'] ) ? sanitize_text_field( wp_unslash( $_POST['recipients'] ) ) : '';
			$settings['webhook_key']    = isset( $_POST['webhook_key'] ) ? sanitize_text_field( wp_unslash( $_POST['webhook_key'] ) ) : '';
			$settings['retries']        = isset( $_POST['retries'] ) ? max( 1, min( 5, (int) $_POST['retries'] ) ) : 3;
			$settings['retention_days'] = isset( $_POST['retention_days'] ) ? max( 1, min( 365, (int) $_POST['retention_days'] ) ) : 30;
			$settings['sandbox']        = empty( $_POST['sandbox'] ) ? 0 : 1;
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- every non-digit is removed here.
			$settings['support_number'] = isset( $_POST['support_number'] ) ? preg_replace( '/\D+/', '', (string) wp_unslash( $_POST['support_number'] ) ) : '201030741766';
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- every non-digit is removed below.
			$settings['default_country_code'] = isset( $_POST['default_country_code'] ) ? substr( preg_replace( '/\D+/', '', (string) wp_unslash( $_POST['default_country_code'] ) ), 0, 3 ) : '';
			$settings['send_to_default']      = empty( $_POST['send_to_default'] ) ? 0 : 1;
			$settings['skip_without_customer_phone'] = empty( $_POST['skip_without_customer_phone'] ) ? 0 : 1;
			$settings['delete_data_on_uninstall']    = empty( $_POST['delete_data_on_uninstall'] ) ? 0 : 1;

			// Accepting the terms is one way: ticking the box records it with the
			// time, and a save without it never clears an acceptance already given.
			if ( ! empty( $_POST['terms_accepted'] ) && empty( $settings['terms_accepted'] ) ) {
				$settings['terms_accepted'] = '1 ' . current_time( 'mysql' );
			}

			$language = isset( $_POST['language'] ) ? sanitize_key( wp_unslash( $_POST['language'] ) ) : 'auto';
			$allowed  = array_merge( array( 'auto' ), array_keys( W360N_Templates::languages() ) );
			$settings['language'] = in_array( $language, $allowed, true ) ? $language : 'auto';

			W360N_Log::schedule_cleanup();
		} elseif ( 'templates' === $tab ) {
			$events = W360N_Templates::all_events();
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each field is sanitized below.
			$input = isset( $_POST['events'] ) && is_array( $_POST['events'] ) ? wp_unslash( $_POST['events'] ) : array();

			foreach ( $events as $event => $label ) {
				$row = isset( $input[ $event ] ) && is_array( $input[ $event ] ) ? $input[ $event ] : array();

				$settings['events'][ $event ]['enabled']    = empty( $row['enabled'] ) ? 0 : 1;
				$settings['events'][ $event ]['recipients'] = isset( $row['recipients'] ) ? sanitize_text_field( (string) $row['recipients'] ) : '';
				$settings['events'][ $event ]['device']     = isset( $row['device'] ) ? sanitize_text_field( (string) $row['device'] ) : '';

				if ( 'new_comment' === $event ) {
					$mode = isset( $row['moderation'] ) ? sanitize_key( (string) $row['moderation'] ) : 'approved';
					$settings['events'][ $event ]['moderation'] = 'any' === $mode ? 'any' : 'approved';
				}

				foreach ( array_keys( W360N_Templates::languages() ) as $code ) {
					if ( isset( $row['templates'][ $code ] ) ) {
						$text = sanitize_textarea_field( (string) $row['templates'][ $code ] );
						$settings['events'][ $event ]['templates'][ $code ] = '' !== trim( $text ) ? $text : W360N_Templates::defaults( $event )[ $code ];
					}
				}
			}
		} else {
			$adapters = W360N_Integrations::instance()->adapters();
			if ( ! isset( $adapters[ $tab ] ) ) {
				W360N_UI::flash( 'error', __( 'Unknown tab.', 'notivane-order-alerts' ) );
				wp_safe_redirect( W360N_UI::url( 'general' ) );
				exit;
			}

			$settings['integrations'][ $tab ]['enabled'] = empty( $_POST['enabled'] ) ? 0 : 1;

			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only the keys are read, the values are on/off flags.
			$input = isset( $_POST['events'] ) && is_array( $_POST['events'] ) ? wp_unslash( $_POST['events'] ) : array();

			foreach ( array_keys( $adapters[ $tab ]->events() ) as $event ) {
				$settings['integrations'][ $tab ]['events'][ $event ] = empty( $input[ $event ] ) ? 0 : 1;
			}

			if ( 'woocommerce' === $tab ) {
				$shipped = isset( $_POST['shipped_status'] ) ? sanitize_key( wp_unslash( $_POST['shipped_status'] ) ) : '';

				if ( '' !== $shipped && function_exists( 'wc_get_order_statuses' ) ) {
					$valid = array();

					foreach ( array_keys( wc_get_order_statuses() ) as $slug ) {
						$valid[] = (string) preg_replace( '/^wc-/', '', (string) $slug );
					}

					if ( ! in_array( $shipped, $valid, true ) ) {
						$shipped = '';
					}
				}

				$settings['integrations'][ $tab ]['shipped_status'] = $shipped;
			}
		}

		W360N_Settings::save( $settings );

		W360N_UI::flash( 'success', __( 'Saved.', 'notivane-order-alerts' ) );
		wp_safe_redirect( W360N_UI::url( $tab ) );
		exit;
	}

	/**
	 * Check the token by listing devices.
	 *
	 * @return void
	 */
	public function handle_test_connection() {
		W360N_UI::require_capability();
		check_admin_referer( 'w360n_test_connection' );

		if ( ! W360N_Settings::terms_accepted() ) {
			W360N_Events::log_skipped( 'test', 'connection', '', '', __( 'Terms of use not accepted', 'notivane-order-alerts' ) );
			W360N_UI::flash( 'error', __( 'Accept the terms of use on the Connection tab first, then test the connection.', 'notivane-order-alerts' ) );
			wp_safe_redirect( W360N_UI::url( 'general' ) );
			exit;
		}

		$api    = W360N_API::from_settings();
		$result = $api->devices();

		W360N_UI::store_result( __( 'Test connection', 'notivane-order-alerts' ), $result );

		if ( empty( $result['ok'] ) ) {
			$reason = '' !== (string) $result['message'] ? W360N_API::failure_reason( $result ) : __( 'The connection test failed.', 'notivane-order-alerts' );

			W360N_Events::log_skipped(
				'test',
				'connection',
				'',
				'',
				$reason
			);

			W360N_UI::flash( 'error', $reason );
			wp_safe_redirect( W360N_UI::url( 'general' ) );
			exit;
		}

		W360N_Settings::remember_devices( $result['devices'] );

		// A fresh install has no device id saved yet. Fill it with the first
		// device on the account, so event messages are not skipped as "no device".
		$filled = '';
		$stored = W360N_Settings::get();

		if ( '' === trim( (string) $stored['instance_id'] ) ) {
			$first = W360N_Settings::first_device();

			if ( '' !== $first ) {
				$stored['instance_id'] = $first;
				W360N_Settings::save( $stored );

				/* translators: %s: device id. */
				$filled = ' ' . sprintf( __( 'The device id field was empty, so %s is saved as the device.', 'notivane-order-alerts' ), $first );
			}
		}

		$names = array();
		foreach ( $result['devices'] as $device ) {
			$id      = isset( $device['id'] ) ? (string) $device['id'] : '';
			$label   = isset( $device['name'] ) ? (string) $device['name'] : '';
			$status  = isset( $device['status'] ) ? (string) $device['status'] : '';
			$names[] = trim( $id . ( '' !== $label ? ' (' . $label . ')' : '' ) . ( '' !== $status ? ' ' . $status : '' ) );
		}

		W360N_UI::flash(
			'success',
			( empty( $names )
				? __( 'Connected, but this account has no devices yet. Create one on the Devices tab.', 'notivane-order-alerts' )
				: sprintf(
					/* translators: %d: number of devices, %s: list. */
					__( 'Connected. %1$d devices on this account: %2$s', 'notivane-order-alerts' ),
					count( $names ),
					implode( ', ', $names )
				) ) . $filled
		);

		wp_safe_redirect( W360N_UI::url( 'general' ) );
		exit;
	}

	/**
	 * Send a test message.
	 *
	 * @return void
	 */
	public function handle_test_send() {
		W360N_UI::require_capability();
		check_admin_referer( 'w360n_test_send' );

		$phone  = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
		$device = isset( $_POST['device'] ) ? sanitize_text_field( wp_unslash( $_POST['device'] ) ) : '';

		if ( '' === $device ) {
			$device = W360N_Settings::default_device();
		}

		$jid = W360N_API::to_jid( $phone );

		if ( ! W360N_Settings::terms_accepted() ) {
			W360N_Events::log_skipped( 'test', 'test', '', $device, __( 'Terms of use not accepted', 'notivane-order-alerts' ) );
			W360N_UI::flash( 'error', __( 'Accept the terms of use on the Connection tab first, then send again.', 'notivane-order-alerts' ) );
			wp_safe_redirect( W360N_UI::url( 'general' ) );
			exit;
		}

		if ( '' === $jid ) {
			W360N_Events::log_skipped(
				'test',
				'test',
				'',
				$device,
				'' === trim( $phone )
					? __( 'Rejected: no phone number was typed, so the test message was not sent.', 'notivane-order-alerts' )
					/* translators: %s: phone number. */
					: sprintf( __( 'Rejected: %s is not a usable phone number, so the test message was not sent.', 'notivane-order-alerts' ), $phone )
			);
			W360N_UI::flash( 'error', __( 'Enter a phone number with the country code, for example 201030741766.', 'notivane-order-alerts' ) );
			wp_safe_redirect( W360N_UI::url( 'general' ) );
			exit;
		}

		$settings = W360N_Settings::get();
		$api      = new W360N_API( (string) $settings['token'], (string) $device, ! empty( $settings['sandbox'] ) );

		$message = sprintf(
			/* translators: %s: site name. */
			__( 'This is a test message from %s.', 'notivane-order-alerts' ),
			wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES )
		);

		$result = $api->send_with_retry( $jid, $message, 1 );
		$detail = $result['result'];

		W360N_UI::store_result( __( 'Test message', 'notivane-order-alerts' ), $detail );

		W360N_Log::add(
			array(
				'integration' => 'test',
				'event'       => 'test',
				'recipient'   => $jid,
				'status'      => $result['ok'] ? 'sent' : 'failed',
				'attempts'    => $result['attempts'],
				'message'     => $message,
				'response'    => $result['ok'] ? (string) $detail['message'] : W360N_API::failure_reason( $detail ),
				'device'      => $device,
				'http_code'   => (int) $detail['code'],
				'context'     => wp_json_encode(
					array(
						'request'       => $detail['request_url'],
						'success'       => $detail['success'],
						'response'      => $detail['fields'],
						'sandbox'       => $detail['sandbox'],
						'recipient_raw' => $phone,
					)
				),
			)
		);

		if ( $result['ok'] ) {
			W360N_UI::flash( 'success', __( 'Test message accepted by the service.', 'notivane-order-alerts' ) );
		} else {
			W360N_UI::flash( 'error', W360N_API::failure_reason( $detail ) );
		}

		wp_safe_redirect( W360N_UI::url( 'general' ) );
		exit;
	}

	/**
	 * Empty the log table.
	 *
	 * @return void
	 */
	public function handle_clear_log() {
		W360N_UI::require_capability();
		check_admin_referer( 'w360n_clear_log' );

		W360N_Log::clear();

		W360N_UI::flash( 'success', __( 'Log cleared.', 'notivane-order-alerts' ) );
		wp_safe_redirect( W360N_UI::url( 'log' ) );
		exit;
	}
}
