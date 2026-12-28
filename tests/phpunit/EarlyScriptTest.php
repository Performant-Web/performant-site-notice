<?php
/**
 * Tests for the two inline scripts.
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice\Tests;

use Performant\SiteNotice\DismissScript;
use Performant\SiteNotice\EarlyScript;
use Performant\SiteNotice\Notice;
use WP_UnitTestCase;

/**
 * Covers EarlyScript and DismissScript output.
 */
class EarlyScriptTest extends WP_UnitTestCase {

	private function notice( array $values = array() ): Notice {
		return Notice::from_array( array_merge( array( 'message' => 'Hello' ), $values ) );
	}

	private function dated_notice(): Notice {
		$values = array(
			'start' => 1000,
			'end'   => 2000,
		);
		return $this->notice( $values );
	}

	public function test_version_start_and_end_are_embedded() {
		$n      = $this->dated_notice();
		$script = EarlyScript::script( $n );
		$this->assertStringContainsString( '"' . $n->version() . '"', $script );
		$this->assertStringContainsString( 'a=1000,b=2000;', $script );
	}

	public function test_absent_dates_are_zero() {
		$this->assertStringContainsString( 'a=0,b=0;', EarlyScript::script( $this->notice() ) );
	}

	public function test_size_and_contents() {
		$n     = $this->dated_notice();
		$early = EarlyScript::script( $n );
		$close = DismissScript::script();
		$this->assertLessThanOrEqual( 1024, strlen( $early ) + strlen( $close ) );
		foreach ( array( $early, $close ) as $script ) {
			$this->assertStringNotContainsString( 'localStorage', $script );
			$this->assertStringNotContainsString( 'document.cookie', $script );
			$this->assertStringContainsString( 'perfnotice-hide', $script );
			$this->assertStringContainsString( 'perfnotice_dismissed_session', $script );
		}
		$this->assertStringNotContainsString( 'setItem', $early );
		$this->assertStringContainsString( 'setItem', $close );
	}

	/**
	 * Both scripts reach storage through STORAGE_KIND, so a storage word typed into either one would fail here.
	 */
	public function test_both_scripts_use_the_storage_kind() {
		$kind = 'window[' . wp_json_encode( EarlyScript::STORAGE_KIND ) . ']';
		$this->assertStringContainsString( $kind . '.getItem(', EarlyScript::script( $this->notice() ) );
		$this->assertStringContainsString( $kind . '.setItem(', DismissScript::script() );
	}
}
