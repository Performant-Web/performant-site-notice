import { request as playwrightRequest, type APIRequestContext, type TestInfo } from '@playwright/test';
import { test, expect, type RequestUtils } from '@wordpress/e2e-test-utils-playwright';
import { perfHarness, perfSamples } from '../utils/debug-log';
import { clearNotice, run, setNotice } from '../utils/lab';

// Org pain suite, large (QUALITY §5 and §9): the factory's large fixture, cut to what this plugin
// reads. 10,000 pages and 10,000 posts (`wp post generate`), plus WooCommerce's own cart and checkout
// pages when WooCommerce is on. Orders, Action Scheduler rows, cron events and links are left out:
// the plugin never reads them (SPEC §9: it reads posts, pages, options and WooCommerce's cart and
// checkout pages only).
//
// It checks, with the fixture present: the page choice list holds PageList::MAX (20) and refuses a
// 21st; the front end adds no query (+0, SPEC §10). It records as annotations, not asserted (QUALITY
// §5, row 109): our settings screen's query count and load time, the front-end figures and the list's
// size. It runs with the whole suite (`bin/check --full`, the nightly), and removes what it made.
const PLUGIN = 'performant-site-notice/performant-site-notice';
const SCREEN = '/wp-admin/options-general.php?page=performant-site-notice';
const COUNT = 10_000;
const MAX = 20; // PageList::MAX.
const RUNS = 10;
// Every generated row carries this date, so afterAll finds exactly those rows.
const MARK = '2001-01-01 00:00:00';

type Sample = { queries: number; total_ms: number };

function median( values: number[] ): number {
	const sorted = [ ...values ].sort( ( a, b ) => a - b );
	const middle = Math.floor( sorted.length / 2 );
	return sorted.length % 2 ? sorted[ middle ] : ( sorted[ middle - 1 ] + sorted[ middle ] ) / 2;
}

function note( testInfo: TestInfo, description: string ): void {
	testInfo.annotations.push( { type: 'large-fixture', description } );
	console.log( `large-fixture: ${ description }` );
}

function generatedIds( type: 'page' | 'post', count: number ): number[] {
	return run( `wp post list --post_type=${ type } --year=2001 --posts_per_page=${ count } --orderby=ID --order=ASC --format=ids` )
		.trim()
		.split( /\s+/ )
		.map( Number );
}

/** Request each path `runs` times with the harness header; the median queries and time per path. */
async function measure( client: APIRequestContext, paths: string[], runs: number ): Promise< Record< string, Sample > > {
	for ( const path of paths ) {
		await client.get( path, { maxRedirects: 0 } );
	}
	perfSamples();
	for ( const path of paths ) {
		for ( let i = 0; i < runs; i++ ) {
			await client.get( path, { maxRedirects: 0, headers: { 'X-Perfnotice-Perf': '1' } } );
		}
	}
	const samples = perfSamples();
	const result: Record< string, Sample > = {};
	for ( const path of paths ) {
		const rows = samples[ path ] ?? [];
		expect( rows.length, `samples for ${ path }` ).toBeGreaterThan( 0 );
		result[ path ] = { queries: median( rows.map( ( row ) => row.queries ) ), total_ms: median( rows.map( ( row ) => row.total_ms ) ) };
	}
	return result;
}

async function setActive( requestUtils: RequestUtils, active: boolean ): Promise< void > {
	await requestUtils.rest( { method: 'PUT', path: `/wp/v2/plugins/${ PLUGIN }`, data: { status: active ? 'active' : 'inactive' } } );
}

