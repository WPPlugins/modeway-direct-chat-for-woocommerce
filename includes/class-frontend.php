<?php
/**
 * Frontend output for Modeway Direct Chat for WooCommerce.
 *
 * @package Modeway_Direct_Chat_For_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

/**
 * Handles visibility, assets, markup, and WooCommerce integration.
 */
final class SOWC_Frontend {
	/** @var array<string, mixed> */
	private static $settings = array();

	/** @var bool */
	private static $render_floating = false;

	/** @var bool */
	private static $render_product_button = false;

	/**
	 * Registers runtime hooks.
	 *
	 * @return void
	 */
	public static function init() {
		self::$settings = SOWC_Admin::get_settings();

		if ( is_admin() ) {
			if ( ! empty( self::$settings['enabled'] ) && ! empty( self::$settings['show_admin'] ) ) {
				add_action( 'admin_enqueue_scripts', array( __CLASS__, 'prepare_admin' ) );
				add_action( 'admin_footer', array( __CLASS__, 'render_floating_button' ) );
			}
			return;
		}

		add_action( 'wp', array( __CLASS__, 'prepare_frontend' ) );
	}

	/**
	 * Determines frontend output after the query is available.
	 *
	 * @return void
	 */
	public static function prepare_frontend() {
		if ( ! self::has_valid_phone() ) {
			return;
		}

		self::$render_floating = ! empty( self::$settings['enabled'] ) && self::is_visible_context();
		self::$render_product_button = ! empty( self::$settings['show_product_button'] ) && self::is_product_page();

		if ( self::$render_floating || self::$render_product_button ) {
			self::enqueue_assets();
		}
		if ( self::$render_product_button && ! empty( self::$settings['enable_inquiry_assistant'] ) ) {
			self::enqueue_inquiry_assets();
		}

		if ( self::$render_floating ) {
			add_action( 'wp_footer', array( __CLASS__, 'render_floating_button' ), 30 );
		}

		if ( self::$render_product_button ) {
			add_action( 'woocommerce_after_add_to_cart_form', array( __CLASS__, 'render_product_button' ), 15 );
		}
	}

	/**
	 * Conditionally prepares admin display, excluding the plugin settings screen.
	 *
	 * @param string $hook_suffix Current admin hook.
	 * @return void
	 */
	public static function prepare_admin( $hook_suffix ) {
		if ( get_plugin_page_hookname( SOWC_Admin::PAGE_SLUG, 'modeway-store' ) === $hook_suffix || ! self::has_valid_phone() ) {
			return;
		}

		self::$render_floating = true;
		self::enqueue_assets();
	}

