<?php
/**
 * REST API. Personal and staff payloads always go out with no-store headers.
 *
 * @package magna-waitlist
 */

defined( 'ABSPATH' ) || exit;

/**
 * Rest error.
 *
 * @param string $err Error.
 */
function mwwl_rest_error( $err ) {
	$data   = array(
		'ok'      => false,
		'code'    => $err->get_error_code(),
		'message' => $err->get_error_message(),
	);
	$status = 400;
	$extra  = $err->get_error_data();
	if ( is_array( $extra ) && isset( $extra['status'] ) ) {
		$status = (int) $extra['status']; }
	return new WP_REST_Response( $data, $status );
}
/**
 * Rest ok.
 *
 * @param array $data Data.
 */
function mwwl_rest_ok( $data ) {
	if ( ! is_array( $data ) ) {
		$data = array( 'ok' => true ); }
	if ( ! isset( $data['ok'] ) ) {
		$data['ok'] = true; }
	return new WP_REST_Response( $data, 200 );
}
/**
 * Rest auth.
 */
function mwwl_rest_auth() {
	return is_user_logged_in() && mwwl_can_desk();
}

/**
 * Rest auth manage.
 *
 * @return bool True when the current user may manage waitlist settings.
 */
function mwwl_rest_auth_manage() {
	return is_user_logged_in() && mwwl_can_manage();
}

add_action( 'rest_api_init', 'mwwl_register_rest' );
/**
 * Register rest.
 */
function mwwl_register_rest() {
	$ns = 'mwwl/v1';

	// Public routes: guests join the waitlist and check their place. Joining also
	// requires a nonce and is rate limited inside the callback.
	register_rest_route(
		$ns,
		'/bootstrap',
		array(
			'methods'             => 'GET',
			'callback'            => 'mwwl_rest_bootstrap',
			'permission_callback' => '__return_true',
		)
	);
	register_rest_route(
		$ns,
		'/join',
		array(
			'methods'             => 'POST',
			'callback'            => 'mwwl_rest_join',
			'permission_callback' => '__return_true',
		)
	);
	register_rest_route(
		$ns,
		'/status',
		array(
			'methods'             => 'GET',
			'callback'            => 'mwwl_rest_status',
			'permission_callback' => '__return_true',
		)
	);

	// Staff routes: each one names its own permission callback, which requires a
	// signed-in user with the waitlist desk capability (desk staff, managers, admins).
	register_rest_route(
		$ns,
		'/desk',
		array(
			'methods'             => 'GET',
			'callback'            => 'mwwl_rest_desk',
			'permission_callback' => 'mwwl_rest_auth',
		)
	);
	register_rest_route(
		$ns,
		'/ready',
		array(
			'methods'             => 'POST',
			'callback'            => 'mwwl_rest_ready',
			'permission_callback' => 'mwwl_rest_auth',
		)
	);
	register_rest_route(
		$ns,
		'/seat',
		array(
			'methods'             => 'POST',
			'callback'            => 'mwwl_rest_seat',
			'permission_callback' => 'mwwl_rest_auth',
		)
	);
	register_rest_route(
		$ns,
		'/cancel',
		array(
			'methods'             => 'POST',
			'callback'            => 'mwwl_rest_cancel',
			'permission_callback' => 'mwwl_rest_auth',
		)
	);
	register_rest_route(
		$ns,
		'/noshow',
		array(
			'methods'             => 'POST',
			'callback'            => 'mwwl_rest_noshow',
			'permission_callback' => 'mwwl_rest_auth',
		)
	);
	register_rest_route(
		$ns,
		'/quote',
		array(
			'methods'             => 'POST',
			'callback'            => 'mwwl_rest_quote',
			'permission_callback' => 'mwwl_rest_auth',
		)
	);
	register_rest_route(
		$ns,
		'/add',
		array(
			'methods'             => 'POST',
			'callback'            => 'mwwl_rest_add',
			'permission_callback' => 'mwwl_rest_auth',
		)
	);

	// Style routes: managers and admins only.
	register_rest_route(
		$ns,
		'/style',
		array(
			array(
				'methods'             => 'GET',
				'permission_callback' => 'mwwl_rest_auth_manage',
				'callback'            => 'mwwl_rest_style_get',
			),
			array(
				'methods'             => 'POST',
				'permission_callback' => 'mwwl_rest_auth_manage',
				'callback'            => 'mwwl_rest_style_save',
			),
		)
	);
}

