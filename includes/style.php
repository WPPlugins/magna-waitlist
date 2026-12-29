<?php
/**
 * Public style: CSS variables only (never inline CSS in post content).
 * Default inherits the theme. Custom mode allows an accent, button, text and background color, corner roundness and font.
 *
 * @package magna-waitlist
 */

defined( 'ABSPATH' ) || exit;

/**
 * Style fallback.
 */
function mwwl_style_fallback() {
	return array(
		'accent'     => '#C9A24B',
		'button'     => '#C9A24B',
		'text'       => '#0E1424',
		'background' => '#fffcf6',
		'radius'     => 14,
		'font'       => 'theme',
	);
}

/**
 * Style default.
 */
function mwwl_style_default() {
	$f         = mwwl_style_fallback();
	$f['mode'] = 'theme';
	return $f;
}

/**
 * Font stacks.
 */
function mwwl_font_stacks() {
	return array(
		'theme'  => 'inherit',
		'sans'   => 'system-ui,-apple-system,Segoe UI,Roboto,sans-serif',
		'serif'  => 'Georgia,"Times New Roman",serif',
		'system' => 'system-ui,-apple-system,Segoe UI,Roboto,sans-serif',
	);
}

/**
 * Style options.
 */
function mwwl_style_options() {
	$o = get_option( 'mwwl_style', array() );
	if ( ! is_array( $o ) ) {
		$o = array();
	}
	return array_merge( mwwl_style_default(), $o );
}

/**
 * Sanitize hex.
 *
 * @param string $color Color.
 * @param string $fallback Fallback.
 */
