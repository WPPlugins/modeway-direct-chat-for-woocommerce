<?php
/**
 * Shared admin navigation for independently installed Modeway plugins.
 *
 * @package Modeway
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'modeway_store_add_admin_page' ) ) {
	/**
	 * Register one product under Modeway Store with its own access capability.
	 *
	 * @param string   $title      Product title for the menu and page.
	 * @param string   $capability Capability required to manage this product.
	 * @param string   $slug       Existing settings page slug.
	 * @param callable $render     Product settings callback.
	 */
	function modeway_store_add_admin_page( $title, $capability, $slug, $render ) {
		static $parent_hook = '';

		if ( ! current_user_can( $capability ) ) {
			return;
		}

		if ( '' === $parent_hook ) {
			// WordPress recolors a base64 SVG to match the user's admin color scheme.
			$icon = '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20"><g transform="matrix(0.020556 0 0 0.024484 -2.744444 -5.669617)"><path fill="#FFFFFF" d="M409 302H546Q561 302 570 316L674 499 829 315Q840 302 858 302H1017Q1030 302 1038 312L1049 326Q1056 335 1051 347L994 502Q989 515 976 520L832 567Q823 570 826 561L857 457 735 582Q726 592 712 597L605 631Q585 637 574 621L470 455 380 674Q374 691 359 696L193 745Q164 754 173 731L350 347Q355 334 365 325L386 308Q394 302 409 302Z"/><path fill="#FFFFFF" d="M1048 568Q1076 560 1067 582L916 931Q911 946 896 958L878 972Q870 978 857 978H700Q683 978 674 962L607 870Q593 847 580 864L486 965Q475 978 460 978H323Q298 978 285 955L238 833Q229 810 249 801L412 750Q421 747 420 755L412 840Q411 856 414 868L534 725Q543 715 557 711L631 688Q652 682 665 703L766 844 854 650Q862 627 880 621Z"/></g></svg>';
			$parent_hook = add_menu_page(
				'Modeway Store',
				'Modeway Store',
				$capability,
				'modeway-store',
				'__return_null',
				'data:image/svg+xml;base64,' . base64_encode( $icon ),
				65
			);
			// The parent URL also opens the first product this user can manage.
			add_action(
				'load-' . $parent_hook,
				static function () use ( $slug ) {
					wp_safe_redirect( add_query_arg( 'page', $slug, admin_url( 'admin.php' ) ) );
					exit;
				}
			);
		}

		add_submenu_page( 'modeway-store', $title, $title, $capability, $slug, $render );
		remove_submenu_page( 'modeway-store', 'modeway-store' );
	}
}
