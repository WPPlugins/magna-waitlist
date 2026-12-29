<?php
/**
 * Privacy exporter and eraser.
 *
 * @package magna-waitlist
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'wp_privacy_personal_data_exporters', 'mwwl_register_exporter' );
add_filter( 'wp_privacy_personal_data_erasers', 'mwwl_register_eraser' );

/**
 * Register exporter.
 *
 * @param array $exporters Exporters.
 */
function mwwl_register_exporter( $exporters ) {
	$exporters['magna-waitlist'] = array(
		'exporter_friendly_name' => 'Magna Waitlist',
		'callback'               => 'mwwl_privacy_export',
	);
	return $exporters;
}
/**
 * Register eraser.
 *
 * @param array $erasers Erasers.
 */
function mwwl_register_eraser( $erasers ) {
	$erasers['magna-waitlist'] = array(
		'eraser_friendly_name' => 'Magna Waitlist',
		'callback'             => 'mwwl_privacy_erase',
	);
	return $erasers;
}
/**
 * Privacy rows.
 *
 * @param string $email Email.
 */
function mwwl_privacy_rows( $email ) {
	global $wpdb;
	$email = sanitize_email( $email );
	if ( ! $email ) {
		return array(); }
	return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE email = %s', mwwl_table( 'parties' ), $email ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
}
/**
 * Privacy export.
 *
 * @param string $email Email.
 * @param int    $page Page.
 */
function mwwl_privacy_export( $email, $page = 1 ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- privacy callback signature.
	$item = array();
	foreach ( mwwl_privacy_rows( $email ) as $r ) {
		$item[] = array(
			'group_id'    => 'magna-waitlist',
			'group_label' => 'Magna Waitlist',
			'item_id'     => 'waitlist-' . $r->id,
			'data'        => array(
				array(
					'name'  => 'Name',
					'value' => $r->name,
				),
				array(
					'name'  => 'Email',
					'value' => $r->email,
				),
				array(
					'name'  => 'Phone',
					'value' => $r->phone,
				),
				array(
					'name'  => 'Code',
					'value' => $r->code,
				),
				array(
					'name'  => 'Status',
					'value' => $r->status,
				),
				array(
					'name'  => 'Joined at',
					'value' => $r->joined_at,
				),
			),
		);
	}
	return array(
		'data' => $item,
		'done' => true,
	);
}
/**
 * Privacy erase.
 *
 * @param string $email Email.
 * @param int    $page Page.
 */
function mwwl_privacy_erase( $email, $page = 1 ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- privacy callback signature.
	global $wpdb;
	$n = 0;
	foreach ( mwwl_privacy_rows( $email ) as $r ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- custom tables.
		$wpdb->update(
			mwwl_table( 'parties' ),
			array(
				'name'  => 'Redacted',
				'email' => '',
				'phone' => '',
				'note'  => '',
			),
			array( 'id' => (int) $r->id )
		); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		++$n;
	}
	return array(
		'items_removed'  => $n > 0,
		'items_retained' => false,
		'messages'       => array(),
		'done'           => true,
	);
}
