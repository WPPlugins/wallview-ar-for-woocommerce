<?php
/**
 * Product screen: "WallView" tab in Product data, and a WallView size field on each variation.
 *
 * @package WallView
 */

defined( 'ABSPATH' ) || exit;

/**
 * Product and variation fields.
 */
class WallView_Product_Admin {

	/**
	 * Registers the hooks.
	 */
	public static function init() {
		add_filter( 'woocommerce_product_data_tabs', array( __CLASS__, 'add_tab' ) );
		add_action( 'woocommerce_product_data_panels', array( __CLASS__, 'panel' ) );
		// WooCommerce verifies its nonce and saves the object right after these two actions.
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'save_product' ) );
		add_action( 'woocommerce_product_after_variable_attributes', array( __CLASS__, 'variation_field' ), 10, 3 );
		add_action( 'woocommerce_admin_process_variation_object', array( __CLASS__, 'save_variation' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	/**
	 * Media picker on the product edit screen only.
	 *
	 * @param string $hook Admin page.
	 */
	public static function enqueue( $hook ) {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || 'product' !== get_post_type() ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_script( 'wallview-admin', WALLVIEW_URL . 'assets/js/admin.js', array( 'jquery' ), WALLVIEW_VERSION, true );
		wp_localize_script(
			'wallview-admin',
			'wallviewAdmin',
			array(
				'title'  => __( 'Choose the artwork picture', 'wallview-ar-for-woocommerce' ),
				'button' => __( 'Use this picture', 'wallview-ar-for-woocommerce' ),
			)
		);
		wp_enqueue_style( 'wallview-admin', WALLVIEW_URL . 'assets/css/admin.css', array(), WALLVIEW_VERSION );
	}

	/**
	 * Adds the tab.
	 *
	 * @param array $tabs Product data tabs.
	 * @return array
	 */
	public static function add_tab( $tabs ) {
		$tabs['wallview'] = array(
			'label'    => __( 'WallView', 'wallview-ar-for-woocommerce' ),
			'target'   => 'wallview_product_data',
			'class'    => array(),
			'priority' => 75,
		);
		return $tabs;
	}

	/**
	 * Prints the tab content.
	 */
	public static function panel() {
		global $post;
		$product = $post ? wc_get_product( $post->ID ) : null;
		echo '<div id="wallview_product_data" class="panel woocommerce_options_panel hidden">';
		echo '<div class="options_group">';
		woocommerce_wp_select(
			array(
				'id'          => '_wallview_visibility',
				'label'       => __( 'WallView button', 'wallview-ar-for-woocommerce' ),
				'options'     => array(
					''     => __( 'Default (WallView settings)', 'wallview-ar-for-woocommerce' ),
					'show' => __( 'Show', 'wallview-ar-for-woocommerce' ),
					'hide' => __( 'Hide', 'wallview-ar-for-woocommerce' ),
				),
				'desc_tip'    => true,
				'description' => __( 'The button needs a picture and a size.', 'wallview-ar-for-woocommerce' ),
			)
		);
		woocommerce_wp_select(
			array(
				'id'      => '_wallview_type',
				'label'   => __( 'Type', 'wallview-ar-for-woocommerce' ),
				'options' => array(
					''           => __( 'Default (WallView settings)', 'wallview-ar-for-woocommerce' ),
					'poster'     => __( 'Poster or print', 'wallview-ar-for-woocommerce' ),
					'canvas'     => __( 'Stretched canvas', 'wallview-ar-for-woocommerce' ),
					'photoframe' => __( 'Framed photo', 'wallview-ar-for-woocommerce' ),
				),
			)
		);
		echo '</div><div class="options_group">';
		echo '<p class="form-field"><strong>' . esc_html__( 'Artwork size', 'wallview-ar-for-woocommerce' ) . '</strong> ';
		echo esc_html__( 'Leave empty to use the WooCommerce width × height, or the size of each variation (WallView size, dimensions or a size attribute such as “50 x 70 cm”).', 'wallview-ar-for-woocommerce' ) . '</p>';
		woocommerce_wp_text_input(
			array(
				'id'                => '_wallview_width',
				'label'             => __( 'Width', 'wallview-ar-for-woocommerce' ),
				'type'              => 'number',
				'custom_attributes' => array(
					'min'  => '0',
					'step' => 'any',
				),
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'                => '_wallview_height',
				'label'             => __( 'Height', 'wallview-ar-for-woocommerce' ),
				'type'              => 'number',
				'custom_attributes' => array(
					'min'  => '0',
					'step' => 'any',
				),
			)
		);
		woocommerce_wp_select(
			array(
				'id'      => '_wallview_unit',
				'label'   => __( 'Unit', 'wallview-ar-for-woocommerce' ),
				'options' => array(
					'cm' => __( 'cm', 'wallview-ar-for-woocommerce' ),
					'mm' => __( 'mm', 'wallview-ar-for-woocommerce' ),
					'in' => __( 'inches', 'wallview-ar-for-woocommerce' ),
				),
			)
		);
		woocommerce_wp_checkbox(
			array(
				'id'          => '_wallview_size_outer',
				'label'       => __( 'Size includes the frame', 'wallview-ar-for-woocommerce' ),
				'description' => __( 'Tick it if the sizes of this product are the outside of the frame (otherwise the frame and the mat are added around the artwork).', 'wallview-ar-for-woocommerce' ),
			)
		);
		self::print_detected_size( $product );
		echo '</div><div class="options_group">';
		woocommerce_wp_select(
			array(
				'id'      => '_wallview_frame',
				'label'   => __( 'Frame', 'wallview-ar-for-woocommerce' ),
				'options' => array(
					''      => __( 'Default (WallView settings)', 'wallview-ar-for-woocommerce' ),
					'none'  => __( 'No frame', 'wallview-ar-for-woocommerce' ),
					'black' => __( 'Black', 'wallview-ar-for-woocommerce' ),
					'white' => __( 'White', 'wallview-ar-for-woocommerce' ),
					'oak'   => __( 'Oak', 'wallview-ar-for-woocommerce' ),
				),
			)
		);
		woocommerce_wp_select(
			array(
				'id'      => '_wallview_mat',
				'label'   => __( 'Mat', 'wallview-ar-for-woocommerce' ),
				'options' => array(
					''    => __( 'Default (WallView settings)', 'wallview-ar-for-woocommerce' ),
					'yes' => __( 'With mat', 'wallview-ar-for-woocommerce' ),
					'no'  => __( 'No mat', 'wallview-ar-for-woocommerce' ),
				),
			)
		);
		echo '</div><div class="options_group">';
		self::print_image_field( $product );
		echo '</div>';
		echo '<p class="wallview-settings-link"><a href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=wallview' ) ) . '">' . esc_html__( 'WallView settings (button, defaults, units)', 'wallview-ar-for-woocommerce' ) . '</a></p>';
		echo '</div>';
	}

	/**
	 * Shows the size WallView currently finds for the product.
	 *
	 * @param WC_Product|null|false $product Product.
	 */
	private static function print_detected_size( $product ) {
		if ( ! $product instanceof WC_Product ) {
			return;
		}
		$config = WallView_Config::for_product( $product );
		echo '<p class="form-field wallview-detected"><span class="wallview-detected-label">' . esc_html__( 'Size found', 'wallview-ar-for-woocommerce' ) . '</span> ';
		if ( ! $config ) {
			echo esc_html__( 'none yet: the button is hidden (add a size, or check the product picture and the WallView button setting).', 'wallview-ar-for-woocommerce' );
		} elseif ( $config['variations'] ) {
			$with = 0;
			foreach ( $config['variations'] as $v ) {
				if ( $v['size'] ) {
					++$with;
				}
			}
			/* translators: 1: variations with a size, 2: all variations. */
			echo esc_html( sprintf( __( '%1$d of %2$d variations have a size.', 'wallview-ar-for-woocommerce' ), $with, count( $config['variations'] ) ) );
		} else {
			$sources = array(
				'wallview'   => __( 'WallView size', 'wallview-ar-for-woocommerce' ),
				'dimensions' => __( 'WooCommerce dimensions', 'wallview-ar-for-woocommerce' ),
				'attribute'  => __( 'size attribute', 'wallview-ar-for-woocommerce' ),
			);
			$source  = isset( $sources[ $config['size']['source'] ] ) ? $sources[ $config['size']['source'] ] : '';
			/* translators: 1: size, 2: where it comes from. */
			echo esc_html( sprintf( __( '%1$s (from: %2$s)', 'wallview-ar-for-woocommerce' ), $config['size']['label'], $source ) );
		}
		echo '</p>';
	}

	/**
	 * Artwork picture chooser (optional; the product image is used otherwise).
	 *
	 * @param WC_Product|null|false $product Product.
	 */
	private static function print_image_field( $product ) {
		$image_id = $product instanceof WC_Product ? absint( $product->get_meta( '_wallview_image_id', true ) ) : 0;
		$thumb    = $image_id ? wp_get_attachment_image_url( $image_id, 'thumbnail' ) : '';
		echo '<p class="form-field wallview-image-field"><label for="_wallview_image_id">' . esc_html__( 'Artwork picture', 'wallview-ar-for-woocommerce' ) . '</label>';
		echo '<input type="hidden" id="_wallview_image_id" name="_wallview_image_id" value="' . esc_attr( $image_id ? (string) $image_id : '' ) . '">';
		if ( $thumb ) {
			echo '<img class="wallview-image-preview" alt="" src="' . esc_url( $thumb ) . '">';
		} else {
			echo '<img class="wallview-image-preview" alt="" hidden>';
		}
		echo '<button type="button" class="button wallview-image-choose">' . esc_html__( 'Choose a picture', 'wallview-ar-for-woocommerce' ) . '</button> ';
		echo '<button type="button" class="button-link wallview-image-remove"' . ( $image_id ? '' : ' hidden' ) . '>' . esc_html__( 'Use the product image', 'wallview-ar-for-woocommerce' ) . '</button>';
		echo '<span class="description">' . esc_html__( 'Optional: the flat artwork file (no mock-up, no frame). By default the main product image is used.', 'wallview-ar-for-woocommerce' ) . '</span></p>';
	}

	/**
	 * WallView size on a variation.
	 *
	 * @param int     $loop           Variation index.
	 * @param array   $variation_data Variation data.
	 * @param WP_Post $variation      Variation post.
	 */
	public static function variation_field( $loop, $variation_data, $variation ) {
		$value = get_post_meta( $variation->ID, '_wallview_size', true );
		woocommerce_wp_text_input(
			array(
				'id'            => 'wallview_variation_size_' . $loop,
				'name'          => 'wallview_variation_size[' . $loop . ']',
				'value'         => is_string( $value ) ? $value : '',
				'label'         => __( 'WallView size', 'wallview-ar-for-woocommerce' ),
				'placeholder'   => __( 'e.g. 50 x 70 cm or 12 x 16 in', 'wallview-ar-for-woocommerce' ),
				'desc_tip'      => true,
				'description'   => __( 'Artwork size shown by WallView. Leave empty to use the dimensions or the size attribute of this variation.', 'wallview-ar-for-woocommerce' ),
				'wrapper_class' => 'form-row form-row-full',
			)
		);
	}

	/**
	 * Did WooCommerce send a valid nonce with this product save?
	 *
	 * @return bool
	 */
	private static function nonce_ok() {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonces are not sanitized before verification.
		$meta_nonce = isset( $_POST['woocommerce_meta_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['woocommerce_meta_nonce'] ) ) : '';
		if ( $meta_nonce && wp_verify_nonce( $meta_nonce, 'woocommerce_save_data' ) ) {
			return true;
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonces are not sanitized before verification.
		$ajax_nonce = isset( $_POST['security'] ) ? sanitize_text_field( wp_unslash( $_POST['security'] ) ) : '';
		return $ajax_nonce && wp_verify_nonce( $ajax_nonce, 'save-variations' );
	}

	/**
	 * Reads a posted text field.
	 *
	 * @param string $key Field name.
	 * @return string
	 */
	private static function posted( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked by nonce_ok() before every call.
		return isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
	}

	/**
	 * Saves the WallView tab (WooCommerce saves the product afterwards).
	 *
	 * @param WC_Product $product Product being saved.
	 */
	public static function save_product( $product ) {
		if ( ! $product instanceof WC_Product || ! self::nonce_ok() || ! current_user_can( 'edit_post', $product->get_id() ) ) {
			return;
		}
		$choices = array(
			'_wallview_visibility' => array( '', 'show', 'hide' ),
			'_wallview_type'       => array_merge( array( '' ), WallView_Options::TYPES ),
			'_wallview_unit'       => array( 'cm', 'mm', 'in' ),
			'_wallview_frame'      => array_merge( array( '' ), WallView_Options::FRAMES ),
			'_wallview_mat'        => array( '', 'yes', 'no' ),
		);
		foreach ( $choices as $key => $allowed ) {
			$value = self::posted( $key );
			self::set_meta( $product, $key, in_array( $value, $allowed, true ) ? $value : '' );
		}
		foreach ( array( '_wallview_width', '_wallview_height' ) as $key ) {
			$n = (float) str_replace( ',', '.', self::posted( $key ) );
			self::set_meta( $product, $key, $n > 0 && $n < 100000 ? (string) round( $n, 3 ) : '' );
		}
		self::set_meta( $product, '_wallview_size_outer', 'yes' === self::posted( '_wallview_size_outer' ) ? 'yes' : '' );
		$image_id = absint( self::posted( '_wallview_image_id' ) );
		self::set_meta( $product, '_wallview_image_id', $image_id && wp_attachment_is_image( $image_id ) ? (string) $image_id : '' );
	}

	/**
	 * Saves the WallView size of a variation (WooCommerce saves the variation afterwards).
	 *
	 * @param WC_Product_Variation $variation Variation being saved.
	 * @param int                  $i         Variation index in the posted form.
	 */
	public static function save_variation( $variation, $i ) {
		if ( ! $variation instanceof WC_Product || ! self::nonce_ok() || ! current_user_can( 'edit_post', $variation->get_id() ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonce checked by nonce_ok(); each value is sanitized below.
		$sizes = isset( $_POST['wallview_variation_size'] ) && is_array( $_POST['wallview_variation_size'] ) ? wp_unslash( $_POST['wallview_variation_size'] ) : array();
		$value = isset( $sizes[ $i ] ) ? sanitize_text_field( $sizes[ $i ] ) : '';
		self::set_meta( $variation, '_wallview_size', mb_substr( $value, 0, 60 ) ); // mb_: never cuts a "×" or an accent in two.
	}

	/**
	 * Updates or deletes one meta value.
	 *
	 * @param WC_Product $product Product.
	 * @param string     $key     Meta key.
	 * @param string     $value   Value ('' deletes it).
	 */
	private static function set_meta( $product, $key, $value ) {
		if ( '' === $value ) {
			$product->delete_meta_data( $key );
		} else {
			$product->update_meta_data( $key, $value );
		}
	}
}
