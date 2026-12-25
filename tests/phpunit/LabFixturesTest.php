<?php
/**
 * The e2e lab themes are valid and differ in the way the specs rely on.
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice\Tests;

use WP_UnitTestCase;

/**
 * Covers tests/e2e/fixtures/themes.
 */
class LabFixturesTest extends WP_UnitTestCase {

	private const NO_BODY_OPEN = 'perfnotice-lab-no-body-open';
	private const STICKY       = 'perfnotice-lab-sticky-header';

	private function themes_dir(): string {
		return PERFNOTICE_DIR . '/tests/e2e/fixtures/themes';
	}

	private function source( string $slug ): string {
		return (string) file_get_contents( $this->themes_dir() . "/$slug/index.php" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A local file.
	}

	public function test_both_lab_themes_are_valid() {
		register_theme_directory( $this->themes_dir() );
		wp_clean_themes_cache();
		foreach ( array( self::NO_BODY_OPEN, self::STICKY ) as $slug ) {
			$theme = wp_get_theme( $slug, $this->themes_dir() );
			$this->assertTrue( $theme->exists(), $slug );
			$this->assertFalse( $theme->errors(), $slug );
		}
	}

	public function test_only_the_sticky_theme_calls_wp_body_open() {
		foreach ( glob( $this->themes_dir() . '/' . self::NO_BODY_OPEN . '/*.php' ) as $file ) {
			$this->assertStringNotContainsString( 'wp_body_open', (string) file_get_contents( $file ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A local file.
		}
		$this->assertStringContainsString( 'wp_body_open', $this->source( self::STICKY ) );
	}

	public function test_both_themes_call_head_and_footer() {
		foreach ( array( self::NO_BODY_OPEN, self::STICKY ) as $slug ) {
			$this->assertStringContainsString( 'wp_head()', $this->source( $slug ) );
			$this->assertStringContainsString( 'wp_footer()', $this->source( $slug ) );
		}
	}
}
