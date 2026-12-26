/* Settings → Site Notice: saves the form through the REST route and shows the three states. */
( function () {
	'use strict';

	var ORDER = [ 'message', 'link_url', 'link_label', 'start', 'end' ];
	var TEXT = [ 'message', 'link_url', 'link_label', 'start', 'end' ];
	var FLAGS = [ 'hide_on_cart_checkout', 'keep_data' ];
	var form = document.getElementById( 'perfnotice-form' );
	var status = document.getElementById( 'perfnotice-status' );
	// wp-i18n is declared as a dependency, so this guard is only a fallback; it keeps the screen working if it is missing.
	var i18n = window.wp && window.wp.i18n ? window.wp.i18n : {
		__: function ( s ) { return s; },
		sprintf: function ( s, v ) { return s.replace( '%s', v ); }
	};

	// Copy diagnostics: the button stays hidden without the clipboard; the read-only block still works.
	var copy = document.getElementById( 'perfnotice-copy' );
	var block = document.getElementById( 'perfnotice-diagnostics' );
	if ( copy && block && navigator.clipboard ) {
		copy.hidden = false;
		copy.addEventListener( 'click', function () {
			navigator.clipboard.writeText( block.value ).then( function () {
				if ( status ) {
					status.textContent = i18n.__( 'Copied.', 'performant-site-notice' );
				}
			} );
		} );
	}

	if ( ! form || ! status || ! window.wp || ! window.wp.apiFetch ) {
		return;
	}

	function field( name ) {
		return form.elements[ name ];
	}

	function notice( kind, text ) {
		var box = document.createElement( 'div' );
		var p = document.createElement( 'p' );
		box.className = 'notice notice-' + kind + ' inline';
		p.textContent = text;
		box.appendChild( p );
		status.replaceChildren( box );
	}

	function clearErrors() {
		status.replaceChildren();
		ORDER.forEach( function ( name ) {
			var input = field( name );
			var old = document.getElementById( 'perfnotice-' + name + '-error' );
			if ( old ) {
				old.remove();
			}
			if ( input ) {
				input.removeAttribute( 'aria-invalid' );
				input.removeAttribute( 'aria-describedby' );
			}
		} );
	}

	function body() {
		var data = {};
		TEXT.forEach( function ( name ) {
			data[ name ] = field( name ).value;
		} );
		FLAGS.forEach( function ( name ) {
			if ( field( name ) ) {
				data[ name ] = field( name ).checked;
			}
		} );
		return data;
	}

	function refill( values ) {
		TEXT.forEach( function ( name ) {
			if ( typeof values[ name ] === 'string' ) {
				field( name ).value = values[ name ];
			} else if ( values[ name ] == null ) {
				field( name ).value = '';
			}
		} );
		FLAGS.forEach( function ( name ) {
			if ( field( name ) && typeof values[ name ] === 'boolean' ) {
				field( name ).checked = values[ name ];
			}
		} );
	}

	// The server's own rendering (Admin Preview): same markup and filtering as the front end.
	function preview( html ) {
		var box = document.getElementById( 'perfnotice-preview' );
		if ( box && typeof html === 'string' ) {
			box.innerHTML = html;
		}
	}

	function saved( values ) {
		var text = i18n.__( 'Notice saved.', 'performant-site-notice' );
		if ( values.state === 'scheduled' ) {
			text += ' ' + i18n.sprintf( i18n.__( 'It will show from %s.', 'performant-site-notice' ), values.start );
		} else if ( values.state === 'ended' ) {
			text += ' ' + i18n.__( "Its end date has passed, so it isn't shown.", 'performant-site-notice' );
		} else if ( values.state === 'empty' ) {
			text += ' ' + i18n.__( 'There is no message, so nothing is shown.', 'performant-site-notice' );
		}
		refill( values );
		preview( values.preview );
		notice( 'success', text );
	}

	function fieldErrors( err ) {
		var list = [ err ].concat( err.additional_errors || [] );
		var first = null;
		var seen = {};
		list.forEach( function ( e ) {
			var name = e && e.data && e.data.field;
			var input = name && field( name );
			if ( ! input || seen[ name ] ) {
				return;
			}
			seen[ name ] = true;
			var p = document.createElement( 'p' );
			p.className = 'description';
			p.id = 'perfnotice-' + name + '-error';
			p.textContent = e.message;
			input.setAttribute( 'aria-invalid', 'true' );
			input.setAttribute( 'aria-describedby', p.id );
			input.parentNode.appendChild( p );
		} );
		ORDER.some( function ( name ) {
			if ( seen[ name ] ) {
				first = field( name );
			}
			return !! first;
		} );
		notice( 'error', i18n.__( 'Nothing was saved. Fix the fields marked below.', 'performant-site-notice' ) );
		if ( first ) {
			first.focus();
		}
	}

	function failed( err ) {
		var text = err && err.code === 'perfnotice_save_failed' && err.message ? err.message : i18n.__( 'The notice could not be saved. Nothing was changed.', 'performant-site-notice' );
		notice( 'error', text );
	}

	form.addEventListener( 'submit', function ( event ) {
		var button = form.querySelector( '[type="submit"]' );
		event.preventDefault();
		clearErrors();
		button.disabled = true;
		window.wp.apiFetch( { path: '/performant-notice/v1/settings', method: 'POST', data: body() } )
			.then( saved )
			.catch( function ( err ) {
				if ( err && err.data && err.data.status === 400 && err.data.field ) {
					fieldErrors( err );
				} else {
					failed( err );
				}
			} )
			.then( function () {
				button.disabled = false;
			} );
	} );
}() );
