<?php
/**
 * Stored settings.
 *
 * @package Notivane_Order_Alerts
 */

defined( 'ABSPATH' ) || exit;

/**
 * Reads, validates and writes the plugin settings.
 *
 * The option name and every key that existed in 1.0.0 keep their exact name.
 * Everything added in 1.1.0 is additive: the defaults are merged in on read,
 * so a site that upgrades from 1.0.0 keeps its token, device, recipients,
 * templates and integration switches without touching anything.
 */
class W360N_Settings {

	/**
	 * Option name. Unchanged since 1.0.0.
	 */
	const OPTION = 'w360n_settings';

	/**
	 * Option that holds the monthly usage counters.
	 */
	const USAGE_OPTION = 'w360n_usage';

	/**
	 * Store the defaults on activation without overwriting anything.
	 *
	 * @return void
	 */
	public static function install_defaults() {
		if ( false === get_option( self::OPTION, false ) ) {
			add_option( self::OPTION, self::defaults() );
		}
	}

	/**
	 * Bring the stored settings and the table up to the current version.
	 *
	 * Runs on every load and does nothing at all once the stored version
	 * matches. It only adds what is missing: no value is ever rewritten,
	 * reset or dropped.
	 *
	 * @return void
	 */
	public static function maybe_upgrade() {
		$stored = get_option( 'w360n_db_version', '' );

		if ( W360N_DB_VERSION === $stored ) {
			return;
		}

		if ( false === get_option( self::OPTION, false ) ) {
			add_option( self::OPTION, self::defaults() );
		}

		W360N_Log::install();
		W360N_Log::schedule_cleanup();

		update_option( 'w360n_db_version', W360N_DB_VERSION );
	}

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function defaults() {
		$events = array();

		foreach ( W360N_Templates::all_events() as $event => $label ) {
			$events[ $event ] = array(
				'enabled'    => 0,
				'templates'  => W360N_Templates::defaults( $event ),
				'recipients' => '',
				'moderation' => 'approved',
				'device'     => '',
			);
		}

		return array(
			'token'           => '',
			'instance_id'     => '',
			'language'        => 'auto',
			'recipients'      => '',
			'retries'         => 3,
			'retention_days'  => 30,
			'webhook_key'     => '',
			'events'          => $events,
			'integrations'    => array(),
			'sandbox'         => 0,
			'device'          => '',
			'devices'         => array(),
			'devices_fetched' => 0,
			'plan_name'       => '',
			'limit_devices'   => 1,
			'limit_messages'  => 1000,
			'limit_requests'  => 10000,
			'limit_campaigns' => 100,
			'support_number'  => '201030741766',
			'default_country_code' => self::suggested_country_code(),
			'send_to_default'      => 0,
			'skip_without_customer_phone' => 0,
			'delete_data_on_uninstall'    => 0,
			'terms_accepted'              => '',
		);
	}

	/**
	 * Whether the merchant has accepted the service terms.
	 *
	 * A site that already saved a token has been sending through the service
	 * before this setting existed, so it counts as accepted after an update and
	 * its sending does not stop.
	 *
	 * @return bool
	 */
	public static function terms_accepted() {
		$settings = self::get();

		if ( ! empty( $settings['terms_accepted'] ) ) {
			return true;
		}

		return '' !== (string) $settings['token'];
	}

	/**
	 * Create and store a new shared webhook key.
	 *
	 * The key is only ever created here, from the Generate button on the
	 * Connection tab. Nothing generates it on load: while it is empty the three
	 * webhook endpoints answer 401, which is what the Connection screen and the
	 * guide tell the merchant. Generating a new one replaces the old one, so the
	 * addresses already pasted into Salla, Zid or Ecwid have to be updated.
	 *
	 * @return string The new key.
	 */
	public static function generate_webhook_key() {
		$stored = get_option( self::OPTION, array() );

		if ( ! is_array( $stored ) ) {
			$stored = array();
		}

		$key = substr( (string) preg_replace( '/[^A-Za-z0-9]/', '', wp_generate_password( 40, false, false ) ), 0, 32 );

		if ( strlen( $key ) < 8 ) {
			$key = substr( md5( (string) wp_rand() . (string) time() ), 0, 32 );
		}

		$stored['webhook_key'] = $key;
		update_option( self::OPTION, $stored );

		return $key;
	}

