<?php
/**
 * Client for the notification service REST API.
 *
 * @package Notivane_Order_Alerts
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sends messages and manages devices and campaigns through the service API.
 *
 * The token travels in an Authorization: Bearer header and the recipient
 * numbers and message text travel in a POST body, wrapped in the envelope
 * {"params":{...},"body":{...},"method":"GET"|"POST"} that the service relay
 * unwraps into the query-string call the origin requires. No URL this plugin
 * builds carries the token, a phone number or a message text. Nothing this
 * class returns ever contains the token either: every error, message and log
 * row goes through redact() first.
 */
class W360N_API {

	/**
	 * Notification service API base URL. The only host this plugin calls.
	 */
	const BASE_URL = 'https://ntv-api.notivane.workers.dev';

	/**
	 * Account page where an account holder signs in and copies the API token.
	 */
	const SIGNUP_URL = 'https://whats360.live/user/register';

	/**
	 * Account API token.
	 *
	 * @var string
	 */
	private $token;

	/**
	 * Device identifier.
	 *
	 * @var string
	 */
	private $instance_id;

	/**
	 * Whether requests carry sandbox=true.
	 *
	 * @var bool
	 */
	private $sandbox;

	/**
	 * Seconds one HTTP request may take.
	 *
	 * @var int
	 */
	private $timeout = 25;

	/**
	 * Unix time after which no further attempt is started, or 0 for no limit.
	 *
	 * @var float
	 */
	private $deadline = 0.0;

	/**
	 * Constructor.
	 *
	 * @param string $token       Account API token.
	 * @param string $instance_id Device identifier.
	 * @param bool   $sandbox     Send every request in sandbox mode.
	 */
	public function __construct( $token = '', $instance_id = '', $sandbox = false ) {
		$this->token       = (string) $token;
		$this->instance_id = (string) $instance_id;
		$this->sandbox     = (bool) $sandbox;
	}

	/**
	 * Build a client from the stored settings.
	 *
	 * @return W360N_API
	 */
	public static function from_settings() {
		$settings = W360N_Settings::get();
		return new self( $settings['token'], $settings['instance_id'], ! empty( $settings['sandbox'] ) );
	}

	/**
	 * The API base URL, filterable so a site can point it elsewhere.
	 *
	 * @return string
	 */
	public static function base_url() {
		/**
		 * Filter the notification service API base URL.
		 *
		 * @param string $url Base URL.
		 */
		return untrailingslashit( (string) apply_filters( 'w360n_api_base_url', self::BASE_URL ) );
	}

	/**
	 * A link that goes through the service's own redirect.
	 *
	 * The service has no API endpoint for these pages, so the plugin links out
	 * to the redirect the service publishes for them.
	 *
	 * @param string $slug Page slug: webhooks, hookurl, plan or developers.
	 * @return string
	 */
	public static function go_url( $slug ) {
		$slug = sanitize_key( $slug );
		return self::base_url() . '/go/' . $slug;
	}

	/**
	 * The page where an account holder copies the API token.
	 *
	 * @return string
	 */
	public static function signup_url() {
		/**
		 * Filter the address of the account page that shows the API token.
		 *
		 * @param string $url Page URL.
		 */
		return (string) apply_filters( 'w360n_signup_url', self::SIGNUP_URL );
	}

	/**
	 * Whether the client has the credentials it needs to send.
	 *
	 * @return bool
	 */
	public function is_configured() {
		return '' !== $this->token && '' !== $this->instance_id;
	}

	/**
	 * Whether the client has a token at all.
	 *
	 * @return bool
	 */
	public function has_token() {
		return '' !== $this->token;
	}

	/**
	 * Whether this client sends in sandbox mode.
	 *
	 * @return bool
	 */
	public function is_sandbox() {
		return $this->sandbox;
	}

