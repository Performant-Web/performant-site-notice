<?php
/**
 * The readme and the code stay in step (design-guidance 15, SPEC §13).
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice\Tests;

use Performant\SiteNotice\EarlyScript;
use WP_UnitTestCase;

/**
 * Covers readme.txt.
 */
class ReadmeTest extends WP_UnitTestCase {

	/**
	 * The readme's text.
	 */
	private function readme(): string {
		return (string) file_get_contents( dirname( __DIR__, 2 ) . '/readme.txt' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file.
	}

	/**
	 * Every save error the code returns is listed verbatim in the FAQ.
	 */
	public function test_error_messages_listed(): void {
		$readme   = $this->readme();
		$messages = array();
		foreach ( array( 'Message', 'Schedule', 'Settings', 'PageList', 'Colours' ) as $class ) {
			$source = (string) file_get_contents( dirname( __DIR__, 2 ) . '/src/' . $class . '.php' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file.
			preg_match_all( "/(?:new WP_Error|self::error|self::label_error|->add)\(\s*[^,()]+,\s*'([^']+)'/", $source, $found );
			$messages = array_merge( $messages, $found[1] );
		}
		$this->assertGreaterThanOrEqual( 10, count( $messages ) );
		foreach ( $messages as $message ) {
			$this->assertStringContainsString( $message, $readme );
		}
	}

	/**
	 * The v0.2 readme names the developer hooks and the release entry.
	 */
	public function test_v02_hooks_and_changelog_named(): void {
		$readme = $this->readme();
		$this->assertStringContainsString( 'perfnotice_saved', $readme );
		$this->assertStringContainsString( '= 0.2.0 =', $readme );
		$this->assertStringContainsString( 'Upgrading changes nothing visitors see until you set something.', $readme );
	}

	/**
	 * The close button's description says the closed notice lasts for the visit, not until a change.
	 */
	public function test_close_described_as_visit_only(): void {
		$readme = $this->readme();
		$this->assertStringNotContainsString( 'stays closed until', $readme );
		$this->assertStringContainsString( 'for the rest of that visit', $readme );
	}

	/**
	 * The readme names the dismissal storage in use, and only that one.
	 */
	public function test_storage_named(): void {
		$readme = $this->readme();
		$this->assertStringContainsString( 'sessionStorage', $readme );
		$this->assertStringContainsString( EarlyScript::STORAGE_KIND, $readme );
		$this->assertStringNotContainsString( 'localStorage', $readme );
	}
}
