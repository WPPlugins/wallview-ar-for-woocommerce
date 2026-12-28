/* WallView button block: editor preview only. The real button is rendered by PHP (render.php). No build step. */
( function ( blocks, element, blockEditor, i18n ) {
	'use strict';
	var el = element.createElement;
	var __ = i18n.__;

	blocks.registerBlockType( 'wallview/button', {
		edit: function () {
			var props = blockEditor.useBlockProps( { className: 'wallview-block-preview' } );
			return el(
				'div',
				props,
				el( 'span', { className: 'wallview-block-preview__button' }, __( 'View on your wall', 'wallview-ar-for-woocommerce' ) ),
				el( 'span', { className: 'wallview-block-preview__note' }, __( 'Shown on products that have a picture and a size.', 'wallview-ar-for-woocommerce' ) )
			);
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.i18n );
