import type { Page } from '@playwright/test';
import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import { clearNotice, deletePages, labNamedPage, rtlSite, setNotice } from '../utils/lab';
import { NOTICE } from '../utils/banner';
import { OUR_SCREEN } from '../utils/main-flow';

// Org pain suite, accessibility (QUALITY §3, SPEC §12 "keyboard only and axe"): axe-core on each state
// of Settings → Site Notice, failing on any violation of impact serious or critical. Moderate and minor
// ones are attached to the test's report, not failed on. Then a keyboard-only pass of the empty screen.
// Copied from performant-visual-regression-testing's tests/e2e/org/ (itself from the pilot).
//
// axe-core is injected from node_modules (in the lockfile through @wordpress/scripts), not through
// @axe-core/playwright: calling axe.run() ourselves is all the wrapper would do here.
//
// Only our part of the page is checked: #wpbody-content, without WordPress core's chrome around it
// (admin bar, admin menu, footer), which isn't ours to fix. Nothing inside it is excluded today; a
// core violation there would be excluded here by selector, with its core ticket.
const SCREEN = OUR_SCREEN as string;
const AXE = require.resolve( 'axe-core/axe.min.js' );
const TAGS = [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ];
const FAIL_ON = [ 'serious', 'critical' ];
const WRAPPER = [ '#wpbody-content' ];
const HEADING = { level: 1, name: 'Site Notice' } as const;

type Violation = { id: string; impact: string | null; help: string; nodes: string[] };

async function axeViolations( page: Page, include: string[] ): Promise< Violation[] > {
	await page.addScriptTag( { path: AXE } );
	return page.evaluate( async ( { tags, selectors } ) => {
		// @ts-expect-error axe is the global the injected script defines.
		const results = await window.axe.run( { include: selectors.map( ( s: string ) => [ s ] ) }, { runOnly: { type: 'tag', values: tags }, iframes: false } );
		return results.violations.map( ( v: { id: string; impact: string | null; help: string; nodes: { target: string[] }[] } ) => ( {
			id: v.id,
			impact: v.impact,
			help: v.help,
			nodes: v.nodes.map( ( node ) => node.target.join( ' ' ) ),
		} ) );
	}, { tags: TAGS, selectors: include } );
}

async function expectAccessible( page: Page, name: string, include: string[] = WRAPPER ): Promise< void > {
	const violations = await axeViolations( page, include );
	await test.info().attach( `axe-${ name }`, { body: JSON.stringify( violations, null, '\t' ), contentType: 'application/json' } );
	const blocking = violations.filter( ( v ) => FAIL_ON.includes( v.impact ?? '' ) );
	expect( blocking, `serious or critical axe violations on ${ name }` ).toEqual( [] );
}

/**
 * Number the screen's visible controls in DOM order (data-perfnotice-kbd) and return their names.
 * Every input, textarea, select, button and link of ours, so a new control is in the pass at once.
 * The preview is a picture of the banner, not a control: its close button is left out.
 */
async function numberControls( page: Page ): Promise< string[] > {
	return page.evaluate( () => {
		const controls = Array.from( document.querySelectorAll< HTMLElement >( '#wpbody-content .wrap :is(input, textarea, select, button, a[href])' ) )
			.filter( ( el ) => ! ( el as HTMLInputElement ).disabled && ! el.closest( '#perfnotice-preview' ) && el.getClientRects().length > 0 && getComputedStyle( el ).visibility !== 'hidden' );
		return controls.map( ( el, i ) => {
			el.setAttribute( 'data-perfnotice-kbd', String( i ) );
			return el.id || el.textContent?.trim() || el.tagName;
		} );
	} );
}

/** The focused control's number, and whether it shows a focus indicator (an outline or a box-shadow). */
async function focused( page: Page ): Promise< { index: number; visible: boolean } > {
	return page.evaluate( () => {
		const el = document.activeElement as HTMLElement | null;
		const index = Number( el?.getAttribute( 'data-perfnotice-kbd' ) ?? -1 );
		if ( ! el ) {
			return { index, visible: false };
		}
		const style = getComputedStyle( el );
		const outline = style.outlineStyle !== 'none' && parseFloat( style.outlineWidth ) > 0;
		return { index, visible: el.matches( ':focus-visible' ) && ( outline || style.boxShadow !== 'none' ) };
	} );
}

const V02 = { ...NOTICE, schema: 2, link_url: '', link_label: '' };
const MISSING_ID = 999999999;
let chosenId = 0;

/** The v0.2 parts: one chosen page, one missing entry, own colours, the contrast line and a visitor check. */
async function showV02States( page: Page ): Promise< void > {
	setNotice( { ...V02, hide_pages: [ chosenId, MISSING_ID ], bg: '#112233', fg: '#ffeedd' } );
	await page.goto( SCREEN );
	await expect( page.locator( '#perfnotice-pages-list' ) ).toContainText( 'Frontend a11y chosen' );
	await expect( page.locator( '#perfnotice-pages-list' ) ).toContainText( 'Missing' );
	// A low-contrast pair typed in: the warning is text, not a colour alone.
	for ( const [ id, value ] of [ [ 'bg', '#ffffff' ], [ 'fg', '#777777' ] ] ) {
		const input = page.locator( `#perfnotice-${ id }` );
		if ( ! ( await input.isVisible() ) ) {
			await input.locator( 'xpath=ancestor::td' ).locator( '.wp-color-result' ).click();
		}
		await input.fill( value );
		await input.dispatchEvent( 'input' );
	}
	await expect( page.locator( '#perfnotice-contrast' ) ).toContainText( 'Low contrast' );
	// Clicked in the page: the RTL fixture flips only the direction, so core's admin menu may sit over the button.
	await page.locator( '#perfnotice-check' ).evaluate( ( el ) => ( el as HTMLButtonElement ).click() );
	await expect( page.locator( '#perfnotice-check-result' ) ).not.toBeEmpty();
}