	/**
	 * Enqueues only the assets required by active output.
	 *
	 * @return void
	 */
	private static function enqueue_assets() {
		wp_enqueue_style( 'sowc-frontend', SOWC_PLUGIN_URL . 'assets/css/frontend.css', array(), SOWC_VERSION );
		wp_enqueue_script( 'sowc-frontend', SOWC_PLUGIN_URL . 'assets/js/frontend.js', array(), SOWC_VERSION, true );

		$bottom_desktop = absint( self::$settings['bottom_offset'] );
		$bottom_tablet  = self::get_responsive_value( 'bottom_offset_tablet', $bottom_desktop );
		$bottom_mobile  = self::get_responsive_value( 'bottom_offset_mobile', $bottom_tablet );
		$right_desktop  = absint( self::$settings['right_offset'] );
		$right_tablet   = self::get_responsive_value( 'right_offset_tablet', $right_desktop );
		$right_mobile   = self::get_responsive_value( 'right_offset_mobile', $right_tablet );
		$size_desktop   = absint( self::$settings['button_size'] );
		$size_tablet    = self::get_responsive_value( 'button_size_tablet', $size_desktop );
		$size_mobile    = self::get_responsive_value( 'button_size_mobile', $size_tablet );

		$css = sprintf(
			':root{--sowc-bottom:%1$dpx;--sowc-right:%2$dpx;--sowc-size:%3$dpx;--sowc-button:%4$s;--sowc-icon:%5$s;--sowc-accent:%6$s}',
			$bottom_desktop,
			$right_desktop,
			$size_desktop,
			sanitize_hex_color( self::$settings['button_background'] ),
			sanitize_hex_color( self::$settings['icon_color'] ),
			sanitize_hex_color( self::$settings['popup_accent'] )
		);
		$css .= sprintf(
			'@media (min-width:768px) and (max-width:1024px){:root{--sowc-bottom:%1$dpx;--sowc-right:%2$dpx;--sowc-size:%3$dpx}}',
			$bottom_tablet,
			$right_tablet,
			$size_tablet
		);
		$css .= sprintf(
			'@media (max-width:767px){:root{--sowc-bottom:%1$dpx;--sowc-right:%2$dpx;--sowc-size:%3$dpx}}',
			$bottom_mobile,
			$right_mobile,
			$size_mobile
		);

		if ( empty( self::$settings['show_desktop'] ) ) {
			$css .= '@media (min-width:783px){.sowc-floating{display:none!important}}';
		}
		if ( empty( self::$settings['show_mobile'] ) ) {
			$css .= '@media (max-width:782px){.sowc-floating{display:none!important}}';
		}

		wp_add_inline_style( 'sowc-frontend', $css );
	}

	/** Loads the isolated inquiry panel assets only when that panel can be opened. */
	private static function enqueue_inquiry_assets() {
		wp_enqueue_style( 'sowc-inquiry', SOWC_PLUGIN_URL . 'assets/css/inquiry.css', array( 'sowc-frontend' ), SOWC_VERSION );
		wp_enqueue_script( 'sowc-inquiry', SOWC_PLUGIN_URL . 'assets/js/inquiry.js', array(), SOWC_VERSION, true );

		$css = sprintf(
			'.sowc-inquiry-trigger{--sowc-inquiry-button-bg:%1$s;--sowc-inquiry-button-text:%2$s;--sowc-inquiry-button-hover-bg:%3$s;--sowc-inquiry-button-hover-text:%4$s;--sowc-inquiry-button-border:%5$s;--sowc-inquiry-button-radius:%6$dpx;--sowc-inquiry-button-pad-x:%7$dpx;--sowc-inquiry-button-pad-y:%8$dpx;--sowc-inquiry-button-weight:%9$d;%10$s}',
			sanitize_hex_color( self::$settings['inquiry_button_background'] ),
			sanitize_hex_color( self::$settings['inquiry_button_text_color'] ),
			sanitize_hex_color( self::$settings['inquiry_button_hover_background'] ),
			sanitize_hex_color( self::$settings['inquiry_button_hover_text_color'] ),
			sanitize_hex_color( self::$settings['inquiry_button_border_color'] ),
			absint( self::$settings['inquiry_button_border_radius'] ),
			absint( self::$settings['inquiry_button_padding_horizontal'] ),
			absint( self::$settings['inquiry_button_padding_vertical'] ),
			absint( self::$settings['inquiry_button_font_weight'] ),
			! empty( self::$settings['inquiry_button_full_width'] ) ? 'width:100%;justify-content:center;' : ''
		);
		wp_add_inline_style( 'sowc-inquiry', $css );
	}

	/**
	 * Returns a saved responsive value or inherits the next larger device value.
	 *
	 * @param string $key      Responsive setting key.
	 * @param int    $fallback Next larger device value.
	 * @return int
	 */
	private static function get_responsive_value( $key, $fallback ) {
		if ( ! isset( self::$settings[ $key ] ) || '' === self::$settings[ $key ] ) {
			return $fallback;
		}

		return absint( self::$settings[ $key ] );
	}