test.describe( 'Org pain suite: the large fixture', () => {
	test.describe.configure( { timeout: 900_000 } );

	let pages: number[] = [];
	let posts: number[] = [];

	test.beforeAll( async () => {
		test.setTimeout( 900_000 );
		for ( const type of [ 'page', 'post' ] ) {
			run( `wp post generate --post_type=${ type } --count=${ COUNT } --post_date='${ MARK }'` );
		}
		pages = generatedIds( 'page', MAX + 1 );
		posts = generatedIds( 'post', 1 );
		expect( pages, 'the fixture has pages' ).toHaveLength( MAX + 1 );
		const total = Number( run( `wp post list --post_type=page --format=count --posts_per_page=-1` ).trim() );
		expect( total, 'pages present' ).toBeGreaterThanOrEqual( COUNT );
		perfHarness( 'on' );
	} );

	test.afterAll( async ( { requestUtils } ) => {
		test.setTimeout( 300_000 );
		perfHarness( 'off' );
		clearNotice();
		await setActive( requestUtils, true );
		// Straight SQL: 20,000 `wp post delete` calls would take longer than generating them did.
		// `wp post generate` adds no meta or terms, so the posts table is all there is to remove.
		run(
			`wp eval 'global $wpdb; $wpdb->query( "DELETE FROM {$wpdb->posts} WHERE post_date = \\"${ MARK }\\" AND post_type IN (\\"page\\", \\"post\\")" );' && wp cache flush`
		);
	} );

	test( 'the page choice list holds 20 pages and refuses a 21st', async ( { page, admin, requestUtils }, testInfo ) => {
		const refused = await requestUtils
			.rest( { method: 'POST', path: '/performant-notice/v1/settings', data: { hide_pages: pages } } )
			.then( () => 'saved', ( error: unknown ) => JSON.stringify( error ) );
		expect( refused, 'a 21st page is refused' ).toContain( 'perfnotice_too_many_pages' );

		const chosen = pages.slice( 0, MAX );
		await requestUtils.rest( { method: 'POST', path: '/performant-notice/v1/settings', data: { hide_pages: chosen } } );
		const stored: any = await requestUtils.rest( { path: '/performant-notice/v1/settings' } );
		expect( stored.hide_pages ).toEqual( chosen );

		await admin.visitAdminPage( 'options-general.php', 'page=performant-site-notice' );
		const items = page.locator( '#perfnotice-pages-list li' );
		await expect( items ).toHaveCount( MAX );
		await expect( page.locator( '#perfnotice-pages-list' ) ).not.toContainText( 'Missing' );

		// The screen's search asks for 10 results at a time (assets/screen.js), whatever the site holds.
		await page.getByLabel( 'Find a page or post' ).fill( 'Page' );
		const results = page.locator( '#perfnotice-pages-results li' );
		await expect( results.first() ).toBeVisible();
		const found = await results.count();
		expect( found, 'search results' ).toBeLessThanOrEqual( 10 );
		note( testInfo, `page choice list: ${ await items.count() } chosen of ${ MAX }; a 21st refused; search shows ${ found } results with ${ COUNT } pages present` );
	} );

	test( 'settings screen: query count and load time', async ( { baseURL }, testInfo ) => {
		const admin = await playwrightRequest.newContext( { baseURL, storageState: process.env.STORAGE_STATE_PATH } );
		expect( ( await admin.get( SCREEN, { maxRedirects: 0 } ) ).status(), 'the screen loads' ).toBe( 200 );
		const figures = ( await measure( admin, [ SCREEN ], RUNS ) )[ SCREEN ];
		await admin.dispose();
		note( testInfo, `settings screen, ${ RUNS } loads with 20 pages chosen: median ${ figures.queries } queries, ${ figures.total_ms.toFixed( 1 ) } ms (recorded, not gated)` );
	} );

	test( 'front end: +0 queries with 20 pages chosen', async ( { requestUtils, baseURL }, testInfo ) => {
		setNotice( {
			schema: 2,
			message: 'Large fixture',
			link_url: '',
			link_label: '',
			start: null,
			end: null,
			hide_on_cart_checkout: true,
			keep_data: false,
			hide_pages: pages.slice( 0, MAX ),
		} );
		const paths = [ '/', `/?page_id=${ pages[ MAX ] }`, `/?page_id=${ pages[ 0 ] }`, `/?p=${ posts[ 0 ] }`, '/?p=999999999' ];
		const visitor = await playwrightRequest.newContext( { baseURL, storageState: { cookies: [], origins: [] } } );
		await setActive( requestUtils, true );
		const banner = await ( await visitor.get( `/?page_id=${ pages[ MAX ] }` ) ).text();
		expect( banner, 'the banner prints on a page that is not chosen' ).toContain( 'perfnotice' );
		const hidden = await ( await visitor.get( `/?page_id=${ pages[ 0 ] }` ) ).text();
		expect( hidden, 'a chosen page has nothing of ours' ).not.toContain( 'perfnotice' );

		await setActive( requestUtils, false );
		const off = await measure( visitor, paths, RUNS );
		await setActive( requestUtils, true );
		const on = await measure( visitor, paths, RUNS );
		await visitor.dispose();

		const lines = paths.map( ( path ) => `${ path }: ${ off[ path ].queries } → ${ on[ path ].queries } queries; ${ off[ path ].total_ms.toFixed( 1 ) } → ${ on[ path ].total_ms.toFixed( 1 ) } ms` );
		for ( const line of lines ) {
			note( testInfo, `front end (inactive → active): ${ line }` );
		}
		const added = paths.filter( ( path ) => on[ path ].queries !== off[ path ].queries );
		expect( added, `+0 queries on the front end (SPEC §10)\n${ lines.join( '\n' ) }` ).toEqual( [] );
	} );
} );
