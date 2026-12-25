import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import { clearNotice, labPage, setNotice } from './utils/lab';
import { NOTICE } from './utils/banner';

// SPEC §6.2, §6.3: no other host, no cookie, storage written only on the close click.
test.use( { storageState: { cookies: [], origins: [] } } );

test( 'only this site, and only sessionStorage after a click', async ( { page, context } ) => {
	setNotice( NOTICE );
	const hosts = new Set< string >();
	const afterClick: string[] = [];
	let clicked = false;
	page.on( 'request', ( r ) => {
		const url = new URL( r.url() );
		if ( url.protocol.startsWith( 'http' ) ) {
			hosts.add( url.host );
			if ( clicked ) {
				afterClick.push( r.url() );
			}
		}
	} );
	const ours = ( storage: 'sessionStorage' | 'localStorage' ) =>
		page.evaluate( ( s ) => Object.keys( ( window as any )[ s ] ).filter( ( k ) => k.includes( 'perfnotice' ) ), storage );

	await page.goto( '/' );
	// The sample post's comment avatars come from Gravatar (WordPress, not us), so use a page with no comments.
	await page.goto( labPage() );
	const cookies = await context.cookies();
	expect( await ours( 'sessionStorage' ) ).toEqual( [] );
	expect( await ours( 'localStorage' ) ).toEqual( [] );

	const version = await page.locator( '.perfnotice' ).getAttribute( 'data-version' );
	clicked = true;
	await page.locator( '.perfnotice__close' ).click();
	// Wait on the click's observable result, not a fixed time: the write proves the handler ran.
	// WordPress's own emoji script keeps a key of its own, so look at ours only.
	await expect.poll( () => ours( 'sessionStorage' ) ).toEqual( [ 'perfnotice_dismissed_session' ] );
	expect( await ours( 'sessionStorage' ) ).toEqual( [ 'perfnotice_dismissed_session' ] );
	expect( await page.evaluate( () => sessionStorage.getItem( 'perfnotice_dismissed_session' ) ) ).toBe( version );
	expect( await ours( 'localStorage' ) ).toEqual( [] );
	expect( await context.cookies() ).toEqual( cookies );
	expect( afterClick ).toEqual( [] );
	expect( [ ...hosts ] ).toEqual( [ new URL( page.url() ).host ] );
	clearNotice();
} );
