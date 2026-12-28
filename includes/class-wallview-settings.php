<?php
/**
 * WooCommerce > Settings > WallView tab.
 * WooCommerce checks the nonce and the manage_woocommerce capability, then sanitizes each field by its type.
 *
 * @package WallView
 */

defined( 'ABSPATH' ) || exit;

/**
 * General settings screen.
 */
class WallView_Settings {

	/**
	 * Registers the hooks.
	 */
	public static function init() {
		add_filter( 'woocommerce_settings_tabs_array', array( __CLASS__, 'add_tab' ), 60 );
		add_action( 'woocommerce_settings_tabs_wallview', array( __CLASS__, 'output' ) );
		add_action( 'woocommerce_update_options_wallview', array( __CLASS__, 'save' ) );
		foreach ( array( 'wallview_frame_width', 'wallview_mat_width' ) as $name ) {
			add_filter( 'woocommerce_admin_settings_sanitize_option_' . $name, array( __CLASS__, 'sanitize_number' ), 10, 3 );
		}
		foreach ( array( 'wallview_button_bg', 'wallview_button_fg' ) as $name ) {
			add_filter( 'woocommerce_admin_settings_sanitize_option_' . $name, array( __CLASS__, 'sanitize_color' ), 10, 3 );
		}
	}

	/**
	 * Adds the tab.
	 *
	 * @param array $tabs Tabs.
	 * @return array
	 */
	public static function add_tab( $tabs ) {
		$tabs['wallview'] = __( 'WallView', 'wallview-ar-for-woocommerce' );
		return $tabs;
	}

	/**
	 * Prints the fields.
	 */
	public static function output() {
		woocommerce_admin_fields( self::fields() );
	}

	/**
	 * Saves the fields.
	 */
	public static function save() {
		woocommerce_update_options( self::fields() );
	}

	/**
	 * Keeps a width between its limits (falls back to the default).
	 *
	 * @param mixed $value     Sanitized value.
	 * @param array $option    Field.
	 * @param mixed $raw_value Raw value.
	 * @return string
	 */
	public static function sanitize_number( $value, $option, $raw_value ) {
		$defaults = WallView_Options::defaults();
		$id       = isset( $option['id'] ) ? $option['id'] : '';
		$limits   = 'wallview_mat_width' === $id ? array( 1, 30 ) : array( 0.5, 15 );
		$n        = (float) str_replace( ',', '.', (string) wc_clean( $raw_value ) );
		if ( $n < $limits[0] || $n > $limits[1] ) {
			return isset( $defaults[ $id ] ) ? $defaults[ $id ] : (string) $limits[0];
		}
		return (string) round( $n, 2 );
	}

	/**
	 * Keeps a valid hex colour (falls back to the default).
	 *
	 * @param mixed $value     Sanitized value.
	 * @param array $option    Field.
	 * @param mixed $raw_value Raw value.
	 * @return string
	 */
	public static function sanitize_color( $value, $option, $raw_value ) {
		$defaults = WallView_Options::defaults();
		$id       = isset( $option['id'] ) ? $option['id'] : '';
		$color    = sanitize_hex_color( (string) wc_clean( $raw_value ) );
		return $color ? $color : ( isset( $defaults[ $id ] ) ? $defaults[ $id ] : '#111111' );
	}