	/**
	 * Checks page-type visibility.
	 *
	 * @return bool
	 */
	private static function is_visible_context() {
		if ( is_front_page() || is_home() ) {
			return ! empty( self::$settings['show_home'] );
		}
		if ( self::is_product_page() ) {
			return ! empty( self::$settings['show_product'] );
		}
		if ( function_exists( 'is_cart' ) && is_cart() ) {
			return ! empty( self::$settings['show_cart'] );
		}
		if ( function_exists( 'is_checkout' ) && is_checkout() ) {
			return ! empty( self::$settings['show_checkout'] );
		}
		if ( function_exists( 'is_account_page' ) && is_account_page() ) {
			return ! empty( self::$settings['show_account'] );
		}
		if ( self::is_shop_archive() ) {
			return ! empty( self::$settings['show_shop'] );
		}

		return 'all' === self::$settings['display_scope'] || ! empty( self::$settings['show_other'] );
	}

	/** @return bool */
	private static function is_product_page() {
		return function_exists( 'is_product' ) && is_product();
	}

	/** @return bool */
	private static function is_shop_archive() {
		return ( function_exists( 'is_shop' ) && is_shop() )
			|| ( function_exists( 'is_product_category' ) && is_product_category() )
			|| ( function_exists( 'is_product_tag' ) && is_product_tag() );
	}

	/** @return bool */
	private static function has_valid_phone() {
		return ! empty( self::$settings['phone_number'] ) && (bool) preg_match( '/^\d{7,15}$/', (string) self::$settings['phone_number'] );
	}

	/**
	 * Creates a Click-to-Chat URL with a context-aware message.
	 *
	 * @param bool $force_product Force product context for the near-cart button.
	 * @return string
	 */
	private static function get_whatsapp_url( $force_product = false ) {
		$message = (string) self::$settings['default_message'];

		if ( self::is_product_page() && ( $force_product || ! empty( self::$settings['include_product_info'] ) ) ) {
			$product_id = get_queried_object_id();
			$title      = html_entity_decode( wp_strip_all_tags( get_the_title( $product_id ) ), ENT_QUOTES, get_bloginfo( 'charset' ) );
			$url        = get_permalink( $product_id );
			/* translators: 1: WooCommerce product title, 2: Product URL. */
			$message = sprintf( __( 'Hi Shoplyonline! I have a question about: %1$s - %2$s', 'modeway-direct-chat-for-woocommerce' ), $title, $url );
		}

		return 'https://wa.me/' . rawurlencode( (string) self::$settings['phone_number'] ) . '?text=' . rawurlencode( $message );
	}

	/**
	 * Returns the inline WhatsApp SVG.
	 *
	 * @return string
	 */
	private static function get_icon() {
		return '<svg aria-hidden="true" focusable="false" viewBox="0 0 32 32" xmlns="http://www.w3.org/2000/svg"><path fill="currentColor" d="M27.3 4.7A15.7 15.7 0 0 0 2.6 23.6L.4 31.7l8.3-2.2A15.7 15.7 0 0 0 31.8 15.7c0-4.2-1.6-8.1-4.5-11zm-11.2 24a13 13 0 0 1-6.6-1.8l-.5-.3-4.9 1.3 1.3-4.8-.3-.5A13 13 0 1 1 16.1 28.7zm7.1-9.7c-.4-.2-2.3-1.1-2.7-1.3-.4-.1-.6-.2-.9.2-.3.4-1 1.3-1.2 1.5-.2.3-.5.3-.9.1-2.4-1.2-4-2.2-5.6-4.9-.4-.7.4-.7 1.2-2.2.1-.3.1-.5 0-.7l-1.2-2.9c-.3-.8-.7-.7-.9-.7h-.8c-.3 0-.7.1-1.1.5-.4.4-1.4 1.4-1.4 3.4s1.5 3.9 1.7 4.2c.2.3 2.9 4.5 7.1 6.3 2.6 1.1 3.6 1.2 4.9 1 1.5-.2 2.3-1 2.7-1.9.3-.9.3-1.7.2-1.9-.1-.3-.4-.4-.8-.6z"/></svg>';
	}

