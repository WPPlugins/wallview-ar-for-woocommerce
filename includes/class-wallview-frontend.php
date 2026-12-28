<?php
/**
 * Store front: the "View on your wall" button (WooCommerce hook, [wallview] shortcode, wallview/button block).
 *
 * @package WallView
 */

defined( 'ABSPATH' ) || exit;

/**
 * Renders the button and loads the viewer.
 */
class WallView_Frontend {

	/**
	 * Products whose button is already on the page (never show it twice).
	 *
	 * @var array<int,bool>
	 */
	private static $rendered = array();

	/**
	 * WallView settings already computed in this request, by product ID.
	 *
	 * @var array<int,array|null>
	 */
	private static $configs = array();

	/**
	 * Registers the hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_block' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_product_style' ) );
		add_action( 'wp', array( __CLASS__, 'add_position_hook' ) );
		add_filter( 'hooked_block_types', array( __CLASS__, 'hooked_block_types' ) );
		add_shortcode( 'wallview', array( __CLASS__, 'shortcode' ) );
	}

	/**
	 * Block themes: the block is added after the add-to-cart block, except in "Manual" mode.
	 * A block placed by hand in the Site Editor is part of the template and is never removed.
	 *
	 * @param string[] $hooked_blocks Block types hooked at this position.
	 * @return string[]
	 */
	public static function hooked_block_types( $hooked_blocks ) {
		if ( 'manual' === WallView_Options::choice( 'wallview_position', WallView_Options::POSITIONS ) ) {
			$hooked_blocks = array_values( array_diff( (array) $hooked_blocks, array( 'wallview/button' ) ) );
		}
		return $hooked_blocks;
	}

	/**
	 * Registers the block (no build step: plain JavaScript using the wp.* globals).
	 */
	public static function register_block() {
		register_block_type( WALLVIEW_DIR . 'blocks/button' );
		wp_set_script_translations( 'wallview-button-editor-script', 'wallview-ar-for-woocommerce' );
	}

	/**
	 * Hooks the button at the place chosen in the settings.
	 */
	public static function add_position_hook() {
		$position = WallView_Options::choice( 'wallview_position', WallView_Options::POSITIONS );
		$hooks    = array(
			'after_form'  => array( 'woocommerce_after_add_to_cart_form', 10 ),
			'before_form' => array( 'woocommerce_before_add_to_cart_form', 10 ),
			'meta'        => array( 'woocommerce_product_meta_start', 10 ),
		);
		if ( isset( $hooks[ $position ] ) ) {
			add_action( $hooks[ $position ][0], array( __CLASS__, 'print_hooked_button' ), $hooks[ $position ][1] );
		}
	}