	/**
	 * How long one request may take.
	 *
	 * Used by the event path, where the send runs inside a shop request: a
	 * checkout must not wait on a service that is slow or down.
	 *
	 * @param int $seconds Seconds, clamped between 3 and 30.
	 * @return void
	 */
	public function set_timeout( $seconds ) {
		$this->timeout = max( 3, min( 30, (int) $seconds ) );
	}

	/**
	 * Stop retrying after this many seconds from now.
	 *
	 * @param int $seconds Seconds, clamped between 3 and 60.
	 * @return void
	 */
	public function set_deadline( $seconds ) {
		$this->deadline = microtime( true ) + max( 3, min( 60, (int) $seconds ) );
	}

	/**
	 * Turn a phone number into a chat JID.
	 *
	 * @param string $phone   Raw phone number.
	 * @param string $country Two letter country of the order, when there is one.
	 * @return string Empty string when the number cannot be used.
	 */
	public static function to_jid( $phone, $country = '' ) {
		$raw    = trim( (string) $phone );
		$plus   = ( '' !== $raw && '+' === substr( $raw, 0, 1 ) );
		$digits = preg_replace( '/\D+/', '', $raw );

		if ( ! is_string( $digits ) || '' === $digits ) {
			return '';
		}

		// A number written with + or 00 is already international and is left alone.
		if ( ! $plus && 0 !== strpos( $digits, '00' ) ) {
			$code = self::dial_code( $country );

			if ( '' === $code ) {
				$settings = W360N_Settings::get();
				$code     = isset( $settings['default_country_code'] ) ? (string) $settings['default_country_code'] : '';
			}

			if ( '' !== $code && 0 === strpos( $digits, '0' ) ) {
				$digits = $code . substr( $digits, 1 );
			} elseif ( '' !== $code && 0 !== strpos( $digits, $code ) && strlen( $digits ) < 11 ) {
				$digits = $code . $digits;
			}
		} elseif ( ! $plus ) {
			$digits = substr( $digits, 2 );
		}

		/*
		 * No dialling code starts with 0, so a leading zero here means the number
		 * was never completed into an international one.
		 */
		if ( 0 === strpos( $digits, '0' ) ) {
			return '';
		}

		if ( strlen( $digits ) < 8 || strlen( $digits ) > 15 ) {
			return '';
		}

		return $digits . '@s.whatsapp.net';
	}

	/**
	 * Dialling code for an ISO country code.
	 *
	 * @param string $country Two letter ISO code, such as EG.
	 * @return string Digits only, or an empty string when the country is unknown.
	 */
	public static function dial_code( $country ) {
		$country = strtoupper( (string) preg_replace( '/[^A-Za-z]/', '', (string) $country ) );

		if ( 2 !== strlen( $country ) ) {
			return '';
		}

		$map = array(
			'AE' => '971',
			'AT' => '43',
			'AU' => '61',
			'BE' => '32',
			'BH' => '973',
			'BR' => '55',
			'CA' => '1',
			'CH' => '41',
			'CN' => '86',
			'DE' => '49',
			'DK' => '45',
			'DZ' => '213',
			'EG' => '20',
			'ES' => '34',
			'FR' => '33',
			'GB' => '44',
			'ID' => '62',
			'IN' => '91',
			'IQ' => '964',
			'IT' => '39',
			'JO' => '962',
			'JP' => '81',
			'KE' => '254',
			'KW' => '965',
			'LB' => '961',
			'LY' => '218',
			'MA' => '212',
			'MX' => '52',
			'MY' => '60',
			'NG' => '234',
			'NL' => '31',
			'NO' => '47',
			'OM' => '968',
			'PK' => '92',
			'PL' => '48',
			'PS' => '970',
			'QA' => '974',
			'RU' => '7',
			'SA' => '966',
			'SD' => '249',
			'SE' => '46',
			'SG' => '65',
			'SY' => '963',
			'TN' => '216',
			'TR' => '90',
			'US' => '1',
			'YE' => '967',
			'ZA' => '27',
		);

		return isset( $map[ $country ] ) ? $map[ $country ] : '';
	}

