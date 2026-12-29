<?php
/**
 * Lists, join, ready, seat, and quotes. This plugin never sends SMS or email.
 *
 * @package magna-waitlist
 */

defined( 'ABSPATH' ) || exit;

/**
 * Lists.
 *
 * @param bool $active_only Active only.
 */
function mwwl_lists( $active_only = true ) {
	global $wpdb;
	if ( $active_only ) {
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE active = 1 ORDER BY id ASC', mwwl_table( 'lists' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	} else {
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY id ASC', mwwl_table( 'lists' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}
	if ( $rows ) {
		return $rows; }
	return array(
		(object) array(
			'id'         => 0,
			'name'       => 'Waitlist',
			'active'     => 1,
			'is_example' => 0,
		),
	);
}

/**
 * Default list id.
 */
function mwwl_default_list_id() {
	$lists = mwwl_lists( true );
	return $lists ? (int) $lists[0]->id : 0;
}

/**
 * Party by id.
 *
 * @param int $id Id.
 */
function mwwl_party_by_id( $id ) {
	global $wpdb;
	return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', mwwl_table( 'parties' ), (int) $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
}

/**
 * Party by code.
 *
 * @param string $code Code.
 */
function mwwl_party_by_code( $code ) {
	$norm = mwwl_norm_code( $code );
	if ( '' === $norm ) {
		return null; }
	global $wpdb;
	return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE code = %s', mwwl_table( 'parties' ), $norm ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
}

/**
 * Append event.
 *
 * @param int    $party_id Party id.
 * @param string $type Type.
 * @param string $note Note.
 * @param array  $opts Opts.
 */
function mwwl_append_event( $party_id, $type, $note = '', $opts = array() ) {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- custom tables.
	$wpdb->insert(
		mwwl_table( 'events' ),
		array(
			'party_id'   => (int) $party_id,
			'entry_type' => sanitize_key( $type ),
			'note'       => sanitize_text_field( $note ),
			'actor'      => isset( $opts['actor'] ) ? sanitize_text_field( $opts['actor'] ) : ( is_user_logged_in() ? wp_get_current_user()->display_name : 'guest' ),
			'is_example' => empty( $opts['is_example'] ) ? 0 : 1,
			'created_at' => mwwl_now(),
		)
	);
}

/**
 * Waited minutes.
 *
 * @param object $party Party.
 */
function mwwl_waited_minutes( $party ) {
	$start = mwwl_mysql_ts( $party->joined_at );
	if ( ! $start ) {
		return 0;
	}
	$end = mwwl_now_ts();
	if ( 'seated' === $party->status && $party->seated_at ) {
		$seated_ts = mwwl_mysql_ts( $party->seated_at );
		$end       = $seated_ts ? $seated_ts : $end;
	}
	return max( 0, (int) floor( ( $end - $start ) / 60 ) );
}

/**
 * Place in line.
 *
 * @param object $party Party.
 */
function mwwl_place_in_line( $party ) {
	if ( ! $party || ! in_array( $party->status, array( 'waiting', 'ready' ), true ) ) {
		return 0; }
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- custom tables, always fresh data.
	$n = (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT COUNT(*) FROM %i WHERE status IN ('waiting','ready') AND list_id = %d AND (joined_at < %s OR (joined_at = %s AND id < %d))",
			mwwl_table( 'parties' ),
			(int) $party->list_id,
			$party->joined_at,
			$party->joined_at,
			(int) $party->id
		)
	); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	return $n + 1;
}

/**
 * Public view.
 *
 * @param object $party Party.
 */
function mwwl_public_view( $party ) {
	$list = '';
	if ( (int) $party->list_id ) {
		foreach ( mwwl_lists( false ) as $l ) {
			if ( (int) $l->id === (int) $party->list_id ) {
				$list = $l->name;
				break; }
		}
	}
	return array(
		'code'           => $party->code,
		'name'           => $party->name,
		'party_size'     => (int) $party->party_size,
		'status'         => $party->status,
		'quote_minutes'  => (int) $party->quote_minutes,
		'waited_minutes' => mwwl_waited_minutes( $party ),
		'place'          => mwwl_place_in_line( $party ),
		'list'           => $list,
		'phone_masked'   => mwwl_mask_phone( $party->phone ),
	);
}

/**
 * Desk view.
 *
 * @param object $party Party.
 */
function mwwl_desk_view( $party ) {
	$view                 = mwwl_public_view( $party );
	$view['id']           = (int) $party->id;
	$view['phone']        = $party->phone;
	$view['email']        = $party->email;
	$view['note']         = $party->note;
	$view['joined_at']    = $party->joined_at;
	$view['ready_at']     = $party->ready_at ? (string) $party->ready_at : '';
	$view['seated_at']    = $party->seated_at ? (string) $party->seated_at : '';
	$view['notify_draft'] = mwwl_notify_draft( $party );
	return $view;
}

/**
 * Notify draft.
 *
 * @param object $party Party.
 */