/**
 * Rest bootstrap.
 */
function mwwl_rest_bootstrap() {
	$lists = array();
	foreach ( mwwl_lists( true ) as $l ) {
		$lists[] = array(
			'id'   => (int) $l->id,
			'name' => $l->name,
		);
	}
	return mwwl_rest_ok(
		array(
			'studio'     => mwwl_options()['studio_name'],
			'lists'      => $lists,
			'max_party'  => (int) mwwl_options()['max_party'],
			'waiting'    => mwwl_waiting_count(),
			'auto_quote' => ! empty( mwwl_options()['auto_quote'] ) ? mwwl_auto_quote( mwwl_default_list_id() ) : 0,
			'nonce'      => wp_create_nonce( 'wp_rest' ),
			'join_nonce' => wp_create_nonce( 'mwwl_join' ),
		)
	);
}

/**
 * Rest join.
 *
 * @param WP_REST_Request $req REST request.
 */
function mwwl_rest_join( WP_REST_Request $req ) {
	$nonce = $req->get_header( 'X-WP-Nonce' );
	if ( ! $nonce ) {
		$nonce = (string) $req->get_param( '_wpnonce' ); }
	if ( ! wp_verify_nonce( (string) $nonce, 'wp_rest' ) && ! wp_verify_nonce( (string) $req->get_param( 'join_nonce' ), 'mwwl_join' ) ) {
		return mwwl_rest_error( mwwl_err( 'nonce', 'Please refresh the page and try again.', 403 ) );
	}
	$email = sanitize_email( (string) $req->get_param( 'email' ) );
	if ( ! mwwl_can_desk() && ! mwwl_rate_ok( 'join', 10 ) ) {
		return mwwl_rest_error( mwwl_err( 'rate', 'Please wait a moment and try again.', 429 ) );
	}
	$party = mwwl_join(
		array(
			'name'          => (string) $req->get_param( 'name' ),
			'party_size'    => (int) $req->get_param( 'party_size' ),
			'phone'         => (string) $req->get_param( 'phone' ),
			'email'         => $email,
			'note'          => (string) $req->get_param( 'note' ),
			'list_id'       => (int) $req->get_param( 'list_id' ),
			'quote_minutes' => mwwl_can_desk() ? (int) $req->get_param( 'quote_minutes' ) : 0,
			'is_example'    => 0,
		)
	);
	if ( is_wp_error( $party ) ) {
		return mwwl_rest_error( $party ); }
	return mwwl_rest_ok( array( 'party' => mwwl_public_view( $party ) ) );
}

/**
 * Rest status.
 *
 * @param WP_REST_Request $req REST request.
 */
function mwwl_rest_status( WP_REST_Request $req ) {
	$party = mwwl_party_by_code( (string) $req->get_param( 'code' ) );
	if ( ! mwwl_can_desk() && ! mwwl_rate_ok( 'status' ) ) {
		return mwwl_rest_error( mwwl_err( 'rate', 'Please wait a moment and try again.', 429 ) );
	}
	if ( ! $party ) {
		return mwwl_rest_error( mwwl_err( 'missing', 'No party matched that code.', 404 ) ); }
	return mwwl_rest_ok( array( 'party' => mwwl_public_view( $party ) ) );
}

/**
 * Rest desk.
 *
 * @param WP_REST_Request $req REST request.
 */
