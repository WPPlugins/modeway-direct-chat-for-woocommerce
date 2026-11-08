<?php
/**
 * Uninstall handler for Modeway Direct Chat for WooCommerce.
 *
 * @package Modeway_Direct_Chat_For_WooCommerce
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$sowc_settings = get_option( 'sowc_settings', array() );

if ( is_array( $sowc_settings ) && ! empty( $sowc_settings['delete_data_on_uninstall'] ) ) {
	delete_option( 'sowc_settings' );
}
