import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import { clearNotice, setNotice } from './utils/lab';
import { NOTICE, observeBanner, seenDisplay } from './utils/banner';

// SPEC §8 flow 3: the close button, remembered for the tab, and a changed notice shows again.
test.use( { storageState: { cookies: [], origins: [] } } );

test.describe( 'Dismiss', () => {
	test.afterEach( () => clearNotice() );

	test( 'stays hidden in the tab until the notice changes', async ( { page } ) => {
		setNotice( NOTICE );
		await page.goto( '/', { waitUntil: 'domcontentloaded' } );
		await expect( page.locator( '.perfnotice' ) ).toBeVisible();
		await page.locator( '.perfnotice__close' ).click();
		await expect( page.locator( '.perfnotice' ) ).toBeHidden();

		await observeBanner( page );
		await page.goto( '/?p=1', { waitUntil: 'domcontentloaded' } );
		await expect( page.locator( '.perfnotice' ) ).toBeHidden();
		expect( await seenDisplay( page ) ).toBe( 'none' );

		setNotice( { ...NOTICE, message: 'A different notice' } );
		await page.goto( '/', { waitUntil: 'domcontentloaded' } );
		await expect( page.locator( '.perfnotice' ) ).toBeVisible();
	} );

	test( 'with storage off the banner returns on the next page, with no console error', async ( { page } ) => {
		const errors: string[] = [];
		page.on( 'console', ( m ) => m.type() === 'error' && errors.push( m.text() ) );
		page.on( 'pageerror', ( e ) => errors.push( e.message ) );
		await page.addInitScript( () => {
			Object.defineProperty( window, 'sessionStorage', {
				get() {
					throw new Error( 'storage off' );
				},
			} );
		} );
		setNotice( NOTICE );
		await page.goto( '/', { waitUntil: 'domcontentloaded' } );
		await expect( page.locator( '.perfnotice' ) ).toBeVisible();
		await page.locator( '.perfnotice__close' ).click();
		await expect( page.locator( '.perfnotice' ) ).toBeHidden();
		await page.goto( '/?p=1', { waitUntil: 'domcontentloaded' } );
		await expect( page.locator( '.perfnotice' ) ).toBeVisible();
		expect( errors ).toEqual( [] );
	} );
} );
