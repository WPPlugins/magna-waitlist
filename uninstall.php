<?php
/**
 * Drop plugin tables, options, roles and capabilities when the plugin is deleted.
 *
 * @package magna-waitlist
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;
foreach ( array( 'mwwls_lists', 'mwwls_parties', 'mwwls_events' ) as $mwwl_table_suffix ) {
	$mwwl_table_name = $wpdb->prefix . $mwwl_table_suffix;
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $mwwl_table_name ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- uninstall removes the plugin's own tables.
}
$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE option_name LIKE %s', $wpdb->options, $wpdb->esc_like( 'mwwl_' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- uninstall removes the plugin's own options.
$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE meta_key LIKE %s', $wpdb->postmeta, $wpdb->esc_like( '_mwwl_' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- uninstall removes the plugin's own post meta.

// Rate-limit transients left by version 1.0.0 (their names start with _transient_).
$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE option_name LIKE %s OR option_name LIKE %s', $wpdb->options, $wpdb->esc_like( '_transient_mwwl_rl_' ) . '%', $wpdb->esc_like( '_transient_timeout_mwwl_rl_' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- uninstall removes the plugin's own rate-limit records.
wp_clear_scheduled_hook( 'mwwl_rate_limit_cleanup' );

// Roles and capabilities added by the plugin.
$mwwl_admin_role = get_role( 'administrator' );
if ( $mwwl_admin_role ) {
	$mwwl_admin_role->remove_cap( 'mwwl_desk' );
	$mwwl_admin_role->remove_cap( 'mwwl_manage' );
}
remove_role( 'mwwl_desk' );
remove_role( 'mwwl_manager' );
