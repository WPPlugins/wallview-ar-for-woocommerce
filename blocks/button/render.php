<?php
/**
 * Server rendering of the wallview/button block.
 *
 * @package WallView
 *
 * @var array    $attributes Block attributes.
 * @var WP_Block $block      Block instance.
 */

defined( 'ABSPATH' ) || exit;

$wallview_product_id = ! empty( $attributes['productId'] ) ? absint( $attributes['productId'] ) : 0;
if ( ! $wallview_product_id && isset( $block->context['postId'] ) ) {
	$wallview_product_id = absint( $block->context['postId'] );
}
if ( ! $wallview_product_id ) {
	$wallview_product_id = absint( get_the_ID() );
}
if ( $wallview_product_id && class_exists( 'WallView_Frontend' ) ) {
	WallView_Frontend::print_button( $wallview_product_id, array( 'wrapper' => get_block_wrapper_attributes( array( 'class' => 'wallview-wrap' ) ) ) );
}