	/**
	 * Read the settings, filled in with defaults for anything missing.
	 *
	 * @return array
	 */
	public static function get() {
		$stored = get_option( self::OPTION, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}

		$settings = self::defaults();

		foreach ( array( 'token', 'instance_id', 'recipients', 'webhook_key', 'device', 'plan_name', 'support_number', 'terms_accepted' ) as $key ) {
			if ( isset( $stored[ $key ] ) && is_string( $stored[ $key ] ) ) {
				$settings[ $key ] = $stored[ $key ];
			}
		}

		if ( isset( $stored['language'] ) && is_string( $stored['language'] ) ) {
			$settings['language'] = $stored['language'];
		}

		if ( isset( $stored['retries'] ) ) {
			$settings['retries'] = max( 1, min( 5, (int) $stored['retries'] ) );
		}

		if ( isset( $stored['retention_days'] ) ) {
			$settings['retention_days'] = max( 1, min( 365, (int) $stored['retention_days'] ) );
		}

		$settings['sandbox'] = empty( $stored['sandbox'] ) ? 0 : 1;

		if ( array_key_exists( 'default_country_code', $stored ) ) {
			$settings['default_country_code'] = (string) preg_replace( '/\D+/', '', (string) $stored['default_country_code'] );
		}

		$settings['send_to_default'] = empty( $stored['send_to_default'] ) ? 0 : 1;
		$settings['skip_without_customer_phone'] = empty( $stored['skip_without_customer_phone'] ) ? 0 : 1;
		$settings['delete_data_on_uninstall']    = empty( $stored['delete_data_on_uninstall'] ) ? 0 : 1;

		foreach ( array( 'limit_devices', 'limit_messages', 'limit_requests', 'limit_campaigns' ) as $key ) {
			if ( isset( $stored[ $key ] ) && is_numeric( $stored[ $key ] ) ) {
				$settings[ $key ] = max( 0, (int) $stored[ $key ] );
			}
		}

		if ( isset( $stored['devices_fetched'] ) ) {
			$settings['devices_fetched'] = (int) $stored['devices_fetched'];
		}

		if ( isset( $stored['devices'] ) && is_array( $stored['devices'] ) ) {
			foreach ( $stored['devices'] as $device ) {
				if ( ! is_array( $device ) || empty( $device['id'] ) ) {
					continue;
				}

				$settings['devices'][] = array(
					'id'     => (string) $device['id'],
					'name'   => isset( $device['name'] ) ? (string) $device['name'] : '',
					'phone'  => isset( $device['phone'] ) ? (string) $device['phone'] : '',
					'status' => isset( $device['status'] ) ? (string) $device['status'] : '',
				);
			}
		}

		foreach ( array( 'events' ) as $group ) {
			if ( isset( $stored[ $group ] ) && is_array( $stored[ $group ] ) ) {
				foreach ( $stored[ $group ] as $event => $values ) {
					if ( ! isset( $settings[ $group ][ $event ] ) || ! is_array( $values ) ) {
						continue;
					}
					$settings[ $group ][ $event ]['enabled'] = empty( $values['enabled'] ) ? 0 : 1;
					if ( isset( $values['moderation'] ) && is_string( $values['moderation'] ) ) {
						$settings[ $group ][ $event ]['moderation'] = $values['moderation'];
					}
					if ( isset( $values['recipients'] ) && is_string( $values['recipients'] ) ) {
						$settings[ $group ][ $event ]['recipients'] = $values['recipients'];
					}
					if ( isset( $values['device'] ) && is_string( $values['device'] ) ) {
						$settings[ $group ][ $event ]['device'] = $values['device'];
					}
					if ( isset( $values['templates'] ) && is_array( $values['templates'] ) ) {
						foreach ( W360N_Templates::languages() as $code => $label ) {
							if ( isset( $values['templates'][ $code ] ) && is_string( $values['templates'][ $code ] ) ) {
								$settings[ $group ][ $event ]['templates'][ $code ] = $values['templates'][ $code ];
							}
						}
					}
				}
			}
		}

		if ( isset( $stored['integrations'] ) && is_array( $stored['integrations'] ) ) {
			foreach ( $stored['integrations'] as $id => $values ) {
				if ( ! is_array( $values ) ) {
					continue;
				}
				$settings['integrations'][ $id ] = array(
					'enabled' => empty( $values['enabled'] ) ? 0 : 1,
					'events'  => array(),
				);

				if ( isset( $values['shipped_status'] ) && is_string( $values['shipped_status'] ) ) {
					$settings['integrations'][ $id ]['shipped_status'] = $values['shipped_status'];
				}

				if ( isset( $values['events'] ) && is_array( $values['events'] ) ) {
					foreach ( $values['events'] as $event => $flag ) {
						$settings['integrations'][ $id ]['events'][ $event ] = empty( $flag ) ? 0 : 1;
					}
				}
			}
		}

		return $settings;
	}

