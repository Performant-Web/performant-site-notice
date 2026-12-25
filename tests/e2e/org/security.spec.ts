import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import { securityProbe, wpCli } from '../utils/debug-log';
import { submitLoginForm } from '../utils/login';
import { setPluginStatus } from '../utils/main-flow';

// Org pain suite, security (QUALITY §3, SPEC §13): every entry point of ours refuses anonymous users,
// subscribers and requests without a valid nonce, and nothing changes. An empty plugin has none. The
// PR that adds one (a REST route, an admin-ajax or admin-post action) lists it here and adds its
// refusals: anonymous, a subscriber with their own valid nonce, and the administrator with a missing
// or wrong one. tests/e2e/fixtures/security-probe.php lists our hooks and routes, and gives a user's
// own nonce for an action (`nonce_for`).
// WordPress adds the namespace index route itself; it only lists routes.
const REST: string[] = [ '/performant-notice/v1', '/performant-notice/v1/settings' ];
const AJAX: string[] = [];
const ADMIN_POST: string[] = [];

type Probe = { ajax: string[]; admin_post: string[]; rest: string[]; nonce: string };

test.describe( 'Org pain suite: our entry points', () => {
	test.beforeAll( async ( { requestUtils } ) => {
		await setPluginStatus( requestUtils, 'active' );
		securityProbe( 'on' );
	} );

	test.afterAll( () => securityProbe( 'off' ) );

	test( 'are the ones this spec checks', async ( { page } ) => {
		const response = await page.request.get( '/wp-admin/admin-ajax.php?action=e2e_security_probe' );
		expect( response.status(), 'the security probe answers' ).toBe( 200 );
		const found = ( await response.json() ) as Probe;
		expect( found.rest, 'REST routes of ours (add them to this spec)' ).toEqual( REST );
		expect( found.ajax, 'admin-ajax actions of ours (add them to this spec)' ).toEqual( AJAX );
		expect( found.admin_post, 'admin-post actions of ours (add them to this spec)' ).toEqual( ADMIN_POST );
	} );

	test( 'the settings route refuses anonymous users, a subscriber and a bad nonce, and changes nothing', async ( { page, browser, baseURL } ) => {
		const route = '/?rest_route=/performant-notice/v1/settings';
		const body = { data: { message: 'Changed by a test' } };
		const stored = () => wpCli( 'option get perfnotice_settings --format=json' );
		const before = stored();

		const anonymous = await browser.newContext( { baseURL, storageState: { cookies: [], origins: [] } } );
		expect( ( await anonymous.request.get( route ) ).status(), 'anonymous GET' ).toBe( 401 );
		expect( ( await anonymous.request.post( route, body ) ).status(), 'anonymous POST' ).toBe( 401 );
		await anonymous.close();

		// The administrator's cookie without a nonce counts as signed out; with a wrong one it is refused.
		expect( ( await page.request.post( route, body ) ).status(), 'admin, no nonce' ).toBe( 401 );
		const wrong = await page.request.post( route, { ...body, headers: { 'X-WP-Nonce': 'wrong0nonce' } } );
		expect( wrong.status(), 'admin, wrong nonce' ).toBe( 403 );

		wpCli( 'user create e2e_subscriber e2e-subscriber@example.com --role=subscriber --user_pass=e2e-subscriber-pass' );
		const subscriber = await browser.newContext( { baseURL, storageState: { cookies: [], origins: [] } } );
		try {
			const subPage = await subscriber.newPage();
			await submitLoginForm( subPage, 'e2e_subscriber', 'e2e-subscriber-pass' );
			const probe = await subscriber.request.get( '/wp-admin/admin-ajax.php?action=e2e_security_probe&nonce_for=wp_rest' );
			const { nonce } = ( await probe.json() ) as Probe;
			const headers = { 'X-WP-Nonce': nonce };
			expect( ( await subscriber.request.get( route, { headers } ) ).status(), 'subscriber GET' ).toBe( 403 );
			expect( ( await subscriber.request.post( route, { ...body, headers } ) ).status(), 'subscriber POST' ).toBe( 403 );
		} finally {
			await subscriber.close();
			wpCli( 'user delete e2e_subscriber --yes' );
		}

		expect( stored(), 'nothing changed' ).toBe( before );
	} );
} );