	/**
	 * Remove the token from any text that may be shown, stored or logged.
	 *
	 * @param string $text  Text that may contain the token.
	 * @param string $token Token to remove. Defaults to the stored one.
	 * @return string
	 */
	public static function redact( $text, $token = '' ) {
		$text = (string) $text;

		if ( '' === $text ) {
			return '';
		}

		$tokens = array();

		if ( '' !== (string) $token ) {
			$tokens[] = (string) $token;
		}

		$settings = W360N_Settings::get();
		if ( '' !== (string) $settings['token'] ) {
			$tokens[] = (string) $settings['token'];
		}

		// The webhook key travels in the webhook URL, so it is a secret too.
		if ( isset( $settings['webhook_key'] ) && strlen( (string) $settings['webhook_key'] ) >= 8 ) {
			$tokens[] = (string) $settings['webhook_key'];
		}

		foreach ( $tokens as $value ) {
			$text = str_replace( array( rawurlencode( $value ), urlencode( $value ), $value ), '[redacted]', $text );
		}

		// Catch any token parameter that survived, including one from another account.
		$text = preg_replace( '/([?&]token=)[^&\s"\']+/i', '$1[redacted]', $text );
		$text = preg_replace( '/([?&]key=)[^&\s"\']+/i', '$1[redacted]', $text );
		$text = preg_replace( '/(Bearer\s+)[A-Za-z0-9._\-]+/i', '$1[redacted]', $text );

		return (string) $text;
	}

	/**
	 * Flatten a response body into simple rows for the Response block.
	 *
	 * @param mixed  $value Value to flatten.
	 * @param string $prefix Key prefix.
	 * @return array List of array( key, value ).
	 */
	public static function flatten( $value, $prefix = '' ) {
		$rows = array();

		if ( ! is_array( $value ) ) {
			$rows[] = array( $prefix, self::scalar_text( $value ) );
			return $rows;
		}

		foreach ( $value as $key => $item ) {
			$label = '' === $prefix ? (string) $key : $prefix . '.' . $key;

			if ( is_array( $item ) ) {
				foreach ( self::flatten( $item, $label ) as $row ) {
					$rows[] = $row;
				}
				continue;
			}

			$rows[] = array( $label, self::scalar_text( $item ) );
		}

		return $rows;
	}

