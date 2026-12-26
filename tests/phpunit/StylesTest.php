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

	public function test_own_colours_and_font() {
		$this->assertSame( Styles::css(), Styles::css( array( 'font' => 'theme' ) ) );
		$css = Styles::css(
			array(
				'bg'   => '#112233',
				'fg'   => '#ffeedd',
				'font' => 'monospace',
			)
		);
		$this->assertStringContainsString( '--wp--preset--color--contrast:#112233;--wp--preset--color--base:#ffeedd', $css );
		$this->assertStringContainsString( 'ui-monospace,SFMono-Regular,Menlo,Consolas,monospace', $css );
		$this->assertLessThan( 1024, strlen( $css ) );
		$this->assertStringNotContainsString( 'url(', $css );
		$this->assertStringNotContainsString( '@font-face', $css );
	}

	public function test_raw_values_never_printed() {
		$css = Styles::css(
			array(
				'bg'   => 'red;}body{x:y',
				'fg'   => '#fff',
				'font' => 'x;}',
			)
		);
		$this->assertSame( Styles::css(), $css );
	}
}
