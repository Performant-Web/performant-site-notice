import type { Page } from '@playwright/test';

/** Record the banner's computed display the moment it is inserted (window.__perfnoticeSeen). */
export async function observeBanner( page: Page ): Promise< void > {
	await page.addInitScript( () => {
		( window as any ).__perfnoticeSeen = null;
		new MutationObserver( () => {
			const el = document.querySelector( '.perfnotice' );
			if ( el && ( window as any ).__perfnoticeSeen === null ) {
				( window as any ).__perfnoticeSeen = getComputedStyle( el ).display;
			}
		} ).observe( document, { childList: true, subtree: true } );
	} );
}

export const seenDisplay = ( page: Page ) => page.evaluate( () => ( window as any ).__perfnoticeSeen );

export const NOTICE = {
	schema: 1,
	message: 'Sale ends Friday',
	link_url: '',
	link_label: '',
	start: null,
	end: null,
	hide_on_cart_checkout: true,
	keep_data: false,
};