function mwwl_sanitize_hex( $color, $fallback ) {
	$color = trim( (string) $color );
	if ( preg_match( '/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $color ) ) {
		return strtoupper( $color );
	}
	return $fallback;
}

/**
 * Named CSS colors accepted from a theme palette.
 *
 * @return string[] Color names.
 */
function mwwl_css_named_colors() {
	return array(
		'aliceblue',
		'antiquewhite',
		'aqua',
		'aquamarine',
		'azure',
		'beige',
		'bisque',
		'black',
		'blanchedalmond',
		'blue',
		'blueviolet',
		'brown',
		'burlywood',
		'cadetblue',
		'chartreuse',
		'chocolate',
		'coral',
		'cornflowerblue',
		'cornsilk',
		'crimson',
		'cyan',
		'darkblue',
		'darkcyan',
		'darkgoldenrod',
		'darkgray',
		'darkgreen',
		'darkgrey',
		'darkkhaki',
		'darkmagenta',
		'darkolivegreen',
		'darkorange',
		'darkorchid',
		'darkred',
		'darksalmon',
		'darkseagreen',
		'darkslateblue',
		'darkslategray',
		'darkslategrey',
		'darkturquoise',
		'darkviolet',
		'deeppink',
		'deepskyblue',
		'dimgray',
		'dimgrey',
		'dodgerblue',
		'firebrick',
		'floralwhite',
		'forestgreen',
		'fuchsia',
		'gainsboro',
		'ghostwhite',
		'gold',
		'goldenrod',
		'gray',
		'green',
		'greenyellow',
		'grey',
		'honeydew',
		'hotpink',
		'indianred',
		'indigo',
		'ivory',
		'khaki',
		'lavender',
		'lavenderblush',
		'lawngreen',
		'lemonchiffon',
		'lightblue',
		'lightcoral',
		'lightcyan',
		'lightgoldenrodyellow',
		'lightgray',
		'lightgreen',
		'lightgrey',
		'lightpink',
		'lightsalmon',
		'lightseagreen',
		'lightskyblue',
		'lightslategray',
		'lightslategrey',
		'lightsteelblue',
		'lightyellow',
		'lime',
		'limegreen',
		'linen',
		'magenta',
		'maroon',
		'mediumaquamarine',
		'mediumblue',
		'mediumorchid',
		'mediumpurple',
		'mediumseagreen',
		'mediumslateblue',
		'mediumspringgreen',
		'mediumturquoise',
		'mediumvioletred',
		'midnightblue',
		'mintcream',
		'mistyrose',
		'moccasin',
		'navajowhite',
		'navy',
		'oldlace',
		'olive',
		'olivedrab',
		'orange',
		'orangered',
		'orchid',
		'palegoldenrod',
		'palegreen',
		'paleturquoise',
		'palevioletred',
		'papayawhip',
		'peachpuff',
		'peru',
		'pink',
		'plum',
		'powderblue',
		'purple',
		'rebeccapurple',
		'red',
		'rosybrown',
		'royalblue',
		'saddlebrown',
		'salmon',
		'sandybrown',
		'seagreen',
		'seashell',
		'sienna',
		'silver',
		'skyblue',
		'slateblue',
		'slategray',
		'slategrey',
		'snow',
		'springgreen',
		'steelblue',
		'tan',
		'teal',
		'thistle',
		'tomato',
		'transparent',
		'turquoise',
		'violet',
		'wheat',
		'white',
		'whitesmoke',
		'yellow',
		'yellowgreen',
		'currentcolor',
	);
}

/**
 * Whether a value is a plain CSS color that is safe to place inside a stylesheet.
 * Accepts hex (#rgb, #rgba, #rrggbb, #rrggbbaa), rgb()/rgba()/hsl()/hsla() with numeric
 * arguments, and named colors. Anything else (including var(), url() and extra declarations) is rejected.
 *
 * @param mixed $color Color value.
 * @return bool True when the value is a safe CSS color.
 */
function mwwl_is_css_color( $color ) {
	if ( ! is_string( $color ) ) {
		return false;
	}
	$color = trim( $color );
	if ( '' === $color || strlen( $color ) > 64 ) {
		return false;
	}
	if ( preg_match( '/^#([0-9a-f]{3}|[0-9a-f]{4}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $color ) ) {
		return true;
	}
	if ( preg_match( '/^(rgb|hsl)a?\(\s*[0-9.+-]+%?(deg|rad|grad|turn)?(\s*[,\/ ]\s*[0-9.+-]+%?(deg|rad|grad|turn)?){2,3}\s*\)$/i', $color ) ) {
		return true;
	}
	return in_array( strtolower( $color ), mwwl_css_named_colors(), true );
}

/**
 * Return the color when it is a safe CSS color, otherwise the fallback.
 *
 * @param mixed  $color    Color value.
 * @param string $fallback Fallback color (must itself be a safe CSS color).
 * @return string Safe CSS color.
 */
function mwwl_safe_css_color( $color, $fallback ) {
	if ( is_string( $color ) && mwwl_is_css_color( $color ) ) {
		return trim( $color );
	}
	return $fallback;
}

/**
 * Escape a color for output inside CSS, as late as possible.
 * The value is validated again here, so only a known-safe CSS color is ever printed.
 *
 * @param mixed  $color    Color value.
 * @param string $fallback Fallback color.
 * @return string Safe CSS color.
 */
function mwwl_esc_css_color( $color, $fallback ) {
	$safe = mwwl_safe_css_color( $color, $fallback );
	// Final allow-list pass on the exact string being printed.
	$safe = preg_replace( '/[^#a-zA-Z0-9(),.%+\-\/\s]/', '', $safe );
	return mwwl_is_css_color( $safe ) ? $safe : '#000000';
}

/**
 * Theme palette.
 */
function mwwl_theme_palette() {
	$fb      = mwwl_style_fallback();
	$picked  = array();
	$palette = array();
	if ( function_exists( 'wp_get_global_settings' ) ) {
		$settings = wp_get_global_settings();
		if ( isset( $settings['color']['palette'] ) && is_array( $settings['color']['palette'] ) ) {
			$p = $settings['color']['palette'];
			foreach ( array( 'theme', 'default', 'custom' ) as $src ) {
				if ( isset( $p[ $src ] ) && is_array( $p[ $src ] ) ) {
					$palette = array_merge( $palette, $p[ $src ] );
				}
			}
			// Some WP versions return a flat list.
			if ( ! $palette ) {
				foreach ( $p as $item ) {
					if ( is_array( $item ) && isset( $item['color'] ) ) {
						$palette[] = $item;
					}
				}
			}
		}
	}
	$by = array();
	foreach ( $palette as $item ) {
		if ( ! is_array( $item ) || empty( $item['slug'] ) || empty( $item['color'] ) ) {
			continue;
		}
		if ( ! is_string( $item['color'] ) || ! mwwl_is_css_color( $item['color'] ) ) {
			continue;
		}
		$by[ strtolower( (string) $item['slug'] ) ] = trim( $item['color'] );
	}
	$pick = function ( $slugs, $fallback ) use ( $by ) {
		foreach ( $slugs as $s ) {
			if ( ! empty( $by[ $s ] ) ) {
				return $by[ $s ];
			}
		}
		return $fallback;
	};
	return array(
		'accent'     => $pick( array( 'accent', 'primary', 'button', 'tertiary' ), $fb['accent'] ),
		'button'     => $pick( array( 'button', 'accent', 'primary' ), $fb['button'] ),
		'text'       => $pick( array( 'contrast', 'foreground', 'text' ), $fb['text'] ),
		'background' => $pick( array( 'base', 'background', 'canvas' ), $fb['background'] ),
	);
}

/**
 * Style resolved.
 */
function mwwl_style_resolved() {
	$o           = mwwl_style_options();
	$fb          = mwwl_style_fallback();
	$th          = mwwl_theme_palette();
	$out         = $fb;
	$out['mode'] = ( 'custom' === $o['mode'] ) ? 'custom' : 'theme';
	if ( 'custom' === $out['mode'] ) {
		$out['accent']     = mwwl_sanitize_hex( $o['accent'], $fb['accent'] );
		$out['button']     = mwwl_sanitize_hex( $o['button'], $out['accent'] );
		$out['text']       = mwwl_sanitize_hex( $o['text'], $fb['text'] );
		$out['background'] = mwwl_sanitize_hex( $o['background'], $fb['background'] );
		$out['radius']     = max( 0, min( 28, (int) $o['radius'] ) );
		$fonts             = mwwl_font_stacks();
		$font              = isset( $o['font'] ) ? sanitize_key( $o['font'] ) : 'theme';
		$out['font']       = isset( $fonts[ $font ] ) ? $font : 'theme';
	} else {
		$out['accent']     = mwwl_safe_css_color( $th['accent'], $fb['accent'] );
		$out['button']     = mwwl_safe_css_color( $th['button'], $fb['button'] );
		$out['text']       = mwwl_safe_css_color( $th['text'], $fb['text'] );
		$out['background'] = mwwl_safe_css_color( $th['background'], $fb['background'] );
	}
	return $out;
}

/**
 * CSS for the public waitlist page and desk. Uses variables, plus theme preset
 * fallbacks when inherit is on so the live theme can still win in the browser.
 */
function mwwl_style_css() {
	$r     = mwwl_style_resolved();
	$fb    = mwwl_style_fallback();
	$fonts = mwwl_font_stacks();
	$font  = isset( $fonts[ $r['font'] ] ) ? $fonts[ $r['font'] ] : $fonts['theme'];
	// Escape every value at the point it is placed in the CSS.
	$accent = mwwl_esc_css_color( $r['accent'], $fb['accent'] );
	$button = mwwl_esc_css_color( $r['button'], $fb['button'] );
	$text   = mwwl_esc_css_color( $r['text'], $fb['text'] );
	$bg     = mwwl_esc_css_color( $r['background'], $fb['background'] );
	$sel    = '.mwwl-wrap, .mwwl-desk, .mwwl-desk-gate';
	if ( 'theme' === $r['mode'] ) {
		return $sel . '{'
			. '--mwwl-accent:var(--wp--preset--color--accent,var(--wp--preset--color--primary,' . $accent . '));'
			. '--mwwl-button:var(--wp--preset--color--button,var(--wp--preset--color--accent,var(--wp--preset--color--primary,' . $button . ')));'
			. '--mwwl-text:var(--wp--preset--color--contrast,var(--wp--preset--color--foreground,' . $text . '));'
			. '--mwwl-bg:var(--wp--preset--color--base,var(--wp--preset--color--background,' . $bg . '));'
			. '--mwwl-radius:14px;'
			. '--mwwl-font:inherit;'
			. '}';
	}
	return $sel . '{'
		. '--mwwl-accent:' . $accent . ';'
		. '--mwwl-button:' . $button . ';'
		. '--mwwl-text:' . $text . ';'
		. '--mwwl-bg:' . $bg . ';'
		. '--mwwl-radius:' . max( 0, min( 28, (int) $r['radius'] ) ) . 'px;'
		. '--mwwl-font:' . $font . ';'
		. '}';
}

/**
 * Style enqueue.
 */
function mwwl_style_enqueue() {
	$css = mwwl_style_css();
	if ( wp_style_is( 'mwwl-front', 'enqueued' ) || wp_style_is( 'mwwl-front', 'registered' ) ) {
		wp_add_inline_style( 'mwwl-front', $css );
	}
	if ( wp_style_is( 'mwwl-desk', 'enqueued' ) || wp_style_is( 'mwwl-desk', 'registered' ) ) {
		wp_add_inline_style( 'mwwl-desk', $css );
	}
}
add_action( 'wp_enqueue_scripts', 'mwwl_style_enqueue', 30 );

add_filter(
	'body_class',
	function ( $classes ) {
		if ( function_exists( 'mwwl_is_plugin_page' ) && mwwl_is_plugin_page() ) {
			$classes[] = 'mwwl-has-widget';
		}
		return $classes;
	}
);

/**
 * Sanitize style.
 *
 * @param array $in In.
 */
function mwwl_sanitize_style( $in ) {
	$d                     = mwwl_style_default();
	$fb                    = mwwl_style_fallback();
	$in                    = is_array( $in ) ? $in : array();
	$out                   = $d;
	$out['mode']           = ( isset( $in['mode'] ) && 'custom' === $in['mode'] ) ? 'custom' : 'theme';
	$out['accent']         = mwwl_sanitize_hex( isset( $in['accent'] ) ? $in['accent'] : $fb['accent'], $fb['accent'] );
	$out['button']         = mwwl_sanitize_hex( isset( $in['button'] ) ? $in['button'] : $out['accent'], $out['accent'] );
		$out['text']       = mwwl_sanitize_hex( isset( $in['text'] ) ? $in['text'] : $fb['text'], $fb['text'] );
		$out['background'] = mwwl_sanitize_hex( isset( $in['background'] ) ? $in['background'] : $fb['background'], $fb['background'] );
		$out['radius']     = isset( $in['radius'] ) ? max( 0, min( 28, (int) $in['radius'] ) ) : 14;
		$fonts             = mwwl_font_stacks();
		$font              = isset( $in['font'] ) ? sanitize_key( $in['font'] ) : 'theme';
		$out['font']       = isset( $fonts[ $font ] ) ? $font : 'theme';
	return $out;
}

/**
 * Desk style url.
 */
function mwwl_desk_style_url() {
	$id   = (int) get_option( 'mwwl_desk_page_id', 0 );
	$link = $id ? get_permalink( $id ) : '';
	if ( ! $link ) {
		return '';
	}
	return add_query_arg( 'view', 'style', $link );
}

/**
 * Redirect manager style.
 */
function mwwl_redirect_manager_style() {
	if ( ! is_admin() || ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) ) {
		return;
	}
	if ( current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( ! mwwl_can_manage() ) {
		return;
	}
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( 'mwwl-style' !== $page ) {
		return;
	}
	$url = mwwl_desk_style_url();
	if ( $url ) {
		wp_safe_redirect( $url );
		exit;
	}
}
add_action( 'init', 'mwwl_redirect_manager_style', -100 );
add_action( 'admin_init', 'mwwl_redirect_manager_style', -100 );

/**
 * Enqueue desk style assets.
 */
function mwwl_enqueue_desk_style_assets() {
	if ( ! mwwl_can_manage() ) {
		return;
	}
	wp_enqueue_style( 'mwwl-front' );
	wp_add_inline_style( 'mwwl-front', mwwl_style_css() );
	wp_enqueue_style( 'mwwl-admin', MWWL_URL . 'assets/css/admin.css', array(), MWWL_VERSION );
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

/**
 * Desk style markup.
 */
function mwwl_desk_style_markup() {
	if ( ! mwwl_can_manage() ) {
		return '';
	}
	ob_start();
	echo '<div id="mwwl-desk-style" class="mwwl-desk-style" hidden>';
	echo '<div id="mwwl-admin" class="mwwl-admin mwwl-desk-style-inner">';
	echo '<p><button type="button" class="mwwl-d-style-back">Back to desk</button></p>';
	echo '<p class="mwwl-admin-kicker">Style</p>';
	echo '<h2>Style</h2>';
	echo '<p class="mwwl-admin-sub">The waitlist form follows your theme by default. Choose an accent color, or use custom colors, corner roundness and font.</p>';
	mwwl_render_style_panel( 'desk' );
	echo '</div></div>';
	return ob_get_clean();
}

/**
 * Rest style get.
 */
function mwwl_rest_style_get() {
	return array(
		'ok'    => true,
		'style' => mwwl_style_options(),
	);
}

/**
 * Rest style save.
 *
 * @param WP_REST_Request $req REST request.
 */
function mwwl_rest_style_save( WP_REST_Request $req ) {
	$in = $req->get_json_params();
	if ( ! is_array( $in ) || ! $in ) {
		$in = $req->get_params();
	}
	$saved = mwwl_sanitize_style( is_array( $in ) ? $in : array() );
	update_option( 'mwwl_style', $saved, false );
	return array(
		'ok'      => true,
		'style'   => $saved,
		'message' => 'Style saved.',
	);
}

/**
 * Theme palette with every color checked, for the style preview script.
 *
 * @return array Safe colors.
 */
function mwwl_theme_palette_safe() {
	$fb  = mwwl_style_fallback();
	$th  = mwwl_theme_palette();
	$out = array();
	foreach ( array( 'accent', 'button', 'text', 'background' ) as $key ) {
		$out[ $key ] = mwwl_safe_css_color( isset( $th[ $key ] ) ? $th[ $key ] : '', $fb[ $key ] );
	}
	return $out;
}
