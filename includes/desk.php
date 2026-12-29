<?php
/**
 * Staff desk shortcode. Logged-in managers only.
 *
 * @package magna-waitlist
 */

defined( 'ABSPATH' ) || exit;

add_shortcode( 'magna_waitlist_desk', 'mwwl_desk_shortcode' );
/**
 * Desk shortcode.
 */
function mwwl_desk_shortcode() {
	if ( ! is_user_logged_in() ) {
		$login = wp_login_url( get_permalink() );
		return '<div class="mwwl-desk-gate"><p>Sign in to open the waitlist desk.</p><p><a class="mwwl-desk-login" href="' . esc_url( $login ) . '">Sign in</a></p></div>';
	}
	if ( ! mwwl_can_desk() ) {
		return '<div class="mwwl-desk-gate"><p>You do not have permission to open the waitlist desk.</p></div>';
	}
	mwwl_enqueue_desk_assets();
	mwwl_enqueue_desk_style_assets();
	$cfg = array(
		'rest'       => esc_url_raw( rest_url( 'mwwl/v1/' ) ),
		'nonce'      => wp_create_nonce( 'wp_rest' ),
		'can_manage' => mwwl_can_manage(),
	);
	ob_start();
	?>
	<script type="application/json" id="mwwl-desk-config"><?php echo wp_json_encode( $cfg ); ?></script>
	<div class="mwwl-desk" id="mwwl-desk" data-mwwl="desk"><p class="mwwl-loading">Loading the desk.</p></div>
	<?php
	return ob_get_clean() . mwwl_desk_style_markup();
}
