import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import { clearNotice, labPage, labTheme, setNotice } from './utils/lab';
import { NOTICE } from './utils/banner';

// SPEC §8 flow 4, pain P3: the banner adds no layout shift, shown or dismissed.
test.use( { storageState: { cookies: [], origins: [] } } );

async function shift( page: import( '@playwright/test' ).Page, url: string ): Promise< string > {
	await page.addInitScript( () => {
		( window as any ).__cls = 0;
		new PerformanceObserver( ( list ) => {
			for ( const e of list.getEntries() as any[] ) {
				if ( ! e.hadRecentInput ) {
					( window as any ).__cls += e.value;
				}
			}
		} ).observe( { type: 'layout-shift', buffered: true } );
	} );
	await page.goto( url, { waitUntil: 'load' } );
	return ( await page.evaluate( () => ( window as any ).__cls ) ).toFixed( 3 );
}

for ( const theme of [ 'default', 'perfnotice-lab-sticky-header' ] ) {
	test( `same layout shift with no, active and dismissed banner (${ theme })`, async ( { browser } ) => {
		labTheme( theme );
		const url = labPage();
		try {
			const run = async ( dismiss: boolean ) => {
				const context = await browser.newContext();
				const page = await context.newPage();
				if ( dismiss ) {
					await page.goto( url );
					await page.locator( '.perfnotice__close' ).click();
				}
				const value = await shift( page, url );
				await context.close();
				return value;
			};
			clearNotice();
			const none = await run( false );
			setNotice( NOTICE );
			const active = await run( false );
			const dismissed = await run( true );
			expect( active ).toBe( none );
			expect( dismissed ).toBe( none );
		} finally {
			clearNotice();
			labTheme( 'default' );
		}
	} );
}
