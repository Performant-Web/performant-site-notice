import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import { clearNotice, consentBar, labPage, labTheme, setNotice } from './utils/lab';

// SPEC §8 flows 1, 2, 5 and 8: the banner on the front end, never elsewhere. Every request is
// signed out, as a visitor's is.
test.use( { storageState: { cookies: [], origins: [] } } );

const NOTICE = {
	schema: 1,
	message: 'Sale ends <strong>Friday</strong>',
	link_url: '',
	link_label: '',
	start: null,
	end: null,
	hide_on_cart_checkout: true,
	keep_data: false,
};

test.describe( 'Front-end banner', () => {
	test.afterEach( () => {
		clearNotice();
		labTheme( 'default' );
		consentBar( 'off' );
	} );

	test( 'prints once on the home page and a post, before the content on a block theme', async ( { page } ) => {
		setNotice( NOTICE );
		for ( const path of [ '/', '/?p=1' ] ) {
			await page.goto( path, { waitUntil: 'domcontentloaded' } );
			await expect( page.locator( '.perfnotice' ) ).toHaveCount( 1 );
		}
		const before = await page.evaluate( () => {
			const banner = document.querySelector( '.perfnotice' );
			const site = document.querySelector( '.wp-site-blocks' );
			return !! banner && !! site && !! ( banner.compareDocumentPosition( site ) & Node.DOCUMENT_POSITION_FOLLOWING );
		} );
		expect( before ).toBe( true );
	} );

	test( 'prints nothing for an empty message or a past end date', async ( { request } ) => {
		setNotice( { ...NOTICE, message: '' } );
		expect( await ( await request.get( '/' ) ).text() ).not.toContain( 'perfnotice' );

		setNotice( { ...NOTICE, end: Math.floor( Date.now() / 1000 ) - 3600 } );
		expect( await ( await request.get( '/' ) ).text() ).not.toContain( 'perfnotice' );
	} );

	test( 'is not on the admin, REST, AJAX, feed or login requests', async ( { request } ) => {
		setNotice( NOTICE );
		for ( const path of [ '/wp-admin/', '/wp-json/', '/wp-admin/admin-ajax.php?action=heartbeat', '/feed/', '/wp-login.php' ] ) {
			const response = await request.get( path );
			expect( await response.text(), path ).not.toContain( 'class="perfnotice' );
		}
	} );

	test( 'on a theme with a sticky header, once, first in the body, static', async ( { page } ) => {
		labTheme( 'perfnotice-lab-sticky-header' );
		setNotice( NOTICE );
		await page.goto( labPage(), { waitUntil: 'domcontentloaded' } );
		await expect( page.locator( '.perfnotice' ) ).toHaveCount( 1 );
		const first = await page.evaluate( () => document.body.firstElementChild?.classList.contains( 'perfnotice' ) );
		expect( first ).toBe( true );
		await expect( page.locator( '.perfnotice' ) ).toHaveCSS( 'position', 'static' );
	} );

	test( 'on a theme without wp_body_open, once, at the bottom and fixed', async ( { page } ) => {
		labTheme( 'perfnotice-lab-no-body-open' );
		setNotice( NOTICE );
		await page.goto( labPage(), { waitUntil: 'domcontentloaded' } );
		await expect( page.locator( '.perfnotice' ) ).toHaveCount( 1 );
		await expect( page.locator( '.perfnotice--bottom' ) ).toHaveCount( 1 );
		await expect( page.locator( '.perfnotice' ) ).toHaveCSS( 'position', 'fixed' );
	} );

	// SPEC §15.4: does the bottom bar collide with a consent bar? Recorded for the PR description.
	test( 'records whether the bottom bar overlaps the consent bar', async ( { page } ) => {
		labTheme( 'perfnotice-lab-no-body-open' );
		consentBar( 'on' );
		setNotice( NOTICE );
		await page.goto( labPage(), { waitUntil: 'domcontentloaded' } );
		const boxes = await page.evaluate( () => {
			const rect = ( el: Element | null ) => ( el ? el.getBoundingClientRect().toJSON() : null );
			const consent = document.querySelector( '#lab-consent-bar' );
			return { banner: rect( document.querySelector( '.perfnotice' ) ), consent: rect( consent ) };
		} );
		test.info().annotations.push( { type: 'boxes', description: JSON.stringify( boxes ) } );
		expect( boxes.banner ).not.toBeNull();
	} );
} );
