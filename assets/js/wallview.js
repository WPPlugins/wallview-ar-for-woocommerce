/* WallView AR for WooCommerce: store front loader.
 * Small and dependency-free. The 3D viewer (ES module), three.js and model-viewer are downloaded from the plugin
 * folder only when the shopper taps the button. Follows the chosen variation (WooCommerce "found_variation"
 * event when jQuery is there, and the attribute fields of the form otherwise). */
( function () {
	'use strict';

	var S = window.wallviewSettings || {};
	var T = S.i18n || {};
	var viewerModule = null;
	var dialog = null;
	var lastButton = null;

	function config( btn ) {
		if ( btn._wallview === undefined ) {
			try {
				btn._wallview = JSON.parse( btn.getAttribute( 'data-wallview' ) || 'null' );
			} catch ( e ) {
				btn._wallview = null;
			}
		}
		return btn._wallview;
	}

	function buttons() {
		return Array.prototype.slice.call( document.querySelectorAll( '.wallview-button[data-wallview]' ) );
	}

	function byId( cfg, id ) {
		id = parseInt( id, 10 );
		for ( var i = 0; i < cfg.variations.length; i++ ) {
			if ( cfg.variations[ i ].id === id ) {
				return cfg.variations[ i ];
			}
		}
		return null;
	}

	// The add-to-cart form of the product (same product id first).
	function formOf( cfg ) {
		var forms = document.querySelectorAll( 'form.variations_form, form.cart' );
		for ( var i = 0; i < forms.length; i++ ) {
			if ( String( forms[ i ].getAttribute( 'data-product_id' ) ) === String( cfg.productId ) ) {
				return forms[ i ];
			}
		}
		return document.querySelector( 'form.variations_form' ) || document.querySelector( 'form.cart' );
	}

	function fieldValue( form, name ) {
		var els = form.querySelectorAll( '[name]' );
		for ( var i = 0; i < els.length; i++ ) {
			var el = els[ i ];
			if ( el.getAttribute( 'name' ) !== name ) {
				continue;
			}
			if ( el.type === 'radio' || el.type === 'checkbox' ) {
				if ( el.checked ) {
					return el.value;
				}
			} else {
				return el.value;
			}
		}
		return '';
	}

	// Variation matching the attribute fields of the form (works with any variation form markup).
	function matchAttributes( cfg, form ) {
		var keys = {};
		cfg.variations.forEach( function ( v ) {
			Object.keys( v.attrs || {} ).forEach( function ( k ) {
				keys[ k ] = true;
			} );
		} );
		var chosen = {};
		var names = Object.keys( keys );
		for ( var i = 0; i < names.length; i++ ) {
			chosen[ names[ i ] ] = fieldValue( form, names[ i ] );
			if ( ! chosen[ names[ i ] ] ) {
				return null;
			}
		}
		for ( var j = 0; j < cfg.variations.length; j++ ) {
			var v = cfg.variations[ j ];
			var ok = Object.keys( v.attrs || {} ).every( function ( k ) {
				return v.attrs[ k ] === '' || v.attrs[ k ] === chosen[ k ];
			} );
			if ( ok ) {
				return v;
			}
		}
		return null;
	}

	// Variation chosen by the shopper, or null.
	function selectedVariation( btn ) {
		var cfg = config( btn );
		if ( ! cfg || ! cfg.variations || ! cfg.variations.length ) {
			return null;
		}
		if ( btn._wallviewVariation ) {
			var fromEvent = byId( cfg, btn._wallviewVariation );
			if ( fromEvent ) {
				return fromEvent;
			}
		}
		var form = formOf( cfg );
		if ( ! form ) {
			return null;
		}
		var input = form.querySelector( 'input[name="variation_id"]' );
		var fromInput = input && input.value ? byId( cfg, input.value ) : null;
		return fromInput || matchAttributes( cfg, form );
	}

	// Size shown on the button: chosen variation, else the product size, else the first variation with a size.
	function currentSize( btn ) {
		var cfg = config( btn );
		var v = selectedVariation( btn );
		if ( v && v.size ) {
			return v.size;
		}
		if ( cfg.size ) {
			return cfg.size;
		}
		for ( var i = 0; i < ( cfg.variations || [] ).length; i++ ) {
			if ( cfg.variations[ i ].size ) {
				return cfg.variations[ i ].size;
			}
		}
		return null;
	}

	function refresh( btn ) {
		var label = btn.querySelector( '.wallview-button-size' );
		var s = currentSize( btn );
		if ( label && s ) {
			label.textContent = s.label;
		}
		btn.setAttribute( 'data-wallview-variation', ( selectedVariation( btn ) || {} ).id || '' );
	}

	function refreshAll( variationId, productId ) {
		buttons().forEach( function ( btn ) {
			var cfg = config( btn );
			if ( ! cfg ) {
				return;
			}
			if ( productId && String( cfg.productId ) !== String( productId ) ) {
				return;
			}
			if ( variationId !== undefined ) {
				btn._wallviewVariation = variationId;
			}
			refresh( btn );
		} );
	}

	// ---------- dialog ----------
	function ensureDialog() {
		if ( dialog ) {
			return dialog;
		}
		var el = document.createElement( 'dialog' );
		el.className = 'wallview-dialog';
		el.setAttribute( 'aria-label', T.dialogLabel || 'WallView' );
		var inner = document.createElement( 'div' );
		inner.className = 'wallview-dialog-inner';
		var closeBtn = document.createElement( 'button' );
		closeBtn.type = 'button';
		closeBtn.className = 'wallview-close';
		closeBtn.setAttribute( 'aria-label', T.close || 'Close' );
		var closeIcon = document.createElement( 'span' );
		closeIcon.setAttribute( 'aria-hidden', 'true' );
		closeIcon.textContent = '×';
		closeBtn.appendChild( closeIcon );
		var body = document.createElement( 'div' );
		body.className = 'wallview-dialog-body';
		inner.appendChild( closeBtn );
		inner.appendChild( body );
		el.appendChild( inner );
		document.body.appendChild( el );
		closeBtn.addEventListener( 'click', close );
		el.addEventListener( 'cancel', function ( e ) {
			e.preventDefault();
			close();
		} );
		el.addEventListener( 'click', function ( e ) {
			if ( e.target === el ) {
				close();
			}
		} );
		dialog = { el: el, body: body };
		return dialog;
	}

	function close() {
		if ( ! dialog ) {
			return;
		}
		if ( viewerModule ) {
			viewerModule.then( function ( m ) {
				if ( m.close ) {
					m.close();
				}
			} );
		}
		if ( dialog.el.open && dialog.el.close ) {
			dialog.el.close();
		}
		dialog.el.removeAttribute( 'open' );
		document.documentElement.classList.remove( 'wallview-open' );
		if ( lastButton ) {
			lastButton.focus();
		}
	}

	function open( btn ) {
		var cfg = config( btn );
		if ( ! cfg ) {
			return;
		}
		lastButton = btn;
		var d = ensureDialog();
		d.body.innerHTML = '';
		var p = document.createElement( 'p' );
		p.className = 'wallview-loading';
		p.textContent = T.loading || '';
		d.body.appendChild( p );
		document.documentElement.classList.add( 'wallview-open' );
		if ( d.el.showModal ) {
			if ( ! d.el.open ) {
				d.el.showModal();
			}
		} else {
			d.el.setAttribute( 'open', '' );
		}
		var v = selectedVariation( btn );
		viewerModule = viewerModule || import( S.viewerUrl );
		viewerModule.then( function ( m ) {
			return m.open( d.body, cfg, {
				variationId: v ? v.id : null,
				form: formOf( cfg ),
				settings: S
			} );
		} ).catch( function ( e ) {
			d.body.innerHTML = '';
			var err = document.createElement( 'p' );
			err.className = 'wallview-status wallview-warn';
			err.textContent = T.modelError || 'Error';
			d.body.appendChild( err );
			if ( window.console ) {
				window.console.error( 'WallView', e );
			}
		} );
	}

	// ---------- events ----------
	document.addEventListener( 'click', function ( e ) {
		var btn = e.target && e.target.closest ? e.target.closest( '.wallview-button[data-wallview]' ) : null;
		if ( btn ) {
			e.preventDefault();
			open( btn );
		}
	} );

	// Any variation form: native change events on the attribute fields.
	document.addEventListener( 'change', function ( e ) {
		var name = e.target && e.target.getAttribute ? e.target.getAttribute( 'name' ) || '' : '';
		if ( name.indexOf( 'attribute_' ) === 0 ) {
			window.setTimeout( function () {
				refreshAll();
			}, 0 );
		}
	}, true );

	function bindJQuery() {
		var $ = window.jQuery;
		if ( ! $ ) {
			return;
		}
		$( document.body ).on( 'found_variation', 'form.variations_form', function ( e, variation ) {
			refreshAll( variation && variation.variation_id ? variation.variation_id : null, this.getAttribute( 'data-product_id' ) );
		} );
		$( document.body ).on( 'reset_data', 'form.variations_form', function () {
			refreshAll( null, this.getAttribute( 'data-product_id' ) );
		} );
	}

	function start() {
		bindJQuery();
		buttons().forEach( refresh );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
}() );