	/**
	 * Save the whole settings array.
	 *
	 * @param array $settings Settings.
	 * @return void
	 */
	public static function save( array $settings ) {
		update_option( self::OPTION, $settings );
	}

	/**
	 * Whether a store integration is switched on.
	 *
	 * @param string $id Integration id.
	 * @return bool
	 */
	public static function integration_enabled( $id ) {
		$settings = self::get();
		return ! empty( $settings['integrations'][ $id ]['enabled'] );
	}

	/**
	 * Whether one integration has an event switched on. Defaults to on.
	 *
	 * @param string $id    Integration id.
	 * @param string $event Event key.
	 * @return bool
	 */
	public static function integration_event_enabled( $id, $event ) {
		$settings = self::get();

		if ( ! isset( $settings['integrations'][ $id ]['events'][ $event ] ) ) {
			return true;
		}

		return ! empty( $settings['integrations'][ $id ]['events'][ $event ] );
	}

	/**
	 * Whether one event is switched on.
	 *
	 * @param string $event Event key.
	 * @return bool
	 */
	public static function event_enabled( $event ) {
		$settings = self::get();
		return ! empty( $settings['events'][ $event ]['enabled'] );
	}

	/**
	 * The template for one event in the language in use.
	 *
	 * @param string $event Event key.
	 * @return string
	 */
	public static function template( $event ) {
		$settings = self::get();
		$language = W360N_Templates::language();
		$defaults = W360N_Templates::defaults( $event );

		if ( isset( $settings['events'][ $event ]['templates'][ $language ] ) && '' !== trim( (string) $settings['events'][ $event ]['templates'][ $language ] ) ) {
			return (string) $settings['events'][ $event ]['templates'][ $language ];
		}

		return isset( $defaults[ $language ] ) ? $defaults[ $language ] : $defaults['en'];
	}

	/**
	 * The recipients configured for one event, falling back to the global list.
	 *
	 * @param string $event Event key.
	 * @return string Comma separated list, may contain placeholders.
	 */
	public static function recipients( $event ) {
		$settings = self::get();

		if ( isset( $settings['events'][ $event ]['recipients'] ) && '' !== trim( (string) $settings['events'][ $event ]['recipients'] ) ) {
			return (string) $settings['events'][ $event ]['recipients'];
		}

		return (string) $settings['recipients'];
	}

	/**
	 * The device that sends one event.
	 *
	 * @param string $event Event key.
	 * @return string Device id, empty when none is set anywhere.
	 */
	public static function device_for_event( $event ) {
		$settings = self::get();

		if ( isset( $settings['events'][ $event ]['device'] ) && '' !== trim( (string) $settings['events'][ $event ]['device'] ) ) {
			return (string) $settings['events'][ $event ]['device'];
		}

		if ( '' !== trim( (string) $settings['device'] ) ) {
			return (string) $settings['device'];
		}

		if ( '' !== trim( (string) $settings['instance_id'] ) ) {
			return (string) $settings['instance_id'];
		}

		return self::first_device();
	}