	/**
	 * A value as a short string for display.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	private static function scalar_text( $value ) {
		if ( is_bool( $value ) ) {
			return $value ? 'true' : 'false';
		}

		if ( null === $value ) {
			return 'null';
		}

		if ( is_scalar( $value ) ) {
			return self::redact( (string) $value );
		}

		return self::redact( (string) wp_json_encode( $value ) );
	}

	/**
	 * What an error code means and what to do about it.
	 *
	 * @param int    $code  HTTP status code.
	 * @param string $error Error string the API returned.
	 * @return array{code:int,meaning:string,action:string}
	 */
	public static function explain( $code, $error = '' ) {
		$code    = (int) $code;
		$meaning = '';
		$action  = '';

		switch ( $code ) {
			case 400:
				$meaning = __( 'The request was rejected as incorrect. In practice this is a missing or empty parameter, or a token the service does not recognise.', 'notivane-order-alerts' );
				$action  = __( 'Check that the token is saved and that the device id, the recipient number and the message are all filled in. Read the error text the API returned for the exact parameter.', 'notivane-order-alerts' );
				break;
			case 401:
				$meaning = __( 'The token is wrong or has expired.', 'notivane-order-alerts' );
				$action  = __( 'Open the service, copy the current token and paste it on the Connection tab. If the token was renewed, the old one stops working immediately.', 'notivane-order-alerts' );
				break;
			case 403:
				$meaning = __( 'The account has reached a limit of its plan: messages or API requests.', 'notivane-order-alerts' );
				$action  = __( 'Compare the usage on the Subscription tab with the limits, and either wait for the month to reset or move to a larger plan on the service side.', 'notivane-order-alerts' );
				break;
			case 404:
				$meaning = __( 'The device id was not found on this account.', 'notivane-order-alerts' );
				$action  = __( 'Open the Devices tab, refresh the list, and pick the device again. A device that was deleted on the service side has to be chosen again here.', 'notivane-order-alerts' );
				break;
			case 463:
				$meaning = __( 'The recipient number has not opened a chat with this device yet, so the service cannot start the conversation.', 'notivane-order-alerts' );
				$action  = __( 'Send one message from the device phone to that number first, then send again. This is a restriction of the chat platform, not of this plugin.', 'notivane-order-alerts' );
				break;
			case 500:
				$meaning = __( 'The service had an internal error while handling the request.', 'notivane-order-alerts' );
				$action  = __( 'Try again in a few minutes. The plugin already retries a failed message a few times; if it keeps failing, contact support with the response shown here.', 'notivane-order-alerts' );
				break;
			case 0:
				$meaning = __( 'The request never reached the service. This is a network problem on the site or in its hosting.', 'notivane-order-alerts' );
				$action  = __( 'Check that the site can make outgoing HTTPS requests, then try again.', 'notivane-order-alerts' );
				break;
			default:
				$meaning = __( 'The service returned an unexpected status.', 'notivane-order-alerts' );
				$action  = __( 'Read the message and the response fields below, then contact support if it keeps happening.', 'notivane-order-alerts' );
				break;
		}

		if ( '' !== $error ) {
			$action = $action . ' ' . sprintf(
				/* translators: %s: error string returned by the API. */
				__( 'The service said: %s', 'notivane-order-alerts' ),
				$error
			);
		}

		return array(
			'code'    => $code,
			'meaning' => $meaning,
			'action'  => $action,
		);
	}

	/**
	 * Make one request.
	 *
	 * @param string     $path    Path under /api/v1, for example send-text.
	 * @param array      $params  Query parameters, without the token.
	 * @param array|null $body    JSON body for a POST request.
	 * @param string     $method  GET or POST.
	 * @return array
	 */
	public function request( $path, array $params = array(), $body = null, $method = 'GET' ) {
		$method = 'POST' === strtoupper( (string) $method ) ? 'POST' : 'GET';
		$path   = ltrim( (string) $path, '/' );

		if ( $this->sandbox ) {
			$params['sandbox'] = 'true';
		}

		$url = self::base_url() . '/api/v1/' . $path;

		$started = microtime( true );

		if ( '' !== (string) $this->token ) {
			/*
			 * The token goes in a header and the parameters and body go in the
			 * POST body, so the URL above carries none of them.
			 */
			$payload = array(
				'params' => $params,
				'body'   => ( 'POST' === $method && is_array( $body ) ) ? $body : null,
				'method' => $method,
			);

			$args = array(
				'timeout'     => $this->timeout,
				'redirection' => 2,
				'headers'     => array(
					'Accept'        => 'application/json',
					'Content-Type'  => 'application/json',
					'Authorization' => 'Bearer ' . (string) $this->token,
				),
				'body'        => wp_json_encode( $payload ),
			);

			$response = wp_remote_post( $url, $args );
			$method   = 'POST';
		} else {
			$args = array(
				'timeout'     => $this->timeout,
				'redirection' => 2,
				'headers'     => array( 'Accept' => 'application/json' ),
			);

			$response = wp_remote_get( $url, $args );
		}

		$elapsed = round( ( microtime( true ) - $started ) * 1000 );

		W360N_Settings::count_request();

		$result = array(
			'ok'              => false,
			'code'            => 0,
			'success'         => false,
			'message'         => '',
			'error'           => '',
			'response'        => array(),
			'body'            => array(),
			'fields'          => array(),
			'request_url'     => self::redact( $url, $this->token ),
			'request_method'  => $method,
			'transport_error' => '',
			'duration_ms'     => $elapsed,
			'sandbox'         => $this->sandbox,
			'path'            => $path,
		);

		if ( is_wp_error( $response ) ) {
			$result['transport_error'] = self::redact( $response->get_error_message(), $this->token );
			$result['message']         = $result['transport_error'];
			$result['fields']          = array( array( 'transport', $result['transport_error'] ) );
			return $result;
		}

		$result['code'] = (int) wp_remote_retrieve_response_code( $response );
		$raw            = (string) wp_remote_retrieve_body( $response );
		$decoded        = json_decode( $raw, true );

		if ( ! is_array( $decoded ) ) {
			$result['message']         = __( 'The service did not return JSON, so this request cannot be confirmed.', 'notivane-order-alerts' );
			$result['error']           = mb_substr( wp_strip_all_tags( $raw ), 0, 300 );
			$result['transport_error'] = $result['message'];
			$result['fields']          = array( array( 'body', self::redact( mb_substr( wp_strip_all_tags( $raw ), 0, 300 ), $this->token ) ) );
			return $result;
		}

		$result['body']    = $decoded;
		$result['success'] = isset( $decoded['success'] ) ? (bool) $decoded['success'] : ( $result['code'] >= 200 && $result['code'] < 300 );
		$result['message'] = isset( $decoded['message'] ) && is_scalar( $decoded['message'] ) ? self::redact( (string) $decoded['message'], $this->token ) : '';
		$result['error']   = isset( $decoded['error'] ) && is_scalar( $decoded['error'] ) ? self::redact( (string) $decoded['error'], $this->token ) : '';
		$result['response'] = isset( $decoded['response'] ) && is_array( $decoded['response'] ) ? $decoded['response'] : array();
		$result['fields']   = self::flatten( $decoded );

		$result['ok'] = $result['code'] >= 200 && $result['code'] < 300 && $result['success'] && '' === $result['error'];

		return $result;
	}

