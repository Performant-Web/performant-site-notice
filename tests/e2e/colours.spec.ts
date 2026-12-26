import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import { clearNotice, labPage, setNotice } from './utils/lab';
import { NOTICE } from './utils/banner';

// SPEC §8 flow 11: own colours and a system font.
test.describe( 'Own colours and font', () => {
	test.beforeEach( () => setNotice( NOTICE ) );
	test.afterEach( () => clearNotice() );

	const open = async ( page: any, admin: any ) => {
		await admin.visitAdminPage( 'options-general.php', 'page=performant-site-notice' );
	};
	// The core picker hides its text input until the swatch is clicked.
	const colour = async ( page: any, row: string, value: string ) => {
		const input = page.locator( row === 'bg' ? '#perfnotice-bg' : '#perfnotice-fg' );
		if ( ! ( await input.isVisible() ) ) {
			await input.locator( 'xpath=ancestor::td' ).locator( '.wp-color-result' ).click();
		}
		await input.fill( value );
		await input.dispatchEvent( 'input' );
	};
	const save = async ( page: any ) => {
		await page.getByRole( 'button', { name: 'Save', exact: true } ).click();
	};
	const css = async ( browser: any, base: string ) => {
		const visitor = await browser.newContext( { baseURL: base, storageState: { cookies: [], origins: [] } } );
		const text = await ( await visitor.request.get( base + '/' ) ).text();
		await visitor.close();
		return text.match( /<style id="perfnotice-css">([^<]*)<\/style>/ )?.[ 1 ] ?? '';
	};

	test( 'saves colours, refuses bad input, warns on low contrast and goes back', async ( { page, admin, browser } ) => {
		const base = new URL( labPage() ).origin;
		const original = await css( browser, base );
		await open( page, admin );

		await colour( page, 'bg', '#112233' );
		await colour( page, 'fg', '#ffeedd' );
		await save( page );
		await expect( page.locator( '#perfnotice-status' ) ).toContainText( 'Notice saved.' );
		const own = await css( browser, base );
		expect( own ).toContain( '#112233' );
		expect( own ).toContain( '#ffeedd' );
		const visitor = await browser.newContext( { storageState: { cookies: [], origins: [] } } );
		const home = await visitor.newPage();
		await home.goto( base + '/' );
		await expect( home.locator( '.perfnotice' ) ).toHaveCSS( 'background-color', 'rgb(17, 34, 51)' );
		await visitor.close();
		expect( await page.locator( '#perfnotice-css' ).evaluate( ( el ) => el.textContent ) ).toContain( '#112233' );

		await colour( page, 'bg', 'red' );
		await save( page );
		await expect( page.locator( '#perfnotice-bg-error' ) ).toContainText( 'Use a colour like #1a2b3c.' );
		await expect( page.locator( '#perfnotice-status' ) ).toContainText( 'Nothing was saved' );

		await page.getByRole( 'button', { name: "Back to the theme's colours" } ).click();
		await colour( page, 'bg', '#112233' );
		await save( page );
		await expect( page.locator( '#perfnotice-fg-error' ) ).toContainText( 'Set both colours, or neither.' );

		await colour( page, 'bg', '#ffffff' );
		await colour( page, 'fg', '#777777' );
		await expect( page.locator( '#perfnotice-contrast' ) ).toContainText( 'Low contrast' );
		await save( page );
		await expect( page.locator( '#perfnotice-status' ) ).toContainText( 'Notice saved.' );

		await page.getByRole( 'button', { name: "Back to the theme's colours" } ).click();
		await expect( page.locator( '#perfnotice-contrast' ) ).toHaveText( '' );
		await save( page );
		await expect( page.locator( '#perfnotice-status' ) ).toContainText( 'Notice saved.' );
		const data = await page.evaluate( () => ( window as any ).wp.apiFetch( { path: '/performant-notice/v1/settings' } ) );
		expect( data.bg ).toBe( '' );
		expect( data.fg ).toBe( '' );
		expect( await css( browser, base ) ).toBe( original );
	} );

	test( 'a system font and own colours add no layout shift and no outside request', async ( { page, admin, browser } ) => {
		const url = labPage();
		const base = new URL( url ).origin;
		// The theme may load its own font files; what matters is that our settings change neither them nor the shift.
		const visit = async () => {
			const context = await browser.newContext( { storageState: { cookies: [], origins: [] } } );
			const visitor = await context.newPage();
			const hosts = new Set< string >();
			const fonts: string[] = [];
			visitor.on( 'request', ( r ) => {
				hosts.add( new URL( r.url() ).origin );
				if ( r.resourceType() === 'font' ) {
					fonts.push( r.url() );
				}
			} );
			await visitor.addInitScript( () => {
				( window as any ).__cls = 0;
				new PerformanceObserver( ( list ) => {
					for ( const e of list.getEntries() as any[] ) {
						if ( ! e.hadRecentInput ) {
							( window as any ).__cls += e.value;
						}
					}
				} ).observe( { type: 'layout-shift', buffered: true } );
			} );
			await visitor.goto( url, { waitUntil: 'load' } );
			const shift = ( await visitor.evaluate( () => ( window as any ).__cls ) ).toFixed( 3 );
			await context.close();
			return { shift, hosts: [ ...hosts ], fonts };
		};
		const before = await visit();

		await open( page, admin );
		await colour( page, 'bg', '#112233' );
		await colour( page, 'fg', '#ffeedd' );
		await page.getByLabel( 'Font' ).selectOption( 'monospace' );
		await save( page );
		await expect( page.locator( '#perfnotice-status' ) ).toContainText( 'Notice saved.' );

		const after = await visit();
		expect( after.shift ).toBe( before.shift );
		expect( after.hosts ).toEqual( [ base ] );
		expect( after.fonts ).toEqual( before.fonts );
	} );
} );
