<?php
/**
 * Artwork size detection.
 *
 * Order (most specific first):
 *  - variation: its WallView size, its own WooCommerce width x height, its size attribute;
 *  - product: its WallView size, its WooCommerce width x height, a single-value size attribute.
 * The size is the ARTWORK size; frame and mat are added around it (unless "size includes the frame" is ticked).
 *
 * @package WallView
 */

defined( 'ABSPATH' ) || exit;

/**
 * Size parsing and lookup.
 */
class WallView_Sizes {

	/**
	 * ISO paper sizes in cm (portrait), same table as the JavaScript engine.
	 */
	const PAPER = array(
		'A0' => array( 84.1, 118.9 ),
		'A1' => array( 59.4, 84.1 ),
		'A2' => array( 42, 59.4 ),
		'A3' => array( 29.7, 42 ),
		'A4' => array( 21, 29.7 ),
		'A5' => array( 14.8, 21 ),
		'A6' => array( 10.5, 14.8 ),
		'B1' => array( 70.7, 100 ),
		'B2' => array( 50, 70.7 ),
	);

	/**
	 * Smallest and largest accepted side, in cm (anything else is ignored as a mistake).
	 */
	const MIN_CM = 1;
	const MAX_CM = 1000;

	/**
	 * Parses a size written like a product page: "50x70", "30 x 40 cm", "12 x 16 in", '18" x 24"', "29,7 x 42", "A3".
	 * PHP port of parseSize() of the JavaScript engine (assets/js/engine/sizes.js): keep both in sync.
	 *
	 * @param string    $text     Text to read.
	 * @param bool|null $portrait Orientation for paper sizes (A3...): true portrait, false landscape, null unknown.
	 * @return array{w: float, h: float, unit: string}|null Size in cm and the unit it was written in ("cm" or "in").
	 */
	public static function parse( $text, $portrait = null ) {
		if ( ! is_scalar( $text ) || '' === trim( (string) $text ) ) {
			return null;
		}
		$s = str_replace( ',', '.', (string) $text );
		$s = preg_replace( '/[″"]/u', ' in ', $s );
		if ( preg_match( "/(\d+(?:\.\d+)?)\s*(cm|mm|in|inch|inches|'')?\s*[x×X\*]\s*(\d+(?:\.\d+)?)\s*(cm|mm|in|inch|inches)?/u", $s, $m ) ) {
			$a    = (float) $m[1];
			$b    = (float) $m[3];
			$unit = strtolower( ! empty( $m[4] ) ? $m[4] : ( ! empty( $m[2] ) ? $m[2] : '' ) );
			if ( 'mm' === $unit ) {
				$k = 0.1;
			} elseif ( 0 === strpos( $unit, 'in' ) || "''" === $unit ) {
				$k = 2.54;
			} elseif ( '' === $unit && max( $a, $b ) <= 60 && preg_match( '/\bin\b|inch/i', $s ) ) {
				$k = 2.54;
			} else {
				$k = 1;
			}
			return self::valid( $a * $k, $b * $k, 2.54 === $k ? 'in' : 'cm' );
		}
		if ( preg_match( '/\b([AB]\d)\b/', strtoupper( $s ), $p ) && isset( self::PAPER[ $p[1] ] ) ) {
			$d = self::PAPER[ $p[1] ];
			return false === $portrait ? self::valid( $d[1], $d[0], 'cm' ) : self::valid( $d[0], $d[1], 'cm' );
		}
		return null;
	}

	/**
	 * Keeps a size only when both sides are plausible.
	 *
	 * @param float  $w    Width in cm.
	 * @param float  $h    Height in cm.
	 * @param string $unit Unit it was written in.
	 * @return array{w: float, h: float, unit: string}|null
	 */
	public static function valid( $w, $h, $unit ) {
		$w = round( (float) $w, 3 );
		$h = round( (float) $h, 3 );
		if ( $w < self::MIN_CM || $h < self::MIN_CM || $w > self::MAX_CM || $h > self::MAX_CM ) {
			return null;
		}
		return array(
			'w'    => $w,
			'h'    => $h,
			'unit' => 'in' === $unit ? 'in' : 'cm',
		);
	}

	/**
	 * WallView size typed on a product (width, height, unit).
	 *
	 * @param WC_Product $product Product.
	 * @return array|null
	 */
	public static function from_wallview_fields( $product ) {
		$w    = (float) $product->get_meta( '_wallview_width', true );
		$h    = (float) $product->get_meta( '_wallview_height', true );
		$unit = (string) $product->get_meta( '_wallview_unit', true );
		if ( $w <= 0 || $h <= 0 ) {
			return null;
		}
		$k = 'in' === $unit ? 2.54 : ( 'mm' === $unit ? 0.1 : 1 );
		$s = self::valid( $w * $k, $h * $k, 'in' === $unit ? 'in' : 'cm' );
		if ( $s ) {
			$s['label']  = self::label( $s );
			$s['source'] = 'wallview';
		}
		return $s;
	}

	/**
	 * WooCommerce width x height of a product or variation, converted to cm.
	 *
	 * @param WC_Product $product Product or variation.
	 * @param string     $context "edit" = only the variation's own values, "view" = inherited from the parent.
	 * @return array|null
	 */
	public static function from_wc_dimensions( $product, $context = 'view' ) {
		if ( ! WallView_Options::yes( 'wallview_use_dimensions' ) ) {
			return null;
		}
		$w = $product->get_width( $context );
		$h = $product->get_height( $context );
		if ( '' === (string) $w || '' === (string) $h || (float) $w <= 0 || (float) $h <= 0 ) {
			return null;
		}
		$store_unit = (string) get_option( 'woocommerce_dimension_unit', 'cm' );
		$s          = self::valid( wc_get_dimension( (float) $w, 'cm' ), wc_get_dimension( (float) $h, 'cm' ), in_array( $store_unit, array( 'in', 'yd' ), true ) ? 'in' : 'cm' );
		if ( $s ) {
			$s['label']  = self::label( $s );
			$s['source'] = 'dimensions';
		}
		return $s;
	}

