<?php
/**
 * Test-only: makes the site right-to-left, as WordPress's own RTL Tester does, with no language pack.
 * Copied into the tests site's mu-plugins by tests/e2e/banner-a11y.spec.ts and removed after it.
 *
 * @package Performant\SiteNotice
 */

add_action(
	'init',
	static function () {
		global $wp_locale;
		if ( $wp_locale ) {
			$wp_locale->text_direction = 'rtl';
		}
	}
);