	/**
	 * Single product pages: the style goes in the head (no flash of an unstyled button).
	 */
	public static function enqueue_product_style() {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}
		$product = wc_get_product( get_queried_object_id() );
		if ( $product && self::config_for( $product ) ) {
			self::register_assets();
			wp_enqueue_style( 'wallview' );
		}
	}

	/**
	 * WallView settings of a product, computed once per request.
	 *
	 * @param WC_Product $product Product.
	 * @return array|null Null when the product has no button.
	 */
	public static function config_for( $product ) {
		$id = $product->get_id();
		if ( ! array_key_exists( $id, self::$configs ) ) {
			self::$configs[ $id ] = WallView_Config::for_product( $product );
		}
		return self::$configs[ $id ];
	}

	/**
	 * Registers the script and the style once (enqueued only where a button is shown).
	 * Block themes render the template before wp_head, so this can run from the button itself.
	 */
	public static function register_assets() {
		if ( wp_script_is( 'wallview', 'registered' ) ) {
			return;
		}
		wp_register_style( 'wallview', WALLVIEW_URL . 'assets/css/wallview.css', array(), WALLVIEW_VERSION );
		wp_add_inline_style(
			'wallview',
			sprintf(
				':root{--wallview-bg:%1$s;--wallview-fg:%2$s;}',
				WallView_Options::color( 'wallview_button_bg' ),
				WallView_Options::color( 'wallview_button_fg' )
			)
		);
		wp_register_script(
			'wallview',
			WALLVIEW_URL . 'assets/js/wallview.js',
			array(),
			WALLVIEW_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_localize_script( 'wallview', 'wallviewSettings', self::script_settings() );
	}

	/**
	 * Settings and translated texts for the viewer.
	 *
	 * @return array
	 */
	public static function script_settings() {
		$v = rawurlencode( WALLVIEW_VERSION );
		return array(
			'viewerUrl'      => WALLVIEW_URL . 'assets/js/wallview-viewer.js?ver=' . $v,
			'usdzUrl'        => WALLVIEW_URL . 'assets/js/engine/usdz.js?ver=' . $v,
			'modelViewerUrl' => WALLVIEW_URL . 'assets/vendor/model-viewer/model-viewer-module.min.js?ver=4.4.0',
			'vendorUrl'      => WALLVIEW_URL . 'assets/vendor/',
			'frameCm'        => WallView_Options::number( 'wallview_frame_width', 0.5, 15 ),
			'matCm'          => WallView_Options::number( 'wallview_mat_width', 1, 30 ),
			'choice'         => WallView_Options::yes( 'wallview_shopper_choice' ),
			'units'          => WallView_Options::choice( 'wallview_units', array( 'product', 'cm', 'in' ) ),
			'showSize'       => WallView_Options::yes( 'wallview_show_size' ),
			'iosMode'        => WallView_Options::choice( 'wallview_ios_mode', array( 'wall', 'free' ) ),
			'i18n'           => array(
				'loading'      => __( 'Loading the 3D preview…', 'wallview-ar-for-woocommerce' ),
				'close'        => __( 'Close', 'wallview-ar-for-woocommerce' ),
				'badge'        => __( '3D preview at real size · seen from 3 m', 'wallview-ar-for-woocommerce' ),
				'size'         => __( 'Size', 'wallview-ar-for-woocommerce' ),
				'frame'        => __( 'Frame', 'wallview-ar-for-woocommerce' ),
				'mat'          => __( 'Mat', 'wallview-ar-for-woocommerce' ),
				'withMat'      => __( 'With mat', 'wallview-ar-for-woocommerce' ),
				'noMat'        => __( 'No mat', 'wallview-ar-for-woocommerce' ),
				'none'         => __( 'None', 'wallview-ar-for-woocommerce' ),
				'black'        => __( 'Black', 'wallview-ar-for-woocommerce' ),
				'white'        => __( 'White', 'wallview-ar-for-woocommerce' ),
				'oak'          => __( 'Oak', 'wallview-ar-for-woocommerce' ),
				/* translators: %s: artwork size, e.g. "50 × 70 cm". */
				'artwork'      => __( 'Artwork %s', 'wallview-ar-for-woocommerce' ),
				/* translators: %s: outside size with the frame, e.g. "64.4 × 84.4 cm". */
				'withFrame'    => __( 'with frame: %s', 'wallview-ar-for-woocommerce' ),
				/* translators: %s: outside size with the mat, e.g. "60 × 80 cm". */
				'withMatSize'  => __( 'with mat: %s', 'wallview-ar-for-woocommerce' ),
				/* translators: %s: outside size with the frame and the mat, e.g. "64.4 × 84.4 cm". */
				'withBoth'     => __( 'with frame and mat: %s', 'wallview-ar-for-woocommerce' ),
				'arButton'     => __( 'View on your wall (live camera)', 'wallview-ar-for-woocommerce' ),
				'arHint'       => __( 'Aim at your wall and move the phone slowly: the artwork sticks to the wall at its real size.', 'wallview-ar-for-woocommerce' ),
				'arStarting'   => __( 'Starting the camera… Aim at your wall and move the phone slowly.', 'wallview-ar-for-woocommerce' ),
				'arIphone'     => __( 'Preparing the 3D file for your iPhone…', 'wallview-ar-for-woocommerce' ),
				'arDesktop'    => __( 'Open this page on your phone (Safari on iPhone, Chrome on Android) to see the artwork live on your wall.', 'wallview-ar-for-woocommerce' ),
				'arAndroid'    => __( 'Live view needs Chrome on Android with “Google Play Services for AR” installed. The 3D preview above is at real size.', 'wallview-ar-for-woocommerce' ),
				'arFailed'     => __( 'Live view could not start on this device. The 3D preview above is at real size.', 'wallview-ar-for-woocommerce' ),
				'arTracking'   => __( 'Move the phone slowly and aim at a part of the wall with some texture or light.', 'wallview-ar-for-woocommerce' ),
				'imageError'   => __( 'The product picture could not be loaded.', 'wallview-ar-for-woocommerce' ),
				'modelError'   => __( 'The 3D preview could not be prepared on this browser.', 'wallview-ar-for-woocommerce' ),
				'noSize'       => __( 'Choose a size to see it on your wall.', 'wallview-ar-for-woocommerce' ),
				'privacy'      => __( 'Your camera image never leaves your phone.', 'wallview-ar-for-woocommerce' ),
				'dialogLabel'  => __( 'Preview on your wall', 'wallview-ar-for-woocommerce' ),
				/* translators: %s: size, e.g. "50 × 70 cm". */
				'buttonSize'   => __( 'Size shown: %s', 'wallview-ar-for-woocommerce' ),
			),
		);
	}

	/**
	 * Action callback: prints the button of the current product.
	 */
	public static function print_hooked_button() {
		global $product;
		if ( $product instanceof WC_Product ) {
			self::print_button( $product->get_id() );
		}
	}

	/**
	 * Shortcode [wallview id="123" text="See it on your wall"].
	 *
	 * @param array|string $atts Attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'   => 0,
				'text' => '',
			),
			$atts,
			'wallview'
		);
		$id = absint( $atts['id'] );
		if ( ! $id ) {
			global $product;
			$id = $product instanceof WC_Product ? $product->get_id() : absint( get_the_ID() );
		}
		ob_start();
		self::print_button( $id, array( 'text' => sanitize_text_field( $atts['text'] ) ) );
		return (string) ob_get_clean();
	}

	/**
	 * Prints the button (all output escaped here).
	 *
	 * @param int   $product_id Product ID.
	 * @param array $args       { text: button text, wrapper: block wrapper attributes (already escaped by WordPress) }.
	 */
	public static function print_button( $product_id, $args = array() ) {
		$product_id = absint( $product_id );
		if ( ! $product_id || isset( self::$rendered[ $product_id ] ) ) {
			return;
		}
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return;
		}
		// [wallview id] and the block's productId accept any ID: never reveal the title, picture or sizes of a product
		// the visitor cannot see (draft, pending, private, password-protected), except to someone who can edit it.
		$visible = 'publish' === $product->get_status() && ! post_password_required( $product_id );
		if ( ! $visible && ! current_user_can( 'edit_post', $product_id ) ) {
			return;
		}
		$config = self::config_for( $product );
		if ( ! $config ) {
			return;
		}
		self::$rendered[ $product_id ] = true;
		self::register_assets();
		wp_enqueue_style( 'wallview' );
		wp_enqueue_script( 'wallview' );

		$text = ! empty( $args['text'] ) ? $args['text'] : WallView_Options::button_text();
		$size = $config['size'] ? $config['size']['label'] : '';
		if ( $config['variations'] ) {
			foreach ( $config['variations'] as $v ) {
				if ( $v['size'] ) {
					$size = $v['size']['label'];
					break;
				}
			}
		}
		$show_size = WallView_Options::yes( 'wallview_show_size' );

		if ( isset( $args['wrapper'] ) ) {
			echo '<div ' . wp_kses_data( $args['wrapper'] ) . '>';
		} else {
			echo '<div class="wallview-wrap">';
		}
		echo '<button type="button" class="wallview-button" data-wallview="' . esc_attr( (string) wp_json_encode( $config ) ) . '">';
		echo '<svg class="wallview-icon" aria-hidden="true" focusable="false" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 8V5a2 2 0 0 1 2-2h3M16 3h3a2 2 0 0 1 2 2v3M21 16v3a2 2 0 0 1-2 2h-3M8 21H5a2 2 0 0 1-2-2v-3"/><rect x="8" y="7" width="8" height="10" rx="1"/></svg>';
		echo '<span class="wallview-button-label"><span class="wallview-button-text">' . esc_html( $text ) . '</span>';
		if ( $show_size && '' !== $size ) {
			echo '<span class="wallview-button-size">' . esc_html( $size ) . '</span>';
		}
		echo '</span></button></div>';
	}
}