	/**
	 * The default device used by manual sends and campaigns.
	 *
	 * @return string
	 */
	public static function default_device() {
		$settings = self::get();

		if ( '' !== trim( (string) $settings['device'] ) ) {
			return (string) $settings['device'];
		}

		if ( '' !== trim( (string) $settings['instance_id'] ) ) {
			return (string) $settings['instance_id'];
		}

		return self::first_device();
	}

	/**
	 * The first device the account listed, used when no device id is saved.
	 *
	 * @return string Device id, empty when the account has no device listed.
	 */
	public static function first_device() {
		foreach ( self::devices() as $device ) {
			if ( isset( $device['id'] ) && '' !== trim( (string) $device['id'] ) ) {
				return (string) $device['id'];
			}
		}

		return '';
	}

	/**
	 * Whether sandbox mode is on.
	 *
	 * @return bool
	 */
	public static function sandbox() {
		$settings = self::get();
		return ! empty( $settings['sandbox'] );
	}

	/**
	 * Remember the device list returned by the API, so every selector can be
	 * filled without another request.
	 *
	 * @param array $devices List of devices as the API returns them.
	 * @return void
	 */
	public static function remember_devices( array $devices ) {
		$settings = self::get();
		$clean    = array();

		foreach ( $devices as $device ) {
			if ( ! is_array( $device ) || empty( $device['id'] ) ) {
				continue;
			}

			$clean[] = array(
				'id'     => (string) $device['id'],
				'name'   => isset( $device['name'] ) ? (string) $device['name'] : '',
				'phone'  => isset( $device['phone'] ) ? (string) $device['phone'] : '',
				'status' => isset( $device['status'] ) ? (string) $device['status'] : '',
			);
		}

		$settings['devices']         = $clean;
		$settings['devices_fetched'] = time();

		self::save( $settings );
	}

	/**
	 * The remembered device list.
	 *
	 * @return array
	 */
	public static function devices() {
		$settings = self::get();
		return is_array( $settings['devices'] ) ? $settings['devices'] : array();
	}

	/**
	 * Label for one device id, using the remembered list when it is there.
	 *
	 * @param string $id Device id.
	 * @return string
	 */
	public static function device_label( $id ) {
		$id = (string) $id;

		if ( '' === $id ) {
			return __( 'No device', 'notivane-order-alerts' );
		}

		foreach ( self::devices() as $device ) {
			if ( $device['id'] === $id ) {
				$name = '' !== $device['name'] ? $device['name'] : $device['id'];
				return $name . ' (' . $device['id'] . ')';
			}
		}

		return $id;
	}

	/**
	 * The usage counters for the current month.
	 *
	 * @return array
	 */
	public static function usage() {
		$month  = gmdate( 'Y-m' );
		$stored = get_option( self::USAGE_OPTION, array() );

		if ( ! is_array( $stored ) || ! isset( $stored['month'] ) || $stored['month'] !== $month ) {
			$stored = array(
				'month'     => $month,
				'requests'  => 0,
				'campaigns' => 0,
			);
		}

		return array(
			'month'     => $month,
			'requests'  => isset( $stored['requests'] ) ? (int) $stored['requests'] : 0,
			'campaigns' => isset( $stored['campaigns'] ) ? (int) $stored['campaigns'] : 0,
		);
	}

	/**
	 * Count one API request against the monthly usage.
	 *
	 * @return void
	 */
	public static function count_request() {
		$usage = self::usage();
		++$usage['requests'];
		update_option( self::USAGE_OPTION, $usage, false );
	}

	/**
	 * Count one campaign created through the plugin against the monthly usage.
	 *
	 * @return void
	 */
	public static function count_campaign() {
		$usage = self::usage();
		++$usage['campaigns'];
		update_option( self::USAGE_OPTION, $usage, false );
	}

	/**
	 * The country code to suggest on a new install.
	 *
	 * Taken from the store's own base location when WooCommerce can tell us,
	 * so a shop that is set to Egypt starts with 20.
	 *
	 * @return string Digits only, or an empty string when the country is unknown.
	 */
	public static function suggested_country_code() {
		if ( ! function_exists( 'wc_get_base_location' ) ) {
			return '';
		}

		$location = wc_get_base_location();
		$country  = isset( $location['country'] ) ? (string) $location['country'] : '';

		return W360N_API::dial_code( $country );
	}
}
