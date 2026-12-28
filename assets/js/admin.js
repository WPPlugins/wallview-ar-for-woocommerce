/* WallView AR for WooCommerce: artwork picture chooser in the product WallView tab (WordPress media library). */
( function ( $ ) {
	'use strict';
	var t = window.wallviewAdmin || {};
	var frame = null;

	$( document ).on( 'click', '.wallview-image-choose', function ( e ) {
		e.preventDefault();
		var field = $( this ).closest( '.wallview-image-field' );
		if ( ! window.wp || ! window.wp.media ) {
			return;
		}
		if ( ! frame ) {
			frame = window.wp.media( {
				title: t.title,
				button: { text: t.button },
				library: { type: 'image' },
				multiple: false
			} );
		}
		frame.off( 'select' ).on( 'select', function () {
			var a = frame.state().get( 'selection' ).first().toJSON();
			var thumb = a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url;
			field.find( '#_wallview_image_id' ).val( a.id ).trigger( 'change' );
			field.find( '.wallview-image-preview' ).attr( 'src', thumb ).prop( 'hidden', false );
			field.find( '.wallview-image-remove' ).prop( 'hidden', false );
		} );
		frame.open();
	} );

	$( document ).on( 'click', '.wallview-image-remove', function ( e ) {
		e.preventDefault();
		var field = $( this ).closest( '.wallview-image-field' );
		field.find( '#_wallview_image_id' ).val( '' ).trigger( 'change' );
		field.find( '.wallview-image-preview' ).removeAttr( 'src' ).prop( 'hidden', true );
		$( this ).prop( 'hidden', true );
	} );
} )( window.jQuery );
