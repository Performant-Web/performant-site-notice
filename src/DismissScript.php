<?php
/**
 * The inline footer script behind the close button.
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice;

/**
 * Builds the click handler: hides the banner and remembers the dismissal for this browser session.
 */
final class DismissScript {

	/**
	 * The script's JavaScript, without the script tag. Writes only on a click; never a cookie, never a request.
	 *
	 * With storage off the banner hides on this page only (SPEC §12).
	 *
	 * @return string
	 */
	public static function script(): string {
		return "document.addEventListener('click',function(e){var c=e.target.closest&&e.target.closest('.perfnotice__close');if(!c)return;"
			. "document.documentElement.classList.add('perfnotice-hide');"
			. 'try{window[' . wp_json_encode( EarlyScript::STORAGE_KIND ) . '].setItem(' . wp_json_encode( EarlyScript::STORAGE_KEY )
			. ",c.closest('.perfnotice').getAttribute('data-version'))}catch(x){}});";
	}
}
