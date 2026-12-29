<?php
/**
 * WP-admin screens: today, style, settings, lists and activity log.
 *
 * @package magna-waitlist
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', 'mwwl_admin_menu' );
add_action( 'admin_enqueue_scripts', 'mwwl_admin_assets' );
add_action( 'admin_post_mwwl_save_style', 'mwwl_handle_style' );
add_action( 'admin_post_mwwl_save_settings', 'mwwl_handle_settings' );
add_action( 'admin_post_mwwl_example', 'mwwl_handle_example' );
add_action( 'admin_post_mwwl_export', 'mwwl_handle_export' );

/**
 * Admin menu.
 */
function mwwl_admin_menu() {
	$cap = mwwl_cap();
	add_menu_page( 'Waitlist', 'Waitlist', $cap, 'mwwl', 'mwwl_render_cards', 'dashicons-groups', 58 );
	add_submenu_page( 'mwwl', 'Today', 'Today', $cap, 'mwwl', 'mwwl_render_cards' );
	add_submenu_page( 'mwwl', 'Lists', 'Lists', $cap, 'mwwl-lists', 'mwwl_render_lists' );
	add_submenu_page( 'mwwl', 'Activity', 'Activity', $cap, 'mwwl-activity', 'mwwl_render_activity' );
	add_submenu_page( 'mwwl', 'Style', 'Style', $cap, 'mwwl-style', 'mwwl_render_style' );
	add_submenu_page( 'mwwl', 'Settings', 'Settings', $cap, 'mwwl-settings', 'mwwl_render_settings' );
}

/**
 * Admin assets.
 *
 * @param string $hook Hook.
 */
function mwwl_admin_assets( $hook ) {
	if ( false === strpos( (string) $hook, 'mwwl' ) ) {
		return;
	}
	wp_enqueue_style( 'mwwl-admin', MWWL_URL . 'assets/css/admin.css', array(), MWWL_VERSION );
	if ( isset( $_GET['page'] ) && 'mwwl-style' === $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		wp_enqueue_style( 'mwwl-front', MWWL_URL . 'assets/css/front.css', array(), (string) filemtime( MWWL_DIR . 'assets/css/front.css' ) );
		wp_add_inline_style( 'mwwl-front', mwwl_style_css() );
		wp_enqueue_script( 'mwwl-style-admin', MWWL_URL . 'assets/js/style-admin.js', array(), MWWL_VERSION, true );
		wp_localize_script(
			'mwwl-style-admin',
			'mwwlStyle',
			array(
				'theme'    => mwwl_theme_palette_safe(),
				'fallback' => mwwl_style_fallback(),
				'fonts'    => mwwl_font_stacks(),
				'current'  => mwwl_style_options(),
			)
		);
	}
}

/**
 * Admin header.
 *
 * @param string $title Title.
 */
function mwwl_admin_header( $title ) {
	$page = (int) get_option( 'mwwl_page_id', 0 );
	$desk = (int) get_option( 'mwwl_desk_page_id', 0 );
	echo '<div class="wrap" id="mwwl-admin">';
	echo '<p class="mwwl-admin-kicker">Magna Waitlist</p>';
	echo '<h1>' . esc_html( $title ) . '</h1>';
	echo '<p class="mwwl-admin-links">';
	if ( $page ) {
		echo '<a href="' . esc_url( get_permalink( $page ) ) . '">Public page</a>';
	}
	if ( $desk ) {
		echo ' · <a href="' . esc_url( get_permalink( $desk ) ) . '">Staff desk</a>';
	}
	echo '</p>';
	if ( function_exists( 'mwwl_example_flag_count' ) && mwwl_example_flag_count() > 0 ) {
		echo '<p><span class="mwwl-example-badge">Example data</span></p>';
	}
}

/**
 * Admin footer.
 */
function mwwl_admin_footer() {
	echo '</div>';
}

/**
 * Render cards.
 */
function mwwl_render_cards() {
	if ( ! mwwl_can_manage() ) {
		return;
	}
	mwwl_admin_header( 'Today' );
	echo '<p>Parties waiting now: <strong>' . esc_html( (string) mwwl_waiting_count() ) . '</strong>. This plugin never sends SMS or email.</p>';
	$q    = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only search on a capability-checked screen.
	$rows = $q ? mwwl_search_parties( $q, 100 ) : mwwl_queue();
	echo '<form method="get"><input type="hidden" name="page" value="mwwl">';
	echo '<p><input type="search" name="q" value="' . esc_attr( $q ) . '" placeholder="Name, phone, or code" class="regular-text"> <button class="button">Look up</button></p></form>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'mwwl_export' );
	echo '<input type="hidden" name="action" value="mwwl_export"><p><button class="button">Download CSV</button></p></form>';
	echo '<table class="widefat striped"><thead><tr><th>Code</th><th>Name</th><th>Size</th><th>Status</th><th>Quote</th><th>Joined</th></tr></thead><tbody>';
	if ( ! $rows ) {
		echo '<tr><td colspan="6">No parties on the list. Guests can join from the public page.</td></tr>';
	}
	foreach ( $rows as $p ) {
		echo '<tr><td><code>' . esc_html( $p->code ) . '</code></td><td>' . esc_html( $p->name ) . '</td><td>' . esc_html( (string) (int) $p->party_size ) . '</td><td>' . esc_html( $p->status ) . '</td><td>' . esc_html( $p->quote_minutes ? ( $p->quote_minutes . ' min' ) : '-' ) . '</td><td>' . esc_html( $p->joined_at ) . '</td></tr>';
	}
	echo '</tbody></table>';
	mwwl_admin_footer();
}

