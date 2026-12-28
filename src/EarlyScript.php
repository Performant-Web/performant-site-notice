<?php
/**
 * The inline <head> script that hides the banner before first paint.
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice;

/**
 * Builds a tiny script that adds `perfnotice-hide` to <html> when the banner was dismissed or is outside its dates.
 */
final class EarlyScript {

	/**
	 * The sessionStorage key. The storage kind is in the name, so a later move to localStorage uses a new key (SPEC §14).
	 */
	public const STORAGE_KEY = 'perfnotice_dismissed_session';

	/**
	 * The browser storage object the dismissal lives in. Both scripts and Copy diagnostics read it from here,
	 * so the word cannot drift between the code, the diagnostics and the readme (SPEC §13, §14).
	 */
	public const STORAGE_KIND = 'sessionStorage';

	/**
	 * The script's JavaScript, without the script tag.
	 *
	 * The version goes in through wp_json_encode and the dates as integers, so nothing else reaches the page (SPEC §13).
	 * The date test matches Schedule::state(); the visitor's clock is used so a cached page still hides itself.
	 *
	 * @param Notice $notice The active notice.
	 * @return string
	 */
	public static function script( Notice $notice ): string {
		return '(function(){var s;try{s=window[' . wp_json_encode( self::STORAGE_KIND ) . '].getItem(' . wp_json_encode( self::STORAGE_KEY ) . ')}catch(e){}'
			. 'var n=Date.now()/1e3,a=' . (int) $notice->start() . ',b=' . (int) $notice->end() . ';'
			. 'if(s===' . wp_json_encode( (string) $notice->version() ) . '||(a&&n<a)||(b&&n>=b))'
			. "document.documentElement.classList.add('perfnotice-hide')})();";
	}
}