	/**
	 * Is this attribute name a size attribute ("Size", "pa_taille", "Format", "Dimensions"...)?
	 *
	 * @param string $name Attribute name or label.
	 * @return bool
	 */
	public static function is_size_attribute( $name ) {
		return (bool) preg_match( '/size|taille|format|dimension|gr(ö|o|oe)(ss|ß)e|tama(ñ|n)o|formato|misura|maat|rozmiar|tamanho/iu', (string) $name );
	}

	/**
	 * Size given by the attributes of a variation.
	 *
	 * @param WC_Product_Variation $variation Variation.
	 * @param bool|null            $portrait  Image orientation.
	 * @return array|null Size with "attribute" = the form field name (attribute_pa_size...).
	 */
	public static function from_variation_attributes( $variation, $portrait ) {
		$attributes = $variation->get_variation_attributes();
		foreach ( array( true, false ) as $size_like_first ) {
			foreach ( $attributes as $key => $value ) {
				if ( '' === (string) $value ) {
					continue;
				}
				$taxonomy = substr( $key, 10 ); // Strips "attribute_".
				$label    = wc_attribute_label( $taxonomy );
				if ( $size_like_first !== ( self::is_size_attribute( $taxonomy ) || self::is_size_attribute( $label ) ) ) {
					continue;
				}
				$text = $value;
				if ( taxonomy_exists( $taxonomy ) ) {
					$term = get_term_by( 'slug', $value, $taxonomy );
					$text = $term && ! is_wp_error( $term ) ? $term->name : $value;
				}
				$s = self::parse( $text, $portrait );
				if ( $s ) {
					$s['label']     = wp_strip_all_tags( $text );
					$s['source']    = 'attribute';
					$s['attribute'] = $key;
					return $s;
				}
			}
		}
		return null;
	}

	/**
	 * Size given by a product attribute that has exactly one value ("Size: 50 x 70 cm" on a simple product).
	 *
	 * @param WC_Product $product  Product.
	 * @param bool|null  $portrait Image orientation.
	 * @return array|null
	 */
	public static function from_product_attributes( $product, $portrait ) {
		$attributes = $product->get_attributes();
		foreach ( array( true, false ) as $size_like_first ) {
			foreach ( $attributes as $attribute ) {
				if ( ! is_object( $attribute ) || ! method_exists( $attribute, 'get_name' ) ) {
					continue;
				}
				$name = $attribute->get_name();
				if ( $size_like_first !== ( self::is_size_attribute( $name ) || self::is_size_attribute( wc_attribute_label( $name ) ) ) ) {
					continue;
				}
				$values = $attribute->is_taxonomy() ? wc_get_product_terms( $product->get_id(), $name, array( 'fields' => 'names' ) ) : $attribute->get_options();
				if ( ! is_array( $values ) || 1 !== count( $values ) ) {
					continue;
				}
				$text = (string) reset( $values );
				$s    = self::parse( $text, $portrait );
				if ( $s ) {
					$s['label']  = wp_strip_all_tags( $text );
					$s['source'] = 'attribute';
					return $s;
				}
			}
		}
		return null;
	}

	/**
	 * Size of a product (simple product, or the fallback of a variable product).
	 *
	 * @param WC_Product $product        Product.
	 * @param bool|null  $portrait       Image orientation.
	 * @param bool       $use_attributes Also read a single-value attribute.
	 * @return array|null
	 */
	public static function for_product( $product, $portrait, $use_attributes = true ) {
		$s = self::from_wallview_fields( $product );
		if ( ! $s ) {
			$s = self::from_wc_dimensions( $product, 'view' );
		}
		if ( ! $s && $use_attributes ) {
			$s = self::from_product_attributes( $product, $portrait );
		}
		return $s;
	}

	/**
	 * Size of a variation (falls back on the parent product).
	 *
	 * @param WC_Product_Variation $variation Variation.
	 * @param WC_Product           $parent    Parent product.
	 * @param bool|null            $portrait  Image orientation.
	 * @return array|null
	 */
	public static function for_variation( $variation, $parent, $portrait ) {
		$text = (string) $variation->get_meta( '_wallview_size', true );
		if ( '' !== $text ) {
			$s = self::parse( $text, $portrait );
			if ( $s ) {
				$s['label']  = wp_strip_all_tags( $text );
				$s['source'] = 'wallview';
				return $s;
			}
		}
		$s = self::from_wc_dimensions( $variation, 'edit' );
		if ( ! $s ) {
			$s = self::from_variation_attributes( $variation, $portrait );
		}
		if ( ! $s ) {
			$s = self::for_product( $parent, $portrait, false );
		}
		return $s;
	}

	/**
	 * Human label of a size in the unit it was written in ("50 × 70 cm", "12 × 16 in").
	 *
	 * @param array $s Size.
	 * @return string
	 */
	public static function label( $s ) {
		$k = 'in' === $s['unit'] ? 2.54 : 1;
		return self::num( $s['w'] / $k ) . ' × ' . self::num( $s['h'] / $k ) . ' ' . $s['unit'];
	}

	/**
	 * Number with at most one decimal, without a trailing ".0".
	 *
	 * @param float $n Number.
	 * @return string
	 */
	public static function num( $n ) {
		$r = round( (float) $n, 1 );
		return ( floor( $r ) === $r ) ? (string) (int) $r : (string) $r;
	}
}
