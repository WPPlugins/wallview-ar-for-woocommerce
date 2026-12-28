<?php
/**
 * General settings: defaults, reading and validation.
 *
 * @package WallView
 */

defined( 'ABSPATH' ) || exit;

/**
 * Reads the WallView options (stored by WooCommerce > Settings > WallView).
 */
class WallView_Options {

	/**
	 * Artwork types: poster (print, frame and mat allowed), canvas (gallery wrap), photo frame (always framed).
	 */
	const TYPES = array( 'poster', 'canvas', 'photoframe' );

	/**
	 * Frame styles (same colours as the WallView engine).
	 */
	const FRAMES = array( 'none', 'black', 'white', 'oak' );

	/**
	 * Button positions on the single product page.
	 */
	const POSITIONS = array( 'after_form', 'before_form', 'meta', 'manual' );

	/**
	 * Default values of every option (option name => value).
	 *
	 * @return array<string,string>
	 */
	public static function defaults() {
		return array(
			'wallview_scope'          => 'auto',
			'wallview_position'       => 'after_form',
			'wallview_button_text'    => '',
			'wallview_button_bg'      => '#111111',
			'wallview_button_fg'      => '#ffffff',
			'wallview_show_size'      => 'yes',
			'wallview_default_type'   => 'poster',
			'wallview_default_frame'  => 'none',
			'wallview_default_mat'    => 'no',
			'wallview_frame_width'    => '2.2',
			'wallview_mat_width'      => '5',
			'wallview_shopper_choice' => 'yes',
			'wallview_units'          => 'product',
			'wallview_use_dimensions' => 'yes',
			'wallview_ios_mode'       => 'wall',
		);
	}

	/**
	 * Returns one option, falling back to its default.
	 *
	 * @param string $name Option name (with the wallview_ prefix).
	 * @return string
	 */
	public static function get( $name ) {
		$defaults = self::defaults();
		$default  = isset( $defaults[ $name ] ) ? $defaults[ $name ] : '';
		$value    = get_option( $name, $default );
		return is_scalar( $value ) ? (string) $value : $default;
	}

	/**
	 * Option restricted to a list of allowed values.
	 *
	 * @param string   $name    Option name.
	 * @param string[] $allowed Allowed values.
	 * @return string
	 */
	public static function choice( $name, $allowed ) {
		$value = self::get( $name );
		if ( in_array( $value, $allowed, true ) ) {
			return $value;
		}
		$defaults = self::defaults();
		return $defaults[ $name ];
	}

	/**
	 * Numeric option clamped to a range.
	 *
	 * @param string $name Option name.
	 * @param float  $min  Minimum.
	 * @param float  $max  Maximum.
	 * @return float
	 */
	public static function number( $name, $min, $max ) {
		$value = (float) str_replace( ',', '.', self::get( $name ) );
		if ( $value < $min || $value > $max ) {
			$defaults = self::defaults();
			$value    = (float) $defaults[ $name ];
		}
		return $value;
	}

	/**
	 * Colour option (hex), falling back to the default.
	 *
	 * @param string $name Option name.
	 * @return string
	 */
	public static function color( $name ) {
		$value = sanitize_hex_color( self::get( $name ) );
		if ( ! $value ) {
			$defaults = self::defaults();
			$value    = $defaults[ $name ];
		}
		return $value;
	}

	/**
	 * Checkbox option.
	 *
	 * @param string $name Option name.
	 * @return bool
	 */
	public static function yes( $name ) {
		return 'yes' === self::get( $name );
	}

	/**
	 * Button text (translated default when the merchant left it empty).
	 *
	 * @return string
	 */
	public static function button_text() {
		$text = trim( self::get( 'wallview_button_text' ) );
		return '' !== $text ? $text : __( 'View on your wall', 'wallview-ar-for-woocommerce' );
	}
}