function mwwl_notify_draft( $party ) {
	$shop  = mwwl_options()['studio_name'];
	$first = strtok( $party->name, ' ' );
	if ( 'ready' === $party->status ) {
		return 'Hi ' . $first . ', your table is ready at ' . $shop . '. Please come to the host stand.';
	}
	return 'Hi ' . $first . ', you are on the ' . $shop . ' waitlist as a party of ' . (int) $party->party_size . '. Your code is ' . $party->code . '.';
}

/**
 * Auto quote.
 *
 * @param int $list_id List id.
 */
function mwwl_auto_quote( $list_id = 0 ) {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- custom tables, always fresh data.
	$avg = $wpdb->get_var(
		$wpdb->prepare(
			'SELECT AVG(TIMESTAMPDIFF(MINUTE, joined_at, seated_at)) FROM %i WHERE status = %s AND seated_at IS NOT NULL AND list_id = %d AND seated_at > DATE_SUB(%s, INTERVAL 7 DAY)',
			mwwl_table( 'parties' ),
			'seated',
			(int) $list_id,
			mwwl_now()
		)
	); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	if ( ! $avg ) {
		return 15; }
	return max( 5, min( 90, (int) ( round( ( (float) $avg ) / 5 ) * 5 ) ) );
}

/**
 * Join.
 *
 * @param array $args Args.
 */
function mwwl_join( $args ) {
	$name = sanitize_text_field( $args['name'] ?? '' );
	if ( strlen( $name ) < 2 ) {
		return mwwl_err( 'name', 'Please enter a name.' );
	}
	$size = (int) ( $args['party_size'] ?? 1 );
	$max  = (int) mwwl_options()['max_party'];
	if ( $size < 1 || $size > $max ) {
		return mwwl_err( 'size', 'Party size must be between 1 and ' . $max . '.' );
	}
	$list_id = isset( $args['list_id'] ) ? (int) $args['list_id'] : mwwl_default_list_id();
	// Only a list that exists and is active can be used; otherwise the default list.
	if ( ! $list_id || ! in_array( $list_id, array_map( 'intval', wp_list_pluck( mwwl_lists( true ), 'id' ) ), true ) ) {
		$list_id = mwwl_default_list_id();
	}
	$quote = isset( $args['quote_minutes'] ) ? (int) $args['quote_minutes'] : 0;
	if ( $quote < 1 && ! empty( mwwl_options()['auto_quote'] ) ) {
		$quote = mwwl_auto_quote( $list_id );
	}
	$code = ! empty( $args['code'] ) ? mwwl_norm_code( $args['code'] ) : mwwl_new_code();
	if ( '' === $code ) {
		$code = mwwl_new_code(); }
	if ( mwwl_party_by_code( $code ) ) {
		return mwwl_err( 'code', 'That waitlist code is already on file.' );
	}
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- custom tables.
	$ok = $wpdb->insert(
		mwwl_table( 'parties' ),
		array(
			'list_id'       => $list_id,
			'code'          => $code,
			'name'          => $name,
			'party_size'    => $size,
			'phone'         => sanitize_text_field( $args['phone'] ?? '' ),
			'email'         => sanitize_email( $args['email'] ?? '' ),
			'note'          => sanitize_text_field( $args['note'] ?? '' ),
			'quote_minutes' => max( 0, $quote ),
			'status'        => 'waiting',
			'joined_at'     => isset( $args['joined_at'] ) ? $args['joined_at'] : mwwl_now(),
			'is_example'    => empty( $args['is_example'] ) ? 0 : 1,
		)
	);
	if ( ! $ok ) {
		return mwwl_err( 'db', 'The party could not be saved.' );
	}
	$id = (int) $wpdb->insert_id;
	mwwl_append_event(
		$id,
		'join',
		'Joined the list',
		array(
			'is_example' => empty( $args['is_example'] ) ? 0 : 1,
			'actor'      => isset( $args['actor'] ) ? $args['actor'] : 'guest',
		)
	);
	return mwwl_party_by_id( $id );
}

/**
 * Set status.
 *
 * @param object $party Party.
 * @param string $status Status.
 * @param array  $opts Opts.
 */