	/**
	 * Outputs the floating control and optional popup.
	 *
	 * @return void
	 */
	public static function render_floating_button() {
		static $instance = 0;

		if ( ! self::$render_floating ) {
			return;
		}

		$url   = self::get_whatsapp_url();
		$popup = ! empty( self::$settings['enable_popup'] );
		$instance++;
		$popup_id       = 'sowc-popup-' . $instance;
		$title_id       = $popup_id . '-title';
		$description_id = $popup_id . '-description';
		?>
		<div class="sowc-floating" data-sowc-floating>
			<?php if ( $popup ) : ?>
				<div class="sowc-popup" id="<?php echo esc_attr( $popup_id ); ?>" role="dialog" aria-labelledby="<?php echo esc_attr( $title_id ); ?>" aria-describedby="<?php echo esc_attr( $description_id ); ?>" hidden>
					<button class="sowc-close" type="button" aria-label="<?php echo esc_attr__( 'Close WhatsApp chat popup', 'modeway-direct-chat-for-woocommerce' ); ?>" data-sowc-close>&times;</button>
					<span class="sowc-popup-mark" aria-hidden="true"><?php echo self::get_icon(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?></span>
					<h2 id="<?php echo esc_attr( $title_id ); ?>"><?php echo esc_html( self::$settings['popup_heading'] ); ?></h2>
					<p id="<?php echo esc_attr( $description_id ); ?>"><?php echo esc_html( self::$settings['popup_description'] ); ?></p>
					<a class="sowc-start" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( self::$settings['button_text'] ); ?></a>
				</div>
			<?php endif; ?>
			<?php if ( $popup ) : ?>
				<button class="sowc-trigger sowc-trigger--popup" type="button" aria-label="<?php echo esc_attr__( 'Chat on WhatsApp', 'modeway-direct-chat-for-woocommerce' ); ?>" aria-controls="<?php echo esc_attr( $popup_id ); ?>" aria-expanded="false" aria-haspopup="dialog" data-sowc-trigger>
					<?php echo self::get_icon(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?>
				</button>
			<?php else : ?>
				<a class="sowc-trigger" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr__( 'Chat on WhatsApp', 'modeway-direct-chat-for-woocommerce' ); ?>" data-sowc-trigger>
					<?php echo self::get_icon(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?>
				</a>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Outputs the optional product button through a WooCommerce hook.
	 *
	 * @return void
	 */
	public static function render_product_button() {
		if ( ! self::$render_product_button ) {
			return;
		}

		if ( empty( self::$settings['enable_inquiry_assistant'] ) ) {
			?>
			<a class="sowc-product-button" href="<?php echo esc_url( self::get_whatsapp_url( true ) ); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr__( 'Ask About This Item on WhatsApp', 'modeway-direct-chat-for-woocommerce' ); ?>">
				<span class="sowc-product-icon"><?php echo self::get_icon(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?></span>
				<?php echo esc_html__( 'Ask About This Item', 'modeway-direct-chat-for-woocommerce' ); ?>
			</a>
			<?php
			return;
		}

		$product = function_exists( 'wc_get_product' ) ? wc_get_product( get_queried_object_id() ) : false;
		if ( ! $product ) {
			return;
		}

		$intents = self::get_product_intents( $product->get_id() );
		if ( empty( $intents ) ) {
			return;
		}

		$panel_id = 'sowc-inquiry-panel-' . $product->get_id();
		$title_id = $panel_id . '-title';
		$data_id  = $panel_id . '-data';
		$label    = self::get_product_button_label( $product );
		$context  = self::get_product_context( $product );
		$config   = array(
			'phone'   => (string) self::$settings['phone_number'],
			'context' => $context,
			'include' => array(
				'product_name' => ! empty( self::$settings['inquiry_include_product_name'] ),
				'product_url'  => ! empty( self::$settings['inquiry_include_product_url'] ),
				'price'        => ! empty( self::$settings['inquiry_include_price'] ),
				'sku'          => ! empty( self::$settings['inquiry_include_sku'] ),
				'quantity'     => ! empty( self::$settings['inquiry_include_quantity'] ),
				'variation'    => ! empty( self::$settings['inquiry_include_variation'] ),
				'stock_status' => ! empty( self::$settings['inquiry_include_stock_status'] ),
			),
			'labels'  => array(
				'product_name' => __( 'Product', 'modeway-direct-chat-for-woocommerce' ),
				'product_url'  => __( 'Product URL', 'modeway-direct-chat-for-woocommerce' ),
				'price'        => __( 'Price', 'modeway-direct-chat-for-woocommerce' ),
				'sku'          => __( 'SKU', 'modeway-direct-chat-for-woocommerce' ),
				'quantity'     => __( 'Quantity', 'modeway-direct-chat-for-woocommerce' ),
				'variation'    => __( 'Selected options', 'modeway-direct-chat-for-woocommerce' ),
				'stock_status' => __( 'Stock status', 'modeway-direct-chat-for-woocommerce' ),
				'question'     => __( 'Customer question', 'modeway-direct-chat-for-woocommerce' ),
			),
			'currency' => array(
				'symbol'            => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, get_bloginfo( 'charset' ) ),
				'decimals'          => wc_get_price_decimals(),
				'decimal_separator' => wc_get_price_decimal_separator(),
				'thousand_separator' => wc_get_price_thousand_separator(),
				'format'            => get_woocommerce_price_format(),
			),
			'smartLabels' => array(
				'enabled'      => ! empty( self::$settings['enable_smart_inquiry_labels'] ),
				'parent'       => $label,
				'in_stock'     => self::$settings['smart_label_in_stock'],
				'out_of_stock' => self::$settings['smart_label_out_of_stock'],
				'backorder'    => self::$settings['smart_label_backorder'],
			),
		);
		?>
		<button class="sowc-product-button sowc-inquiry-trigger" type="button" aria-controls="<?php echo esc_attr( $panel_id ); ?>" aria-expanded="false" aria-haspopup="dialog" data-sowc-inquiry-trigger>
			<?php if ( ! empty( self::$settings['inquiry_button_icon_enabled'] ) ) : ?><span class="sowc-product-icon"><?php echo self::get_icon(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?></span><?php endif; ?>
			<span data-sowc-product-label><?php echo esc_html( $label ); ?></span>
		</button>
		<div class="sowc-inquiry" data-sowc-inquiry hidden>
			<div class="sowc-inquiry__backdrop" data-sowc-inquiry-close></div>
			<section class="sowc-inquiry__panel" id="<?php echo esc_attr( $panel_id ); ?>" role="dialog" aria-modal="true" aria-labelledby="<?php echo esc_attr( $title_id ); ?>" tabindex="-1">
				<button class="sowc-inquiry__close" type="button" aria-label="<?php echo esc_attr__( 'Close product inquiry', 'modeway-direct-chat-for-woocommerce' ); ?>" data-sowc-inquiry-close>&times;</button>
				<h2 id="<?php echo esc_attr( $title_id ); ?>"><?php echo esc_html( self::$settings['inquiry_panel_heading'] ); ?></h2>
				<form data-sowc-inquiry-form>
					<fieldset>
						<legend class="screen-reader-text"><?php echo esc_html__( 'Choose an inquiry type', 'modeway-direct-chat-for-woocommerce' ); ?></legend>
						<div class="sowc-inquiry__choices">
							<?php foreach ( $intents as $index => $intent ) : ?>
								<label class="sowc-inquiry__choice"><input type="radio" name="sowc_inquiry_type" value="<?php echo esc_attr( $intent['slug'] ); ?>" data-template="<?php echo esc_attr( $intent['template'] ); ?>" <?php checked( 0, $index ); ?> required><span><?php echo esc_html( $intent['label'] ); ?></span></label>
							<?php endforeach; ?>
						</div>
					</fieldset>
					<?php if ( ! empty( self::$settings['inquiry_note_enabled'] ) ) : ?>
						<label class="sowc-inquiry__note"><?php echo esc_html( self::$settings['inquiry_note_label'] ); ?><textarea rows="3" maxlength="1000" placeholder="<?php echo esc_attr( self::$settings['inquiry_note_placeholder'] ); ?>" data-sowc-inquiry-note></textarea></label>
					<?php endif; ?>
					<button class="sowc-inquiry__submit" type="submit"><?php echo esc_html( self::$settings['inquiry_cta_text'] ); ?></button>
				</form>
			</section>
			<script id="<?php echo esc_attr( $data_id ); ?>" type="application/json" data-sowc-inquiry-data><?php echo wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON is hex escaped. ?></script>
		</div>
		<?php
	}

	/** Returns globally enabled intents, optionally narrowed by the winning category rule. */
	private static function get_product_intents( $product_id ) {
		$stored   = isset( self::$settings['inquiry_intents'] ) && is_array( self::$settings['inquiry_intents'] ) ? self::$settings['inquiry_intents'] : SOWC_Admin::get_default_inquiry_intents();
		$defaults = SOWC_Admin::get_default_inquiry_intents();
		$intents  = array();
		foreach ( $defaults as $slug => $default ) {
			$value = isset( $stored[ $slug ] ) && is_array( $stored[ $slug ] ) ? wp_parse_args( $stored[ $slug ], $default ) : $default;
			if ( ! empty( $value['enabled'] ) ) {
				$intents[ $slug ] = array( 'slug' => $slug, 'label' => $value['label'], 'template' => $value['template'], 'order' => (int) $value['order'] );
			}
		}

		$rule = self::get_matching_category_rule( $product_id );
		if ( $rule ) {
			$filtered = array();
			foreach ( $rule['intents'] as $slug ) {
				if ( isset( $intents[ $slug ] ) ) {
					$filtered[ $slug ] = $intents[ $slug ];
					$legacy_template = ! empty( $rule['labels'][ $slug ] ) && self::contains_inquiry_placeholder( $rule['labels'][ $slug ] );
					if ( ! empty( $rule['labels'][ $slug ] ) && ! $legacy_template ) {
						$filtered[ $slug ]['label'] = $rule['labels'][ $slug ];
					}
					if ( ! empty( $rule['templates'][ $slug ] ) ) {
						$filtered[ $slug ]['template'] = $rule['templates'][ $slug ];
					} elseif ( $legacy_template ) {
						$filtered[ $slug ]['template'] = $rule['labels'][ $slug ];
					}
				}
			}
			if ( $filtered ) {
				$intents = $filtered;
			}
		}

		uasort( $intents, static function ( $left, $right ) { return $left['order'] <=> $right['order']; } );
		return array_values( $intents );
	}

	/** Returns whether text contains one of the public inquiry placeholders. */
	private static function contains_inquiry_placeholder( $text ) {
		return is_string( $text ) && (bool) preg_match( '/\{(?:product_name|product_url|price|sku|quantity|variation|stock_status|customer_note|inquiry_type)\}/', $text );
	}

	/** Selects the first matching rule after a stable highest-priority sort. */
	private static function get_matching_category_rule( $product_id ) {
		$rules = isset( self::$settings['inquiry_category_rules'] ) && is_array( self::$settings['inquiry_category_rules'] ) ? self::$settings['inquiry_category_rules'] : array();
		if ( ! $rules ) {
			return null;
		}
		$term_ids = wp_get_post_terms( $product_id, 'product_cat', array( 'fields' => 'ids' ) );
		if ( is_wp_error( $term_ids ) ) {
			return null;
		}
		$matches = array_map( 'intval', $term_ids );
		foreach ( $term_ids as $term_id ) {
			$matches = array_merge( $matches, array_map( 'intval', get_ancestors( $term_id, 'product_cat', 'taxonomy' ) ) );
		}
		$matches = array_unique( $matches );
		foreach ( $rules as $index => &$rule ) {
			$rule['_index'] = $index;
		}
		unset( $rule );
		usort( $rules, static function ( $left, $right ) {
			$priority = (int) $right['priority'] <=> (int) $left['priority'];
			return 0 !== $priority ? $priority : (int) $left['_index'] <=> (int) $right['_index'];
		} );
		foreach ( $rules as $rule ) {
			if ( in_array( (int) $rule['category_id'], $matches, true ) ) {
				return $rule;
			}
		}
		return null;
	}

	/** Returns the optional stock-aware product button label. */
	private static function get_product_button_label( $product ) {
		if ( empty( self::$settings['enable_smart_inquiry_labels'] ) ) {
			return __( 'Ask About This Item', 'modeway-direct-chat-for-woocommerce' );
		}
		if ( $product->is_on_backorder() ) {
			return self::$settings['smart_label_backorder'];
		}
		return $product->is_in_stock() ? self::$settings['smart_label_in_stock'] : self::$settings['smart_label_out_of_stock'];
	}

	/** Creates the safe parent-product context used as the variation fallback. */
	private static function get_product_context( $product ) {
		$name = html_entity_decode( wp_strip_all_tags( $product->get_name() ), ENT_QUOTES, get_bloginfo( 'charset' ) );
		return array(
			'product_name' => $name,
			'product_url'  => get_permalink( $product->get_id() ),
			'price'        => self::get_clean_product_price( $product ),
			'sku'          => $product->get_sku(),
			'quantity'     => '1',
			'variation'    => '',
			'stock_status' => self::get_stock_label( $product ),
		);
	}

	/** Builds clean current-price text from WooCommerce numeric data only. */
	private static function get_clean_product_price( $product ) {
		if ( $product->is_type( 'variable' ) && method_exists( $product, 'get_variation_prices' ) ) {
			$prices = $product->get_variation_prices( true );
			$values = isset( $prices['price'] ) && is_array( $prices['price'] ) ? array_map( 'floatval', $prices['price'] ) : array();
			if ( ! $values ) {
				return '';
			}
			$minimum = min( $values );
			$maximum = max( $values );
			return $minimum === $maximum ? self::format_numeric_price( $minimum ) : self::format_numeric_price( $minimum ) . ' – ' . self::format_numeric_price( $maximum );
		}

		$current_price = $product->get_price();
		if ( '' === $current_price ) {
			return '';
		}
		$display_price = function_exists( 'wc_get_price_to_display' ) ? wc_get_price_to_display( $product, array( 'price' => (float) $current_price ) ) : (float) $current_price;
		return self::format_numeric_price( $display_price );
	}

	/** Formats one numeric WooCommerce price without product price HTML or accessibility text. */
	private static function format_numeric_price( $price ) {
		if ( ! function_exists( 'wc_price' ) ) {
			return (string) $price;
		}
		return html_entity_decode( wp_strip_all_tags( wc_price( (float) $price ) ), ENT_QUOTES, get_bloginfo( 'charset' ) );
	}

	/** Returns a concise translatable stock value for the message context. */
	private static function get_stock_label( $product ) {
		if ( $product->is_on_backorder() ) {
			return __( 'Available on backorder', 'modeway-direct-chat-for-woocommerce' );
		}
		return $product->is_in_stock() ? __( 'In stock', 'modeway-direct-chat-for-woocommerce' ) : __( 'Out of stock', 'modeway-direct-chat-for-woocommerce' );
	}
}
