<?php
/**
 * Admin settings for Modeway Direct Chat for WooCommerce.
 *
 * @package Modeway_Direct_Chat_For_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/modeway-store-menu.php';

/**
 * Settings page and option validation.
 */
final class SOWC_Admin {
	/**
	 * Settings page slug.
	 *
	 * @var string
	 */
	const PAGE_SLUG = 'shoplyonline-whatsapp';

	/**
	 * Registers admin hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_settings_page' ), 30 );
		// Resolve old bookmarks before WordPress checks the requested admin page.
		add_action( 'admin_menu', array( __CLASS__, 'redirect_old_settings_page' ), 31 );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_notices', array( __CLASS__, 'phone_notice' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( SOWC_PLUGIN_FILE ), array( __CLASS__, 'add_action_links' ) );
	}

	/** Redirect saved links from the former WordPress Settings submenu. */
	public static function redirect_old_settings_page() {
		global $pagenow, $plugin_page;
		if ( 'options-general.php' !== $pagenow || self::PAGE_SLUG !== $plugin_page || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$args = array( 'page' => self::PAGE_SLUG );
		// These flags only select the view and its saved-settings notice.
		if ( isset( $_GET['tab'] ) && 'inquiry' === $_GET['tab'] ) {
			$args['tab'] = 'inquiry';
		}
		if ( isset( $_GET['settings-updated'] ) && 'true' === $_GET['settings-updated'] ) {
			$args['settings-updated'] = 'true';
		}
		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Adds a direct settings link to the Installed Plugins screen.
	 *
	 * @param array<int, string> $links Existing plugin action links.
	 * @return array<int, string>
	 */
	public static function add_action_links( $links ) {
		$settings_link = sprintf(
			'<a href="%1$s">%2$s</a>',
			esc_url( admin_url( 'admin.php?page=' . self::PAGE_SLUG ) ),
			esc_html__( 'Settings', 'modeway-direct-chat-for-woocommerce' )
		);

		$demo_link = '<a href="https://demo-plugins.modeway.co/" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Live Demo', 'modeway-direct-chat-for-woocommerce' ) . '</a>';
		array_unshift( $links, $settings_link, $demo_link );

		return $links;
	}

	/**
	 * Loads the local admin stylesheet only on this plugin's settings page.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 * @return void
	 */
	public static function enqueue_assets( $hook_suffix ) {
		if ( get_plugin_page_hookname( self::PAGE_SLUG, 'modeway-store' ) !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style( 'mwc-admin', SOWC_PLUGIN_URL . 'assets/css/admin.css', array(), SOWC_VERSION . '-console.1' );
		wp_enqueue_script( 'mwc-admin', SOWC_PLUGIN_URL . 'assets/js/admin.js', array(), SOWC_VERSION . '-console.1', true );
	}

	/**
	 * Returns plugin defaults.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_defaults() {
		return array(
			'phone_number'            => '',
			'default_message'         => __( 'Hi Shoplyonline! I have a question.', 'modeway-direct-chat-for-woocommerce' ),
			'enabled'                 => 1,
			'enable_popup'            => 1,
			'popup_heading'           => __( 'Need help?', 'modeway-direct-chat-for-woocommerce' ),
			'popup_description'       => __( 'Chat with us on WhatsApp', 'modeway-direct-chat-for-woocommerce' ),
			'button_text'             => __( 'Start WhatsApp Chat', 'modeway-direct-chat-for-woocommerce' ),
			'show_desktop'            => 1,
			'show_mobile'             => 1,
			'bottom_offset'           => 24,
			'bottom_offset_tablet'    => '',
			'bottom_offset_mobile'    => '',
			'right_offset'            => 24,
			'right_offset_tablet'     => '',
			'right_offset_mobile'     => '',
			'button_size'             => 60,
			'button_size_tablet'      => '',
			'button_size_mobile'      => '',
			'button_background'       => '#25D366',
			'icon_color'              => '#FFFFFF',
			'popup_accent'            => '#5F56C6',
			'display_scope'           => 'all',
			'show_home'               => 1,
			'show_shop'               => 1,
			'show_product'            => 1,
			'show_cart'               => 1,
			'show_checkout'           => 0,
			'show_account'            => 1,
			'show_other'              => 1,
			'show_admin'              => 0,
			'include_product_info'    => 1,
			'show_product_button'     => 0,
			'enable_inquiry_assistant' => 0,
			'inquiry_panel_heading'    => __( 'What would you like to ask?', 'modeway-direct-chat-for-woocommerce' ),
			'inquiry_cta_text'         => __( 'Start WhatsApp Chat', 'modeway-direct-chat-for-woocommerce' ),
			'inquiry_note_enabled'     => 1,
			'inquiry_note_label'       => __( 'Your question (optional)', 'modeway-direct-chat-for-woocommerce' ),
			'inquiry_note_placeholder' => __( 'Add a short question…', 'modeway-direct-chat-for-woocommerce' ),
			'inquiry_include_product_name' => 1,
			'inquiry_include_product_url' => 1,
			'inquiry_include_price'    => 1,
			'inquiry_include_sku'      => 0,
			'inquiry_include_quantity' => 1,
			'inquiry_include_variation' => 1,
			'inquiry_include_stock_status' => 0,
			'enable_smart_inquiry_labels' => 0,
			'smart_label_in_stock'     => __( 'Ask About This Item', 'modeway-direct-chat-for-woocommerce' ),
			'smart_label_out_of_stock' => __( 'Ask When Available', 'modeway-direct-chat-for-woocommerce' ),
			'smart_label_backorder'    => __( 'Ask About Delivery Time', 'modeway-direct-chat-for-woocommerce' ),
			'inquiry_button_background' => '#FFFFFF',
			'inquiry_button_text_color' => '#5F56C6',
			'inquiry_button_hover_background' => '#5F56C6',
			'inquiry_button_hover_text_color' => '#FFFFFF',
			'inquiry_button_border_color' => '#5F56C6',
			'inquiry_button_border_radius' => 8,
			'inquiry_button_padding_horizontal' => 17,
			'inquiry_button_padding_vertical' => 10,
			'inquiry_button_icon_enabled' => 1,
			'inquiry_button_full_width' => 0,
			'inquiry_button_font_weight' => 700,
			'inquiry_intents'          => self::get_default_inquiry_intents(),
			'inquiry_category_rules'   => array(),
			'delete_data_on_uninstall' => 0,
		);
	}

	/**
	 * Returns the stable intent definitions used for new and upgraded installs.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_default_inquiry_intents() {
		return array(
			'compatibility' => array( 'enabled' => 1, 'label' => __( 'Compatibility', 'modeway-direct-chat-for-woocommerce' ), 'template' => __( 'I would like to check the compatibility of {product_name}.', 'modeway-direct-chat-for-woocommerce' ), 'order' => 10 ),
			'delivery' => array( 'enabled' => 1, 'label' => __( 'Delivery', 'modeway-direct-chat-for-woocommerce' ), 'template' => __( 'I have a delivery question about {product_name}.', 'modeway-direct-chat-for-woocommerce' ), 'order' => 20 ),
			'availability' => array( 'enabled' => 1, 'label' => __( 'Availability', 'modeway-direct-chat-for-woocommerce' ), 'template' => __( 'Is {product_name} currently available?', 'modeway-direct-chat-for-woocommerce' ), 'order' => 30 ),
			'variation' => array( 'enabled' => 1, 'label' => __( 'Color / Size / Variation', 'modeway-direct-chat-for-woocommerce' ), 'template' => __( 'I have a question about the color, size, or variation of {product_name}.', 'modeway-direct-chat-for-woocommerce' ), 'order' => 40 ),
			'product_details' => array( 'enabled' => 1, 'label' => __( 'Product Details', 'modeway-direct-chat-for-woocommerce' ), 'template' => __( 'I would like more details about {product_name}.', 'modeway-direct-chat-for-woocommerce' ), 'order' => 50 ),
			'alternative' => array( 'enabled' => 1, 'label' => __( 'Alternative Recommendation', 'modeway-direct-chat-for-woocommerce' ), 'template' => __( 'Can you recommend an alternative to {product_name}?', 'modeway-direct-chat-for-woocommerce' ), 'order' => 60 ),
			'other' => array( 'enabled' => 1, 'label' => __( 'Other Question', 'modeway-direct-chat-for-woocommerce' ), 'template' => __( 'I have a question about {product_name}.', 'modeway-direct-chat-for-woocommerce' ), 'order' => 70 ),
		);
	}

	/**
	 * Returns normalized settings with defaults applied.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_settings() {
		$value    = get_option( SOWC_SETTINGS_OPTION, array() );
		$settings = wp_parse_args( is_array( $value ) ? $value : array(), self::get_defaults() );
		$stored_intents = isset( $settings['inquiry_intents'] ) && is_array( $settings['inquiry_intents'] ) ? $settings['inquiry_intents'] : array();
		foreach ( self::get_default_inquiry_intents() as $slug => $default ) {
			$settings['inquiry_intents'][ $slug ] = isset( $stored_intents[ $slug ] ) && is_array( $stored_intents[ $slug ] ) ? wp_parse_args( $stored_intents[ $slug ], $default ) : $default;
		}
		if ( ! is_array( $settings['inquiry_category_rules'] ) ) {
			$settings['inquiry_category_rules'] = array();
		}

		return $settings;
	}

	/**
	 * Adds the page beneath Settings.
	 *
	 * @return void
	 */
	public static function add_settings_page() {
		modeway_store_add_admin_page(
			esc_html__( 'Direct Chat for WooCommerce', 'modeway-direct-chat-for-woocommerce' ),
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Registers the single plugin option.
	 *
	 * @return void
	 */
	public static function register_settings() {
		register_setting(
			'sowc_settings_group',
			SOWC_SETTINGS_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
				'default'           => self::get_defaults(),
			)
		);
	}

	/**
	 * Sanitizes every submitted setting and rejects unknown values.
	 *
	 * @param mixed $input Submitted option value.
	 * @return array<string, mixed>
	 */
	public static function sanitize_settings( $input ) {
		$input    = is_array( $input ) ? $input : array();
		$defaults = self::get_defaults();
		$output   = $defaults;

		$phone = isset( $input['phone_number'] ) ? sanitize_text_field( wp_unslash( $input['phone_number'] ) ) : '';
		$normalized_phone = preg_replace( '/\D+/', '', $phone );
		if ( '' !== $normalized_phone && ! preg_match( '/^\d{7,15}$/', $normalized_phone ) ) {
			add_settings_error(
				SOWC_SETTINGS_OPTION,
				'sowc_invalid_phone',
				__( 'The WhatsApp phone number must contain between 7 and 15 digits, including the country code.', 'modeway-direct-chat-for-woocommerce' )
			);
			$normalized_phone = '';
		}
		$output['phone_number'] = $normalized_phone;

		$text_fields = array(
			'default_message', 'popup_heading', 'popup_description', 'button_text', 'inquiry_panel_heading',
			'inquiry_cta_text', 'inquiry_note_label', 'inquiry_note_placeholder', 'smart_label_in_stock',
			'smart_label_out_of_stock', 'smart_label_backorder',
		);
		foreach ( $text_fields as $field ) {
			if ( isset( $input[ $field ] ) ) {
				$output[ $field ] = sanitize_text_field( wp_unslash( $input[ $field ] ) );
			}
		}

		$checkboxes = array(
			'enabled', 'enable_popup', 'show_desktop', 'show_mobile', 'show_home', 'show_shop',
			'show_product', 'show_cart', 'show_checkout', 'show_account', 'show_other', 'show_admin',
			'include_product_info', 'show_product_button', 'delete_data_on_uninstall',
			'enable_inquiry_assistant', 'inquiry_note_enabled', 'inquiry_include_product_name',
			'inquiry_include_product_url', 'inquiry_include_price', 'inquiry_include_sku',
			'inquiry_include_quantity', 'inquiry_include_variation', 'inquiry_include_stock_status',
			'enable_smart_inquiry_labels', 'inquiry_button_icon_enabled', 'inquiry_button_full_width',
		);
		foreach ( $checkboxes as $field ) {
			$output[ $field ] = empty( $input[ $field ] ) ? 0 : 1;
		}

		$output['display_scope'] = isset( $input['display_scope'] ) && 'selected' === $input['display_scope'] ? 'selected' : 'all';

		$existing_value = get_option( SOWC_SETTINGS_OPTION, array() );
		$existing       = wp_parse_args( is_array( $existing_value ) ? $existing_value : array(), $defaults );
		$numbers        = array(
			'bottom_offset'        => array( 0, 300, false ),
			'bottom_offset_tablet' => array( 0, 300, true ),
			'bottom_offset_mobile' => array( 0, 300, true ),
			'right_offset'         => array( 0, 300, false ),
			'right_offset_tablet'  => array( 0, 300, true ),
			'right_offset_mobile'  => array( 0, 300, true ),
			'button_size'          => array( 44, 100, false ),
			'button_size_tablet'   => array( 44, 100, true ),
			'button_size_mobile'   => array( 44, 100, true ),
			'inquiry_button_border_radius'      => array( 0, 40, false ),
			'inquiry_button_padding_horizontal' => array( 8, 60, false ),
			'inquiry_button_padding_vertical'   => array( 6, 30, false ),
			'inquiry_button_font_weight'        => array( 400, 900, false ),
		);
		foreach ( $numbers as $field => $rules ) {
			if ( ! array_key_exists( $field, $input ) ) {
				$output[ $field ] = $existing[ $field ];
				continue;
			}

			$output[ $field ] = self::sanitize_bounded_number(
				$input[ $field ],
				$existing[ $field ],
				$defaults[ $field ],
				$rules[0],
				$rules[1],
				$rules[2]
			);
		}

		$colors = array(
			'button_background', 'icon_color', 'popup_accent', 'inquiry_button_background',
			'inquiry_button_text_color', 'inquiry_button_hover_background',
			'inquiry_button_hover_text_color', 'inquiry_button_border_color',
		);
		foreach ( $colors as $field ) {
			$color            = isset( $input[ $field ] ) ? sanitize_hex_color( wp_unslash( $input[ $field ] ) ) : '';
			$output[ $field ] = $color ? $color : $defaults[ $field ];
		}

		$output['inquiry_intents']        = self::sanitize_inquiry_intents( isset( $input['inquiry_intents'] ) ? $input['inquiry_intents'] : array() );
		$output['inquiry_category_rules'] = self::sanitize_category_rules( isset( $input['inquiry_category_rules'] ) ? $input['inquiry_category_rules'] : array() );

		return $output;
	}

	/** Sanitizes the fixed set of inquiry intents without accepting arbitrary keys. */
	private static function sanitize_inquiry_intents( $submitted ) {
		$submitted = is_array( $submitted ) ? $submitted : array();
		$defaults  = self::get_default_inquiry_intents();
		$output    = array();

		foreach ( $defaults as $slug => $default ) {
			$value = isset( $submitted[ $slug ] ) && is_array( $submitted[ $slug ] ) ? $submitted[ $slug ] : array();
			$output[ $slug ] = array(
				'enabled'  => empty( $value['enabled'] ) ? 0 : 1,
				'label'    => isset( $value['label'] ) ? sanitize_text_field( wp_unslash( $value['label'] ) ) : $default['label'],
				'template' => isset( $value['template'] ) ? sanitize_textarea_field( wp_unslash( $value['template'] ) ) : $default['template'],
				'order'    => isset( $value['order'] ) ? max( 0, min( 999, absint( $value['order'] ) ) ) : $default['order'],
			);
			if ( '' === $output[ $slug ]['label'] ) {
				$output[ $slug ]['label'] = $default['label'];
			}
		}

		return $output;
	}

	/** Sanitizes deterministic product-category intent overrides. */
	private static function sanitize_category_rules( $submitted ) {
		if ( ! is_array( $submitted ) ) {
			return array();
		}

		$valid_intents = array_keys( self::get_default_inquiry_intents() );
		$output        = array();
		foreach ( array_slice( $submitted, 0, 100 ) as $rule ) {
			if ( ! is_array( $rule ) ) {
				continue;
			}
			$category_id = isset( $rule['category_id'] ) ? absint( $rule['category_id'] ) : 0;
			if ( ! $category_id || ! term_exists( $category_id, 'product_cat' ) ) {
				continue;
			}
			$intents = array();
			$labels    = array();
			$templates = array();
			foreach ( $valid_intents as $slug ) {
				if ( ! empty( $rule['intents'][ $slug ] ) ) {
					$intents[] = $slug;
				}
				if ( isset( $rule['labels'][ $slug ] ) ) {
					$label = sanitize_text_field( wp_unslash( $rule['labels'][ $slug ] ) );
					if ( '' !== $label ) {
						$labels[ $slug ] = $label;
					}
				}
				if ( isset( $rule['templates'][ $slug ] ) ) {
					$template = sanitize_textarea_field( wp_unslash( $rule['templates'][ $slug ] ) );
					if ( '' !== $template ) {
						$templates[ $slug ] = $template;
					}
				}
			}
			$output[] = array(
				'category_id' => $category_id,
				'priority'    => isset( $rule['priority'] ) ? max( -999, min( 999, (int) $rule['priority'] ) ) : 0,
				'intents'     => $intents,
				'labels'      => $labels,
				'templates'   => $templates,
			);
		}

		return $output;
	}

	/**
	 * Validates a responsive number while preserving the last valid value.
	 *
	 * @param mixed $submitted   Submitted value.
	 * @param mixed $existing    Previously stored value.
	 * @param mixed $default     Default value.
	 * @param int   $minimum     Minimum allowed value.
	 * @param int   $maximum     Maximum allowed value.
	 * @param bool  $allow_empty Whether an empty inherited value is allowed.
	 * @return int|string
	 */
	private static function sanitize_bounded_number( $submitted, $existing, $default, $minimum, $maximum, $allow_empty ) {
		$fallback = $default;

		if ( $allow_empty && '' === $existing ) {
			$fallback = '';
		} elseif ( is_scalar( $existing ) && preg_match( '/^\d+$/D', (string) $existing ) ) {
			$existing_number = (int) $existing;
			if ( $existing_number >= $minimum && $existing_number <= $maximum ) {
				$fallback = $existing_number;
			}
		}

		if ( ! is_scalar( $submitted ) ) {
			return $fallback;
		}

		$value = trim( (string) wp_unslash( $submitted ) );
		if ( $allow_empty && '' === $value ) {
			return '';
		}
		if ( ! preg_match( '/^\d+$/D', $value ) ) {
			return $fallback;
		}

		$number = (int) $value;

		return $number >= $minimum && $number <= $maximum ? $number : $fallback;
	}

	/**
	 * Shows a configuration reminder only on this plugin's settings page.
	 *
	 * @return void
	 */
	public static function phone_notice() {
		if ( ! current_user_can( 'manage_options' ) || self::PAGE_SLUG !== filter_input( INPUT_GET, 'page', FILTER_SANITIZE_FULL_SPECIAL_CHARS ) ) {
			return;
		}

		$settings = self::get_settings();
		if ( empty( $settings['phone_number'] ) ) {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'Enter a WhatsApp phone number before the chat button can be displayed.', 'modeway-direct-chat-for-woocommerce' ) . '</p></div>';
		}
	}

	/**
	 * Renders the settings screen.
	 *
	 * @return void
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings   = self::get_settings();
		$active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'chat'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only navigation state.
		$active_tab = 'inquiry' === $active_tab ? 'inquiry' : 'chat';
		$tab_url    = admin_url( 'admin.php?page=' . self::PAGE_SLUG );
		$tabs = array(
			'chat'    => array( __( 'Chat Settings', 'modeway-direct-chat-for-woocommerce' ), 'format-chat' ),
			'inquiry' => array( __( 'Product Inquiry Assistant', 'modeway-direct-chat-for-woocommerce' ), 'products' ),
		);
		$sections = 'chat' === $active_tab ? array(
			'popup'      => __( 'Mini popup', 'modeway-direct-chat-for-woocommerce' ),
			'appearance' => __( 'Appearance', 'modeway-direct-chat-for-woocommerce' ),
			'visibility' => __( 'Visibility', 'modeway-direct-chat-for-woocommerce' ),
			'commerce'   => __( 'WooCommerce', 'modeway-direct-chat-for-woocommerce' ),
			'data'       => __( 'Data', 'modeway-direct-chat-for-woocommerce' ),
		) : array(
			'button'   => __( 'Appearance', 'modeway-direct-chat-for-woocommerce' ),
			'context'  => __( 'Inquiry Context', 'modeway-direct-chat-for-woocommerce' ),
			'intents'  => __( 'Inquiry Intents', 'modeway-direct-chat-for-woocommerce' ),
			'rules'    => __( 'Category Rules', 'modeway-direct-chat-for-woocommerce' ),
		);
		?>
		<div class="wrap mwc-admin-wrap">
		<div class="mwc-console">
			<aside class="mwc-rail">
				<div class="mwc-rail-inner">
					<div class="mwc-mast">
						<div class="mwc-brand"><img src="<?php echo esc_url( SOWC_PLUGIN_URL . 'assets/brand/modeway-mark.svg' ); ?>" width="32" height="32" alt="" />Modeway</div>
						<h1 class="mwc-admin-title"><span class="screen-reader-text">Modeway </span><?php esc_html_e( 'Direct Chat for WooCommerce', 'modeway-direct-chat-for-woocommerce' ); ?></h1>
						<div class="mwc-release"><b>LITE</b><span>v<?php echo esc_html( SOWC_VERSION ); ?></span></div>
					</div>
					<nav class="mwc-nav" aria-label="<?php esc_attr_e( 'Plugin settings sections', 'modeway-direct-chat-for-woocommerce' ); ?>">
						<?php foreach ( array( 'desktop', 'mobile' ) as $size ) : ?>
							<?php if ( 'mobile' === $size ) : ?>
								<details class="mwc-mobile-menu">
									<summary><span class="dashicons dashicons-menu" aria-hidden="true"></span><?php echo esc_html( $tabs[ $active_tab ][0] ); ?><span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span></summary>
							<?php endif; ?>
							<div class="mwc-nav-<?php echo esc_attr( $size ); ?>">
								<ul class="mwc-pages">
									<?php foreach ( $tabs as $key => $tab ) : ?>
										<li><a href="<?php echo esc_url( add_query_arg( 'tab', $key, $tab_url ) ); ?>"<?php echo $active_tab === $key ? ' aria-current="page"' : ''; ?>>
											<span class="dashicons dashicons-<?php echo esc_attr( $tab[1] ); ?>" aria-hidden="true"></span><span><?php echo esc_html( $tab[0] ); ?></span>
										</a></li>
									<?php endforeach; ?>
								</ul>
								<ul class="mwc-sections">
									<?php foreach ( $sections as $id => $label ) : ?>
										<li><a href="#mwc-<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></a></li>
									<?php endforeach; ?>
								</ul>
							</div>
							<?php if ( 'mobile' === $size ) : ?></details><?php endif; ?>
						<?php endforeach; ?>
					</nav>
				</div>
			</aside>
			<div class="mwc-console-main">
				<h2 class="mwc-page-title"><?php echo esc_html( $tabs[ $active_tab ][0] ); ?></h2>
				<hr class="wp-header-end">
				<p class="mwc-admin-intro"><?php echo 'chat' === $active_tab ? esc_html__( 'Configure a fast, privacy-friendly WhatsApp contact experience for your storefront.', 'modeway-direct-chat-for-woocommerce' ) : esc_html__( 'Optionally replace the product-page direct link with a local, single-panel inquiry selector. The floating chat is not affected.', 'modeway-direct-chat-for-woocommerce' ); ?></p>
			<div class="mwc-admin-layout<?php echo 'inquiry' === $active_tab ? ' mwc-admin-layout--wide' : ''; ?>">
				<div class="mwc-admin-main">
				<form id="mwc-settings-form" action="options.php" method="post">
				<?php settings_fields( 'sowc_settings_group' ); ?>
				<div class="mwc-admin-tab-panel"<?php echo 'chat' !== $active_tab ? ' hidden' : ''; ?>>
					<section class="mwc-panel mwc-panel--contact" id="mwc-contact" tabindex="-1">
						<h3 class="mwc-section-title"><span class="dashicons dashicons-format-chat" aria-hidden="true"></span><?php echo esc_html__( 'WhatsApp contact', 'modeway-direct-chat-for-woocommerce' ); ?></h3>
						<table class="form-table" role="presentation">
							<?php self::text_row( 'phone_number', __( 'WhatsApp phone number', 'modeway-direct-chat-for-woocommerce' ), $settings, 'tel', __( 'Include the country code. Formatting characters are removed when saved.', 'modeway-direct-chat-for-woocommerce' ) ); ?>
							<?php self::text_row( 'default_message', __( 'Default WhatsApp message', 'modeway-direct-chat-for-woocommerce' ), $settings ); ?>
							<?php self::checkbox_row( 'enabled', __( 'Enable floating button', 'modeway-direct-chat-for-woocommerce' ), $settings ); ?>
						</table>
					</section>

					<section class="mwc-panel mwc-panel--popup" id="mwc-popup" tabindex="-1">
						<h3 class="mwc-section-title"><span class="dashicons dashicons-admin-comments" aria-hidden="true"></span><?php echo esc_html__( 'Mini popup', 'modeway-direct-chat-for-woocommerce' ); ?></h3>
						<table class="form-table" role="presentation">
							<?php self::checkbox_row( 'enable_popup', __( 'Enable mini popup', 'modeway-direct-chat-for-woocommerce' ), $settings, __( 'When disabled, the floating button opens WhatsApp immediately.', 'modeway-direct-chat-for-woocommerce' ) ); ?>
							<?php self::text_row( 'popup_heading', __( 'Popup heading', 'modeway-direct-chat-for-woocommerce' ), $settings ); ?>
							<?php self::text_row( 'popup_description', __( 'Popup description', 'modeway-direct-chat-for-woocommerce' ), $settings ); ?>
							<?php self::text_row( 'button_text', __( 'Popup button text', 'modeway-direct-chat-for-woocommerce' ), $settings ); ?>
						</table>
					</section>

					<section class="mwc-panel mwc-panel--appearance" id="mwc-appearance" tabindex="-1" data-mwc-responsive-section>
						<div class="mwc-appearance-heading">
							<h3 class="mwc-section-title"><span class="dashicons dashicons-art" aria-hidden="true"></span><?php echo esc_html__( 'Appearance', 'modeway-direct-chat-for-woocommerce' ); ?></h3>
							<?php self::responsive_device_switcher(); ?>
						</div>
						<p class="description"><?php echo esc_html__( 'Responsive appearance breakpoints: Desktop above 1024px, Tablet from 768px through 1024px, and Mobile below 768px.', 'modeway-direct-chat-for-woocommerce' ); ?></p>
						<p class="description mwc-responsive-note"><?php echo esc_html__( 'Tablet and Mobile values can inherit from the next larger device when left empty.', 'modeway-direct-chat-for-woocommerce' ); ?></p>
						<table class="form-table" role="presentation">
							<?php self::responsive_number_row( 'bottom_offset', __( 'Bottom offset', 'modeway-direct-chat-for-woocommerce' ), $settings, 0, 300, 'px' ); ?>
							<?php self::responsive_number_row( 'right_offset', __( 'Right offset', 'modeway-direct-chat-for-woocommerce' ), $settings, 0, 300, 'px' ); ?>
							<?php self::responsive_number_row( 'button_size', __( 'Button size', 'modeway-direct-chat-for-woocommerce' ), $settings, 44, 100, 'px' ); ?>
							<?php self::color_row( 'button_background', __( 'Button background color', 'modeway-direct-chat-for-woocommerce' ), $settings ); ?>
							<?php self::color_row( 'icon_color', __( 'Icon color', 'modeway-direct-chat-for-woocommerce' ), $settings ); ?>
							<?php self::color_row( 'popup_accent', __( 'Popup accent color', 'modeway-direct-chat-for-woocommerce' ), $settings ); ?>
						</table>
					</section>

					<section class="mwc-panel mwc-panel--visibility" id="mwc-visibility" tabindex="-1">
						<h3 class="mwc-section-title"><span class="dashicons dashicons-visibility" aria-hidden="true"></span><?php echo esc_html__( 'Visibility', 'modeway-direct-chat-for-woocommerce' ); ?></h3>
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"><?php echo esc_html__( 'Display scope', 'modeway-direct-chat-for-woocommerce' ); ?></th>
								<td>
									<label class="mwc-radio-option"><input type="radio" name="<?php echo esc_attr( SOWC_SETTINGS_OPTION ); ?>[display_scope]" value="all" <?php checked( $settings['display_scope'], 'all' ); ?>> <span><?php echo esc_html__( 'All eligible frontend pages', 'modeway-direct-chat-for-woocommerce' ); ?></span></label>
									<label class="mwc-radio-option"><input type="radio" name="<?php echo esc_attr( SOWC_SETTINGS_OPTION ); ?>[display_scope]" value="selected" <?php checked( $settings['display_scope'], 'selected' ); ?>> <span><?php echo esc_html__( 'Only selected page types', 'modeway-direct-chat-for-woocommerce' ); ?></span></label>
									<p class="description"><?php echo esc_html__( 'Page-type switches below always take precedence. In “all” mode, ordinary pages follow the “Other pages” switch.', 'modeway-direct-chat-for-woocommerce' ); ?></p>
								</td>
							</tr>
							<?php self::checkbox_row( 'show_desktop', __( 'Desktop visibility', 'modeway-direct-chat-for-woocommerce' ), $settings ); ?>
							<?php self::checkbox_row( 'show_mobile', __( 'Mobile visibility', 'modeway-direct-chat-for-woocommerce' ), $settings, __( 'The mobile breakpoint is 782px.', 'modeway-direct-chat-for-woocommerce' ) ); ?>
							<?php self::checkbox_row( 'show_home', __( 'Home page', 'modeway-direct-chat-for-woocommerce' ), $settings ); ?>
							<?php self::checkbox_row( 'show_shop', __( 'Shop and product archives', 'modeway-direct-chat-for-woocommerce' ), $settings ); ?>
							<?php self::checkbox_row( 'show_product', __( 'Product pages', 'modeway-direct-chat-for-woocommerce' ), $settings ); ?>
							<?php self::checkbox_row( 'show_cart', __( 'Cart', 'modeway-direct-chat-for-woocommerce' ), $settings ); ?>
							<?php self::checkbox_row( 'show_checkout', __( 'Checkout', 'modeway-direct-chat-for-woocommerce' ), $settings ); ?>
							<?php self::checkbox_row( 'show_account', __( 'My Account', 'modeway-direct-chat-for-woocommerce' ), $settings ); ?>
							<?php self::checkbox_row( 'show_other', __( 'Other frontend pages', 'modeway-direct-chat-for-woocommerce' ), $settings ); ?>
							<?php self::checkbox_row( 'show_admin', __( 'WordPress admin', 'modeway-direct-chat-for-woocommerce' ), $settings, __( 'Off by default. The plugin settings page is always excluded from the floating button.', 'modeway-direct-chat-for-woocommerce' ) ); ?>
						</table>
					</section>

					<section class="mwc-panel mwc-panel--commerce" id="mwc-commerce" tabindex="-1">
						<h3 class="mwc-section-title"><span class="dashicons dashicons-cart" aria-hidden="true"></span><?php echo esc_html__( 'WooCommerce', 'modeway-direct-chat-for-woocommerce' ); ?></h3>
						<table class="form-table" role="presentation">
							<?php self::checkbox_row( 'include_product_info', __( 'Include product information in WhatsApp message', 'modeway-direct-chat-for-woocommerce' ), $settings ); ?>
							<?php self::checkbox_row( 'show_product_button', __( 'Show WhatsApp button near Add to Cart', 'modeway-direct-chat-for-woocommerce' ), $settings, __( 'Displays “Ask About This Item” after the add-to-cart form.', 'modeway-direct-chat-for-woocommerce' ) ); ?>
						</table>
					</section>

					<section class="mwc-panel mwc-panel--data" id="mwc-data" tabindex="-1">
						<h3 class="mwc-section-title"><span class="dashicons dashicons-database" aria-hidden="true"></span><?php echo esc_html__( 'Data', 'modeway-direct-chat-for-woocommerce' ); ?></h3>
						<table class="form-table" role="presentation">
							<?php self::checkbox_row( 'delete_data_on_uninstall', __( 'Delete plugin data on uninstall', 'modeway-direct-chat-for-woocommerce' ), $settings, __( 'When enabled, uninstalling the plugin permanently removes its settings.', 'modeway-direct-chat-for-woocommerce' ) ); ?>
						</table>
					</section>
				</div>

				<div class="mwc-admin-tab-panel"<?php echo 'inquiry' !== $active_tab ? ' hidden' : ''; ?>>
					<section class="mwc-panel mwc-panel--assistant" id="mwc-assistant" tabindex="-1">
						<h3 class="mwc-section-title"><span class="dashicons dashicons-format-chat" aria-hidden="true"></span><?php echo esc_html__( 'Inquiry panel', 'modeway-direct-chat-for-woocommerce' ); ?></h3>
						<table class="form-table" role="presentation">
							<?php self::checkbox_row( 'enable_inquiry_assistant', __( 'Enable Product Inquiry Assistant', 'modeway-direct-chat-for-woocommerce' ), $settings, __( 'Off by default. When disabled, the existing product WhatsApp button continues to open its direct link.', 'modeway-direct-chat-for-woocommerce' ) ); ?>
							<?php self::text_row( 'inquiry_panel_heading', __( 'Panel heading', 'modeway-direct-chat-for-woocommerce' ), $settings ); ?>
							<?php self::text_row( 'inquiry_cta_text', __( 'Final action text', 'modeway-direct-chat-for-woocommerce' ), $settings ); ?>
							<?php self::checkbox_row( 'inquiry_note_enabled', __( 'Optional customer note', 'modeway-direct-chat-for-woocommerce' ), $settings ); ?>
							<?php self::text_row( 'inquiry_note_label', __( 'Customer note label', 'modeway-direct-chat-for-woocommerce' ), $settings ); ?>
							<?php self::text_row( 'inquiry_note_placeholder', __( 'Customer note placeholder', 'modeway-direct-chat-for-woocommerce' ), $settings ); ?>
							<?php self::checkbox_row( 'enable_smart_inquiry_labels', __( 'Smart product button labels', 'modeway-direct-chat-for-woocommerce' ), $settings, __( 'Uses the product stock state to select the button label.', 'modeway-direct-chat-for-woocommerce' ) ); ?>
							<?php self::text_row( 'smart_label_in_stock', __( 'In-stock label', 'modeway-direct-chat-for-woocommerce' ), $settings ); ?>
							<?php self::text_row( 'smart_label_out_of_stock', __( 'Out-of-stock label', 'modeway-direct-chat-for-woocommerce' ), $settings ); ?>
							<?php self::text_row( 'smart_label_backorder', __( 'Backorder label', 'modeway-direct-chat-for-woocommerce' ), $settings ); ?>
						</table>
					</section>

					<section class="mwc-panel mwc-panel--button" id="mwc-button" tabindex="-1">
						<h3 class="mwc-section-title"><span class="dashicons dashicons-art" aria-hidden="true"></span><?php echo esc_html__( 'Product Inquiry Button Appearance', 'modeway-direct-chat-for-woocommerce' ); ?></h3>
						<p class="description"><?php echo esc_html__( 'These styles apply only to the product-page inquiry assistant trigger.', 'modeway-direct-chat-for-woocommerce' ); ?></p>
						<table class="form-table" role="presentation">
							<?php self::color_row( 'inquiry_button_background', __( 'Background color', 'modeway-direct-chat-for-woocommerce' ), $settings ); ?>
							<?php self::color_row( 'inquiry_button_text_color', __( 'Text color', 'modeway-direct-chat-for-woocommerce' ), $settings ); ?>
							<?php self::color_row( 'inquiry_button_hover_background', __( 'Hover background color', 'modeway-direct-chat-for-woocommerce' ), $settings ); ?>
							<?php self::color_row( 'inquiry_button_hover_text_color', __( 'Hover text color', 'modeway-direct-chat-for-woocommerce' ), $settings ); ?>
							<?php self::color_row( 'inquiry_button_border_color', __( 'Border color', 'modeway-direct-chat-for-woocommerce' ), $settings ); ?>
							<?php self::number_row( 'inquiry_button_border_radius', __( 'Border radius', 'modeway-direct-chat-for-woocommerce' ), $settings, 0, 40, 'px' ); ?>
							<?php self::number_row( 'inquiry_button_padding_horizontal', __( 'Horizontal padding', 'modeway-direct-chat-for-woocommerce' ), $settings, 8, 60, 'px' ); ?>
							<?php self::number_row( 'inquiry_button_padding_vertical', __( 'Vertical padding', 'modeway-direct-chat-for-woocommerce' ), $settings, 6, 30, 'px' ); ?>
							<?php self::number_row( 'inquiry_button_font_weight', __( 'Font weight', 'modeway-direct-chat-for-woocommerce' ), $settings, 400, 900, '' ); ?>
							<?php self::checkbox_row( 'inquiry_button_icon_enabled', __( 'Show WhatsApp icon', 'modeway-direct-chat-for-woocommerce' ), $settings ); ?>
							<?php self::checkbox_row( 'inquiry_button_full_width', __( 'Full-width product button', 'modeway-direct-chat-for-woocommerce' ), $settings ); ?>
						</table>
					</section>

					<section class="mwc-panel mwc-panel--context" id="mwc-context" tabindex="-1">
						<h3 class="mwc-section-title"><span class="dashicons dashicons-tag" aria-hidden="true"></span><?php echo esc_html__( 'Inquiry Context', 'modeway-direct-chat-for-woocommerce' ); ?></h3>
						<p class="description"><?php echo esc_html__( 'Choose which available product values can be inserted into inquiry templates.', 'modeway-direct-chat-for-woocommerce' ); ?></p>
						<table class="form-table" role="presentation">
							<?php self::checkbox_row( 'inquiry_include_product_name', __( 'Product name', 'modeway-direct-chat-for-woocommerce' ), $settings ); ?>
							<?php self::checkbox_row( 'inquiry_include_product_url', __( 'Product URL', 'modeway-direct-chat-for-woocommerce' ), $settings ); ?>
							<?php self::checkbox_row( 'inquiry_include_price', __( 'Price', 'modeway-direct-chat-for-woocommerce' ), $settings ); ?>
							<?php self::checkbox_row( 'inquiry_include_sku', __( 'SKU', 'modeway-direct-chat-for-woocommerce' ), $settings ); ?>
							<?php self::checkbox_row( 'inquiry_include_quantity', __( 'Quantity', 'modeway-direct-chat-for-woocommerce' ), $settings ); ?>
							<?php self::checkbox_row( 'inquiry_include_variation', __( 'Selected variation', 'modeway-direct-chat-for-woocommerce' ), $settings ); ?>
							<?php self::checkbox_row( 'inquiry_include_stock_status', __( 'Stock status', 'modeway-direct-chat-for-woocommerce' ), $settings ); ?>
						</table>
					</section>

					<section class="mwc-panel mwc-panel--intents" id="mwc-intents" tabindex="-1">
						<h3 class="mwc-section-title"><span class="dashicons dashicons-editor-ul" aria-hidden="true"></span><?php echo esc_html__( 'Inquiry Intents', 'modeway-direct-chat-for-woocommerce' ); ?></h3>
						<p class="description"><?php echo esc_html__( 'Enable, edit, and order the choices shown to customers. Supported placeholders are listed below each template.', 'modeway-direct-chat-for-woocommerce' ); ?></p>
						<?php self::render_inquiry_intents( $settings ); ?>
					</section>

					<section class="mwc-panel mwc-panel--rules" id="mwc-rules" tabindex="-1">
						<h3 class="mwc-section-title"><span class="dashicons dashicons-category" aria-hidden="true"></span><?php echo esc_html__( 'Category Rules', 'modeway-direct-chat-for-woocommerce' ); ?></h3>
						<p class="description"><?php echo esc_html__( 'Override the visible intent choices for selected product categories. The highest numeric priority wins; global intents are used when no rule matches.', 'modeway-direct-chat-for-woocommerce' ); ?></p>
						<?php self::render_category_rules( $settings ); ?>
					</section>
				</div>
				<?php submit_button(); ?>
				</form>
				<div class="mwc-sticky-save" data-mwc-sticky-save>
					<button class="button button-primary" type="submit" form="mwc-settings-form"><?php echo esc_html__( 'Save Changes', 'modeway-direct-chat-for-woocommerce' ); ?></button>
				</div>
				</div>
				<?php if ( 'chat' === $active_tab ) { self::render_sidebar(); } ?>
			</div><!-- .mwc-admin-layout -->
			</div><!-- .mwc-console-main -->
		</div><!-- .mwc-console -->
		</div><!-- .mwc-admin-wrap -->
		<?php
	}

	/** Renders the fixed, reorderable inquiry-intent editor. */
	private static function render_inquiry_intents( $settings ) {
		$intents = isset( $settings['inquiry_intents'] ) && is_array( $settings['inquiry_intents'] ) ? $settings['inquiry_intents'] : self::get_default_inquiry_intents();
		uasort(
			$intents,
			static function ( $left, $right ) {
				return (int) $left['order'] <=> (int) $right['order'];
			}
		);
		$position = 0;
		?>
		<div class="mwc-intent-list" data-mwc-intent-accordion>
			<?php foreach ( $intents as $slug => $intent ) : ?>
				<?php
				$panel_id  = 'mwc-intent-panel-' . sanitize_html_class( $slug );
				$toggle_id = 'mwc-intent-toggle-' . sanitize_html_class( $slug );
				$title     = '' !== trim( (string) $intent['label'] ) ? $intent['label'] : __( 'Inquiry Intent', 'modeway-direct-chat-for-woocommerce' );
				$is_open   = 0 === $position;
				?>
				<div class="mwc-intent-card<?php echo $is_open ? ' is-open' : ''; ?>" data-mwc-intent-card>
					<button class="mwc-intent-card__toggle" id="<?php echo esc_attr( $toggle_id ); ?>" type="button" aria-expanded="<?php echo $is_open ? 'true' : 'false'; ?>" aria-controls="<?php echo esc_attr( $panel_id ); ?>" data-mwc-intent-toggle>
						<span class="mwc-intent-card__state" role="img" aria-label="<?php echo ! empty( $intent['enabled'] ) ? esc_attr__( 'Enabled', 'modeway-direct-chat-for-woocommerce' ) : esc_attr__( 'Disabled', 'modeway-direct-chat-for-woocommerce' ); ?>" data-enabled-label="<?php echo esc_attr__( 'Enabled', 'modeway-direct-chat-for-woocommerce' ); ?>" data-disabled-label="<?php echo esc_attr__( 'Disabled', 'modeway-direct-chat-for-woocommerce' ); ?>" data-mwc-intent-state><?php echo ! empty( $intent['enabled'] ) ? '✓' : '—'; ?></span>
						<span class="mwc-intent-card__title" data-fallback="<?php echo esc_attr__( 'Inquiry Intent', 'modeway-direct-chat-for-woocommerce' ); ?>" data-mwc-intent-title><?php echo esc_html( $title ); ?></span>
						<span class="mwc-intent-card__order"><?php echo esc_html__( 'Order', 'modeway-direct-chat-for-woocommerce' ); ?> <span data-mwc-intent-order><?php echo esc_html( $intent['order'] ); ?></span></span>
						<span class="mwc-intent-card__chevron" aria-hidden="true"></span>
					</button>
					<div class="mwc-intent-card__panel" id="<?php echo esc_attr( $panel_id ); ?>" role="region" aria-labelledby="<?php echo esc_attr( $toggle_id ); ?>" data-mwc-intent-panel<?php echo $is_open ? '' : ' hidden'; ?>>
					<div class="mwc-intent-card__header">
						<label><input name="<?php echo esc_attr( SOWC_SETTINGS_OPTION ); ?>[inquiry_intents][<?php echo esc_attr( $slug ); ?>][enabled]" type="checkbox" value="1" <?php checked( ! empty( $intent['enabled'] ) ); ?> data-mwc-intent-enabled> <?php echo esc_html__( 'Enabled', 'modeway-direct-chat-for-woocommerce' ); ?></label>
						<label><?php echo esc_html__( 'Order', 'modeway-direct-chat-for-woocommerce' ); ?> <input class="small-text" name="<?php echo esc_attr( SOWC_SETTINGS_OPTION ); ?>[inquiry_intents][<?php echo esc_attr( $slug ); ?>][order]" type="number" min="0" max="999" value="<?php echo esc_attr( $intent['order'] ); ?>" data-mwc-intent-order-input></label>
					</div>
					<label><?php echo esc_html__( 'Label', 'modeway-direct-chat-for-woocommerce' ); ?><input class="widefat" name="<?php echo esc_attr( SOWC_SETTINGS_OPTION ); ?>[inquiry_intents][<?php echo esc_attr( $slug ); ?>][label]" type="text" value="<?php echo esc_attr( $intent['label'] ); ?>" data-mwc-intent-label></label>
					<label><?php echo esc_html__( 'Message template', 'modeway-direct-chat-for-woocommerce' ); ?><textarea class="widefat" rows="3" name="<?php echo esc_attr( SOWC_SETTINGS_OPTION ); ?>[inquiry_intents][<?php echo esc_attr( $slug ); ?>][template]" ><?php echo esc_textarea( $intent['template'] ); ?></textarea></label>
					<div class="mwc-placeholder-list" aria-label="<?php echo esc_attr__( 'Available placeholders', 'modeway-direct-chat-for-woocommerce' ); ?>" data-mwc-copied-announcement="<?php echo esc_attr__( 'Copied %s', 'modeway-direct-chat-for-woocommerce' ); ?>">
						<?php foreach ( array( '{product_name}', '{product_url}', '{price}', '{sku}', '{quantity}', '{variation}', '{stock_status}', '{customer_note}', '{inquiry_type}' ) as $placeholder ) : ?>
							<button class="mwc-placeholder-chip" type="button" data-mwc-placeholder="<?php echo esc_attr( $placeholder ); ?>" data-mwc-copied-label="<?php echo esc_attr__( 'Copied!', 'modeway-direct-chat-for-woocommerce' ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Copy placeholder %s', 'modeway-direct-chat-for-woocommerce' ), $placeholder ) ); ?>"><?php echo esc_html( $placeholder ); ?></button>
						<?php endforeach; ?>
						<span class="screen-reader-text" aria-live="polite" data-mwc-copy-status></span>
					</div>
					</div>
				</div>
				<?php $position++; ?>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/** Renders repeatable, validated product-category rules. */
	private static function render_category_rules( $settings ) {
		$rules      = isset( $settings['inquiry_category_rules'] ) && is_array( $settings['inquiry_category_rules'] ) ? $settings['inquiry_category_rules'] : array();
		$categories = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );
		if ( is_wp_error( $categories ) ) {
			$categories = array();
		}
		?>
		<div class="mwc-category-rules" data-mwc-category-rules>
			<div data-mwc-rule-list>
				<?php foreach ( $rules as $index => $rule ) : ?>
					<?php self::render_category_rule( (string) $index, $rule, $categories ); ?>
				<?php endforeach; ?>
			</div>
			<button class="button mwc-rule-action mwc-rule-action--add" type="button" data-mwc-add-rule><?php echo esc_html__( 'Add category rule', 'modeway-direct-chat-for-woocommerce' ); ?></button>
			<template data-mwc-rule-template><?php self::render_category_rule( '__INDEX__', array( 'category_id' => 0, 'priority' => 0, 'intents' => array(), 'labels' => array(), 'templates' => array() ), $categories ); ?></template>
		</div>
		<?php
	}

	/** Renders one product-category rule editor. */
	private static function render_category_rule( $index, $rule, $categories ) {
		$defaults = self::get_default_inquiry_intents();
		$intents  = isset( $rule['intents'] ) && is_array( $rule['intents'] ) ? $rule['intents'] : array();
		$labels    = isset( $rule['labels'] ) && is_array( $rule['labels'] ) ? $rule['labels'] : array();
		$templates = isset( $rule['templates'] ) && is_array( $rule['templates'] ) ? $rule['templates'] : array();
		$prefix    = SOWC_SETTINGS_OPTION . '[inquiry_category_rules][' . $index . ']';
		?>
		<fieldset class="mwc-category-rule" data-mwc-category-rule>
			<div class="mwc-category-rule__header">
				<label><?php echo esc_html__( 'Product category', 'modeway-direct-chat-for-woocommerce' ); ?>
					<select name="<?php echo esc_attr( $prefix . '[category_id]' ); ?>">
						<option value="0"><?php echo esc_html__( 'Select a category', 'modeway-direct-chat-for-woocommerce' ); ?></option>
						<?php foreach ( $categories as $category ) : ?><option value="<?php echo esc_attr( $category->term_id ); ?>" <?php selected( (int) $rule['category_id'], (int) $category->term_id ); ?>><?php echo esc_html( $category->name ); ?></option><?php endforeach; ?>
					</select>
				</label>
				<label><?php echo esc_html__( 'Priority', 'modeway-direct-chat-for-woocommerce' ); ?> <input class="small-text" name="<?php echo esc_attr( $prefix . '[priority]' ); ?>" type="number" min="-999" max="999" value="<?php echo esc_attr( $rule['priority'] ); ?>"></label>
				<button class="button mwc-rule-action mwc-rule-action--remove" type="button" data-mwc-remove-rule><?php echo esc_html__( 'Remove rule', 'modeway-direct-chat-for-woocommerce' ); ?></button>
			</div>
			<div class="mwc-category-rule__intents">
				<?php foreach ( $defaults as $slug => $intent ) : ?>
					<?php
					$label_value    = isset( $labels[ $slug ] ) ? $labels[ $slug ] : '';
					$template_value = isset( $templates[ $slug ] ) ? $templates[ $slug ] : '';
					if ( '' === $template_value && self::contains_inquiry_placeholder( $label_value ) ) {
						$template_value = $label_value;
						$label_value    = '';
					}
					?>
					<div class="mwc-rule-intent">
						<label class="mwc-rule-intent__toggle"><input name="<?php echo esc_attr( $prefix . '[intents][' . $slug . ']' ); ?>" type="checkbox" value="1" <?php checked( in_array( $slug, $intents, true ) ); ?>> <strong><?php echo esc_html( $intent['label'] ); ?></strong></label>
						<label><span><?php echo esc_html__( 'Label override', 'modeway-direct-chat-for-woocommerce' ); ?></span><input class="regular-text" name="<?php echo esc_attr( $prefix . '[labels][' . $slug . ']' ); ?>" type="text" value="<?php echo esc_attr( $label_value ); ?>" placeholder="<?php echo esc_attr__( 'Optional label override', 'modeway-direct-chat-for-woocommerce' ); ?>"></label>
						<label><span><?php echo esc_html__( 'Message template override', 'modeway-direct-chat-for-woocommerce' ); ?></span><input class="regular-text" name="<?php echo esc_attr( $prefix . '[templates][' . $slug . ']' ); ?>" type="text" value="<?php echo esc_attr( $template_value ); ?>" placeholder="<?php echo esc_attr__( 'Optional message template override', 'modeway-direct-chat-for-woocommerce' ); ?>"></label>
					</div>
				<?php endforeach; ?>
			</div>
		</fieldset>
		<?php
	}

	/** Returns whether text contains one of the public inquiry placeholders. */
	private static function contains_inquiry_placeholder( $text ) {
		return is_string( $text ) && (bool) preg_match( '/\{(?:product_name|product_url|price|sku|quantity|variation|stock_status|customer_note|inquiry_type)\}/', $text );
	}

	/**
	 * Renders Modeway ecosystem information on the settings screen only.
	 *
	 * @return void
	 */
	private static function render_sidebar() {
		?>
		<aside class="mwc-admin-sidebar" aria-label="<?php echo esc_attr__( 'Modeway ecosystem', 'modeway-direct-chat-for-woocommerce' ); ?>">
			<section class="mwc-promo-card">
				<div class="mwc-card-title-row">
					<span class="mwc-card-icon" aria-hidden="true"><?php echo self::cart_icon(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?></span>
					<h2><?php echo esc_html__( 'Recover Lost Revenue with Modeway Cart Recovery!', 'modeway-direct-chat-for-woocommerce' ); ?></h2>
				</div>
				<p><?php echo esc_html__( 'Did you know that over 70% of shopping carts are abandoned? Automatically track guest checkouts and recover lost digital store revenue via automated email and SMS reminder sequences.', 'modeway-direct-chat-for-woocommerce' ); ?></p>
				<a class="mwc-button" href="<?php echo esc_url( 'https://wordpress.org/plugins/modeway-cart-recovery-revenue-booster-for-woocommerce/' ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( 'Get Free Booster', 'modeway-direct-chat-for-woocommerce' ); ?></a>
			</section>

			<section class="mwc-promo-card">
				<div class="mwc-card-title-row">
					<span class="mwc-card-icon" aria-hidden="true"><?php echo self::truck_icon(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?></span>
					<h2><?php echo esc_html__( 'Modeway Shipping Delivery Estimator', 'modeway-direct-chat-for-woocommerce' ); ?></h2>
				</div>
				<p><?php echo esc_html__( 'Calculate and display precise estimated WooCommerce delivery dates based on custom shipping classes, warehouse cutoffs, and smart Geo-IP targeting.', 'modeway-direct-chat-for-woocommerce' ); ?></p>
				<a class="mwc-button" href="<?php echo esc_url( 'https://wordpress.org/plugins/modeway-shipping-delivery-estimator/' ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( 'Get Free Booster', 'modeway-direct-chat-for-woocommerce' ); ?></a>
			</section>

			<section class="mwc-ecosystem-card">
				<h2><span class="dashicons dashicons-shield-alt" aria-hidden="true"></span> <?php echo esc_html( trim( str_replace( '⚡', '', __( '⚡ Modeway Elite Ecosystem', 'modeway-direct-chat-for-woocommerce' ) ) ) ); ?></h2>
				<div class="mwc-verified">
					<span class="mwc-shield" aria-hidden="true"><?php echo self::shield_icon(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?></span>
					<span><strong><?php echo esc_html__( 'OFFICIAL DEVELOPER', 'modeway-direct-chat-for-woocommerce' ); ?></strong><small><?php echo esc_html__( 'Verified WooCommerce Experts', 'modeway-direct-chat-for-woocommerce' ); ?></small></span>
				</div>
				<div class="mwc-ecosystem-section">
					<h3><?php echo esc_html__( 'Need Custom Styling Help?', 'modeway-direct-chat-for-woocommerce' ); ?></h3>
					<p><?php echo esc_html__( "Can't match the shipping widget with your custom store theme? Drop us a line! Our design team will write custom CSS for your brand completely for FREE within 24 hours.", 'modeway-direct-chat-for-woocommerce' ); ?></p>
				</div>
				<div class="mwc-ecosystem-section mwc-connect">
					<h3><?php echo esc_html( trim( str_replace( '🤝', '', __( '🤝 Connect With Us:', 'modeway-direct-chat-for-woocommerce' ) ) ) ); ?></h3>
					<p><strong><?php echo esc_html__( 'Official Website:', 'modeway-direct-chat-for-woocommerce' ); ?></strong> <a href="<?php echo esc_url( 'https://shipping.modeway.co/' ); ?>" target="_blank" rel="noopener noreferrer">shipping.modeway.co</a></p>
					<p><strong><?php echo esc_html__( 'Premium Support:', 'modeway-direct-chat-for-woocommerce' ); ?></strong> <a href="<?php echo esc_url( 'mailto:support@modeway.co' ); ?>">support@modeway.co</a></p>
				</div>
				<footer>
					<?php
					/* translators: %s: Plugin version. */
					echo esc_html( sprintf( __( 'Modeway Direct Chat for WooCommerce • v%s', 'modeway-direct-chat-for-woocommerce' ), SOWC_VERSION ) );
					?>
				</footer>
			</section>
		</aside>
		<?php
	}

	/** @return string Static shopping cart SVG. */
	private static function cart_icon() {
		return '<svg viewBox="0 0 24 24" focusable="false" xmlns="http://www.w3.org/2000/svg"><path fill="currentColor" d="M7 18c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2ZM1 2v2h2l3.6 7.6-1.4 2.5c-.1.3-.2.6-.2.9 0 1.1.9 2 2 2h12v-2H7.4c-.1 0-.2-.1-.2-.2v-.1l.9-1.7h7.5c.8 0 1.5-.4 1.8-1.1L21 5.5c.1-.1.1-.3.1-.5 0-.6-.4-1-1-1H5.2l-.9-2H1Zm16 16c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2Z"/></svg>';
	}

	/** @return string Static delivery truck SVG. */
	private static function truck_icon() {
		return '<svg viewBox="0 0 24 24" focusable="false" xmlns="http://www.w3.org/2000/svg"><path fill="currentColor" d="M20 8h-3V4H3c-1.1 0-2 .9-2 2v11h2a3 3 0 0 0 6 0h6a3 3 0 0 0 6 0h2v-5l-3-4ZM6 18.5A1.5 1.5 0 1 1 6 15a1.5 1.5 0 0 1 0 3.5ZM15 15H9a3 3 0 0 0-6 0V6h12v9Zm3 3.5a1.5 1.5 0 1 1 0-3.5 1.5 1.5 0 0 1 0 3.5ZM17 12V10h2l1.6 2H17Z"/></svg>';
	}

	/** @return string Static verification shield SVG. */
	private static function shield_icon() {
		return '<svg viewBox="0 0 24 24" focusable="false" xmlns="http://www.w3.org/2000/svg"><path fill="currentColor" d="m12 2 8 3v6c0 5.1-3.4 9.9-8 11-4.6-1.1-8-5.9-8-11V5l8-3Zm-1.1 13.4 5.7-5.7-1.4-1.4-4.3 4.2-2.1-2.1-1.4 1.4 3.5 3.6Z"/></svg>';
	}

	/** Renders a text input row. */
	private static function text_row( $key, $label, $settings, $type = 'text', $description = '' ) {
		?>
		<tr><th scope="row"><label for="sowc-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th><td>
		<input class="regular-text" id="sowc-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( SOWC_SETTINGS_OPTION ); ?>[<?php echo esc_attr( $key ); ?>]" type="<?php echo esc_attr( $type ); ?>" value="<?php echo esc_attr( $settings[ $key ] ); ?>">
		<?php if ( $description ) : ?><p class="description"><?php echo esc_html( $description ); ?></p><?php endif; ?>
		</td></tr>
		<?php
	}

	/** Renders a checkbox row. */
	private static function checkbox_row( $key, $label, $settings, $description = '' ) {
		?>
		<tr class="mwc-option-row"><th scope="row"><label for="sowc-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th><td><label class="mwc-switch-label">
		<input class="mwc-switch" id="sowc-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( SOWC_SETTINGS_OPTION ); ?>[<?php echo esc_attr( $key ); ?>]" type="checkbox" value="1" <?php checked( ! empty( $settings[ $key ] ) ); ?>> <span class="mwc-switch-on" aria-hidden="true"><?php echo esc_html__( 'Enabled', 'modeway-direct-chat-for-woocommerce' ); ?></span><span class="mwc-switch-off" aria-hidden="true"><?php echo esc_html__( 'Disabled', 'modeway-direct-chat-for-woocommerce' ); ?></span>
		</label><?php if ( $description ) : ?><p class="description"><?php echo esc_html( $description ); ?></p><?php endif; ?></td></tr>
		<?php
	}

	/** Renders a bounded number input row. */
	private static function number_row( $key, $label, $settings, $min, $max, $suffix ) {
		?>
		<tr><th scope="row"><label for="sowc-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th><td>
		<input class="small-text" id="sowc-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( SOWC_SETTINGS_OPTION ); ?>[<?php echo esc_attr( $key ); ?>]" type="number" min="<?php echo esc_attr( $min ); ?>" max="<?php echo esc_attr( $max ); ?>" step="1" value="<?php echo esc_attr( $settings[ $key ] ); ?>"> <?php echo esc_html( $suffix ); ?>
		</td></tr>
		<?php
	}

	/**
	 * Renders the shared Appearance device switcher.
	 *
	 * @return void
	 */
	private static function responsive_device_switcher() {
		$devices = array(
			'desktop' => array( __( 'Desktop', 'modeway-direct-chat-for-woocommerce' ), 'dashicons-desktop' ),
			'tablet'  => array( __( 'Tablet', 'modeway-direct-chat-for-woocommerce' ), 'dashicons-tablet' ),
			'mobile'  => array( __( 'Mobile', 'modeway-direct-chat-for-woocommerce' ), 'dashicons-smartphone' ),
		);
		?>
		<div class="mwc-device-switcher" role="group" aria-label="<?php
		/* translators: %s: Settings section name, such as Appearance. */
		echo esc_attr( sprintf( __( 'Responsive devices for %s', 'modeway-direct-chat-for-woocommerce' ), __( 'Appearance', 'modeway-direct-chat-for-woocommerce' ) ) );
		?>">
			<?php foreach ( $devices as $device => $device_data ) : ?>
				<button class="mwc-device-button<?php echo 'desktop' === $device ? ' is-active' : ''; ?>" type="button" data-mwc-device="<?php echo esc_attr( $device ); ?>" aria-label="<?php echo esc_attr( $device_data[0] ); ?>" title="<?php echo esc_attr( $device_data[0] ); ?>" aria-pressed="<?php echo 'desktop' === $device ? 'true' : 'false'; ?>">
					<span class="dashicons <?php echo esc_attr( $device_data[1] ); ?>" aria-hidden="true"></span><span class="mwc-device-label"><?php echo esc_html( $device_data[0] ); ?></span>
				</button>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Renders responsive numeric inputs controlled by the shared switcher.
	 *
	 * @param string               $key      Existing desktop setting key.
	 * @param string               $label    Setting label.
	 * @param array<string, mixed> $settings Current settings.
	 * @param int                  $min      Minimum value.
	 * @param int                  $max      Maximum value.
	 * @param string               $suffix   Unit suffix.
	 * @return void
	 */
	private static function responsive_number_row( $key, $label, $settings, $min, $max, $suffix ) {
		$devices = array(
			'desktop' => array( 'label' => __( 'Desktop', 'modeway-direct-chat-for-woocommerce' ), 'key' => $key ),
			'tablet'  => array( 'label' => __( 'Tablet', 'modeway-direct-chat-for-woocommerce' ), 'key' => $key . '_tablet' ),
			'mobile'  => array( 'label' => __( 'Mobile', 'modeway-direct-chat-for-woocommerce' ), 'key' => $key . '_mobile' ),
		);
		?>
		<tr class="mwc-responsive-row" data-mwc-responsive-row>
			<th scope="row"><span id="sowc-<?php echo esc_attr( $key ); ?>-label"><?php echo esc_html( $label ); ?></span></th>
			<td>
				<?php foreach ( $devices as $device => $device_data ) : ?>
					<?php
					$field_key = $device_data['key'];
					$value     = isset( $settings[ $field_key ] ) ? $settings[ $field_key ] : '';
					/* translators: 1: Setting label, 2: Device name. */
					$input_label = sprintf( __( '%1$s for %2$s', 'modeway-direct-chat-for-woocommerce' ), $label, $device_data['label'] );
					?>
					<div class="mwc-responsive-panel" data-mwc-device-panel="<?php echo esc_attr( $device ); ?>"<?php echo 'desktop' === $device ? '' : ' hidden'; ?>>
						<input class="small-text" id="sowc-<?php echo esc_attr( $field_key ); ?>" name="<?php echo esc_attr( SOWC_SETTINGS_OPTION ); ?>[<?php echo esc_attr( $field_key ); ?>]" type="number" min="<?php echo esc_attr( $min ); ?>" max="<?php echo esc_attr( $max ); ?>" step="1" value="<?php echo esc_attr( $value ); ?>" aria-label="<?php echo esc_attr( $input_label ); ?>"> <?php echo esc_html( $suffix ); ?>
					</div>
				<?php endforeach; ?>
			</td>
		</tr>
		<?php
	}

	/** Renders a native color input row. */
	private static function color_row( $key, $label, $settings ) {
		?>
		<tr><th scope="row"><label for="sowc-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th><td>
		<span class="mwc-color-control"><input id="sowc-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( SOWC_SETTINGS_OPTION ); ?>[<?php echo esc_attr( $key ); ?>]" type="color" value="<?php echo esc_attr( $settings[ $key ] ); ?>">
		<code data-mwc-color-value><?php echo esc_html( $settings[ $key ] ); ?></code></span>
		</td></tr>
		<?php
	}
}
