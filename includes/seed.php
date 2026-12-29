<?php
/**
 * Example Riverside Studio data. example.com addresses and 555 numbers only.
 *
 * @package magna-waitlist
 */

defined( 'ABSPATH' ) || exit;

/**
 * Example flag count.
 */
function mwwl_example_flag_count() {
	global $wpdb;
	$n  = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE is_example = 1', mwwl_table( 'parties' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$n += (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE is_example = 1', mwwl_table( 'lists' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	return $n;
}

/**
 * Delete example.
 */
function mwwl_delete_example() {
	global $wpdb;
	$ids = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM %i WHERE is_example = 1', mwwl_table( 'parties' ) ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	if ( $ids ) {
		$args = array_merge( array( mwwl_table( 'events' ) ), $ids );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter -- placeholders built from integer ids, values passed to prepare.
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE is_example = 1 OR party_id IN (' . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ')', $args ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery -- placeholders built from integer ids, values passed to prepare.
	} else {
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE is_example = 1', mwwl_table( 'events' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}
	$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE is_example = 1', mwwl_table( 'parties' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE is_example = 1', mwwl_table( 'lists' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	return true;
}

/**
 * Seed example.
 */
function mwwl_seed_example() {
	mwwl_delete_example();
	$list_id = 0;
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- custom tables.
	$wpdb->insert(
		mwwl_table( 'lists' ),
		array(
			'name'       => 'Dining room',
			'active'     => 1,
			'is_example' => 1,
		)
	); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$list_id = (int) $wpdb->insert_id;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- custom tables.
	$wpdb->insert(
		mwwl_table( 'lists' ),
		array(
			'name'       => 'Patio',
			'active'     => 1,
			'is_example' => 1,
		)
	); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$maya = mwwl_join(
		array(
			'code'          => 'WL-MAYA01',
			'name'          => 'Maya Ortiz',
			'party_size'    => 2,
			'phone'         => '555-0101',
			'email'         => 'maya.ortiz@example.com',
			'quote_minutes' => 15,
			'list_id'       => $list_id,
			'is_example'    => 1,
			'actor'         => 'seed',
		)
	);
	if ( is_wp_error( $maya ) ) {
		return $maya; }
	$jordan = mwwl_join(
		array(
			'code'          => 'WL-JORD01',
			'name'          => 'Jordan Patel',
			'party_size'    => 4,
			'phone'         => '555-0102',
			'email'         => 'jordan.patel@example.com',
			'quote_minutes' => 25,
			'list_id'       => $list_id,
			'is_example'    => 1,
			'actor'         => 'seed',
		)
	);
	if ( is_wp_error( $jordan ) ) {
		return $jordan; }
	$jordan = mwwl_set_status( $jordan, 'ready', array( 'notify' => false ) );
	if ( is_wp_error( $jordan ) ) {
		return $jordan; }
	$avery = mwwl_join(
		array(
			'code'          => 'WL-AVE01',
			'name'          => 'Avery Kim',
			'party_size'    => 3,
			'phone'         => '555-0103',
			'email'         => 'avery.kim@example.com',
			'quote_minutes' => 20,
			'list_id'       => $list_id,
			'is_example'    => 1,
			'actor'         => 'seed',
			'joined_at'     => wp_date( 'Y-m-d H:i:s', mwwl_now_ts() - 2400 ),
		)
	);
	if ( is_wp_error( $avery ) ) {
		return $avery; }
	$avery = mwwl_set_status( $avery, 'seated' );
	if ( is_wp_error( $avery ) ) {
		return $avery; }
	return array(
		'ok'      => true,
		'parties' => 3,
		'ids'     => array( (int) $maya->id, (int) $jordan->id, (int) $avery->id ),
	);
}
