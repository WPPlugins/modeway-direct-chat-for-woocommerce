<?php
/**
 * Plugin Name:       Modeway Direct Chat for WooCommerce
 * Plugin URI:        https://shipping.modeway.co/
 * Description:       Adds a lightweight, configurable WhatsApp contact button with optional WooCommerce product context.
 * Version:           1.2.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  woocommerce
 * Author:            Modeway
 * Author URI:        https://modeway.co/
 * Text Domain:       modeway-direct-chat-for-woocommerce
 * Domain Path:       /languages
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package Modeway_Direct_Chat_For_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

define( 'SOWC_PLUGIN_FILE', __FILE__ );
define( 'SOWC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SOWC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'SOWC_SETTINGS_OPTION', 'sowc_settings' );

$sowc_plugin_headers = get_file_data( __FILE__, array( 'version' => 'Version' ), 'plugin' );
define( 'SOWC_VERSION', $sowc_plugin_headers['version'] );
unset( $sowc_plugin_headers );

require_once SOWC_PLUGIN_DIR . 'includes/class-admin.php';
require_once SOWC_PLUGIN_DIR . 'includes/class-frontend.php';

/**
 * Register runtime hooks once WordPress translations are available.
 *
 * @return void
 */
function sowc_init() {
	if ( is_admin() ) {
		SOWC_Admin::init();
	}

	SOWC_Frontend::init();
}
add_action( 'init', 'sowc_init' );

/**
 * Adds default settings without overwriting an existing configuration.
 *
 * @return void
 */
function sowc_activate() {
	if ( false === get_option( SOWC_SETTINGS_OPTION, false ) ) {
		add_option( SOWC_SETTINGS_OPTION, SOWC_Admin::get_defaults(), '', false );
	}
}
register_activation_hook( __FILE__, 'sowc_activate' );
