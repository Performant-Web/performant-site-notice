<?php
/**
 * Test-only stand-in for a consent-bar plugin (SPEC §11): fixed to the bottom edge, 80 px tall.
 *
 * @package Performant\SiteNotice
 */

add_action(
	'wp_footer',
	static function () {
		echo '<div id="lab-consent-bar" style="position:fixed;left:0;right:0;bottom:0;height:80px;z-index:100000;background:#222;color:#fff;">Cookie consent (test)</div>';
	}
);