	/**
	 * Field definitions.
	 *
	 * @return array
	 */
	public static function fields() {
		$d      = WallView_Options::defaults();
		$frames = array(
			'none'  => __( 'No frame', 'wallview-ar-for-woocommerce' ),
			'black' => __( 'Black', 'wallview-ar-for-woocommerce' ),
			'white' => __( 'White', 'wallview-ar-for-woocommerce' ),
			'oak'   => __( 'Oak', 'wallview-ar-for-woocommerce' ),
		);
		return array(
			array(
				'title' => __( 'WallView: see it on your wall', 'wallview-ar-for-woocommerce' ),
				'type'  => 'title',
				'desc'  => __( 'Shoppers see the artwork on their own wall at its exact size, in 3D and in augmented reality. The button appears on products that have a picture and a size (WallView size, WooCommerce width × height, or a size attribute such as “50 x 70 cm”). Everything runs in the shopper’s browser: no account, no external service, no data sent anywhere.', 'wallview-ar-for-woocommerce' ),
				'id'    => 'wallview_general',
			),
			array(
				'title'   => __( 'Products', 'wallview-ar-for-woocommerce' ),
				'id'      => 'wallview_scope',
				'type'    => 'select',
				'default' => $d['wallview_scope'],
				'options' => array(
					'auto'   => __( 'Every product with a picture and a size', 'wallview-ar-for-woocommerce' ),
					'manual' => __( 'Only products set to “Show” in their WallView tab', 'wallview-ar-for-woocommerce' ),
				),
			),
			array(
				'title'   => __( 'Button position', 'wallview-ar-for-woocommerce' ),
				'id'      => 'wallview_position',
				'type'    => 'select',
				'default' => $d['wallview_position'],
				'desc'    => __( 'Block themes: the WallView button block is also added after the add-to-cart block (except in Manual mode) and can be moved in the Site Editor. The button never appears twice.', 'wallview-ar-for-woocommerce' ),
				'options' => array(
					'after_form'  => __( 'After the add-to-cart button', 'wallview-ar-for-woocommerce' ),
					'before_form' => __( 'Before the add-to-cart button', 'wallview-ar-for-woocommerce' ),
					'meta'        => __( 'Before the product meta (SKU, categories)', 'wallview-ar-for-woocommerce' ),
					'manual'      => __( 'Manual: [wallview] shortcode or WallView block only', 'wallview-ar-for-woocommerce' ),
				),
			),
			array(
				'title'       => __( 'Button text', 'wallview-ar-for-woocommerce' ),
				'id'          => 'wallview_button_text',
				'type'        => 'text',
				'default'     => '',
				'placeholder' => __( 'View on your wall', 'wallview-ar-for-woocommerce' ),
			),
			array(
				'title'   => __( 'Button colour', 'wallview-ar-for-woocommerce' ),
				'id'      => 'wallview_button_bg',
				'type'    => 'color',
				'default' => $d['wallview_button_bg'],
				'css'     => 'width:6em;',
			),
			array(
				'title'   => __( 'Button text colour', 'wallview-ar-for-woocommerce' ),
				'id'      => 'wallview_button_fg',
				'type'    => 'color',
				'default' => $d['wallview_button_fg'],
				'css'     => 'width:6em;',
			),
			array(
				'title'   => __( 'Size on the button', 'wallview-ar-for-woocommerce' ),
				'desc'    => __( 'Show the size under the button text (it follows the chosen variation)', 'wallview-ar-for-woocommerce' ),
				'id'      => 'wallview_show_size',
				'type'    => 'checkbox',
				'default' => $d['wallview_show_size'],
			),
			array(
				'type' => 'sectionend',
				'id'   => 'wallview_general',
			),
			array(
				'title' => __( 'Artwork', 'wallview-ar-for-woocommerce' ),
				'type'  => 'title',
				'desc'  => __( 'Defaults for every product. Each product can change them in its WallView tab.', 'wallview-ar-for-woocommerce' ),
				'id'    => 'wallview_artwork',
			),
			array(
				'title'   => __( 'Default type', 'wallview-ar-for-woocommerce' ),
				'id'      => 'wallview_default_type',
				'type'    => 'select',
				'default' => $d['wallview_default_type'],
				'options' => array(
					'poster'     => __( 'Poster or print (0.5 cm thick)', 'wallview-ar-for-woocommerce' ),
					'canvas'     => __( 'Stretched canvas (3 cm, wrapped edges)', 'wallview-ar-for-woocommerce' ),
					'photoframe' => __( 'Framed photo (always framed)', 'wallview-ar-for-woocommerce' ),
				),
			),
			array(
				'title'   => __( 'Default frame', 'wallview-ar-for-woocommerce' ),
				'id'      => 'wallview_default_frame',
				'type'    => 'select',
				'default' => $d['wallview_default_frame'],
				'options' => $frames,
			),
			array(
				'title'             => __( 'Frame width (cm)', 'wallview-ar-for-woocommerce' ),
				'id'                => 'wallview_frame_width',
				'type'              => 'number',
				'default'           => $d['wallview_frame_width'],
				'css'               => 'width:6em;',
				'custom_attributes' => array(
					'min'  => '0.5',
					'max'  => '15',
					'step' => '0.1',
				),
			),
			array(
				'title'   => __( 'Mat', 'wallview-ar-for-woocommerce' ),
				'desc'    => __( 'Add a white mat (passe-partout) around the artwork by default', 'wallview-ar-for-woocommerce' ),
				'id'      => 'wallview_default_mat',
				'type'    => 'checkbox',
				'default' => $d['wallview_default_mat'],
			),
			array(
				'title'             => __( 'Mat width (cm)', 'wallview-ar-for-woocommerce' ),
				'id'                => 'wallview_mat_width',
				'type'              => 'number',
				'default'           => $d['wallview_mat_width'],
				'css'               => 'width:6em;',
				'custom_attributes' => array(
					'min'  => '1',
					'max'  => '30',
					'step' => '0.5',
				),
			),
			array(
				'title'   => __( 'Shopper choice', 'wallview-ar-for-woocommerce' ),
				'desc'    => __( 'Let shoppers try the frames and the mat in the preview (posters and framed photos)', 'wallview-ar-for-woocommerce' ),
				'id'      => 'wallview_shopper_choice',
				'type'    => 'checkbox',
				'default' => $d['wallview_shopper_choice'],
			),
			array(
				'type' => 'sectionend',
				'id'   => 'wallview_artwork',
			),
			array(
				'title' => __( 'Sizes and units', 'wallview-ar-for-woocommerce' ),
				'type'  => 'title',
				'id'    => 'wallview_sizes',
			),
			array(
				'title'   => __( 'WooCommerce dimensions', 'wallview-ar-for-woocommerce' ),
				'desc'    => __( 'Use the product width × height (Shipping tab) as the artwork size when no WallView size is set. Untick it if your dimensions are those of the parcel.', 'wallview-ar-for-woocommerce' ),
				'id'      => 'wallview_use_dimensions',
				'type'    => 'checkbox',
				'default' => $d['wallview_use_dimensions'],
			),
			array(
				'title'   => __( 'Units shown', 'wallview-ar-for-woocommerce' ),
				'id'      => 'wallview_units',
				'type'    => 'select',
				'default' => $d['wallview_units'],
				'options' => array(
					'product' => __( 'As written on the product (cm or inches)', 'wallview-ar-for-woocommerce' ),
					'cm'      => __( 'Always centimetres', 'wallview-ar-for-woocommerce' ),
					'in'      => __( 'Always inches', 'wallview-ar-for-woocommerce' ),
				),
			),
			array(
				'type' => 'sectionend',
				'id'   => 'wallview_sizes',
			),
			array(
				'title' => __( 'Augmented reality', 'wallview-ar-for-woocommerce' ),
				'type'  => 'title',
				'desc'  => __( 'iPhone and iPad use AR Quick Look; Android uses WebXR in Chrome. The 3D file is made in the shopper’s browser.', 'wallview-ar-for-woocommerce' ),
				'id'    => 'wallview_ar',
			),
			array(
				'title'   => __( 'iPhone placement', 'wallview-ar-for-woocommerce' ),
				'id'      => 'wallview_ios_mode',
				'type'    => 'select',
				'default' => $d['wallview_ios_mode'],
				'options' => array(
					'wall' => __( 'Walls only (recommended)', 'wallview-ar-for-woocommerce' ),
					'free' => __( 'Wall or floor (shopper’s choice)', 'wallview-ar-for-woocommerce' ),
				),
			),
			array(
				'type' => 'sectionend',
				'id'   => 'wallview_ar',
			),
		);
	}
}
