<?php
/**
 * Shared client IP and persistent rate-limit helpers for Magna store plugins.
 * Spoofable forwarding headers are ignored unless REMOTE_ADDR is a trusted proxy.
 *
 * @package magna-request
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'mwwl_request_ip_is_private' ) ) {

	/**
	 * Ip is private.
	 *
	 * @param string $ip IP address.
	 */
	function mwwl_request_ip_is_private( $ip ) {
		$ip = (string) $ip;
		if ( '' === $ip ) {
			return true;
		}
		return (bool) filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ? false : true;
	}

	/**
	 * Default trusted proxy ranges: loopback, RFC1918, and well-known LiteSpeed / QUIC.cloud / Hostinger edges.
	 * Shop owners can add more with the mwwl_request_trusted_proxies filter.
	 */
	function mwwl_request_trusted_proxy_cidrs() {
		$defaults = array(
			'127.0.0.0/8',
			'::1/128',
			'10.0.0.0/8',
			'172.16.0.0/12',
			'192.168.0.0/16',
			'100.64.0.0/10',
			// QUIC.cloud / LiteSpeed anycast (documented public ranges; extra ranges via filter).
			'103.86.96.0/19',
			'103.152.254.0/23',
			'147.78.0.0/16',
			'45.159.216.0/22',
			'2a13:3cc0::/32',
		);
		return (array) apply_filters( 'mwwl_request_trusted_proxies', $defaults );
	}

	/**
	 * Ip in cidr.
	 *
	 * @param string $ip IP address.
	 * @param string $cidr CIDR range.
	 */
	function mwwl_request_ip_in_cidr( $ip, $cidr ) {
		if ( false === strpos( $cidr, '/' ) ) {
			return $ip === $cidr;
		}
		list( $subnet, $bits ) = explode( '/', $cidr, 2 );
		$bits                  = (int) $bits;
		$ip_bin                = @inet_pton( $ip ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- invalid input returns false and is checked below.
		$sub_bin               = @inet_pton( $subnet ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- invalid input returns false and is checked below.
		if ( false === $ip_bin || false === $sub_bin || strlen( $ip_bin ) !== strlen( $sub_bin ) ) {
			return false;
		}
		$bytes = intdiv( $bits, 8 );
		$rem   = $bits % 8;
		if ( $bytes && substr( $ip_bin, 0, $bytes ) !== substr( $sub_bin, 0, $bytes ) ) {
			return false;
		}
		if ( 0 === $rem ) {
			return true;
		}
		$mask = chr( ( 0xFF << ( 8 - $rem ) ) & 0xFF );
		return ( $ip_bin[ $bytes ] & $mask ) === ( $sub_bin[ $bytes ] & $mask );
	}

	/**
	 * Is trusted proxy.
	 *
	 * @param string $ip IP address.
	 */
	function mwwl_request_is_trusted_proxy( $ip ) {
		$ip = (string) $ip;
		if ( '' === $ip ) {
			return false;
		}
		if ( defined( 'MWWL_REQUEST_TRUST_FORWARD' ) && MWWL_REQUEST_TRUST_FORWARD ) {
			return true;
		}
		foreach ( mwwl_request_trusted_proxy_cidrs() as $cidr ) {
			if ( mwwl_request_ip_in_cidr( $ip, (string) $cidr ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Sanitize ip.
	 *
	 * @param string $ip IP address.
	 */
	function mwwl_request_sanitize_ip( $ip ) {
		$ip = preg_replace( '/[^0-9a-fA-F:.]+/', '', (string) $ip );
		if ( $ip && false !== strpos( $ip, '.' ) && false !== strpos( $ip, ':' ) ) {
			// Possible IPv4-mapped IPv6 like ::ffff:1.2.3.4.
			$ip = preg_replace( '/^.*:/', '', $ip );
		}
		return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';
	}

	/**
	 * Best-effort client IP. Forwarded headers are used only when REMOTE_ADDR is a trusted proxy.
	 */
	function mwwl_request_client_ip() {
		$remote = mwwl_request_sanitize_ip( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '' );
		if ( $remote && ! mwwl_request_is_trusted_proxy( $remote ) ) {
			return $remote;
		}
		$candidates = array();
		foreach ( array( 'HTTP_CF_CONNECTING_IP', 'HTTP_TRUE_CLIENT_IP', 'HTTP_X_REAL_IP', 'HTTP_X_FORWARDED_FOR' ) as $h ) {
			if ( empty( $_SERVER[ $h ] ) ) {
				continue;
			}
			$parts = explode( ',', sanitize_text_field( wp_unslash( $_SERVER[ $h ] ) ) );
			foreach ( $parts as $p ) {
				$ip = mwwl_request_sanitize_ip( trim( $p ) );
				if ( $ip ) {
					$candidates[] = $ip;
				}
			}
		}
		foreach ( $candidates as $ip ) {
			if ( ! mwwl_request_ip_is_private( $ip ) ) {
				return $ip;
			}
		}
		if ( $candidates ) {
			return $candidates[0];
		}
		return $remote ? $remote : '0.0.0.0';
	}

	/**
	 * Rate-limit counters live in ONE option (mwwl_rl_store), not one option per client IP.
	 * Each counter is array( 'n' => count, 'exp' => expiry timestamp ). Expired counters are
	 * dropped whenever the store is written and on the daily cleanup, and the store never holds
	 * more than mwwl_request_store_max() counters, so storage stays bounded.
	 */

	/**
	 * Name of the single option that holds every rate-limit counter.
	 *
	 * @return string Option name.
	 */
	function mwwl_request_store_option() {
		return 'mwwl_rl_store';
	}

	/**
	 * Largest number of counters kept in the store.
	 *
	 * @return int Maximum counters.
	 */
	function mwwl_request_store_max() {
		return max( 100, (int) apply_filters( 'mwwl_request_store_max', 2000 ) );
	}

	/**
	 * Read the counter store, without expired counters.
	 *
	 * @return array Counters keyed by counter key.
	 */
	function mwwl_request_store_read() {
		$store = get_option( mwwl_request_store_option(), array() );
		if ( ! is_array( $store ) ) {
			return array();
		}
		$now = time();
		foreach ( $store as $key => $row ) {
			if ( ! is_array( $row ) || empty( $row['exp'] ) || (int) $row['exp'] < $now ) {
				unset( $store[ $key ] );
			}
		}
		return $store;
	}

	/**
	 * Save the counter store after dropping expired counters and trimming to the maximum size.
	 * When the store is full, the counters that expire soonest are kept.
	 *
	 * @param array $store Counters.
	 */
	function mwwl_request_store_write( $store ) {
		$now = time();
		foreach ( $store as $key => $row ) {
			if ( ! is_array( $row ) || empty( $row['exp'] ) || (int) $row['exp'] < $now ) {
				unset( $store[ $key ] );
			}
		}
		$max = mwwl_request_store_max();
		if ( count( $store ) > $max ) {
			// Keep the counters that expire soonest. Site-wide counters use a one-minute
			// window, so they are kept ahead of one-hour per-IP counters.
			uasort(
				$store,
				function ( $a, $b ) {
					return (int) $a['exp'] <=> (int) $b['exp'];
				}
			);
			$store = array_slice( $store, 0, $max, true );
		}
		if ( $store ) {
			update_option( mwwl_request_store_option(), $store, false );
		} else {
			delete_option( mwwl_request_store_option() );
		}
	}

	/**
	 * Persistent counter: one shared option is the source of truth.
	 *
	 * @param string $key    Counter key.
	 * @param int    $window Window in seconds.
	 * @return int New count.
	 */
	function mwwl_request_counter_bump( $key, $window ) {
		$now           = time();
		$store         = mwwl_request_store_read();
		$row           = isset( $store[ $key ] ) ? $store[ $key ] : array(
			'n'   => 0,
			'exp' => $now + max( 1, (int) $window ),
		);
		$row['n']      = isset( $row['n'] ) ? (int) $row['n'] + 1 : 1;
		$store[ $key ] = $row;
		mwwl_request_store_write( $store );
		return (int) $row['n'];
	}

	/**
	 * Counter get.
	 *
	 * @param string $key Key.
	 * @return int Current count, 0 when missing or expired.
	 */
	function mwwl_request_counter_get( $key ) {
		$store = mwwl_request_store_read();
		if ( ! isset( $store[ $key ] ) ) {
			return 0;
		}
		$row = $store[ $key ];
		return isset( $row['n'] ) ? (int) $row['n'] : 0;
	}

	/**
	 * Counter clear.
	 *
	 * @param string $key Key.
	 */
	function mwwl_request_counter_clear( $key ) {
		$store = get_option( mwwl_request_store_option(), array() );
		if ( is_array( $store ) && isset( $store[ $key ] ) ) {
			unset( $store[ $key ] );
			mwwl_request_store_write( $store );
		}
		mwwl_request_delete_legacy_key( $key );
	}

	/**
	 * Delete the per-key option and transients that version 1.0.0 wrote for one counter.
	 *
	 * @param string $key Counter key.
	 */
	function mwwl_request_delete_legacy_key( $key ) {
		delete_transient( $key );
		delete_option( $key );
	}

	/**
	 * Remove expired counters from the store, and remove every per-IP option and transient
	 * left behind by version 1.0.0 (option names mwwl_rl_ followed by an md5 hash).
	 *
	 * @return int Number of legacy option rows removed.
	 */
	function mwwl_request_cleanup() {
		global $wpdb;
		$store = get_option( mwwl_request_store_option(), null );
		if ( null !== $store ) {
			mwwl_request_store_write( is_array( $store ) ? $store : array() );
		}
		$like = $wpdb->esc_like( 'mwwl_rl_' ) . '%';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- finds this plugin's own leftover rate-limit rows by name.
		$names = $wpdb->get_col( $wpdb->prepare( 'SELECT option_name FROM %i WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s', $wpdb->options, $like, $wpdb->esc_like( '_transient_' ) . $like, $wpdb->esc_like( '_transient_timeout_' ) . $like ) );
		$done  = 0;
		$store = mwwl_request_store_read();
		$moved = false;
		$now   = time();
		foreach ( (array) $names as $name ) {
			$base = preg_replace( '/^_transient_(timeout_)?/', '', (string) $name );
			if ( mwwl_request_store_option() === $base || ! preg_match( '/^mwwl_rl_[0-9a-f]{32}$/', $base ) ) {
				continue;
			}
			if ( 0 !== strpos( (string) $name, '_transient' ) ) {
				// Carry a counter that is still running over to the shared store, so limits set by 1.0.0 keep counting.
				$row = get_option( $base, null );
				if ( is_array( $row ) && ! empty( $row['exp'] ) && (int) $row['exp'] >= $now && ! isset( $store[ $base ] ) ) {
					$store[ $base ] = array(
						'n'   => isset( $row['n'] ) ? (int) $row['n'] : 0,
						'exp' => (int) $row['exp'],
					);
					$moved          = true;
				}
				delete_option( $base );
			} else {
				delete_transient( $base );
			}
			++$done;
		}
		if ( $moved ) {
			mwwl_request_store_write( $store );
		}
		return $done;
	}

	/**
	 * Delete every rate-limit record, including leftovers from 1.0.0. Used on uninstall.
	 */
	function mwwl_request_delete_all() {
		delete_option( mwwl_request_store_option() );
		mwwl_request_cleanup();
	}

	/**
	 * Count one try and tell whether it is still within the limit.
	 *
	 * @param string $prefix Short plugin prefix.
	 * @param string $bucket Already includes the target (action, code, email, pin hash, ip).
	 * @param int    $limit  Allowed tries per window.
	 * @param int    $window Window in seconds.
	 * @return bool True when the try is allowed.
	 */
	function mwwl_request_rate_ok( $prefix, $bucket, $limit = 20, $window = 3600 ) {
		$limit = max( 1, (int) $limit );
		$key   = substr( preg_replace( '/[^a-z0-9_]/', '', strtolower( (string) $prefix ) ), 0, 8 ) . '_rl_' . md5( (string) $bucket );
		$n     = mwwl_request_counter_get( $key );
		if ( $n >= $limit ) {
			return false;
		}
		mwwl_request_counter_bump( $key, $window );
		return true;
	}

	/**
	 * Per-IP cap plus a site-wide per-endpoint cap that is not keyed on the client IP.
	 * The site-wide counter still holds when requests arrive from many CDN edges.
	 * Pass a kiosk/session $scope to give a bound kiosk its own bucket.
	 *
	 * @param string $prefix    Short plugin prefix.
	 * @param string $endpoint  Endpoint name.
	 * @param int    $ip_limit  Allowed tries per IP per window.
	 * @param int    $ip_window Window in seconds for the per-IP cap.
	 * @param string $scope     Site-wide bucket name.
	 * @return bool True when the request is allowed.
	 */
	function mwwl_request_public_ok( $prefix, $endpoint, $ip_limit = 20, $ip_window = 3600, $scope = 'site' ) {
		$endpoint = strtolower( preg_replace( '/[^a-z0-9_]+/', '', (string) $endpoint ) );
		$scope    = strtolower( preg_replace( '/[^a-z0-9_]+/', '', (string) $scope ) );
		if ( '' === $endpoint ) {
			$endpoint = 'pub';
		}
		if ( '' === $scope ) {
			$scope = 'site';
		}
		$site_limit  = (int) apply_filters( 'mwwl_request_site_limit', 30, $prefix, $endpoint, $scope );
		$site_window = (int) apply_filters( 'mwwl_request_site_window', defined( 'MINUTE_IN_SECONDS' ) ? MINUTE_IN_SECONDS : 60, $prefix, $endpoint, $scope );
		$site_limit  = max( 1, $site_limit );
		$site_window = max( 1, $site_window );
		if ( ! mwwl_request_rate_ok( $prefix, $scope . '|' . $endpoint, $site_limit, $site_window ) ) {
			return false;
		}
		return mwwl_request_rate_ok( $prefix, $endpoint . '|' . mwwl_request_client_ip(), max( 1, (int) $ip_limit ), max( 1, (int) $ip_window ) );
	}
}
