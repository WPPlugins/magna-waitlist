<?php
/**
 * Shared helpers.
 *
 * @package magna-waitlist
 */

defined( 'ABSPATH' ) || exit;

/**
 * Table.
 *
 * @param string $key Key.
 */
function mwwl_table( $key ) {
	global $wpdb;
	$map = array(
		'lists'   => $wpdb->prefix . 'mwwls_lists',
		'parties' => $wpdb->prefix . 'mwwls_parties',
		'events'  => $wpdb->prefix . 'mwwls_events',
	);
	return isset( $map[ $key ] ) ? $map[ $key ] : $wpdb->prefix . 'mwwl_' . $key;
}

/**
 * Now.
 */
function mwwl_now() {
	return wp_date( 'Y-m-d H:i:s' ); }
/**
 * Now ts.
 */
function mwwl_now_ts() {
	return (int) apply_filters( 'mwwl_now_ts', time() );
}
/**
 * Today.
 */
function mwwl_today() {
	return wp_date( 'Y-m-d' ); }
/**
 * Mysql ts.
 *
 * @param string $mysql MySQL datetime in the site time zone.
 */
function mwwl_mysql_ts( $mysql ) {
	if ( ! $mysql ) {
		return 0;
	}
	$dt = date_create( (string) $mysql, wp_timezone() );
	return $dt ? $dt->getTimestamp() : 0;
}

/**
 * Join sub.
 */
function mwwl_join_sub() {
	$text = 'Add your name and party size.';
	$note = apply_filters( 'mwwl_join_notice', '' );
	if ( is_string( $note ) && $note ) {
		$text .= ' ' . $note;
	}
	return $text;
}


/**
 * Default show credit.
 */
function mwwl_default_show_credit() {
	// Off by default, including on WordPress.org. Define MAGNA_HOSTED or
	// MW_SHOW_CREDIT as true to turn the credit on.
	$on = ( defined( 'MAGNA_HOSTED' ) && MAGNA_HOSTED ) || ( defined( 'MW_SHOW_CREDIT' ) && MW_SHOW_CREDIT );
	return (int) apply_filters( 'mwwl_default_show_credit', $on ? 1 : 0 );
}

/**
 * Default studio name.
 */
function mwwl_default_studio_name() {
	$name = wp_strip_all_tags( (string) get_bloginfo( 'name' ) );
	return '' !== trim( $name ) ? $name : 'Our business';
}

/**
 * Default options.
 */
function mwwl_default_options() {
	return array(
		'studio_name' => mwwl_default_studio_name(),
		'notify_mode' => 'log',
		'show_credit' => mwwl_default_show_credit(),
		'max_party'   => 12,
		'auto_quote'  => 0,
	);
}

/**
 * Options.
 */
function mwwl_options() {
	$o = get_option( 'mwwl_options', array() );
	if ( ! is_array( $o ) ) {
		$o = array();
	}
	return array_merge( mwwl_default_options(), $o );
}

/**
 * Err.
 *
 * @param string $code Code.
 * @param string $message Message.
 * @param int    $status Status.
 */
function mwwl_err( $code, $message, $status = 400 ) {
	return new WP_Error( 'mwwl_' . $code, $message, array( 'status' => (int) $status ) );
}

/**
 * Can desk.
 */
function mwwl_can_desk() {
	return current_user_can( 'mwwl_desk' ) || current_user_can( 'mwwl_manage' ) || current_user_can( apply_filters( 'mwwl_manage_cap', 'manage_options' ) );
}
/**
 * Can manage.
 */
function mwwl_can_manage() {
	return current_user_can( 'mwwl_manage' ) || current_user_can( apply_filters( 'mwwl_manage_cap', 'manage_options' ) );
}
/**
 * Cap.
 */
function mwwl_cap() {
	return 'mwwl_manage'; }

/**
 * Client ip.
 */
function mwwl_client_ip() {
	return mwwl_request_client_ip(); }

