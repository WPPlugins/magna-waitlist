<?php
/**
 * Tables, pages, activation.
 *
 * @package magna-waitlist
 */

defined( 'ABSPATH' ) || exit;

/**
 * Install tables.
 */
function mwwl_install_tables() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$c = $wpdb->get_charset_collate();

	dbDelta(
		'CREATE TABLE ' . mwwl_table( 'lists' ) . " (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(150) NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  is_example TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY  (id)
) {$c};"
	);

	dbDelta(
		'CREATE TABLE ' . mwwl_table( 'parties' ) . " (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  list_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
  code VARCHAR(32) NOT NULL,
  name VARCHAR(190) NOT NULL,
  party_size INT NOT NULL DEFAULT 1,
  phone VARCHAR(40) NOT NULL DEFAULT '',
  email VARCHAR(190) NOT NULL DEFAULT '',
  note VARCHAR(255) NOT NULL DEFAULT '',
  quote_minutes INT NOT NULL DEFAULT 0,
  status VARCHAR(20) NOT NULL DEFAULT 'waiting',
  joined_at DATETIME NOT NULL,
  ready_at DATETIME NULL,
  seated_at DATETIME NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_example TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  UNIQUE KEY code (code),
  KEY list_status (list_id, status),
  KEY status (status)
) {$c};"
	);

	dbDelta(
		'CREATE TABLE ' . mwwl_table( 'events' ) . " (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  party_id BIGINT UNSIGNED NOT NULL,
  entry_type VARCHAR(30) NOT NULL,
  note VARCHAR(255) NOT NULL DEFAULT '',
  actor VARCHAR(190) NOT NULL DEFAULT '',
  is_example TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  PRIMARY KEY  (id),
  KEY party_id (party_id)
) {$c};"
	);

	update_option( 'mwwl_db_version', MWWL_DB_VERSION );
}

/**
 * Page meta noindex.
 *
 * @param int $post_id Post id.
 */
function mwwl_page_meta_noindex( $post_id ) {
	update_post_meta( $post_id, '_mwwl_page', '1' );
	update_post_meta( $post_id, '_mwwl_noindex', '1' );
}

/**
 * Insert page.
 *
 * @param string $title Title.
 * @param string $slug Slug.
 * @param string $shortcode Shortcode.
 * @param string $excerpt Excerpt.
 */
function mwwl_insert_page( $title, $slug, $shortcode, $excerpt ) {
	$id = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $title,
			'post_name'    => $slug,
			'post_content' => '<!-- wp:shortcode -->' . $shortcode . '<!-- /wp:shortcode -->',
			'post_excerpt' => $excerpt,
		),
		true
	);
	if ( ! is_wp_error( $id ) && $id ) {
		mwwl_page_meta_noindex( $id );
		return (int) $id;
	}
	return 0;
}

/**
 * Ensure pages.
 */
function mwwl_ensure_pages() {
	$page = (int) get_option( 'mwwl_page_id', 0 );
	if ( $page && get_post( $page ) ) {
		mwwl_page_meta_noindex( $page );
	} else {
		$id = mwwl_insert_page( 'Waitlist', 'waitlist', '[magna_waitlist]', 'Join the waitlist and check your place in line.' );
		if ( $id ) {
			update_option( 'mwwl_page_id', $id, false );
		}
	}
	$desk = (int) get_option( 'mwwl_desk_page_id', 0 );
	if ( $desk && get_post( $desk ) ) {
		mwwl_page_meta_noindex( $desk );
	} else {
		$id = mwwl_insert_page( 'Waitlist desk', 'waitlist-desk', '[magna_waitlist_desk]', 'Staff desk for Magna Waitlist.' );
		if ( $id ) {
			update_option( 'mwwl_desk_page_id', $id, false );
		}
	}
}

/**
 * Activate.
 */
function mwwl_activate() {
	mwwl_register_caps();

	mwwl_install_tables();
	if ( false === get_option( 'mwwl_options', false ) ) {
		add_option( 'mwwl_options', mwwl_default_options(), '', false );
	}
	mwwl_ensure_pages();
	mwwl_ensure_litespeed_exclude();
	mwwl_request_cleanup();
	update_option( 'mwwl_plugin_version', MWWL_VERSION, false );
	mwwl_schedule_rate_limit_cleanup();
	flush_rewrite_rules();
}

/**
 * Deactivate.
 */
function mwwl_deactivate() {
	wp_clear_scheduled_hook( 'mwwl_rate_limit_cleanup' );
	flush_rewrite_rules();
}

/**
 * Schedule the daily cleanup of expired rate-limit records.
 */
function mwwl_schedule_rate_limit_cleanup() {
	if ( ! wp_next_scheduled( 'mwwl_rate_limit_cleanup' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'mwwl_rate_limit_cleanup' );
	}
}
add_action( 'mwwl_rate_limit_cleanup', 'mwwl_request_cleanup' );

/**
 * Keep rate-limit storage tidy and upgrade records left by 1.0.0.
 * Runs the legacy cleanup once per plugin version (1.0.0 did not store a plugin version).
 */
function mwwl_rate_limit_maintenance() {
	mwwl_schedule_rate_limit_cleanup();
	if ( MWWL_VERSION !== (string) get_option( 'mwwl_plugin_version', '' ) ) {
		mwwl_request_cleanup();
		update_option( 'mwwl_plugin_version', MWWL_VERSION, false );
	}
}
add_action( 'plugins_loaded', 'mwwl_rate_limit_maintenance', 20 );

add_action(
	'plugins_loaded',
	function () {
		$v = (string) get_option( 'mwwl_db_version', '' );
		if ( (string) MWWL_DB_VERSION !== $v ) {
			mwwl_install_tables();
		}
	}
);

add_action( 'wp_head', 'mwwl_maybe_noindex', 1 );
add_filter( 'wp_robots', 'mwwl_filter_robots' );
/**
 * Maybe noindex.
 */
function mwwl_maybe_noindex() {
	if ( mwwl_is_plugin_page() ) {
		echo '<meta name="robots" content="noindex, nofollow">' . "\n";
	}
}
/**
 * Filter robots.
 *
 * @param array $robots Robots.
 */
function mwwl_filter_robots( $robots ) {
	if ( mwwl_is_plugin_page() ) {
		$robots['noindex']  = true;
		$robots['nofollow'] = true;
	}
	return $robots;
}
add_action( 'template_redirect', 'mwwl_send_robots_header' );
/**
 * Send robots header.
 */
function mwwl_send_robots_header() {
	if ( mwwl_is_plugin_page() && ! headers_sent() ) {
		header( 'X-Robots-Tag: noindex, nofollow' );
	}
}
