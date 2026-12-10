<?php
/**
 * The address check the plugin makes before it lets a media address be used.
 *
 * @package Notivane_Order_Alerts
 */

defined( 'ABSPATH' ) || exit;

/**
 * Judges an address before the plugin or the service is asked to fetch it.
 *
 * The check lives here, not in the campaigns screen, because two screens need
 * it now: a campaign attachment and the four media fields of the manual send
 * form. A campaign fetches the file itself, and the service fetches the file a
 * manual send points at, so an address that answers with a private network
 * address would turn either one into a request into the shop's own network.
 *
 * The name is resolved and every address it answers with is judged; the address
 * that passed is then pinned to the request with CURLOPT_RESOLVE, so a second
 * lookup cannot send the request somewhere else. A server that cannot pin is
 * refused rather than allowed to fetch unpinned.
 */
class W360N_Media_URL {

	/**
	 * Refuse an address the service cannot reach.
	 *
	 * @param string $url Public address.
	 * @return true|WP_Error
	 */
	public static function check_public_url( $url ) {
		$current = (string) $url;
		$hops    = 0;

		/*
		 * The whole walk has one budget, not one per hop. Five hops at eight
		 * seconds each could hold an admin request for forty seconds, which is
		 * past the default max_execution_time on most hosts. Each hop now gets
		 * whatever is left of ten seconds, so a slow chain ends with a refusal
		 * instead of a request that is killed halfway.
		 */
		$budget  = 10.0;
		$started = microtime( true );

		/*
		 * The redirect is followed here, one step at a time, with redirection
		 * turned off in the request. A chain that WordPress followed on its own
		 * would only be judged at its first address: the last hop could point at
		 * this machine or at a private network, and nobody would have looked.
		 */
		while ( $hops < 5 ) {
			++$hops;

			$parts = wp_parse_url( $current );

			if ( empty( $parts['scheme'] ) || empty( $parts['host'] ) || ! in_array( strtolower( (string) $parts['scheme'] ), array( 'http', 'https' ), true ) ) {
				return new WP_Error( 'w360n_media_public', __( 'The attachment address must start with http or https.', 'notivane-order-alerts' ) );
			}

			$resolved = '';
			$verdict  = self::address_is_public( (string) $parts['host'], $resolved );

			if ( is_wp_error( $verdict ) ) {
				return $verdict;
			}

			/*
			 * The name was resolved to judge it. Resolving it again for the request
			 * would let a second answer point somewhere else, so the address that
			 * passed is pinned to this one request with CURLOPT_RESOLVE. The host
			 * name stays in the URL, so the certificate is still checked against
			 * the name the shop owner wrote.
			 */
			/*
			 * The address that passed the check is pinned to the request below.
			 * When the transport cannot be pinned (no curl extension, or a build
			 * without CURLOPT_RESOLVE) the name would be looked up a second time
			 * and a different answer could be fetched, which is the window this
			 * check exists to close. Such a link is refused instead of being
			 * fetched unpinned.
			 */
			if ( ! function_exists( 'curl_init' ) || ! defined( 'CURLOPT_RESOLVE' ) || '' === (string) $resolved ) {
				return new WP_Error(
					'w360n_media_nopin',
					__( 'This server cannot pin the address it checked to the request, so the attachment was not fetched: a second lookup could reach a different machine. Ask the host to enable the curl extension, or use another attachment.', 'notivane-order-alerts' )
				);
			}

			if ( ( defined( 'WP_PROXY_HOST' ) && '' !== (string) WP_PROXY_HOST ) || ( defined( 'WP_PROXY_PORT' ) && '' !== (string) WP_PROXY_PORT ) ) {
				return new WP_Error(
					'w360n_media_proxy',
					__( 'This site sends its requests through a proxy, so the plugin cannot confirm that the attachment address is reachable from the internet. The address itself is not the problem: ask the host to allow direct outgoing requests, or use another attachment.', 'notivane-order-alerts' )
				);
			}

			$pin = function ( $handle ) use ( $parts, $resolved ) {
				if ( ! defined( 'CURLOPT_RESOLVE' ) || '' === (string) $resolved || ! is_resource( $handle ) ) {
					return;
				}

				$scheme = strtolower( (string) $parts['scheme'] );
				$port   = isset( $parts['port'] ) ? (int) $parts['port'] : ( 'https' === $scheme ? 443 : 80 );
				$host   = (string) $parts['host'];
				$addr   = false !== strpos( (string) $resolved, ':' ) ? '[' . $resolved . ']' : (string) $resolved;

				// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- a curl handle that refuses the option keeps its own resolution.
				@curl_setopt( $handle, CURLOPT_RESOLVE, array( $host . ':' . $port . ':' . $addr ) );
			};

			add_action( 'http_api_curl', $pin, 10, 1 );

			$left  = $budget - ( microtime( true ) - $started );
			$after = max( 0, 5 - $hops );

			if ( $left < 1 || ( $after > 0 && $left < 3 ) ) {
				return new WP_Error( 'w360n_media_public', __( 'The attachment address took too long to answer, so it was not accepted.', 'notivane-order-alerts' ) );
			}

			/*
			 * Three seconds are held back for every hop that can still follow, so
			 * the first hop cannot spend the whole budget and leave the rest with
			 * nothing. The last hop takes whatever is left.
			 */
			$timeout = ( $after > 0 )
				? min( 8.0, max( 3.0, $left - ( 3.0 * $after ) ) )
				: min( 8.0, max( 1.0, $left ) );

			$head = wp_remote_head(
				$current,
				array(
					'timeout'     => $timeout,
					'redirection' => 0,
				)
			);

			remove_action( 'http_api_curl', $pin, 10 );

			if ( is_wp_error( $head ) ) {
				return new WP_Error( 'w360n_media_public', __( 'The attachment address did not answer, so the message would arrive with a broken attachment.', 'notivane-order-alerts' ) );
			}

			$code = (int) wp_remote_retrieve_response_code( $head );

			if ( $code >= 300 && $code < 400 ) {
				/*
				 * The target comes from a server this site does not control. It is
				 * cleaned like any other address before it is used, so a crafted
				 * header cannot carry a line break or a second header with it.
				 */
				$location = esc_url_raw( trim( (string) wp_remote_retrieve_header( $head, 'location' ) ) );

				if ( '' === trim( $location ) ) {
					return new WP_Error( 'w360n_media_public', __( 'The attachment address redirected without saying where, so the message would arrive with a broken attachment.', 'notivane-order-alerts' ) );
				}

				$next  = self::absolute_url( $current, $location );
				$check = wp_parse_url( $next );

				if ( empty( $check['scheme'] ) || ! in_array( strtolower( (string) $check['scheme'] ), array( 'http', 'https' ), true ) ) {
					return new WP_Error( 'w360n_media_public', __( 'The attachment address redirected to something that is not a web address, so it was not accepted.', 'notivane-order-alerts' ) );
				}

				$current = $next;
				continue;
			}

			if ( $code < 200 || $code >= 400 ) {
				return new WP_Error(
					'w360n_media_public',
					sprintf(
						/* translators: %d: HTTP status code. */
						__( 'The attachment address answered with status %d, so the message would arrive with a broken attachment.', 'notivane-order-alerts' ),
						$code
					)
				);
			}

			return true;
		}

		return new WP_Error( 'w360n_media_public', __( 'The attachment address redirects too many times, so it was not accepted.', 'notivane-order-alerts' ) );
	}

