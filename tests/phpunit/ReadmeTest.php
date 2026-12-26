<?php
/**
 * Tests that readme.txt matches the code it describes.
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice\Tests;

use WP_UnitTestCase;

/**
 * Keeps the FAQ's error messages and the storage name in step with the code.
 */
class ReadmeTest extends WP_UnitTestCase {

	/**
	 * Every error message the code can show must appear verbatim in the readme.
	 */
	public function test_error_messages_listed() {
		$readme   = $this->readme();
		$messages = $this->error_messages();

		$this->assertGreaterThanOrEqual( 10, count( $messages ), 'The regex found too few error messages.' );
		foreach ( $messages as $message ) {
			$this->assertStringContainsString( $message, $readme, "readme.txt is missing: $message" );
		}
	}

	/**
	 * The readme names the browser storage in use, and never the one that is not.
	 */
	public function test_storage_named() {
		$readme = $this->readme();

		$this->assertStringContainsString( 'sessionStorage', $readme );
		$this->assertStringNotContainsString( 'localStorage', $readme );
	}

	/**
	 * The readme text.
	 *
	 * @return string
	 */
	private function readme(): string {
		return (string) file_get_contents( dirname( __DIR__, 2 ) . '/readme.txt' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A local file.
	}

	/**
	 * The second argument of each WP_Error the save paths build, taken from the source.
	 *
	 * @return string[] Unique messages, unescaped.
	 */
	private function error_messages(): array {
		$pattern  = "/(?:new WP_Error\\(|self::error\\(|self::label_error\\()\\s*'[^']*'\\s*,\\s*'((?:[^'\\\\]|\\\\.)*)'/s";
		$messages = array();
		foreach ( array( 'Message.php', 'Schedule.php', 'Settings.php' ) as $file ) {
			$source = (string) file_get_contents( dirname( __DIR__, 2 ) . '/src/' . $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A local file.
			preg_match_all( $pattern, $source, $found );
			foreach ( $found[1] as $message ) {
				$messages[] = stripslashes( $message );
			}
		}
		return array_values( array_unique( $messages ) );
	}
}
