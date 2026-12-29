<?php
/**
 * Keep personal and staff responses out of LiteSpeed and the hCDN.
 *
 * @package magna-waitlist
 */

defined( 'ABSPATH' ) || exit;

/**
 * Nocache headers.
 */
function mwwl_nocache_headers() {
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- standard page cache signal.
	}
	if ( ! headers_sent() ) {
		header( 'Cache-Control: no-store, private, no-cache, must-revalidate, max-age=0' );
		header( 'Pragma: no-cache' );
		header( 'Expires: Wed, 11 Jan 1984 05:00:00 GMT' );
		header( 'Vary: Cookie' );
		header( 'X-LiteSpeed-Cache-Control: no-cache' );
	}
	if ( function_exists( 'do_action' ) ) {
		do_action( 'litespeed_control_set_nocache', 'magna-waitlist' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache API.
	}
}

/**
 * Litespeed exclude paths.
 */
function mwwl_litespeed_exclude_paths() {
	return array(
		'/waitlist/',
		'/wp-json/mwwl/',
		'/waitlist-desk/',
	);
}

/**
 * Is private http.
 */
function mwwl_is_private_http() {
	$uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
	if ( false !== strpos( $uri, '/wp-json/mwwl/' ) ) {
		return true;
	}
	if ( preg_match( '#/waitlist-desk(/|\?|$)#', $uri ) ) {
		return true;
	}
	if ( function_exists( 'is_singular' ) && is_singular() ) {
		$id = (int) get_queried_object_id();
		if ( $id && (int) get_option( 'mwwl_desk_page_id', 0 ) === $id ) {
			return true;
		}
		$post = $id ? get_post( $id ) : null;
		if ( $post && function_exists( 'has_shortcode' ) && has_shortcode( (string) $post->post_content, 'magna_waitlist_desk' ) ) {
			return true;
		}
	}
	return false;
}


/**
 * Is public form http.
 */
function mwwl_is_public_form_http() {
	$uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
	if ( preg_match( '#/waitlist(/|\?|$)#', $uri ) ) {
		return true;
	}
	if ( function_exists( 'is_singular' ) && is_singular() ) {
		$id   = (int) get_queried_object_id();
		$post = $id ? get_post( $id ) : null;
		if ( $post && function_exists( 'has_shortcode' ) && has_shortcode( (string) $post->post_content, 'magna_waitlist' ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Maybe nocache.
 */
function mwwl_maybe_nocache() {
	$uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
	if ( mwwl_is_private_http() ) {
		mwwl_nocache_headers();
		if ( false === strpos( $uri, '/wp-json/' ) && ! mwwl_can_desk() ) {
			status_header( 401 );
		}
	}
	if ( function_exists( 'mwwl_is_public_form_http' ) && mwwl_is_public_form_http() ) {
		mwwl_nocache_headers();
	}
}


/**
 * Rest nocache serve.
 *
 * @param string          $served Served.
 * @param string          $result Result.
 * @param WP_REST_Request $request Request.
 * @param string          $server Server.
 */
function mwwl_rest_nocache_serve( $served, $result, $request, $server ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- filter signature.
	if ( $request instanceof WP_REST_Request && 0 === strpos( (string) $request->get_route(), '/mwwl/' ) ) {
		mwwl_nocache_headers();
	}
	return $served;
}

/**
 * Rest nocache dispatch.
 *
 * @param string          $result Result.
 * @param string          $server Server.
 * @param WP_REST_Request $request Request.
 */
function mwwl_rest_nocache_dispatch( $result, $server, $request ) {
	if ( ! ( $request instanceof WP_REST_Request ) || 0 !== strpos( (string) $request->get_route(), '/mwwl/' ) ) {
		return $result;
	}
	mwwl_nocache_headers();
	if ( $result instanceof WP_REST_Response ) {
		$result->header( 'Cache-Control', 'no-store, private, no-cache, must-revalidate, max-age=0' );
		$result->header( 'Pragma', 'no-cache' );
		$result->header( 'Expires', 'Wed, 11 Jan 1984 05:00:00 GMT' );
		$result->header( 'Vary', 'Cookie' );
		$result->header( 'X-LiteSpeed-Cache-Control', 'no-cache' );
	}
	return $result;
}

/**
 * Ensure litespeed exclude.
 */
function mwwl_ensure_litespeed_exclude() {
	$need  = mwwl_litespeed_exclude_paths();
	$lscwp = defined( 'LSCWP_V' ) || class_exists( 'LiteSpeed\\Core', false ) || function_exists( 'litespeed_purge_url' );
	$keys  = array( 'litespeed.conf.cache-exc', 'litespeed.conf.excludes_uri' );
	foreach ( $keys as $key ) {
		$cur = get_option( $key, null );
		if ( null === $cur && ! $lscwp ) {
			continue;
		}
		if ( null === $cur ) {
			$cur = '';
		}
		$lines = is_array( $cur ) ? $cur : preg_split( '/\r\n|\r|\n/', (string) $cur );
		$lines = array_values( array_filter( array_map( 'trim', $lines ) ) );
		$add   = false;
		foreach ( $need as $u ) {
			if ( ! in_array( $u, $lines, true ) ) {
				$lines[] = $u;
				$add     = true;
			}
		}
		if ( $add ) {
			$val = is_array( $cur ) ? $lines : implode( "\n", $lines );
			update_option( $key, $val, false );
		}
	}
}

add_action( 'template_redirect', 'mwwl_maybe_nocache', 0 );
add_filter( 'rest_pre_serve_request', 'mwwl_rest_nocache_serve', 0, 4 );
add_filter( 'rest_post_dispatch', 'mwwl_rest_nocache_dispatch', 0, 3 );
add_action( 'plugins_loaded', 'mwwl_ensure_litespeed_exclude', 20 );
