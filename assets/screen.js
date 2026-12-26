/* Settings → Site Notice: saves the form through the REST route and shows the three states. */
( function () {
	'use strict';

	var ORDER = [ 'message', 'link_url', 'link_label', 'start', 'end', 'hide_pages' ];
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
		return form.elements[ name ] || document.getElementById( 'perfnotice-' + name );
	}

	function notice( kind, text ) {
		var box = document.createElement( 'div' );
		var p = document.createElement( 'p' );
		box.className = 'notice notice-' + kind + ' inline';
		p.textContent = text;
		box.appendChild( p );
		status.replaceChildren( box );
	}

	// "Hide on these pages" (F10): the chosen list, the Front page box and the search.
	var list = document.getElementById( 'perfnotice-pages-list' );
	var empty = document.getElementById( 'perfnotice-pages-empty' );
	var front = document.getElementById( 'perfnotice-hide_front' );
	var search = document.getElementById( 'perfnotice-pages-search' );
	var results = document.getElementById( 'perfnotice-pages-results' );
	var titles = {};

	function pageIds() {
		var ids = [];
		if ( ! list ) {
			return ids;
		}
		if ( front && front.checked ) {
			ids.push( 0 );
		}
		list.querySelectorAll( 'li' ).forEach( function ( li ) {
			ids.push( parseInt( li.getAttribute( 'data-id' ), 10 ) );
		} );
		return ids;
	}

	function syncEmpty() {
		empty.hidden = list.children.length > 0;
	}

	function pageItem( id, missing ) {
		var li = document.createElement( 'li' );
		var span = document.createElement( 'span' );
		li.setAttribute( 'data-id', id );
		if ( missing || ! titles[ id ] ) {
			span.textContent = i18n.sprintf( i18n.__( 'Missing (ID %s). It will be removed when you save.', 'performant-site-notice' ), id );
			li.appendChild( span );
			return li;
		}
		span.textContent = titles[ id ].title + ' ';
		var em = document.createElement( 'em' );
		em.textContent = '(' + titles[ id ].type + ')';
		var remove = document.createElement( 'button' );
		remove.type = 'button';
		remove.className = 'button-link perfnotice-remove';
		remove.textContent = i18n.__( 'Remove', 'performant-site-notice' );
		remove.setAttribute( 'aria-label', i18n.sprintf( i18n.__( 'Remove %s', 'performant-site-notice' ), titles[ id ].title ) );
		li.appendChild( span );
		li.appendChild( em );
		li.appendChild( document.createTextNode( ' ' ) );
		li.appendChild( remove );
		return li;
	}

	// Redraw from the saved answer, so an entry the server dropped disappears.
	function drawPages( values ) {
		if ( ! list || ! Array.isArray( values.hide_pages ) ) {
			return;
		}
		var missing = values.hide_pages_missing || [];
		list.replaceChildren();
		values.hide_pages.forEach( function ( id ) {
			if ( id > 0 ) {
				list.appendChild( pageItem( id, missing.indexOf( id ) !== -1 ) );
			}
		} );
		front.checked = values.hide_pages.indexOf( 0 ) !== -1;
		syncEmpty();
		results.replaceChildren();
	}

	if ( list ) {
		list.querySelectorAll( 'li[data-title]' ).forEach( function ( li ) {
			titles[ li.getAttribute( 'data-id' ) ] = { title: li.getAttribute( 'data-title' ), type: li.getAttribute( 'data-type' ) };
		} );
		list.addEventListener( 'click', function ( event ) {
			var li = event.target.closest && event.target.closest( 'li' );
			if ( li && event.target.closest( '.perfnotice-remove' ) ) {
				li.remove();
				syncEmpty();
				search.focus();
			}
		} );

		var timer = null;
		var request = 0;
		var typeLabels = {
			page: i18n.__( 'Page', 'performant-site-notice' ),
			post: i18n.__( 'Post', 'performant-site-notice' )
		};

		var showResults = function ( found ) {
			var chosen = pageIds();
			results.replaceChildren();
			if ( ! found.length ) {
				var none = document.createElement( 'li' );
				none.textContent = i18n.__( 'Nothing found.', 'performant-site-notice' );
				results.appendChild( none );
				return;
			}
			found.forEach( function ( hit ) {
				var li = document.createElement( 'li' );
				var type = typeLabels[ hit.subtype ] || hit.subtype;
				var title = hit.title || i18n.__( '(no title)', 'performant-site-notice' );
				li.appendChild( document.createTextNode( title + ' (' + type + ') ' ) );
				if ( chosen.indexOf( hit.id ) !== -1 ) {
					li.appendChild( document.createTextNode( i18n.__( 'Added', 'performant-site-notice' ) ) );
				} else {
					var add = document.createElement( 'button' );
					add.type = 'button';
					add.className = 'button-link';
					add.textContent = i18n.__( 'Add', 'performant-site-notice' );
					add.setAttribute( 'aria-label', i18n.sprintf( i18n.__( 'Add %s', 'performant-site-notice' ), title ) );
					add.addEventListener( 'click', function () {
						titles[ hit.id ] = { title: title, type: type };
						list.appendChild( pageItem( hit.id, false ) );
						syncEmpty();
						li.replaceChildren( document.createTextNode( title + ' (' + type + ') ' + i18n.__( 'Added', 'performant-site-notice' ) ) );
					} );
					li.appendChild( add );
				}
				results.appendChild( li );
			} );
		};

		search.addEventListener( 'keydown', function ( event ) {
			if ( event.key === 'Enter' ) {
				event.preventDefault(); // Enter must not save the form.
			}
		} );
		search.addEventListener( 'input', function () {
			var text = search.value.trim();
			clearTimeout( timer );
			if ( text.length < 2 ) {
				results.replaceChildren();
				return;
			}
			timer = setTimeout( function () {
				var mine = ++request;
				var path = '/wp/v2/search?type=post&subtype=page,post&per_page=10&search=' + encodeURIComponent( text );
				window.wp.apiFetch( { path: path } ).then( function ( found ) {
					if ( mine === request ) {
						showResults( found );
					}
				} ).catch( function () {
					if ( mine === request ) {
						results.replaceChildren();
					}
				} );
			}, 300 );
		} );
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
		data.hide_pages = pageIds();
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
		drawPages( values );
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
