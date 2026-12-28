/* "What visitors see" (SPEC F12). Runs only when the button is pressed; reads one page in this browser. */
( function () {
	'use strict';
	var data = window.perfnoticeVisitorCheck;
	var button = document.getElementById( 'perfnotice-check' );
	var input = document.getElementById( 'perfnotice-check-path' );
	var out = document.getElementById( 'perfnotice-check-result' );
	if ( ! data || ! button || ! input || ! out ) {
		return;
	}
	var __ = window.wp.i18n.__;
	var sprintf = window.wp.i18n.sprintf;

	function say( lines ) {
		out.textContent = lines.join( ' ' );
	}

	function sameOrigin( url ) {
		try {
			return new URL( url ).origin === window.location.origin;
		} catch ( e ) {
			return false;
		}
	}

	function cannotRead() {
		return __( 'This check cannot read your home page from here, because it is on a different address from this dashboard. Open your home page in a private window: the notice should be at the top of the page (or fixed at the bottom). If it is missing, clear your page cache.', 'performant-site-notice' );
	}

	function absentCause( isHome ) {
		if ( 'empty' === data.state ) {
			return __( 'There is no message.', 'performant-site-notice' );
		}
		if ( 'scheduled' === data.state || 'ended' === data.state ) {
			return __( 'It is hidden by its dates.', 'performant-site-notice' );
		}
		if ( isHome && data.hidesFront ) {
			return __( 'The front page is on your "Hide on these pages" list.', 'performant-site-notice' );
		}
		if ( ! isHome && ( data.hasChosen || data.hidesCartCheckout ) ) {
			return __( 'This page may be on your "Hide on these pages" list, or be the cart or checkout.', 'performant-site-notice' );
		}
		if ( ! data.bodyOpen ) {
			return __( "Your theme's files don't call wp_body_open, so the notice should be fixed at the bottom; if it isn't, the theme may not call wp_footer either.", 'performant-site-notice' );
		}
		return __( 'A page cache may keep an old copy of this page. Clear your page cache, then check again.', 'performant-site-notice' );
	}

	function describe( doc, isHome ) {
		var found = doc.querySelectorAll( '.perfnotice' );
		if ( 0 === found.length ) {
			return [ __( 'The notice is not on this page.', 'performant-site-notice' ), absentCause( isHome ) ];
		}
		if ( found.length > 1 ) {
			return [ sprintf( __( 'The notice is on this page %d times. Another plugin or the theme may print it again.', 'performant-site-notice' ), found.length ) ];
		}
		var el = found[ 0 ];
		var lines = [ el.classList.contains( 'perfnotice--bottom' )
			? __( 'The notice is on this page once, fixed at the bottom of the screen.', 'performant-site-notice' )
			: __( 'The notice is on this page once, at the top.', 'performant-site-notice' ) ];
		var now = Date.now() / 1000;
		var start = parseInt( el.getAttribute( 'data-start' ), 10 );
		var end = parseInt( el.getAttribute( 'data-end' ), 10 );
		if ( ( start && start > now ) || ( end && end <= now ) ) {
			lines.push( __( "Visitors' browsers hide it because of its dates.", 'performant-site-notice' ) );
		}
		if ( el.getAttribute( 'data-version' ) !== data.version ) {
			lines.push( __( 'This is an older version of the notice: a page cache may keep an old copy of this page. Clear your page cache, then check again.', 'performant-site-notice' ) );
		}
		return lines;
	}

	function target() {
		var typed = input.value.trim();
		if ( '' === typed ) {
			return data.home;
		}
		if ( 0 !== typed.indexOf( '/' ) || 0 === typed.indexOf( '//' ) ) {
			return null;
		}
		return new URL( typed.replace( /^\//, '' ), data.home ).href;
	}

	function run() {
		var url = target();
		if ( null === url ) {
			say( [ __( 'Enter a path on this site, starting with /.', 'performant-site-notice' ) ] );
			return;
		}
		if ( ! sameOrigin( data.home ) ) {
			say( [ cannotRead() ] );
			return;
		}
		button.disabled = true;
		say( [ __( 'Checking…', 'performant-site-notice' ) ] );
		var isHome = url === data.home;
		var finalUrl = url;
		var failed = [ __( "The page could not be loaded, so this check can't tell what visitors see. Check that the site is up, then try again.", 'performant-site-notice' ) ];
		window.fetch( url, { credentials: 'omit', cache: 'no-store', redirect: 'follow' } ).then( function ( res ) {
			finalUrl = res.url || url;
			if ( ! sameOrigin( finalUrl ) ) {
				say( [ cannotRead() ] );
				return null;
			}
			if ( ! res.ok ) {
				say( [ sprintf( __( "The page answered with status %d, so this check can't tell what visitors see.", 'performant-site-notice' ), res.status ) ] );
				return null;
			}
			return res.text();
		} ).then( function ( text ) {
			if ( null === text || undefined === text ) {
				return;
			}
			var lines = [];
			if ( finalUrl !== url ) {
				var u = new URL( finalUrl );
				lines.push( sprintf( __( 'The address redirected to %s.', 'performant-site-notice' ), u.pathname + u.search ) );
				isHome = finalUrl === data.home;
			}
			var doc = new DOMParser().parseFromString( text, 'text/html' );
			say( lines.concat( describe( doc, isHome ) ) );
		} ).catch( function () {
			say( failed );
		} ).then( function () {
			button.disabled = false;
		} );
	}

	button.addEventListener( 'click', run );
}() );
