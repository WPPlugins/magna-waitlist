<?php
/**
 * Plugin Name:       Magna Waitlist
 * Plugin URI:        https://magnawebworks.com/plugins/waitlist/
 * Description:       A walk-in waitlist for restaurants and service shops. This plugin never sends SMS or email.
 * Version:           1.0.2
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Magna WebWorks
 * Author URI:        https://magnawebworks.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       magna-waitlist
 *
 * @package magna-waitlist
 */

defined( 'ABSPATH' ) || exit;

define( 'MWWL_VERSION', '1.0.2' );
define( 'MWWL_FILE', __FILE__ );
define( 'MWWL_DIR', plugin_dir_path( __FILE__ ) );
define( 'MWWL_URL', plugin_dir_url( __FILE__ ) );
define( 'MWWL_DB_VERSION', '2' );

require_once MWWL_DIR . 'includes/lib-request.php';
require_once MWWL_DIR . 'includes/util.php';
require_once MWWL_DIR . 'includes/cache.php';
require_once MWWL_DIR . 'includes/install.php';
require_once MWWL_DIR . 'includes/style.php';
require_once MWWL_DIR . 'includes/parties.php';
require_once MWWL_DIR . 'includes/rest.php';
require_once MWWL_DIR . 'includes/shortcode.php';
require_once MWWL_DIR . 'includes/desk.php';
require_once MWWL_DIR . 'includes/admin.php';
require_once MWWL_DIR . 'includes/seed.php';
require_once MWWL_DIR . 'includes/lists.php';
require_once MWWL_DIR . 'includes/privacy.php';

register_activation_hook( __FILE__, 'mwwl_activate' );
register_deactivation_hook( __FILE__, 'mwwl_deactivate' );

add_action( 'init', 'mwwl_register_caps', 5 );

/**
 * Desk admin redirect.
 */
function mwwl_desk_admin_redirect() {
	if ( ! is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
		return;
	}
	if ( current_user_can( 'manage_options' ) || mwwl_can_manage() ) {
		return;
	}
	if ( ! mwwl_can_desk() ) {
		return;
	}
	wp_safe_redirect( home_url( '/waitlist-desk/' ) );
	exit;
}
add_action( 'admin_init', 'mwwl_desk_admin_redirect' );

/**
 * Adds Settings and Upgrade to Pro links on the Plugins screen.
 *
 * @param array $links Existing action links.
 * @return array
 */
function mwwl_plugin_action_links( $links ) {
	if ( mwwl_can_manage() ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=mwwl-settings' ) ) . '">' . esc_html__( 'Settings', 'magna-waitlist' ) . '</a>' );
	}
	$links[] = '<a href="https://magnawebworks.com/plugins/waitlist/" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Upgrade to Pro', 'magna-waitlist' ) . '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'magna-waitlist' ) . '</span></a>';
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'mwwl_plugin_action_links' );
