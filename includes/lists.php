<?php
/**
 * Waitlists (more than one list), staff wait quotes, and the activity log.
 *
 * @package magna-waitlist
 */

defined( 'ABSPATH' ) || exit;

/**
 * Stored lists only (no implicit default).
 *
 * @param bool $active_only Only active lists.
 * @return array
 */
function mwwl_stored_lists( $active_only = false ) {
	$rows = array();
	foreach ( mwwl_lists( $active_only ) as $l ) {
		if ( (int) $l->id > 0 ) {
			$rows[] = $l;
		}
	}
	return $rows;
}

/**
 * Name of a list id, for display.
 *
 * @param int $list_id List id.
 * @return string
 */
function mwwl_list_name( $list_id ) {
	$list_id = (int) $list_id;
	if ( ! $list_id ) {
		return __( 'Waitlist', 'magna-waitlist' );
	}
	foreach ( mwwl_lists( false ) as $l ) {
		if ( (int) $l->id === $list_id ) {
			return (string) $l->name;
		}
	}
	return __( 'Waitlist', 'magna-waitlist' );
}

/**
 * Party counts per list, keyed by list id.
 *
 * @return array
 */
function mwwl_list_counts() {
	global $wpdb;
	$out  = array();
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT list_id, COUNT(*) AS n FROM %i WHERE status IN ('waiting','ready') GROUP BY list_id", mwwl_table( 'parties' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	foreach ( (array) $rows as $r ) {
		$out[ (int) $r->list_id ] = (int) $r->n;
	}
	return $out;
}

/**
 * Add, rename, turn on or turn off a list.
 */
