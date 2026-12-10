<?php
/**
 * Shared behaviour for every store integration.
 *
 * @package Notivane_Order_Alerts
 */

defined( 'ABSPATH' ) || exit;

/**
 * Base class for the store adapters.
 */
abstract class W360N_Integration_Base {

	/**
	 * Integration id.
	 *
	 * @var string
	 */
	protected $id = '';

	/**
	 * Human label.
	 *
	 * @var string
	 */
	protected $label = '';

	/**
	 * Plugin basenames that mean the plugin is installed and active.
	 *
	 * @var array
	 */
	protected $plugin_files = array();

	/**
	 * Extra detection callbacks.
	 *
	 * @var array
	 */
	protected $detect_callbacks = array();

	/**
	 * Integration id.
	 *
	 * @return string
	 */
	public function id() {
		return $this->id;
	}

	/**
	 * Human label.
	 *
	 * @return string
	 */
	public function label() {
		return $this->label;
	}

	/**
	 * Whether the store plugin is active on this site right now.
	 *
	 * @return bool
	 */
	public function is_detected() {
		$detected = false;

		foreach ( (array) $this->plugin_files as $file ) {
			if ( $this->is_plugin_active( $file ) ) {
				$detected = true;
				break;
			}
		}

		if ( ! $detected ) {
			foreach ( (array) $this->detect_callbacks as $callback ) {
				if ( is_callable( $callback ) && call_user_func( $callback ) ) {
					$detected = true;
					break;
				}
			}
		}

		/**
		 * Filter the detection result for one integration.
		 *
		 * @param bool   $detected Whether the store plugin was found.
		 * @param string $id       Integration id.
		 */
		return (bool) apply_filters( 'w360n_integration_detected', $detected, $this->id );
	}

	/**
	 * Whether the integration is switched on in the settings.
	 *
	 * @return bool
	 */
	public function is_enabled() {
		return W360N_Settings::integration_enabled( $this->id );
	}

	/**
	 * Is one of the given plugin files active.
	 *
	 * @param string $basename Plugin basename, such as woocommerce/woocommerce.php.
	 * @return bool
	 */
	protected function is_plugin_active( $basename ) {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		if ( is_plugin_active( $basename ) ) {
			return true;
		}

		$slug = dirname( $basename );
		if ( '.' === $slug ) {
			return false;
		}

		foreach ( (array) get_option( 'active_plugins', array() ) as $active ) {
			if ( 0 === strpos( (string) $active, $slug . '/' ) ) {
				return true;
			}
		}

		if ( is_multisite() ) {
			foreach ( (array) get_site_option( 'active_sitewide_plugins', array() ) as $active => $time ) {
				if ( 0 === strpos( (string) $active, $slug . '/' ) ) {
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * Whether this adapter's hooks were checked against the real plugin.
	 *
	 * @return bool
	 */
	public function is_verified() {
		return true;
	}

	/**
	 * Whether the integration receives its events through a webhook.
	 *
	 * @return bool
	 */
	public function is_webhook_based() {
		return false;
	}

	/**
	 * Events this integration can send, as event key => label.
	 *
	 * @return array
	 */
	abstract public function events();

	/**
	 * Hook the store plugin actions.
	 *
	 * @return void
	 */
	abstract public function register();

	/**
	 * Hand one event to the shared send path.
	 *
	 * @param string $event   Event key.
	 * @param array  $data    Placeholder values.
	 * @param string $country Country of the order, used to complete a local phone number.
	 * @return int Number of messages sent.
	 */
	protected function send( $event, array $data, $country = '', $identity = '' ) {
		return W360N_Events::dispatch( $this->id, $event, $data, '', $country, $identity );
	}

	/**
	 * Whether an object really has a public method of that name.
	 *
	 * method_exists() is true for a private or protected method too, and calling
	 * one of those is a fatal error. EDD_Payment keeps get_number() private, so
	 * the check has to look at visibility, not only at the name.
	 *
	 * @param object $object Object to inspect.
	 * @param string $name   Method name.
	 * @return bool
	 */
	protected function has_public_method( $object, $name ) {
		if ( ! is_object( $object ) || ! method_exists( $object, $name ) ) {
			return false;
		}

		try {
			$method = new ReflectionMethod( $object, $name );
		} catch ( ReflectionException $e ) {
			return false;
		}

		return $method->isPublic() && ! $method->isStatic();
	}

	/**
	 * Read a value from an array or object without assuming its shape.
	 *
	 * @param mixed        $object Array or object.
	 * @param string|array $keys   Key or list of keys to try.
	 * @param mixed        $default Fallback.
	 * @return mixed
	 */
	protected function attr( $object, $keys, $default = '' ) {
		foreach ( (array) $keys as $key ) {
			if ( is_array( $object ) && isset( $object[ $key ] ) && '' !== $object[ $key ] ) {
				return $object[ $key ];
			}

			if ( is_object( $object ) ) {
				if ( isset( $object->$key ) && '' !== $object->$key ) {
					return $object->$key;
				}

				if ( $this->has_public_method( $object, 'getAttribute' ) ) {
					$value = $object->getAttribute( $key );
					if ( null !== $value && '' !== $value ) {
						return $value;
					}
				}

				$getter = 'get_' . $key;
				if ( $this->has_public_method( $object, $getter ) ) {
					$value = call_user_func( array( $object, $getter ) );
					if ( null !== $value && '' !== $value ) {
						return $value;
					}
				}
			}
		}

		return $default;
	}

	/**
	 * Clean a value for use in a message.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	protected function text( $value ) {
		if ( is_object( $value ) && method_exists( $value, '__toString' ) ) {
			$value = (string) $value;
		}
		if ( ! is_scalar( $value ) ) {
			return '';
		}
		return trim( wp_strip_all_tags( (string) $value ) );
	}
}