	/**
	 * One sentence for a failed result, built on explain().
	 *
	 * The raw response stays in the result and in the log context; this only
	 * decides what the notice says and what the log records as the reason, so a
	 * shop owner reads a cause and an action instead of an HTTP code.
	 *
	 * @param array $result Result from request().
	 * @return string
	 */
	public static function failure_reason( array $result ) {
		$code    = isset( $result['code'] ) ? (int) $result['code'] : 0;
		$message = isset( $result['message'] ) ? trim( (string) $result['message'] ) : '';
		$error   = isset( $result['error'] ) ? trim( (string) $result['error'] ) : '';

		// Code 0 means no HTTP response arrived. The plugin already wrote the
		// reason in that case (no token saved, no device, a network error), so it
		// is shown as it is instead of being dressed up as a service failure.
		if ( 0 === $code ) {
			if ( '' !== $message ) {
				return $message;
			}

			$transport = isset( $result['transport_error'] ) ? trim( (string) $result['transport_error'] ) : '';

			if ( '' !== $transport ) {
				/* translators: %s: the network error. */
				return sprintf( __( 'The site could not reach the service: %s', 'notivane-order-alerts' ), $transport );
			}
		}

		$explained = self::explain( $code );
		$text      = trim( $explained['meaning'] . ' ' . $explained['action'] );

		if ( '' !== $message && false === strpos( $text, $message ) ) {
			$text = $message . ' ' . $text;
		}

		return trim( $text );
	}

	/**
	 * Send one message of any supported type.
	 *
	 * @param string $type text, image, video, audio or doc.
	 * @param array  $args Type specific parameters, without the token.
	 * @return array
	 */
	public function send_message( $type, array $args ) {
		$paths = array(
			'text'  => 'send-text',
			'image' => 'send-image',
			'video' => 'send-video',
			'audio' => 'send-audio',
			'doc'   => 'send-doc',
		);

		$type = isset( $paths[ $type ] ) ? $type : 'text';

		if ( '' === $this->token ) {
			return array(
				'ok'      => false,
				'code'    => 0,
				'success' => false,
				'message' => __( 'No API token is saved yet. Add it on the Connection tab.', 'notivane-order-alerts' ),
				'error'   => __( 'not_configured', 'notivane-order-alerts' ),
				'fields'  => array(),
				'response' => array(),
				'body'    => array(),
				'request_url' => '',
				'request_method' => 'GET',
				'transport_error' => '',
				'duration_ms' => 0,
				'sandbox' => $this->sandbox,
				'path'    => $paths[ $type ],
			);
		}

		$params = array_merge(
			array( 'instance_id' => $this->instance_id ),
			$args
		);

		return $this->request( $paths[ $type ], $params );
	}

