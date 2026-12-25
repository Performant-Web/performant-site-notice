import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import { clearNotice, setNotice } from './utils/lab';
import { NOTICE, observeBanner, seenDisplay } from './utils/banner';

// SPEC §8 flow 2, pain P1: a cached page still hides itself when its dates say so.
test.use( { storageState: { cookies: [], origins: [] } } );

test.describe( 'Cached page', () => {
	test.afterEach( () => clearNotice() );

	for ( const [ name, offset ] of [ [ 'after the end', 7200 ], [ 'before the start', -7200 ] ] as const ) {
		test( `a copy served ${ name } hides the banner at insertion`, async ( { page, request } ) => {
			const now = Math.floor( Date.now() / 1000 );
			setNotice( { ...NOTICE, start: now - 3600, end: now + 3600 } );
			const html = await ( await request.get( '/?p=1' ) ).text();
			expect( html ).toContain( 'class="perfnotice"' );

			await page.route( '**/?p=1', ( route ) => route.fulfill( { status: 200, contentType: 'text/html', body: html } ) );
			await page.clock.install( { time: new Date( ( now + offset ) * 1000 ) } );
			await observeBanner( page );
			await page.goto( '/?p=1', { waitUntil: 'domcontentloaded' } );

			expect( await seenDisplay( page ) ).toBe( 'none' );
			await expect( page.locator( 'html' ) ).toHaveClass( /perfnotice-hide/ );
		} );
	}
} );