/**
 * Handle export.
 */
function mwwl_handle_export() {
	if ( ! mwwl_can_manage() || ! check_admin_referer( 'mwwl_export' ) ) {
		wp_die( 'Not allowed.' );
	}
	$csv = mwwl_csv_export();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=waitlist.csv' );
	header( 'Cache-Control: no-store, private, no-cache, must-revalidate, max-age=0' );
	header( 'X-LiteSpeed-Cache-Control: no-cache' );
	echo $csv; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	exit;
}

/**
 * Render style.
 */
function mwwl_render_style() {
	if ( ! mwwl_can_manage() ) {
		return;
	}
	mwwl_admin_header( 'Style' );
	mwwl_render_style_panel( 'admin' );
	mwwl_admin_footer();
}

/**
 * Render style panel.
 *
 * @param string $context Context.
 */
function mwwl_render_style_panel( $context = 'admin' ) {
	$desk = ( 'desk' === $context );
	$o    = mwwl_style_options();
	echo '<p>The waitlist page follows your theme by default. Choose custom colors to set your own accent, button, text and background colors, corner roundness and font.</p>';
	if ( $desk ) {
		echo '<form method="post" action="" class="mwwl-style-form" id="mwwl-style-form">';
	} else {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="mwwl-style-form" id="mwwl-style-form">';
		wp_nonce_field( 'mwwl_save_style' );
		echo '<input type="hidden" name="action" value="mwwl_save_style" />';
	}

	echo '<div class="mwwl-style-layout"><div>';
	echo '<fieldset class="mwwl-style-fieldset"><legend>Source</legend>';
	echo '<p><label><input type="radio" name="mode" value="theme"' . checked( $o['mode'], 'theme', false ) . '> Inherit the theme</label></p>';
	echo '<p><label><input type="radio" name="mode" value="custom"' . checked( $o['mode'], 'custom', false ) . '> Custom colors</label></p>';
	echo '<p>Inherit reads the theme palette (theme.json or WordPress color presets) and falls back to the Magna gold and ivory look if the theme does not provide one.</p></fieldset>';
	echo '<fieldset class="mwwl-style-fieldset"><legend>Accent color</legend>';
	echo '<div class="mwwl-style-row"><label for="mwwl-accent">Accent</label> <input id="mwwl-accent" name="accent" type="color" value="' . esc_attr( $o['accent'] ) . '"></div>';
	echo '<p>Used for kickers and highlights.</p></fieldset>';
	echo '<fieldset class="mwwl-style-fieldset"><legend>Custom colors and font</legend>';
	echo '<div class="mwwl-style-row"><label for="mwwl-button">Button color</label> <input id="mwwl-button" name="button" type="color" value="' . esc_attr( $o['button'] ) . '"></div>';
	echo '<div class="mwwl-style-row"><label for="mwwl-text">Text color</label> <input id="mwwl-text" name="text" type="color" value="' . esc_attr( $o['text'] ) . '"></div>';
	echo '<div class="mwwl-style-row"><label for="mwwl-bg">Background</label> <input id="mwwl-bg" name="background" type="color" value="' . esc_attr( $o['background'] ) . '"></div>';
	echo '<div class="mwwl-style-row"><label for="mwwl-radius">Corner roundness</label> <input id="mwwl-radius" name="radius" type="range" min="0" max="28" value="' . esc_attr( (int) $o['radius'] ) . '"> <span id="mwwl-radius-val">' . esc_html( (int) $o['radius'] ) . 'px</span></div>';
	echo '<div class="mwwl-style-row"><label for="mwwl-font">Font</label> <select id="mwwl-font" name="font">';
	$fonts = array(
		'theme'  => 'Inherit the theme',
		'sans'   => 'Sans',
		'serif'  => 'Serif',
		'system' => 'System',
	);
	foreach ( $fonts as $k => $label ) {
		echo '<option value="' . esc_attr( $k ) . '"' . selected( $o['font'], $k, false ) . '>' . esc_html( $label ) . '</option>';
	}
	echo '</select></div></fieldset>';
	if ( $desk ) {
		echo '<p><button type="submit" class="mwwl-btn">Save style</button></p>';
		echo '<p class="mwwl-style-saved" id="mwwl-style-saved" hidden>Style saved.</p>';
		echo '</div>';
	} else {
		echo '<p><button class="button button-primary">Save style</button></p></div>';
	}
	echo '<div class="mwwl-style-preview-wrap"><p class="mwwl-kicker">Live preview</p>';
	echo '<div class="mwwl-wrap" id="mwwl-style-preview"><div class="mwwl-card">';
	echo '<p class="mwwl-kicker">Waitlist</p><h2 class="mwwl-title">Join the list</h2>';
	echo '<p class="mwwl-sub">' . esc_html( mwwl_join_sub() ) . '</p>';
	echo '<p class="mwwl-sub">Party of 2 · Quoted 15 minutes</p>';
	echo '<p class="mwwl-style-book"><button type="button" class="mwwl-btn">Join the waitlist</button></p>';
	echo '</div></div></div></div></form>';
}