	/**
	 * Send one text message once, keeping the old return shape.
	 *
	 * @param string $jid     Recipient JID.
	 * @param string $message Message body.
	 * @return array
	 */
	public function send_text( $jid, $message ) {
		return $this->send_message(
			'text',
			array(
				'jid' => $jid,
				'msg' => $message,
			)
		);
	}

	/**
	 * Send one message with retries on network and server failures.
	 *
	 * @param string $jid      Recipient JID.
	 * @param string $message  Message body.
	 * @param int    $attempts Maximum attempts.
	 * @param string $type     Message type.
	 * @param array  $extra    Extra parameters for the type.
	 * @return array{ok:bool,attempts:int,error:string,detail:string,result:array}
	 */
	public function send_with_retry( $jid, $message, $attempts = 3, $type = 'text', array $extra = array() ) {
		$attempts = max( 1, min( 5, (int) $attempts ) );
		$tried    = 0;
		$result   = array();

		$args = $extra;

		if ( '' !== $jid ) {
			$args['jid'] = $jid;
		}

		if ( 'text' === $type ) {
			$args['msg'] = $message;
		} elseif ( '' !== $message ) {
			$args['caption'] = $message;
		}

		$deadline_hit = false;

		for ( $i = 1; $i <= $attempts; $i++ ) {
			/*
			 * Checked before every attempt, the first one included. Inside the
			 * request that placed the order there is no point starting an attempt
			 * that cannot finish inside the cap, and with several recipients the
			 * cap belongs to the whole send, not to each number.
			 */
			if ( $this->deadline > 0 && microtime( true ) >= $this->deadline ) {
				$deadline_hit = true;
				break;
			}

			$tried  = $i;
			$result = $this->send_message( $type, $args );

			if ( ! empty( $result['ok'] ) ) {
				return array(
					'ok'       => true,
					'attempts' => $tried,
					'error'    => '',
					'detail'   => '',
					'result'   => $result,
				);
			}

			$retry = 0 === (int) $result['code'] || (int) $result['code'] >= 500 || 429 === (int) $result['code'];

			if ( ! $retry || $i === $attempts ) {
				break;
			}

			// A caller with a deadline (the event path) stops here instead of
			// spending another timeout on a service that is already failing.
			if ( $this->deadline > 0 && microtime( true ) >= $this->deadline ) {
				break;
			}

			usleep( 300000 * $i );
		}

		if ( $deadline_hit ) {
			return array(
				'ok'       => false,
				'attempts' => $tried,
				'error'    => __( 'The deadline for this send passed before the next attempt could start.', 'notivane-order-alerts' ),
				'detail'   => 'deadline',
				'result'   => array(
					'code'        => 0,
					'message'     => '',
					'error'       => 'deadline',
					'request_url' => '',
					'success'     => false,
					'fields'      => array(),
					'sandbox'     => false,
				),
			);
		}

		return array(
			'ok'       => false,
			'attempts' => $tried,
			'error'    => isset( $result['message'] ) ? (string) $result['message'] : '',
			'detail'   => isset( $result['error'] ) ? (string) $result['error'] : '',
			'result'   => $result,
		);
	}

	/**
	 * List the devices on the account.
	 *
	 * @return array
	 */
	public function devices() {
		$result = $this->request( 'instances' );

		if ( ! empty( $result['ok'] ) && isset( $result['body']['instances'] ) && is_array( $result['body']['instances'] ) ) {
			$result['devices'] = array_values( array_filter( $result['body']['instances'], 'is_array' ) );
		} else {
			$result['devices'] = array();
		}

		return $result;
	}

