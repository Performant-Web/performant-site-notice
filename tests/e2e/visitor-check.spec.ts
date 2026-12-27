import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import { clearNotice, setNotice } from './utils/lab';

// SPEC §8 flow 12: "What visitors see". The page is read in the administrator's browser, without cookies.
const NOTICE = { schema: 2, message: 'Visitor check sale', link_url: '', link_label: '', start: null, end: null, hide_on_cart_checkout: false, keep_data: false };
const SCREEN = [ 'options-general.php', 'page=performant-site-notice' ] as const;

test.describe( 'What visitors see', () => {
	test.afterEach( () => clearNotice() );

	test( 'sends nothing until pressed; an active banner is read once, without cookies', async ( { page, admin } ) => {
		setNotice( NOTICE );
		// Recording starts before the page loads; only requests for the home address count.
		const requests: any[] = [];
		page.on( 'request', ( r ) => {
			if ( r.resourceType() === 'fetch' && new URL( r.url() ).pathname === '/' ) {
				requests.push( r );
			}
		} );
		await admin.visitAdminPage( ...SCREEN );
		const button = page.getByRole( 'button', { name: 'Check what visitors see' } );
		await expect( button ).toBeVisible();
		expect( requests ).toHaveLength( 0 );

		await button.click();
		await expect( page.locator( '#perfnotice-check-result' ) ).toContainText( 'The notice is on this page once, at the top.' );
		expect( requests ).toHaveLength( 1 );
		expect( requests[ 0 ].method() ).toBe( 'GET' );
		expect( await requests[ 0 ].headerValue( 'cookie' ) ).toBeNull();
	} );

	test( 'an ended notice says it is hidden by its dates', async ( { page, admin } ) => {
		// A fixed past end date (2000-01-01 UTC), so the test does not depend on the real clock.
		setNotice( { ...NOTICE, end: 946684800 } );
		await admin.visitAdminPage( ...SCREEN );
		await page.getByRole( 'button', { name: 'Check what visitors see' } ).click();
		await expect( page.locator( '#perfnotice-check-result' ) ).toContainText( 'It is hidden by its dates.' );
	} );

	test( 'the front page on the hide list is named as the cause', async ( { page, admin } ) => {
		setNotice( { ...NOTICE, hide_pages: [ 0 ] } );
		await admin.visitAdminPage( ...SCREEN );
		await page.getByRole( 'button', { name: 'Check what visitors see' } ).click();
		await expect( page.locator( '#perfnotice-check-result' ) ).toContainText( 'The front page is on your "Hide on these pages" list.' );
	} );

	test( 'a 404 says nothing about the notice', async ( { page, admin } ) => {
		setNotice( NOTICE );
		await admin.visitAdminPage( ...SCREEN );
		await page.getByLabel( 'Another page on this site (optional)' ).fill( '/nope-404/' );
		await page.getByRole( 'button', { name: 'Check what visitors see' } ).click();
		const result = page.locator( '#perfnotice-check-result' );
		await expect( result ).toContainText( 'status 404' );
		await expect( result ).not.toContainText( 'The notice' );
	} );

	test( 'an aborted request says the page could not be loaded', async ( { page, admin } ) => {
		setNotice( NOTICE );
		await admin.visitAdminPage( ...SCREEN );
		await page.route( '**/nope-offline/**', ( route ) => route.abort() );
		await page.getByLabel( 'Another page on this site (optional)' ).fill( '/nope-offline/' );
		await page.getByRole( 'button', { name: 'Check what visitors see' } ).click();
		const result = page.locator( '#perfnotice-check-result' );
		await expect( result ).toContainText( 'The page could not be loaded' );
		await expect( result ).not.toContainText( 'The notice' );
	} );

	test( 'a home address on another origin cannot be read, and nothing is requested', async ( { page, admin } ) => {
		setNotice( NOTICE );
		await page.route( '**/wp-admin/options-general.php?page=performant-site-notice*', async ( route ) => {
			const res = await route.fetch();
			const body = ( await res.text() ).replace( /("home":")[^"]*(")/, '$1http:\\/\\/other.test\\/$2' );
			await route.fulfill( { response: res, body } );
		} );
		await admin.visitAdminPage( ...SCREEN );
		const requests: string[] = [];
		page.on( 'request', ( r ) => requests.push( r.url() ) );
		await page.getByRole( 'button', { name: 'Check what visitors see' } ).click();
		await expect( page.locator( '#perfnotice-check-result' ) ).toContainText( 'cannot read your home page from here' );
		expect( requests ).toHaveLength( 0 );
	} );

	test( 'a same-site redirect is reported, then the final page is read', async ( { page, admin } ) => {
		setNotice( NOTICE );
		await admin.visitAdminPage( ...SCREEN );
		const base = new URL( page.url() ).origin;
		await page.route( '**/old-path/', ( route ) => route.fulfill( { status: 302, headers: { location: `${ base }/` } } ) );
		await page.getByLabel( 'Another page on this site (optional)' ).fill( '/old-path/' );
		await page.getByRole( 'button', { name: 'Check what visitors see' } ).click();
		const result = page.locator( '#perfnotice-check-result' );
		await expect( result ).toContainText( 'The address redirected to /' );
		await expect( result ).toContainText( 'The notice is on this page once' );
	} );

	test( 'a typed address that is not a path requests nothing', async ( { page, admin } ) => {
		setNotice( NOTICE );
		await admin.visitAdminPage( ...SCREEN );
		const requests: string[] = [];
		page.on( 'request', ( r ) => requests.push( r.url() ) );
		await page.getByLabel( 'Another page on this site (optional)' ).fill( 'example.com' );
		await page.getByRole( 'button', { name: 'Check what visitors see' } ).click();
		await expect( page.locator( '#perfnotice-check-result' ) ).toContainText( 'Enter a path on this site, starting with /.' );
		expect( requests ).toHaveLength( 0 );
	} );
} );
