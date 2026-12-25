<?php
/**
 * Tests for Styles.
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice\Tests;

use Performant\SiteNotice\Styles;
use WP_UnitTestCase;

/**
 * Covers Styles.
 */
class StylesTest extends WP_UnitTestCase {

	public function test_css() {
		$css = Styles::css();
		$this->assertLessThanOrEqual( 1024, strlen( $css ) );
		foreach ( array( 'var(--wp--preset--color--contrast,CanvasText)', 'var(--wp--preset--color--base,Canvas)', ':focus-visible', 'html.perfnotice-hide .perfnotice{display:none}' ) as $needle ) {
			$this->assertStringContainsString( $needle, $css );
		}
		$this->assertSame( 1, substr_count( $css, 'position:fixed' ) );
		$this->assertMatchesRegularExpression( '/\.perfnotice--bottom\{position:fixed/', $css );
		foreach ( array( 'url(', '@import', '@font-face', 'left:', 'right:', 'transition', 'animation' ) as $bad ) {
			$this->assertStringNotContainsString( $bad, $css );
		}
	}
}