	/**
	 * Create a device.
	 *
	 * @param string $id   Device id.
	 * @param string $name Device name.
	 * @return array
	 */
	public function device_create( $id, $name = '' ) {
		$params = array( 'id' => $id );

		if ( '' !== $name ) {
			$params['name'] = $name;
		}

		return $this->request( 'instances/create', $params );
	}

	/**
	 * Connect a device.
	 *
	 * @param string $id Device id.
	 * @return array
	 */
	public function device_connect( $id ) {
		return $this->request( 'instances/connect', array( 'instance_id' => $id ) );
	}

	/**
	 * Disconnect a device.
	 *
	 * @param string $id Device id.
	 * @return array
	 */
	public function device_disconnect( $id ) {
		return $this->request( 'instances/disconnect', array( 'instance_id' => $id ) );
	}

	/**
	 * Read the status of a device.
	 *
	 * @param string $id Device id.
	 * @return array
	 */
	public function device_status( $id ) {
		return $this->request( 'instances/status', array( 'instance_id' => $id ) );
	}

	/**
	 * Read the pairing code as JSON.
	 *
	 * @param string $id Device id.
	 * @return array
	 */
	public function device_qr( $id ) {
		return $this->request( 'instances/qr', array( 'instance_id' => $id ) );
	}

	/**
	 * Delete a device.
	 *
	 * @param string $id Device id.
	 * @return array
	 */
	public function device_delete( $id ) {
		return $this->request( 'instances/delete', array( 'instance_id' => $id ) );
	}

	/**
	 * List the campaigns of one device.
	 *
	 * @param string $id     Device id.
	 * @param int    $limit  How many.
	 * @param int    $offset From which row.
	 * @return array
	 */
	public function campaigns( $id, $limit = 20, $offset = 0 ) {
		return $this->request(
			'campaigns',
			array(
				'instance_id' => $id,
				'limit'       => max( 1, (int) $limit ),
				'offset'      => max( 0, (int) $offset ),
			)
		);
	}

	/**
	 * Create a campaign.
	 *
	 * @param string $id    Device id.
	 * @param array  $body  Campaign fields.
	 * @return array
	 */
	public function campaign_create( $id, array $body ) {
		return $this->request( 'campaigns/create', array( 'instance_id' => $id ), $body, 'POST' );
	}

	/**
	 * Add recipients to a campaign.
	 *
	 * @param string $id          Device id.
	 * @param string $campaign_id Campaign id.
	 * @param array  $recipients  List of recipients.
	 * @return array
	 */
	public function campaign_recipients( $id, $campaign_id, array $recipients ) {
		return $this->request(
			'campaigns/recipients',
			array(
				'instance_id' => $id,
				'campaign_id' => $campaign_id,
			),
			array( 'recipients' => $recipients ),
			'POST'
		);
	}

	/**
	 * Run one campaign action.
	 *
	 * @param string $action      start, pause, resume, stop or delete.
	 * @param string $id          Device id.
	 * @param string $campaign_id Campaign id.
	 * @return array
	 */
	public function campaign_action( $action, $id, $campaign_id ) {
		$allowed = array( 'start', 'pause', 'resume', 'stop', 'delete' );
		$action  = in_array( $action, $allowed, true ) ? $action : 'start';

		return $this->request(
			'campaigns/' . $action,
			array(
				'instance_id' => $id,
				'campaign_id' => $campaign_id,
			),
			array(),
			'POST'
		);
	}

	/**
	 * Read the status of one campaign.
	 *
	 * @param string $id          Device id.
	 * @param string $campaign_id Campaign id.
	 * @return array
	 */
	public function campaign_status( $id, $campaign_id ) {
		return $this->request(
			'campaigns/status',
			array(
				'instance_id' => $id,
				'campaign_id' => $campaign_id,
			)
		);
	}
}
