<?php
/**
 * Public waitlist shortcode and assets.
 *
 * @package magna-waitlist
 */

defined( 'ABSPATH' ) || exit;

add_shortcode( 'magna_waitlist', 'mwwl_shortcode' );
add_filter(
	'no_texturize_shortcodes',
	function ( $shortcodes ) {
		$shortcodes[] = 'magna_waitlist';
		$shortcodes[] = 'magna_waitlist_desk';
		return $shortcodes;
	}
);

add_action( 'wp_enqueue_scripts', 'mwwl_register_assets' );
/**
 * Register assets.
 */
function mwwl_register_assets() {
	wp_register_style( 'mwwl-front', MWWL_URL . 'assets/css/front.css', array(), (string) filemtime( MWWL_DIR . 'assets/css/front.css' ) );
	wp_register_script( 'mwwl-front', MWWL_URL . 'assets/js/front.js', array(), (string) filemtime( MWWL_DIR . 'assets/js/front.js' ), true );
	wp_register_style( 'mwwl-desk', MWWL_URL . 'assets/css/desk.css', array(), (string) filemtime( MWWL_DIR . 'assets/css/desk.css' ) );
	wp_register_script( 'mwwl-desk', MWWL_URL . 'assets/js/desk.js', array(), (string) filemtime( MWWL_DIR . 'assets/js/desk.js' ), true );
}

add_action( 'wp_enqueue_scripts', 'mwwl_maybe_enqueue' );
/**
 * Maybe enqueue.
 */
function mwwl_maybe_enqueue() {
	if ( ! is_singular() ) {
		return;
	}
	$id      = (int) get_queried_object_id();
	$content = $id ? (string) get_post_field( 'post_content', $id ) : '';
	if ( (int) get_option( 'mwwl_page_id', 0 ) === $id || has_shortcode( $content, 'magna_waitlist' ) ) {
		mwwl_enqueue_front_assets();
	}
	if ( (int) get_option( 'mwwl_desk_page_id', 0 ) === $id || has_shortcode( $content, 'magna_waitlist_desk' ) ) {
		mwwl_enqueue_desk_assets();
	}
}

/**
 * Enqueue front assets.
 */
function mwwl_enqueue_front_assets() {
	wp_enqueue_style( 'mwwl-front' );
	wp_add_inline_style( 'mwwl-front', mwwl_style_css() );
	wp_enqueue_script( 'mwwl-front' );
	mwwl_style_enqueue();
	add_filter( 'body_class', 'mwwl_body_class' );
}
/**
 * Enqueue desk assets.
 */
function mwwl_enqueue_desk_assets() {
	wp_enqueue_style( 'mwwl-front' );
	wp_enqueue_style( 'mwwl-desk' );
	wp_add_inline_style( 'mwwl-front', mwwl_style_css() );
	wp_enqueue_script( 'mwwl-desk' );
	mwwl_style_enqueue();
	add_filter( 'body_class', 'mwwl_body_class' );
}
/**
 * Body class.
 *
 * @param array $classes Classes.
 */
function mwwl_body_class( $classes ) {
	$classes[] = 'mwwl-has-widget';
	return $classes; }

/**
 * Shortcode.
 */
function mwwl_shortcode() {
	mwwl_enqueue_front_assets();
	$cfg = array(
		'rest'      => esc_url_raw( rest_url( 'mwwl/v1/' ) ),
		'nonce'     => wp_create_nonce( 'wp_rest' ),
		'joinNonce' => wp_create_nonce( 'mwwl_join' ),
	);
	ob_start();
	?>
	<div class="mwwl-wrap" id="mwwl-wrap">
		<script type="application/json" id="mwwl-config"><?php echo wp_json_encode( $cfg ); ?></script>
		<div class="mwwl-card">
			<p class="mwwl-kicker">Waitlist</p>
			<h2 class="mwwl-title" id="mwwl-heading">Join the list</h2>
			<p class="mwwl-sub"><?php echo esc_html( mwwl_join_sub() ); ?></p>
			<form class="mwwl-form" id="mwwl-join">
				<?php
				$mwwl_lists = array();
				foreach ( mwwl_lists( true ) as $mwwl_l ) {
					if ( (int) $mwwl_l->id > 0 ) {
						$mwwl_lists[] = $mwwl_l;
					}
				}
				if ( count( $mwwl_lists ) > 1 ) :
					?>
				<label class="mwwl-label" for="mwwl-list">List</label>
				<select class="mwwl-input" id="mwwl-list" name="list_id">
					<?php foreach ( $mwwl_lists as $mwwl_l ) : ?>
					<option value="<?php echo esc_attr( (string) (int) $mwwl_l->id ); ?>"><?php echo esc_html( $mwwl_l->name ); ?></option>
					<?php endforeach; ?>
				</select>
				<?php endif; ?>
				<label class="mwwl-label" for="mwwl-name">Name</label>
				<input class="mwwl-input" id="mwwl-name" name="name" type="text" required>
				<label class="mwwl-label" for="mwwl-size">Party size</label>
				<input class="mwwl-input" id="mwwl-size" name="party_size" type="number" min="1" max="<?php echo esc_attr( (string) (int) mwwl_options()['max_party'] ); ?>" value="2" required>
				<label class="mwwl-label" for="mwwl-phone">Phone (optional)</label>
				<input class="mwwl-input" id="mwwl-phone" name="phone" type="tel">
				<p class="mwwl-err" id="mwwl-err" hidden></p>
				<p><button class="mwwl-btn" type="submit">Join the waitlist</button></p>
			</form>
			<div id="mwwl-result" hidden></div>
			<hr class="mwwl-split">
			<h2 class="mwwl-title">Check your place</h2>
			<form class="mwwl-form" id="mwwl-lookup">
				<label class="mwwl-label" for="mwwl-code">Waitlist code</label>
				<input class="mwwl-input" id="mwwl-code" name="code" type="text" placeholder="WL-XXXXXX">
				<p class="mwwl-err" id="mwwl-lookup-err" hidden></p>
				<p><button class="mwwl-btn mwwl-btn-ghost" type="submit">Check status</button></p>
			</form>
		</div>
		<?php echo mwwl_credit_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</div>
	<?php
	return ob_get_clean();
}
