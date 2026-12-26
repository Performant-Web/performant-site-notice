import path from 'node:path';
import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import { clearNotice, labPage, labTheme, rtlSite, setNotice } from './utils/lab';
import { NOTICE } from './utils/banner';

// SPEC §12 edge cases and F7: the banner is accessible in light and dark, keyboard-only, and
// right-to-left. Signed out, as a visitor's requests are. The link is relative, so nothing leaves the site.
test.use( { storageState: { cookies: [], origins: [] } } );

const AXE = path.join( process.cwd(), 'node_modules/axe-core/axe.min.js' );
const NOTICE_WITH_LINK = { ...NOTICE, link_url: '/?p=1', link_label: 'Read more' };
const THEMES = [ 'default', 'perfnotice-lab-sticky-header' ] as const;
const SCHEMES = [ 'light', 'dark' ] as const;

/** axe-core on the banner only: the serious and critical violations, with the nodes they hit. */
async function seriousViolations( page: import( '@playwright/test' ).Page ) {
	await page.addScriptTag( { path: AXE } );
	return page.evaluate( async () => {
		const result = await ( window as any ).axe.run( document.querySelector( '.perfnotice' ), {
			runOnly: { type: 'tag', values: [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] },
		} );
		return result.violations
			.filter( ( v: any ) => v.impact === 'serious' || v.impact === 'critical' )
			.map( ( v: any ) => ( { id: v.id, impact: v.impact, targets: v.nodes.map( ( n: any ) => n.target.join( ' ' ) ) } ) );
	} );
}

test.describe( 'Front-end banner: accessibility', () => {
	test.afterEach( () => {
		clearNotice();
		labTheme( 'default' );
		rtlSite( 'off' );
	} );

	for ( const theme of THEMES ) {
		for ( const scheme of SCHEMES ) {
			test( `axe: no serious or critical violation, ${ theme }, ${ scheme }`, async ( { page } ) => {
				if ( theme !== 'default' ) {
					labTheme( theme );
				}
				setNotice( NOTICE_WITH_LINK );
				await page.emulateMedia( { colorScheme: scheme } );
				await page.goto( labPage(), { waitUntil: 'domcontentloaded' } );
				await expect( page.locator( '.perfnotice' ) ).toBeVisible();
				expect( await seriousViolations( page ) ).toEqual( [] );
			} );
		}
	}

	for ( const scheme of SCHEMES ) {
		test( `axe: no color-contrast violation with own colours #112233/#ffeedd, ${ scheme }`, async ( { page } ) => {
			setNotice( { ...NOTICE_WITH_LINK, schema: 2, bg: '#112233', fg: '#ffeedd' } );
			await page.emulateMedia( { colorScheme: scheme } );
			await page.goto( labPage(), { waitUntil: 'domcontentloaded' } );
			await expect( page.locator( '.perfnotice' ) ).toBeVisible();
			await expect( page.locator( '.perfnotice' ) ).toHaveCSS( 'background-color', 'rgb(17, 34, 51)' );
			expect( ( await seriousViolations( page ) ).filter( ( v: { id: string } ) => v.id === 'color-contrast' ) ).toEqual( [] );
		} );
	}

	test( 'keyboard only: Tab reaches the link, then the close button; the focus ring shows; Enter closes it with no console error', async ( { page } ) => {
		const errors: string[] = [];
		page.on( 'console', ( m ) => m.type() === 'error' && errors.push( m.text() ) );
		page.on( 'pageerror', ( e ) => errors.push( e.message ) );
		setNotice( NOTICE_WITH_LINK );
		await page.goto( labPage(), { waitUntil: 'domcontentloaded' } );
		await expect( page.locator( '.perfnotice' ) ).toBeVisible();

		await page.keyboard.press( 'Tab' );
		await expect( page.locator( '.perfnotice__link' ) ).toBeFocused();
		await page.keyboard.press( 'Tab' );
		await expect( page.locator( '.perfnotice__close' ) ).toBeFocused();
		expect( await page.locator( '.perfnotice__close' ).evaluate( ( el ) => getComputedStyle( el ).outlineStyle ) ).not.toBe( 'none' );

		await page.keyboard.press( 'Enter' );
		await expect( page.locator( '.perfnotice' ) ).toBeHidden();
		expect( errors ).toEqual( [] );
	} );

	test( 'keyboard only: on a new page load, Tab to the close button and Space closes it', async ( { page } ) => {
		setNotice( NOTICE );
		await page.goto( labPage(), { waitUntil: 'domcontentloaded' } );
		await expect( page.locator( '.perfnotice' ) ).toBeVisible();

		await page.keyboard.press( 'Tab' );
		await expect( page.locator( '.perfnotice__close' ) ).toBeFocused();
		await page.keyboard.press( 'Space' );
		await expect( page.locator( '.perfnotice' ) ).toBeHidden();
	} );

	for ( const theme of [ 'default', 'perfnotice-lab-no-body-open' ] as const ) {
		test( `right-to-left, ${ theme }: close button left of the message; banner spans the full width`, async ( { page } ) => {
			rtlSite( 'on' );
			if ( theme !== 'default' ) {
				labTheme( theme );
			}
			setNotice( NOTICE_WITH_LINK );
			await page.goto( labPage(), { waitUntil: 'domcontentloaded' } );
			await expect( page.locator( 'html' ) ).toHaveAttribute( 'dir', 'rtl' );

			const banner = page.locator( '.perfnotice' );
			await expect( banner ).toBeVisible();
			const close = await page.locator( '.perfnotice__close' ).boundingBox();
			const message = await page.locator( '.perfnotice__message' ).boundingBox();
			expect( close, 'close button box' ).not.toBeNull();
			expect( message, 'message box' ).not.toBeNull();
			expect( close!.x + close!.width ).toBeLessThanOrEqual( message!.x );

			const viewport = page.viewportSize()!;
			const box = ( await banner.boundingBox() )!;
			if ( theme === 'default' ) {
				// Top banner: fills its container, the body's content box (block-level, no fixed width).
				const content = await page.evaluate( () => {
					const body = document.body;
					const cs = getComputedStyle( body );
					const extra = [ cs.paddingLeft, cs.paddingRight, cs.borderLeftWidth, cs.borderRightWidth ].reduce( ( sum, v ) => sum + parseFloat( v ), 0 );
					return body.getBoundingClientRect().width - extra;
				} );
				expect( box.width ).toBeCloseTo( content, 0 );
			} else {
				// Fixed to the bottom edge: the full viewport width and at the bottom of it.
				expect( box.width ).toBeCloseTo( viewport.width, 0 );
				expect( box.y + box.height ).toBeCloseTo( viewport.height, 0 );
			}
		} );
	}
} );