function mwwl_handle_lists() {
	if ( ! mwwl_can_manage() || ! check_admin_referer( 'mwwl_lists' ) ) {
		wp_die( esc_html__( 'Not allowed.', 'magna-waitlist' ) );
	}
	global $wpdb;
	$do   = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
	$id   = isset( $_POST['list_id'] ) ? absint( wp_unslash( $_POST['list_id'] ) ) : 0;
	$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
	$msg  = 'saved';

	if ( 'add' === $do ) {
		if ( '' === $name ) {
			$msg = 'noname';
		} else {
			// The first stored list adopts parties that joined the implicit default list.
			$first = ! mwwl_stored_lists( false );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- custom tables.
			$wpdb->insert(
				mwwl_table( 'lists' ),
				array(
					'name'       => $name,
					'active'     => 1,
					'is_example' => 0,
				)
			); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			if ( $first && $wpdb->insert_id ) {
				$wpdb->update( mwwl_table( 'parties' ), array( 'list_id' => (int) $wpdb->insert_id ), array( 'list_id' => 0 ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			}
		}
	} elseif ( 'rename' === $do && $id ) {
		if ( '' === $name ) {
			$msg = 'noname';
		} else {
			$wpdb->update( mwwl_table( 'lists' ), array( 'name' => $name ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
	} elseif ( ( 'off' === $do || 'on' === $do ) && $id ) {
		if ( 'off' === $do && count( mwwl_stored_lists( true ) ) <= 1 ) {
			$msg = 'lastlist';
		} else {
			$wpdb->update( mwwl_table( 'lists' ), array( 'active' => 'on' === $do ? 1 : 0 ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
	}
	wp_safe_redirect( admin_url( 'admin.php?page=mwwl-lists&mwwl_msg=' . $msg ) );
	exit;
}
add_action( 'admin_post_mwwl_lists', 'mwwl_handle_lists' );

/**
 * Lists screen.
 */
function mwwl_render_lists() {
	if ( ! mwwl_can_manage() ) {
		return;
	}
	mwwl_admin_header( __( 'Lists', 'magna-waitlist' ) );
	$msg = isset( $_GET['mwwl_msg'] ) ? sanitize_key( wp_unslash( $_GET['mwwl_msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
	if ( 'saved' === $msg ) {
		echo '<div class="notice notice-success"><p>' . esc_html__( 'Lists saved.', 'magna-waitlist' ) . '</p></div>';
	} elseif ( 'noname' === $msg ) {
		echo '<div class="notice notice-error"><p>' . esc_html__( 'Please type a name for the list.', 'magna-waitlist' ) . '</p></div>';
	} elseif ( 'lastlist' === $msg ) {
		echo '<div class="notice notice-error"><p>' . esc_html__( 'At least one list has to stay on.', 'magna-waitlist' ) . '</p></div>';
	}
	echo '<p>' . esc_html__( 'Use one list, or add more, for example Dining room and Patio. When more than one list is on, guests pick a list when they join, and each list keeps its own place in line.', 'magna-waitlist' ) . '</p>';

	$lists  = mwwl_stored_lists( false );
	$counts = mwwl_list_counts();
	echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'List', 'magna-waitlist' ) . '</th><th>' . esc_html__( 'Waiting now', 'magna-waitlist' ) . '</th><th>' . esc_html__( 'Status', 'magna-waitlist' ) . '</th><th>' . esc_html__( 'Rename', 'magna-waitlist' ) . '</th><th>' . esc_html__( 'On or off', 'magna-waitlist' ) . '</th></tr></thead><tbody>';
	if ( ! $lists ) {
		echo '<tr><td>' . esc_html__( 'Waitlist', 'magna-waitlist' ) . '</td><td>' . esc_html( (string) mwwl_waiting_count() ) . '</td><td>' . esc_html__( 'On', 'magna-waitlist' ) . '</td><td colspan="2">' . esc_html__( 'Add a list below to give it your own name.', 'magna-waitlist' ) . '</td></tr>';
	}
	foreach ( $lists as $l ) {
		$id = (int) $l->id;
		echo '<tr><td>' . esc_html( $l->name ) . '</td><td>' . esc_html( (string) ( isset( $counts[ $id ] ) ? $counts[ $id ] : 0 ) ) . '</td><td>' . esc_html( $l->active ? __( 'On', 'magna-waitlist' ) : __( 'Off', 'magna-waitlist' ) ) . '</td>';
		echo '<td><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'mwwl_lists' );
		echo '<input type="hidden" name="action" value="mwwl_lists"><input type="hidden" name="do" value="rename"><input type="hidden" name="list_id" value="' . esc_attr( (string) $id ) . '">';
		echo '<input type="text" name="name" value="' . esc_attr( $l->name ) . '" aria-label="' . esc_attr__( 'List name', 'magna-waitlist' ) . '"> <button class="button">' . esc_html__( 'Rename', 'magna-waitlist' ) . '</button></form></td>';
		echo '<td><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'mwwl_lists' );
		echo '<input type="hidden" name="action" value="mwwl_lists"><input type="hidden" name="do" value="' . ( $l->active ? 'off' : 'on' ) . '"><input type="hidden" name="list_id" value="' . esc_attr( (string) $id ) . '">';
		echo '<button class="button">' . esc_html( $l->active ? __( 'Turn off', 'magna-waitlist' ) : __( 'Turn on', 'magna-waitlist' ) ) . '</button></form></td></tr>';
	}
	echo '</tbody></table>';

	echo '<h2>' . esc_html__( 'Add a list', 'magna-waitlist' ) . '</h2>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'mwwl_lists' );
	echo '<input type="hidden" name="action" value="mwwl_lists"><input type="hidden" name="do" value="add">';
	echo '<p><input type="text" name="name" class="regular-text" placeholder="' . esc_attr__( 'For example, Patio', 'magna-waitlist' ) . '" aria-label="' . esc_attr__( 'New list name', 'magna-waitlist' ) . '"> <button class="button button-primary">' . esc_html__( 'Add list', 'magna-waitlist' ) . '</button></p></form>';
	mwwl_admin_footer();
}

/**
 * Recent activity: joins, quotes and status changes.
 *
 * @param int $limit Rows.
 * @return array
 */
function mwwl_recent_events( $limit = 100 ) {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- custom tables, always fresh data.
	$rows = $wpdb->get_results(
		$wpdb->prepare(
			'SELECT e.*, p.code, p.name, p.list_id FROM %i e LEFT JOIN %i p ON p.id = e.party_id ORDER BY e.created_at DESC, e.id DESC LIMIT %d',
			mwwl_table( 'events' ),
			mwwl_table( 'parties' ),
			(int) $limit
		)
	); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	return $rows ? $rows : array();
}

/**
 * Activity screen: visit history and the ready-message log.
 */
function mwwl_render_activity() {
	if ( ! mwwl_can_manage() ) {
		return;
	}
	mwwl_admin_header( __( 'Activity', 'magna-waitlist' ) );
	echo '<h2>' . esc_html__( 'Recent activity', 'magna-waitlist' ) . '</h2>';
	echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'When', 'magna-waitlist' ) . '</th><th>' . esc_html__( 'Code', 'magna-waitlist' ) . '</th><th>' . esc_html__( 'Name', 'magna-waitlist' ) . '</th><th>' . esc_html__( 'What happened', 'magna-waitlist' ) . '</th><th>' . esc_html__( 'By', 'magna-waitlist' ) . '</th></tr></thead><tbody>';
	$rows = mwwl_recent_events( 100 );
	if ( ! $rows ) {
		echo '<tr><td colspan="5">' . esc_html__( 'Nothing has happened yet.', 'magna-waitlist' ) . '</td></tr>';
	}
	foreach ( $rows as $e ) {
		echo '<tr><td>' . esc_html( $e->created_at ) . '</td><td><code>' . esc_html( (string) $e->code ) . '</code></td><td>' . esc_html( (string) $e->name ) . '</td><td>' . esc_html( $e->note ? $e->note : $e->entry_type ) . '</td><td>' . esc_html( $e->actor ) . '</td></tr>';
	}
	echo '</tbody></table>';

	echo '<h2>' . esc_html__( 'Ready-message log', 'magna-waitlist' ) . '</h2>';
	echo '<p>' . esc_html__( 'When staff mark a party ready, a ready message is written here so staff can copy it. Nothing is sent as SMS or email.', 'magna-waitlist' ) . '</p>';
	$log = get_option( 'mwwl_email_log', array() );
	$log = is_array( $log ) ? array_reverse( $log ) : array();
	echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'When', 'magna-waitlist' ) . '</th><th>' . esc_html__( 'Subject', 'magna-waitlist' ) . '</th><th>' . esc_html__( 'Message', 'magna-waitlist' ) . '</th></tr></thead><tbody>';
	if ( ! $log ) {
		echo '<tr><td colspan="3">' . esc_html__( 'No ready messages yet.', 'magna-waitlist' ) . '</td></tr>';
	}
	foreach ( $log as $row ) {
		echo '<tr><td>' . esc_html( isset( $row['at'] ) ? $row['at'] : '' ) . '</td><td>' . esc_html( isset( $row['subject'] ) ? $row['subject'] : '' ) . '</td><td>' . nl2br( esc_html( isset( $row['body'] ) ? $row['body'] : '' ) ) . '</td></tr>';
	}
	echo '</tbody></table>';
	mwwl_admin_footer();
}
