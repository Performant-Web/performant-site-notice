import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import { clearNotice, setNotice } from './utils/lab';
import { activateOrgPlugin, deactivateOrgPlugin } from './utils/install-plugin';
import { NOTICE } from './utils/banner';

// SPEC §11: the banner alongside the plugins it names, each installed from wordpress.org at its
// latest version (#100). A plugin that fails to install or activate fails its test; nothing skips.
// Left out: WP Rocket, which is not on wordpress.org and has no free download. The consent bar and
// the sticky-header theme are the lab fixtures in notice.spec.ts: SPEC names no plugin for them.

// Each cache: its wordpress.org slug and its name in src/CacheClear.php's adapters.
const CACHES: [ string, string ][] = [
	[ 'wp-super-cache', 'WP Super Cache' ],
	[ 'w3-total-cache', 'W3 Total Cache' ],
	[ 'litespeed-cache', 'LiteSpeed Cache' ],
	[ 'wp-fastest-cache', 'WP Fastest Cache' ],
];

/** A signed-out visit to the home page: the banner is inside <body>, once. */
async function expectOneBanner( browser: any ): Promise< void > {
	const context = await browser.newContext( { storageState: { cookies: [], origins: [] } } );
	const page = await context.newPage();
	await page.goto( '/', { waitUntil: 'domcontentloaded' } );
	await expect( page.locator( '.perfnotice' ) ).toHaveCount( 1 );
	await expect( page.locator( 'body .perfnotice' ) ).toHaveCount( 1 );
	await context.close();
}

test.describe( 'Alongside the SPEC §11 plugins', () => {
	test.afterEach( () => clearNotice() );

	for ( const [ slug, name ] of CACHES ) {
		test( `${ name }: saving clears it, and a visitor sees one banner`, async ( { browser, requestUtils } ) => {
			activateOrgPlugin( slug );
			try {
				const saved: any = await requestUtils.rest( {
					method: 'POST',
					path: '/performant-notice/v1/settings',
					data: { message: NOTICE.message, clear_caches: true },
				} );
				expect( saved.caches.found ).toContain( name );
				expect( saved.caches.cleared ).toContain( name );
				expect( saved.caches.failed ).toEqual( [] );
				await expectOneBanner( browser );
			} finally {
				deactivateOrgPlugin( slug );
			}
		} );
	}

	test( 'Elementor: a visitor sees one banner', async ( { browser } ) => {
		activateOrgPlugin( 'elementor' );
		try {
			setNotice( NOTICE );
			await expectOneBanner( browser );
		} finally {
			deactivateOrgPlugin( 'elementor' );
		}
	} );
} );
