import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import { clearNotice, setNotice } from './utils/lab';

// SPEC §8 flow 6: no banner on the WooCommerce cart and checkout unless the setting is off.
const NOTICE = {
	schema: 1,
	message: 'Free shipping this week',
	link_url: '',
	link_label: '',
	start: null,
	end: null,
	hide_on_cart_checkout: true,
	keep_data: false,
};

const PAGES: Record< string, string > = {};

test.describe( 'WooCommerce cart and checkout', () => {
	test.beforeAll( async ( { requestUtils } ) => {
		const active = await requestUtils.rest( { path: '/wp/v2/plugins' } ).then(
			( plugins: any ) => plugins.some( ( p: any ) => p.plugin.startsWith( 'woocommerce/' ) && p.status === 'active' ),
			() => false
		);
		test.skip( ! active, 'WooCommerce is not active' );
		for ( const [ slug, shortcode ] of [ [ 'perfnotice-classic-cart', 'woocommerce_cart' ], [ 'perfnotice-classic-checkout', 'woocommerce_checkout' ] ] ) {
			const page: any = await requestUtils.rest( {
				method: 'POST',
				path: '/wp/v2/pages',
				data: { title: slug, slug, status: 'publish', content: `[${ shortcode }]` },
			} );
			PAGES[ slug ] = new URL( page.link ).pathname;
		}
	} );

	test.afterAll( async ( { requestUtils } ) => {
		clearNotice();
		for ( const slug of Object.keys( PAGES ) ) {
			const found: any = await requestUtils.rest( { path: '/wp/v2/pages', params: { slug } } );
			for ( const p of found ) {
				await requestUtils.rest( { method: 'DELETE', path: `/wp/v2/pages/${ p.id }`, params: { force: true } } );
			}
		}
	} );

	const paths = () => [ '/cart/', '/checkout/', PAGES[ 'perfnotice-classic-cart' ], PAGES[ 'perfnotice-classic-checkout' ] ];

	test( 'by default: none on the four, one on the shop', async ( { browser } ) => {
		const context = await browser.newContext( { storageState: { cookies: [], origins: [] } } );
		const page = await context.newPage();
		setNotice( NOTICE );
		for ( const path of paths() ) {
			await page.goto( path );
			await expect( page.locator( '.perfnotice' ), path ).toHaveCount( 0 );
		}
		await page.goto( '/shop/' );
		await expect( page.locator( '.perfnotice' ) ).toHaveCount( 1 );
		await context.close();
	} );

	test( 'with the setting off: one on each of the four', async ( { browser } ) => {
		const context = await browser.newContext( { storageState: { cookies: [], origins: [] } } );
		const page = await context.newPage();
		setNotice( { ...NOTICE, hide_on_cart_checkout: false } );
		for ( const path of paths() ) {
			await page.goto( path );
			await expect( page.locator( '.perfnotice' ), path ).toHaveCount( 1 );
		}
		await context.close();
	} );
} );