/**
 * Handle style.
 */
function mwwl_handle_style() {
	if ( ! mwwl_can_manage() || ! check_admin_referer( 'mwwl_save_style' ) ) {
		wp_die( 'Not allowed.' );
	}
	update_option( 'mwwl_style', mwwl_sanitize_style( wp_unslash( $_POST ) ), false ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	wp_safe_redirect( admin_url( 'admin.php?page=mwwl-style&mwwl_ok=1' ) );
	exit;
}

/**
 * Render settings.
 */
function mwwl_render_settings() {
	if ( ! mwwl_can_manage() ) {
		return;
	}
	mwwl_admin_header( 'Settings' );
	$o = mwwl_options();
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'mwwl_save_settings' );
	echo '<input type="hidden" name="action" value="mwwl_save_settings">';
	echo '<table class="form-table">';
	echo '<tr><th><label for="mwwl-studio">Business name</label></th><td><input id="mwwl-studio" name="studio_name" class="regular-text" value="' . esc_attr( $o['studio_name'] ) . '"></td></tr>';
	echo '<tr><th><label for="mwwl-max-party">Largest party size</label></th><td><input id="mwwl-max-party" name="max_party" type="number" min="1" max="100" value="' . esc_attr( (string) (int) $o['max_party'] ) . '" class="small-text"></td></tr>';
	echo '<tr><th>Wait quotes</th><td><label><input type="checkbox" name="auto_quote" value="1"' . checked( ! empty( $o['auto_quote'] ), true, false ) . '> Quote a wait time automatically when a party joins</label><p class="description">Uses the average time parties on the same list waited before being seated in the last 7 days. Staff can change any quote on the desk.</p></td></tr>';
	echo '<tr><th>Credit line</th><td><label><input type="checkbox" name="show_credit" value="1"' . checked( ! empty( $o['show_credit'] ), true, false ) . '> Show "Website by Magna WebWorks"</label><p class="description">Adds a small Website by Magna WebWorks link to the page footer.</p></td></tr>';
	echo '</table><p><button class="button button-primary">Save settings</button></p></form>';
	echo '<h2>Example data</h2><p>Riverside Studio example parties use example.com addresses and 555 numbers only.</p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'mwwl_example' );
	echo '<input type="hidden" name="action" value="mwwl_example">';
	echo '<p><button class="button" name="do" value="seed">Load example data</button> <button class="button" name="do" value="delete">Remove example data</button></p></form>';
	echo '<p class="mwwl-pro-line">' . esc_html__( 'Magna Waitlist Pro is a paid add-on from Magna WebWorks. This free plugin is complete on its own.', 'magna-waitlist' ) . ' <a href="https://magnawebworks.com/plugins/waitlist/" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Upgrade to Pro', 'magna-waitlist' ) . '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'magna-waitlist' ) . '</span></a></p>';
	mwwl_admin_footer();
}

/**
 * Handle settings.
 */
function mwwl_handle_settings() {
	if ( ! mwwl_can_manage() || ! check_admin_referer( 'mwwl_save_settings' ) ) {
		wp_die( 'Not allowed.' );
	}
	$cur                = mwwl_options();
	$post               = wp_unslash( $_POST );
	$cur['studio_name'] = isset( $post['studio_name'] ) ? sanitize_text_field( $post['studio_name'] ) : $cur['studio_name'];
	$cur['show_credit'] = empty( $post['show_credit'] ) ? 0 : 1;
	$cur['auto_quote']  = empty( $post['auto_quote'] ) ? 0 : 1;
	if ( isset( $post['max_party'] ) ) {
		$cur['max_party'] = max( 1, min( 100, (int) $post['max_party'] ) );
	}
	update_option( 'mwwl_options', $cur, false );
	wp_safe_redirect( admin_url( 'admin.php?page=mwwl-settings&mwwl_ok=1' ) );
	exit;
}

/**
 * Handle example.
 */
function mwwl_handle_example() {
	if ( ! mwwl_can_manage() || ! check_admin_referer( 'mwwl_example' ) ) {
		wp_die( 'Not allowed.' );
	}
	$do = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
	if ( 'delete' === $do ) {
		mwwl_delete_example();
	} else {
		mwwl_seed_example();
	}
	wp_safe_redirect( admin_url( 'admin.php?page=mwwl-settings&mwwl_ok=1' ) );
	exit;
}
