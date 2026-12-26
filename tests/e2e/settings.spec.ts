import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import { clearNotice } from './utils/lab';

// SPEC §8 flows 1, 2 and 7: the settings screen's main flow, saved through REST.
test.describe( 'Settings screen', () => {
	test.beforeEach( async ( { admin } ) => {
		clearNotice();
		await admin.visitAdminPage( 'options-general.php', 'page=performant-site-notice' );
	} );

	test.afterEach( () => {
		clearNotice();
	} );

	test( 'saves a message with a link and the front end shows it once', async ( { page, browser } ) => {
		await page.locator( '#perfnotice-message' ).fill( 'Sale ends Friday' );
		await page.locator( '#perfnotice-link_url' ).fill( 'https://example.com/sale' );
		await page.locator( '#perfnotice-link_label' ).fill( 'Shop now' );
		await page.getByRole( 'button', { name: 'Save' } ).click();
		await expect( page.locator( '#perfnotice-status' ) ).toContainText( 'Notice saved.' );
		await expect( page.locator( '#perfnotice-preview .perfnotice__message' ) ).toContainText( 'Sale ends Friday' );

		const visitor = await browser.newContext( { baseURL: page.url().split( '/wp-admin' )[ 0 ], storageState: { cookies: [], origins: [] } } );
		const front = await visitor.newPage();
		await front.goto( '/', { waitUntil: 'domcontentloaded' } );
		await expect( front.locator( '.perfnotice' ) ).toHaveCount( 1 );
		await visitor.close();
	} );

	test( 'refuses a start after the end and names the End field', async ( { page, requestUtils } ) => {
		await page.locator( '#perfnotice-message' ).fill( 'Hello' );
		await page.locator( '#perfnotice-start' ).fill( '2031-01-02T10:00' );
		await page.locator( '#perfnotice-end' ).fill( '2031-01-01T10:00' );
		await page.getByRole( 'button', { name: 'Save' } ).click();

		await expect( page.locator( '#perfnotice-status .notice-error' ) ).toBeVisible();
		const end = page.locator( '#perfnotice-end' );
		await expect( end ).toHaveAttribute( 'aria-invalid', 'true' );
		await expect( page.locator( '#perfnotice-end-error' ) ).not.toBeEmpty();
		await expect( end ).toBeFocused();

		const stored = await requestUtils.rest( { path: '/performant-notice/v1/settings' } );
		expect( stored.message ).toBe( '' );
		expect( stored.start ).toBeFalsy();
	} );

	test( 'says when a scheduled notice will show, as one sentence', async ( { page } ) => {
		await page.locator( '#perfnotice-message' ).fill( 'Coming soon' );
		await page.locator( '#perfnotice-start' ).fill( '2031-01-02T10:00' );
		await page.getByRole( 'button', { name: 'Save' } ).click();
		await expect( page.locator( '#perfnotice-status' ) ).toContainText( /Notice saved\. It will show from 2031-01-02[^.]*\./);
	} );

	test( 'says no page cache was found on save, and stays silent with the box off', async ( { page, requestUtils } ) => {
		await page.locator( '#perfnotice-message' ).fill( 'Cache check' );
		await page.getByRole( 'button', { name: 'Save' } ).click();
		await expect( page.locator( '#perfnotice-status' ) ).toContainText( 'No page cache was found.' );

		await page.locator( '#perfnotice-clear_caches' ).uncheck();
		await page.getByRole( 'button', { name: 'Save' } ).click();
		await expect( page.locator( '#perfnotice-status' ) ).toContainText( 'Notice saved.' );
		await expect( page.locator( '#perfnotice-status' ) ).not.toContainText( 'No page cache was found.' );

		const stored = await requestUtils.rest( { path: '/performant-notice/v1/settings' } );
		expect( stored.clear_caches ).toBe( false );
	} );

	test( 'shows the stored, filtered message', async ( { page } ) => {
		await page.locator( '#perfnotice-message' ).fill( '<script>alert(1)</script>bold <strong>x</strong>' );
		await page.getByRole( 'button', { name: 'Save' } ).click();
		await expect( page.locator( '#perfnotice-status' ) ).toContainText( 'Notice saved.' );
		await expect( page.locator( '#perfnotice-message' ) ).not.toHaveValue( /<script/ );
		await expect( page.locator( '#perfnotice-message' ) ).toHaveValue( /<strong>x<\/strong>/ );
	} );
} );