/**
 * Rate ok.
 *
 * @param string $bucket Bucket.
 * @param int    $limit Limit.
 * @param int    $window Window.
 */
function mwwl_rate_ok( $bucket, $limit = 20, $window = 3600 ) {
	return mwwl_request_public_ok( 'mwwl', $bucket, $limit, $window );
}

/**
 * Is plugin page.
 */
function mwwl_is_plugin_page() {
	if ( ! is_singular() ) {
		return false;
	}
	$id = (int) get_queried_object_id();
	if ( ! $id ) {
		return false;
	}
	if ( (int) get_option( 'mwwl_page_id', 0 ) === $id || (int) get_option( 'mwwl_desk_page_id', 0 ) === $id ) {
		return true;
	}
	$post = get_post( $id );
	if ( ! $post ) {
		return false;
	}
	return has_shortcode( (string) $post->post_content, 'magna_waitlist' ) || has_shortcode( (string) $post->post_content, 'magna_waitlist_desk' );
}

/**
 * Credit html.
 */
function mwwl_credit_html() {
	$o = mwwl_options();
	if ( empty( $o['show_credit'] ) ) {
		return '';
	}
	return '<p class="mwwl-credit">Website by <a href="https://magnawebworks.com/">Magna WebWorks</a></p>';
}

/**
 * Log notify.
 *
 * @param string $subject Subject.
 * @param string $body Body.
 */
function mwwl_log_notify( $subject, $body ) {
	$log = get_option( 'mwwl_email_log', array() );
	if ( ! is_array( $log ) ) {
		$log = array();
	}
	$log[] = array(
		'at'      => mwwl_now(),
		'subject' => (string) $subject,
		'body'    => (string) $body,
	);
	if ( count( $log ) > 50 ) {
		$log = array_slice( $log, -50 );
	}
	update_option( 'mwwl_email_log', $log, false );
	return true;
}

/**
 * New code.
 */
function mwwl_new_code() {
	$alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
	for ( $i = 0; $i < 12; $i++ ) {
		$tail = '';
		for ( $j = 0; $j < 6; $j++ ) {
			$tail .= $alphabet[ random_int( 0, strlen( $alphabet ) - 1 ) ];
		}
		$code = 'WL-' . $tail;
		if ( ! mwwl_party_by_code( $code ) ) {
			return $code;
		}
	}
	return 'WL-' . strtoupper( wp_generate_password( 6, false, false ) );
}

/**
 * Norm code.
 *
 * @param string $raw Raw.
 */
function mwwl_norm_code( $raw ) {
	$s = strtoupper( preg_replace( '/[^A-Z0-9]/', '', (string) $raw ) );
	if ( 0 === strpos( $s, 'WL' ) ) {
		$s = substr( $s, 2 );
	}
	if ( strlen( $s ) < 4 ) {
		return '';
	}
	return 'WL-' . $s;
}

/**
 * Mask phone.
 *
 * @param string $phone Phone.
 */
function mwwl_mask_phone( $phone ) {
	$d = preg_replace( '/\D+/', '', (string) $phone );
	if ( strlen( $d ) < 4 ) {
		return '';
	}
	return '***-***-' . substr( $d, -4 );
}

/**
 * Register caps.
 */
function mwwl_register_caps() {
	$staff = array(
		'read'      => true,
		'mwwl_desk' => true,
	);
	$mgr   = array(
		'read'        => true,
		'mwwl_desk'   => true,
		'mwwl_manage' => true,
	);
	add_role( 'mwwl_desk', 'Waitlist desk', $staff );
	add_role( 'mwwl_manager', 'Waitlist manager', $mgr );
	foreach ( array( 'mwwl_desk', 'mwwl_manager', 'administrator' ) as $role_name ) {
		$role = get_role( $role_name );
		if ( ! $role ) {
			continue;
		}
		$role->add_cap( 'mwwl_desk' );
		if ( 'administrator' === $role_name || 'mwwl_manager' === $role_name ) {
			$role->add_cap( 'mwwl_manage' );
		}
	}
}
