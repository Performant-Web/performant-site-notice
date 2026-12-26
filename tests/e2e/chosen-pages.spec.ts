import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import { clearNotice, setNotice } from './utils/lab';

// SPEC §8 flow 10: choose pages where the banner never shows.
const NOTICE = { schema: 2, message: 'Chosen pages sale', link_url: '', link_label: '', start: null, end: null, hide_on_cart_checkout: false, keep_data: false };

test.describe( 'Hide on chosen pages', () => {
	let a: any;
	let b: any;
	let post: any;

	test.beforeEach( async ( { requestUtils } ) => {
		setNotice( NOTICE );
		const make = ( type: string, title: string ) =>
			requestUtils.rest( { method: 'POST', path: `/wp/v2/${ type }`, data: { title, status: 'publish', content: 'x' } } );
		a = await make( 'pages', 'Chosen alpha page' );
		b = await make( 'pages', 'Chosen beta page' );
		post = await make( 'posts', 'Chosen gamma post' );
	} );

	test.afterEach( async ( { requestUtils } ) => {
		clearNotice();
		for ( const [ type, p ] of [ [ 'pages', a ], [ 'pages', b ], [ 'posts', post ] ] as any ) {
			await requestUtils.rest( { method: 'DELETE', path: `/wp/v2/${ type }/${ p.id }`, params: { force: true } } ).catch( () => {} );
		}
	} );

	const html = async ( browser: any, base: string, url: string ) => {
		const visitor = await browser.newContext( { baseURL: base, storageState: { cookies: [], origins: [] } } );
		const res = await visitor.request.get( url );
		const text = await res.text();
		await visitor.close();
		return text;
	};

	test( 'hides on a chosen page and the front page, and drops a trashed one', async ( { page, admin, browser, requestUtils } ) => {
		const base = new URL( a.link ).origin;
		await admin.visitAdminPage( 'options-general.php', 'page=performant-site-notice' );
		await page.getByLabel( 'Find a page or post' ).fill( 'Chosen alpha' );
		await page.getByRole( 'button', { name: 'Add Chosen alpha page' } ).click();
		await page.getByRole( 'button', { name: 'Save' } ).click();
		await expect( page.locator( '#perfnotice-status' ) ).toContainText( 'Notice saved.' );

		expect( await html( browser, base, a.link ) ).not.toContain( 'perfnotice' );
		expect( ( await html( browser, base, b.link ) ).match( /class="perfnotice"/g ) ).toHaveLength( 1 );

		await page.getByLabel( 'Front page' ).check();
		await page.getByRole( 'button', { name: 'Save' } ).click();
		await expect( page.locator( '#perfnotice-status' ) ).toContainText( 'Notice saved.' );
		expect( await html( browser, base, base + '/' ) ).not.toContain( 'perfnotice' );
		expect( await html( browser, base, post.link ) ).toContain( 'perfnotice' );

		await requestUtils.rest( { method: 'DELETE', path: `/wp/v2/pages/${ a.id }` } );
		await admin.visitAdminPage( 'options-general.php', 'page=performant-site-notice' );
		await expect( page.locator( '#perfnotice-pages-list' ) ).toContainText( `Missing (ID ${ a.id })` );
		await page.getByRole( 'button', { name: 'Save' } ).click();
		await expect( page.locator( '#perfnotice-status' ) ).toContainText( 'Notice saved.' );
		await expect( page.locator( '#perfnotice-pages-list' ) ).not.toContainText( 'Missing' );
		expect( await html( browser, base, b.link ) ).toContain( 'perfnotice' );
	} );

	test( 'refuses a 21st entry and keeps the stored list', async ( { page, admin, requestUtils } ) => {
		const ids: number[] = [];
		for ( let i = 0; i < 20; i++ ) {
			const p: any = await requestUtils.rest( { method: 'POST', path: '/wp/v2/pages', data: { title: `Limit ${ i }`, status: 'publish' } } );
			ids.push( p.id );
		}
		await requestUtils.rest( { method: 'POST', path: '/performant-notice/v1/settings', data: { hide_pages: ids } } );
		await admin.visitAdminPage( 'options-general.php', 'page=performant-site-notice' );
		await page.getByLabel( 'Find a page or post' ).fill( 'Chosen beta' );
		await page.getByRole( 'button', { name: 'Add Chosen beta page' } ).click();
		await page.getByRole( 'button', { name: 'Save' } ).click();
		await expect( page.locator( '#perfnotice-hide_pages-error' ) ).toHaveText( 'Choose up to 20 pages.' );
		const stored = await requestUtils.rest( { path: '/performant-notice/v1/settings' } );
		expect( stored.hide_pages ).toEqual( ids );
		for ( const id of ids ) {
			await requestUtils.rest( { method: 'DELETE', path: `/wp/v2/pages/${ id }`, params: { force: true } } );
		}
	} );
} );