function mwwl_set_status( $party, $status, $opts = array() ) {
	if ( ! $party ) {
		return mwwl_err( 'missing', 'No party matched that code.', 404 );
	}
	$allowed = array( 'waiting', 'ready', 'seated', 'cancelled', 'no_show' );
	if ( ! in_array( $status, $allowed, true ) ) {
		return mwwl_err( 'status', 'That status is not allowed.' );
	}
	$row = array( 'status' => $status );
	if ( 'ready' === $status ) {
		$row['ready_at'] = mwwl_now(); }
	if ( 'seated' === $status ) {
		$row['seated_at'] = mwwl_now(); }
	if ( isset( $opts['quote_minutes'] ) ) {
		$row['quote_minutes'] = max( 0, (int) $opts['quote_minutes'] ); }
	global $wpdb;
	$wpdb->update( mwwl_table( 'parties' ), $row, array( 'id' => (int) $party->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	mwwl_append_event( $party->id, $status, isset( $opts['note'] ) ? $opts['note'] : $status, array( 'is_example' => (int) $party->is_example ) );
	$fresh = mwwl_party_by_id( $party->id );
	if ( 'ready' === $status && ! empty( $opts['notify'] ) ) {
		$suffix = apply_filters( 'mwwl_notify_log_suffix', "\nThis message was logged and was not sent as SMS or email." );
		if ( ! is_string( $suffix ) ) {
			$suffix = '';
		}
		mwwl_log_notify( 'Table ready for ' . $fresh->name, mwwl_notify_draft( $fresh ) . $suffix );
	}
	return $fresh;
}

/**
 * Set quote.
 *
 * @param object $party Party.
 * @param int    $minutes Minutes.
 */
function mwwl_set_quote( $party, $minutes ) {
	if ( ! $party ) {
		return mwwl_err( 'missing', 'No party matched that code.', 404 );
	}
	$minutes = max( 0, (int) $minutes );
	global $wpdb;
	$wpdb->update( mwwl_table( 'parties' ), array( 'quote_minutes' => $minutes ), array( 'id' => (int) $party->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	mwwl_append_event( $party->id, 'quote', 'Quote set to ' . $minutes . ' minutes', array( 'is_example' => (int) $party->is_example ) );
	return mwwl_party_by_id( $party->id );
}

/**
 * Queue.
 *
 * @param int   $list_id List id.
 * @param array $statuses Statuses.
 * @param int   $limit Limit.
 */
function mwwl_queue( $list_id = 0, $statuses = array( 'waiting', 'ready' ), $limit = 80 ) {
	global $wpdb;
	$st = array_values( array_filter( array_map( 'sanitize_key', (array) $statuses ) ) );
	if ( ! $st ) {
		$st = array( 'waiting' ); }
	$args = array( mwwl_table( 'parties' ) );
	$sql  = 'SELECT * FROM %i WHERE status IN (' . implode( ',', array_fill( 0, count( $st ), '%s' ) ) . ')';
	$args = array_merge( $args, $st );
	if ( $list_id ) {
		$sql   .= ' AND list_id = %d';
		$args[] = (int) $list_id;
	}
	$sql   .= ' ORDER BY FIELD(status, "ready","waiting"), joined_at ASC, id ASC LIMIT %d';
	$args[] = (int) $limit;
	// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter -- placeholders built above, values passed to prepare.
	$rows = $wpdb->get_results( $wpdb->prepare( $sql, $args ) );
	return $rows ? $rows : array();
}

/**
 * Search parties.
 *
 * @param string $q Search text.
 * @param int    $limit Limit.
 */
function mwwl_search_parties( $q, $limit = 40 ) {
	global $wpdb;
	$q    = trim( (string) $q );
	$sql  = 'SELECT * FROM %i ';
	$args = array( mwwl_table( 'parties' ) );
	if ( $q ) {
		$like   = '%' . $wpdb->esc_like( $q ) . '%';
		$norm   = mwwl_norm_code( $q );
		$sql   .= 'WHERE code = %s OR name LIKE %s OR phone LIKE %s OR email LIKE %s ';
		$args[] = $norm ? $norm : $q;
		$args[] = $like;
		$args[] = $like;
		$args[] = $like;
	}
	$sql   .= 'ORDER BY joined_at DESC, id DESC LIMIT %d';
	$args[] = (int) $limit;
	// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter -- placeholders built above, values passed to prepare.
	$rows = $wpdb->get_results( $wpdb->prepare( $sql, $args ) );
	return $rows ? $rows : array();
}

/**
 * Csv export.
 */
function mwwl_csv_export() {
	$rows = mwwl_search_parties( '', 2000 );
	$out  = "code,name,party_size,status,quote_minutes,phone,email,joined_at,ready_at,seated_at\n";
	foreach ( $rows as $p ) {
		$out .= implode(
			',',
			array(
				$p->code,
				mwwl_csv_cell( $p->name ),
				(int) $p->party_size,
				$p->status,
				(int) $p->quote_minutes,
				mwwl_csv_cell( $p->phone ),
				mwwl_csv_cell( $p->email ),
				$p->joined_at,
				$p->ready_at ? $p->ready_at : '',
				$p->seated_at ? $p->seated_at : '',
			)
		) . "\n";
	}
	return $out;
}

/**
 * Waiting count.
 *
 * @param int $list_id List id.
 */
function mwwl_waiting_count( $list_id = 0 ) {
	global $wpdb;
	if ( $list_id ) {
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE status = 'waiting' AND list_id = %d", mwwl_table( 'parties' ), (int) $list_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}
	return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE status = 'waiting'", mwwl_table( 'parties' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
}

/**
 * Quote one CSV cell and keep spreadsheet apps from treating it as a formula.
 *
 * @param string $value Cell value.
 * @return string
 */
function mwwl_csv_cell( $value ) {
	$value = (string) $value;
	if ( '' !== $value && in_array( $value[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
		$value = "'" . $value;
	}
	return '"' . str_replace( '"', '""', $value ) . '"';
}
