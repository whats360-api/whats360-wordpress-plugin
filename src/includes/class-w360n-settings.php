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

		/*
		 * This runs on plugins_loaded, and the defaults it writes carry translated
		 * labels, so running it there makes WordPress report early translation
		 * loading. It waits for init instead, which is still before any event can
		 * be handled.
		 */
		if ( ! did_action( 'init' ) ) {
			add_action( 'init', array( __CLASS__, 'maybe_upgrade' ), 1 );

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

		$shipped_languages = array( 'en', 'ar' );

		foreach ( W360N_Templates::all_events() as $event => $label ) {
			// Only the languages the plugin ships with are stored at install
			// time. Anything else is added by the user, and appears only then.
			$texts = array();

			foreach ( W360N_Templates::defaults( $event ) as $code => $text ) {
				if ( in_array( $code, $shipped_languages, true ) ) {
					$texts[ $code ] = $text;
				}
			}

			$events[ $event ] = array(
				'enabled'    => 0,
				'templates'  => $texts,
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

		/*
		 * The key protects the webhook addresses, so it comes from a
		 * cryptographic source and never from md5() over a pseudo-random
		 * number. random_bytes() is the source; wp_generate_password() is the
		 * fallback for a host that cannot provide it.
		 */
		try {
			$key = bin2hex( random_bytes( 16 ) );
		} catch ( \Exception $e ) {
			$key = substr( (string) preg_replace( '/[^A-Za-z0-9]/', '', wp_generate_password( 64, false, false ) ), 0, 32 );
		}

		if ( strlen( $key ) < 32 ) {
			$key = str_pad( $key, 32, 'x' );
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
					if ( isset( $values['templates_cleared'] ) && is_array( $values['templates_cleared'] ) ) {
						foreach ( W360N_Templates::languages() as $code => $label ) {
							if ( ! empty( $values['templates_cleared'][ $code ] ) ) {
								$settings[ $group ][ $event ]['templates_cleared'][ $code ] = 1;
							}
						}
					}

					/*
					 * Per-integration overrides live beside the shared text: the
					 * event keeps one shared template, and each integration may
					 * carry its own wording for it.
					 */
					if ( isset( $values['by_integration'] ) && is_array( $values['by_integration'] ) ) {
						foreach ( $values['by_integration'] as $own_id => $own_values ) {
							$own_id = sanitize_key( (string) $own_id );

							if ( '' === $own_id || ! is_array( $own_values ) ) {
								continue;
							}

							$settings[ $group ][ $event ]['by_integration'][ $own_id ] = array(
								'templates'         => array(),
								'templates_cleared' => array(),
							);

							if ( isset( $own_values['templates'] ) && is_array( $own_values['templates'] ) ) {
								foreach ( W360N_Templates::languages() as $code => $label ) {
									if ( isset( $own_values['templates'][ $code ] ) && is_string( $own_values['templates'][ $code ] ) ) {
										$settings[ $group ][ $event ]['by_integration'][ $own_id ]['templates'][ $code ] = $own_values['templates'][ $code ];
									}
								}
							}

							if ( isset( $own_values['templates_cleared'] ) && is_array( $own_values['templates_cleared'] ) ) {
								foreach ( W360N_Templates::languages() as $code => $label ) {
									if ( ! empty( $own_values['templates_cleared'][ $code ] ) ) {
										$settings[ $group ][ $event ]['by_integration'][ $own_id ]['templates_cleared'][ $code ] = 1;
									}
								}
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
	 * @return bool False when a webhook key was refused, true otherwise.
	 */
	public static function save( array $settings ) {
		$refused = false;

		/*
		 * The three webhook addresses are public, so a key of a few characters is
		 * a guess away from sending messages on the merchant's account. A new key
		 * shorter than 8 characters is refused, the previous key is kept, and the
		 * merchant is told. A key of 8 to 15 characters is accepted, because it
		 * already protects the address, and the screens warn that 16 or more is
		 * stronger. A key saved before this rule keeps working either way.
		 */
		if ( isset( $settings['webhook_key'] ) ) {
			$new = trim( (string) $settings['webhook_key'] );
			$old = get_option( self::OPTION, array() );
			$old = is_array( $old ) && isset( $old['webhook_key'] ) ? (string) $old['webhook_key'] : '';

			/*
			 * Only a key that was just changed is judged. A short key saved before
			 * this rule is sent back unchanged by the form, and refusing it would
			 * put an error in front of a merchant who only edited another field.
			 */
			if ( '' !== $new && strlen( $new ) < 8 && $new !== $old ) {
				$settings['webhook_key'] = $old;
				W360N_UI::flash( 'error', __( 'The webhook key must be at least 8 characters. The previous key was kept; use Generate to make a new one.', 'notivane-order-alerts' ) );
				$refused                 = true;
			}
		}

		update_option( self::OPTION, $settings );

		return ! $refused;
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
	 * @param string $event       Event key.
	 * @param string $integration Optional integration id. A text saved for one
	 *                            integration wins over the shared text.
	 * @return string
	 */
	public static function template( $event, $integration = '' ) {
		$settings = self::get();
		$language = W360N_Templates::language();
		$defaults = W360N_Templates::defaults( $event );

		if ( '' !== $integration && isset( $settings['events'][ $event ]['by_integration'][ $integration ] ) ) {
			$own = $settings['events'][ $event ]['by_integration'][ $integration ];

			if ( isset( $own['templates'][ $language ] ) && '' !== trim( (string) $own['templates'][ $language ] ) ) {
				return (string) $own['templates'][ $language ];
			}

			if ( ! empty( $own['templates_cleared'][ $language ] ) ) {
				return '';
			}
		}

		if ( isset( $settings['events'][ $event ]['templates'][ $language ] ) ) {
			$saved = (string) $settings['events'][ $event ]['templates'][ $language ];

			if ( '' !== trim( $saved ) ) {
				return $saved;
			}

			/*
			 * The user emptied this template and saved it: send nothing and let the
			 * Log record the documented reason. An event that was never saved keeps
			 * the shipped text through the fallback below.
			 */
			if ( ! empty( $settings['events'][ $event ]['templates_cleared'][ $language ] ) ) {
				return '';
			}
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
		/*
		 * The site's own month, the same boundary the log uses: rows are written
		 * with current_time( 'mysql' ), so a UTC month here would reset the
		 * counters at a different moment from the one the Messages figure is
		 * counted on, and the two would disagree for the first hours of a month.
		 */
		$month  = current_time( 'Y-m' );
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