	/**
	 * Whether a host name or address the service would download from is public.
	 *
	 * The name is resolved here rather than left to the request, because a name
	 * that answers with a private address is exactly what turns a media URL into
	 * a request into the shop's own network. Every address the name resolves to
	 * is judged, not only the first one.
	 *
	 * @param string $host     Host or IP from the URL.
	 * @param string $resolved Set to the first address the name resolved to, so
	 *                         the request can be pinned to the address that was
	 *                         judged instead of resolving the name again.
	 * @return true|WP_Error
	 */
	private static function address_is_public( $host, &$resolved = null ) {
		$host = rtrim( trim( strtolower( (string) $host ), '[]' ), '.' );

		if ( '' === $host || 'localhost' === $host || '.local' === substr( $host, -6 ) || '.localhost' === substr( $host, -10 ) || '.internal' === substr( $host, -9 ) ) {
			return new WP_Error( 'w360n_media_public', __( 'The attachment address points at this machine or at a private name, so the service cannot download it. Use an address that is reachable from the internet.', 'notivane-order-alerts' ) );
		}

		$addresses = array();

		if ( false !== filter_var( $host, FILTER_VALIDATE_IP ) ) {
			$addresses[] = $host;
		} else {
			/*
			 * A host that disables gethostbynamel() in disable_functions would turn
			 * this check into a fatal error, so the call is guarded. When it is
			 * missing the lookup falls to dns_get_record(), which is guarded too.
			 * When neither one is available the name cannot be judged at all, and
			 * the answer is the refusal below: letting the address through without
			 * a lookup would reopen the hole this check exists to close.
			 */
			if ( function_exists( 'gethostbynamel' ) ) {
				$v4 = gethostbynamel( $host );

				if ( is_array( $v4 ) ) {
					$addresses = $v4;
				}
			}

			if ( empty( $addresses ) && function_exists( 'dns_get_record' ) ) {
				$records = @dns_get_record( $host, DNS_A | DNS_AAAA ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- a name with no record is normal.

				if ( is_array( $records ) ) {
					foreach ( $records as $record ) {
						if ( ! empty( $record['ipv6'] ) ) {
							$addresses[] = (string) $record['ipv6'];
						}

						if ( ! empty( $record['ip'] ) ) {
							$addresses[] = (string) $record['ip'];
						}
					}
				}
			}
		}

		if ( empty( $addresses ) ) {
			return new WP_Error( 'w360n_media_public', __( 'This server could not look up the address of the attachment, so the address could not be checked and was not accepted. Use a link whose host name resolves from this server.', 'notivane-order-alerts' ) );
		}

		foreach ( $addresses as $address ) {
			if ( ! self::ip_is_public( $address ) ) {
				return new WP_Error( 'w360n_media_public', __( 'The attachment address is a private or reserved network address, so the service cannot download it. Use an address that is reachable from the internet.', 'notivane-order-alerts' ) );
			}
		}

		$resolved = (string) $addresses[0];

		return true;
	}

	/**
	 * Whether one address is a public one.
	 *
	 * Judge the address the name resolves to, not the shape of the text: decimal,
	 * octal, hex and IPv4-in-IPv6 forms all end up as a packed address here, so
	 * none of them slips through as "not matching a pattern".
	 *
	 * @param string $ip IPv4 or IPv6 address.
	 * @return bool
	 */
	private static function ip_is_public( $ip ) {
		$packed = @inet_pton( (string) $ip ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- an unreadable address is refused below.

		if ( false === $packed ) {
			return false;
		}

		if ( 4 === strlen( $packed ) ) {
			$long = ip2long( (string) $ip ) & 0xFFFFFFFF;

			$ranges = array(
				array( '0.0.0.0', '0.255.255.255' ),
				array( '10.0.0.0', '10.255.255.255' ),
				array( '100.64.0.0', '100.127.255.255' ),
				array( '127.0.0.0', '127.255.255.255' ),
				array( '169.254.0.0', '169.254.255.255' ),
				array( '172.16.0.0', '172.31.255.255' ),
				array( '192.0.0.0', '192.0.2.255' ),
				array( '192.88.99.0', '192.88.99.255' ),
				array( '192.168.0.0', '192.168.255.255' ),
				array( '198.18.0.0', '198.19.255.255' ),
				array( '198.51.100.0', '198.51.100.255' ),
				array( '203.0.113.0', '203.0.113.255' ),
				array( '224.0.0.0', '255.255.255.255' ),
			);

			foreach ( $ranges as $range ) {
				if ( $long >= ( ip2long( $range[0] ) & 0xFFFFFFFF ) && $long <= ( ip2long( $range[1] ) & 0xFFFFFFFF ) ) {
					return false;
				}
			}

			return true;
		}

		$hex = bin2hex( $packed );

		// ::ffff:a.b.c.d and ::a.b.c.d carry an IPv4 address in their last four bytes.
		if ( 0 === strpos( $hex, '00000000000000000000ffff' ) || 0 === strpos( $hex, '000000000000000000000000' ) ) {
			return self::ip_is_public( long2ip( hexdec( substr( $hex, 24 ) ) ) );
		}

		// 2002::/16 is 6to4 and carries an IPv4 address in bytes 2-5.
		if ( 0 === strpos( $hex, '2002' ) ) {
			return self::ip_is_public( long2ip( hexdec( substr( $hex, 4, 8 ) ) ) );
		}

		// Everything outside global unicast 2000::/3 is refused: loopback, link
		// local, unique local (fc00::/7), multicast and the unspecified address.
		return ( ord( $packed[0] ) & 0xE0 ) === 0x20;
	}

	/**
	 * Resolve a Location header against the address it came from.
	 *
	 * @param string $base     Address that answered with the redirect.
	 * @param string $location Location header.
	 * @return string
	 */
	private static function absolute_url( $base, $location ) {
		$location = trim( (string) $location );

		if ( preg_match( '#^https?://#i', $location ) ) {
			return $location;
		}

		$parts = wp_parse_url( $base );
		$root  = ( isset( $parts['scheme'] ) ? $parts['scheme'] : 'https' ) . '://' . ( isset( $parts['host'] ) ? $parts['host'] : '' ) . ( isset( $parts['port'] ) ? ':' . $parts['port'] : '' );

		if ( 0 === strpos( $location, '//' ) ) {
			return ( isset( $parts['scheme'] ) ? $parts['scheme'] : 'https' ) . ':' . $location;
		}

		if ( 0 === strpos( $location, '/' ) ) {
			return $root . $location;
		}

		$path = isset( $parts['path'] ) ? (string) $parts['path'] : '/';
		$cut  = strrpos( $path, '/' );
		$dir  = false === $cut ? '/' : substr( $path, 0, $cut + 1 );

		return $root . $dir . $location;
	}
}