function mwwl_rest_desk( WP_REST_Request $req ) {
	$q    = (string) $req->get_param( 'q' );
	$rows = array();
	$src  = $q ? mwwl_search_parties( $q, 40 ) : mwwl_queue( (int) $req->get_param( 'list_id' ) );
	foreach ( $src as $p ) {
		$rows[] = mwwl_desk_view( $p ); }
	$lists = array();
	foreach ( mwwl_lists( true ) as $l ) {
		$lists[] = array(
			'id'   => (int) $l->id,
			'name' => $l->name,
		);
	}
	return mwwl_rest_ok(
		array(
			'parties'    => $rows,
			'lists'      => $lists,
			'waiting'    => mwwl_waiting_count(),
			'studio'     => mwwl_options()['studio_name'],
			'auto_quote' => ! empty( mwwl_options()['auto_quote'] ) ? mwwl_auto_quote( mwwl_default_list_id() ) : 0,
		)
	);
}

/**
 * Rest party param.
 *
 * @param WP_REST_Request $req REST request.
 */
function mwwl_rest_party_param( WP_REST_Request $req ) {
	$id = (int) $req->get_param( 'id' );
	return $id ? mwwl_party_by_id( $id ) : mwwl_party_by_code( (string) $req->get_param( 'code' ) );
}

/**
 * Rest ready.
 *
 * @param WP_REST_Request $req REST request.
 */
function mwwl_rest_ready( WP_REST_Request $req ) {
	$p = mwwl_set_status( mwwl_rest_party_param( $req ), 'ready', array( 'notify' => true ) );
	return is_wp_error( $p ) ? mwwl_rest_error( $p ) : mwwl_rest_ok(
		array(
			'party' => mwwl_desk_view( $p ),
			'draft' => mwwl_notify_draft( $p ),
		)
	);
}
/**
 * Rest seat.
 *
 * @param WP_REST_Request $req REST request.
 */
function mwwl_rest_seat( WP_REST_Request $req ) {
	$p = mwwl_set_status( mwwl_rest_party_param( $req ), 'seated' );
	return is_wp_error( $p ) ? mwwl_rest_error( $p ) : mwwl_rest_ok( array( 'party' => mwwl_desk_view( $p ) ) );
}
/**
 * Rest cancel.
 *
 * @param WP_REST_Request $req REST request.
 */
function mwwl_rest_cancel( WP_REST_Request $req ) {
	$p = mwwl_set_status( mwwl_rest_party_param( $req ), 'cancelled' );
	return is_wp_error( $p ) ? mwwl_rest_error( $p ) : mwwl_rest_ok( array( 'party' => mwwl_desk_view( $p ) ) );
}
/**
 * Rest noshow.
 *
 * @param WP_REST_Request $req REST request.
 */
function mwwl_rest_noshow( WP_REST_Request $req ) {
	$p = mwwl_set_status( mwwl_rest_party_param( $req ), 'no_show' );
	return is_wp_error( $p ) ? mwwl_rest_error( $p ) : mwwl_rest_ok( array( 'party' => mwwl_desk_view( $p ) ) );
}
/**
 * Rest quote.
 *
 * @param WP_REST_Request $req REST request.
 */
function mwwl_rest_quote( WP_REST_Request $req ) {
	$p = mwwl_set_quote( mwwl_rest_party_param( $req ), (int) $req->get_param( 'quote_minutes' ) );
	return is_wp_error( $p ) ? mwwl_rest_error( $p ) : mwwl_rest_ok( array( 'party' => mwwl_desk_view( $p ) ) );
}
/**
 * Rest add.
 *
 * @param WP_REST_Request $req REST request.
 */
function mwwl_rest_add( WP_REST_Request $req ) {
	$p = mwwl_join(
		array(
			'name'          => (string) $req->get_param( 'name' ),
			'party_size'    => (int) $req->get_param( 'party_size' ),
			'phone'         => (string) $req->get_param( 'phone' ),
			'email'         => (string) $req->get_param( 'email' ),
			'note'          => (string) $req->get_param( 'note' ),
			'list_id'       => (int) $req->get_param( 'list_id' ),
			'quote_minutes' => (int) $req->get_param( 'quote_minutes' ),
			'actor'         => 'staff',
		)
	);
	return is_wp_error( $p ) ? mwwl_rest_error( $p ) : mwwl_rest_ok( array( 'party' => mwwl_desk_view( $p ) ) );
}