test.describe( 'Org pain suite: accessibility', () => {
	test.beforeAll( () => {
		chosenId = labNamedPage( 'Frontend a11y chosen' ).id;
	} );

	test.afterAll( () => {
		deletePages( [ chosenId ] );
	} );

	test.beforeEach( () => {
		clearNotice();
	} );

	test.afterEach( () => {
		clearNotice();
		rtlSite( 'off' );
	} );

	for ( const scheme of [ 'light', 'dark' ] as const ) {
		test( `the v0.2 rows and states: a chosen page, a missing entry, low contrast, a visitor check (${ scheme })`, async ( { page } ) => {
			await page.emulateMedia( { colorScheme: scheme } );
			await showV02States( page );
			await expectAccessible( page, `v02-${ scheme }` );
		} );
	}

	for ( const width of [ 1280, 390 ] ) {
		test( `right-to-left: the screen with the v0.2 rows has no horizontal scroll at ${ width }px`, async ( { page } ) => {
			rtlSite( 'on' );
			await page.setViewportSize( { width, height: 900 } );
			await showV02States( page );
			await expect( page.locator( 'html' ) ).toHaveAttribute( 'dir', 'rtl' );
			const overflow = await page.evaluate( () => document.documentElement.scrollWidth - document.documentElement.clientWidth );
			expect( overflow, 'horizontal overflow in pixels' ).toBeLessThanOrEqual( 0 );
		} );
	}

	test( 'the empty screen', async ( { page } ) => {
		await page.goto( SCREEN );
		await expect( page.getByRole( 'heading', HEADING ) ).toBeVisible();
		await expectAccessible( page, 'empty' );
	} );

	test( 'a saved notice, with the preview and Copy diagnostics', async ( { page } ) => {
		setNotice( { ...NOTICE, link_url: '/?p=1', link_label: 'Read more' } );
		await page.goto( SCREEN );
		await expect( page.locator( '#perfnotice-preview .perfnotice__message' ) ).toContainText( NOTICE.message );
		await expect( page.getByRole( 'heading', { level: 2, name: 'Copy diagnostics' } ) ).toBeVisible();
		await expect( page.locator( '#perfnotice-diagnostics' ) ).not.toBeEmpty();
		await expectAccessible( page, 'saved' );
	} );

	test( 'the field error after Save with the start after the end', async ( { page } ) => {
		await page.goto( SCREEN );
		await page.locator( '#perfnotice-message' ).fill( 'Hello' );
		await page.locator( '#perfnotice-start' ).fill( '2031-01-02T10:00' );
		await page.locator( '#perfnotice-end' ).fill( '2031-01-01T10:00' );
		await page.getByRole( 'button', { name: 'Save' } ).click();
		await expect( page.locator( '#perfnotice-status .notice-error' ) ).toBeVisible();
		await expect( page.locator( '#perfnotice-end' ) ).toHaveAttribute( 'aria-invalid', 'true' );
		await expectAccessible( page, 'field-error' );
	} );

	test( 'keyboard only: Tab from the first field reaches every control in order, each with a visible focus', async ( { page } ) => {
		setNotice( { ...V02, hide_pages: [ chosenId, 0 ], bg: '#112233', fg: '#ffeedd' } );
		await page.goto( SCREEN );
		await expect( page.getByRole( 'heading', HEADING ) ).toBeVisible();
		const names = await numberControls( page );
		expect( names[ 0 ], 'the first control is the Message field' ).toBe( 'perfnotice-message' );
		for ( const name of [ 'perfnotice-link_url', 'perfnotice-link_label', 'perfnotice-start', 'perfnotice-end', 'perfnotice-keep_data', 'Save', 'perfnotice-diagnostics' ] ) {
			expect( names, `${ name } is a control of the screen` ).toContain( name );
		}
		// The v0.2 controls (the colour inputs are reached through their swatch buttons until opened).
		for ( const name of [ 'perfnotice-hide_front', 'Remove', 'perfnotice-pages-search', 'perfnotice-colours-reset', 'perfnotice-font', 'perfnotice-clear_caches', 'perfnotice-check-path', 'perfnotice-check' ] ) {
			expect( names, `${ name } is a control of the screen` ).toContain( name );
		}
		expect( await page.locator( '#wpbody-content .wrap .wp-color-result[data-perfnotice-kbd]' ).count(), 'both colour pickers are in the pass' ).toBe( 2 );
		if ( await page.locator( '#perfnotice-copy' ).isVisible() ) {
			expect( names ).toContain( 'perfnotice-copy' );
		}

		await page.locator( '#perfnotice-message' ).focus();
		const reached: number[] = [];
		const unseen: string[] = [];
		// A date and time field takes several Tabs (one per part), so allow plenty; stop after the last control.
		for ( let press = 0; press < 80; press++ ) {
			const now = await focused( page );
			if ( now.index !== reached[ reached.length - 1 ] ) {
				reached.push( now.index );
				if ( now.index >= 0 && ! now.visible ) {
					unseen.push( names[ now.index ] );
				}
			}
			if ( now.index === names.length - 1 ) {
				break;
			}
			await page.keyboard.press( 'Tab' );
		}
		expect( reached.map( ( i ) => names[ i ] ?? 'outside our screen' ), 'controls reached by Tab, in order' ).toEqual( names );
		expect( unseen, 'controls without a visible focus indicator' ).toEqual( [] );
	} );
} );
