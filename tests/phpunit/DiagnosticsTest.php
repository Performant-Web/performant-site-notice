<?php
/**
 * Tests for Diagnostics (CORE C8).
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice\Tests;

use Performant\SiteNotice\Diagnostics;
use Performant\SiteNotice\EarlyScript;
use Performant\SiteNotice\Placement;
use WP_UnitTestCase;

/**
 * Covers the sections, that nothing personal is in the block, the problems and Site Health.
 */
class DiagnosticsTest extends WP_UnitTestCase {

	public function tear_down() {
		switch_theme( WP_DEFAULT_THEME );
		parent::tear_down();
	}

	/**
	 * Save the settings option directly.
	 *
	 * @param array<string, mixed> $values Values over the defaults.
	 */
	private function save( array $values ): void {
		update_option(
			'perfnotice_settings',
			array_merge(
				array(
					'schema'                => 2,
					'message'               => 'Back soon',
					'link_url'              => '',
					'link_label'            => '',
					'start'                 => null,
					'end'                   => null,
					'hide_on_cart_checkout' => true,
					'keep_data'             => false,
				),
				$values
			)
		);
	}

	public function test_sections() {
		$this->save( array() );
		$text = Diagnostics::text();
		$last = -1;
		foreach ( array( '### WordPress', '### Performant Site Notice', '### Plugins', '### Problems' ) as $heading ) {
			$pos = strpos( $text, $heading . "\n" );
			$this->assertNotFalse( $pos, $heading );
			$this->assertGreaterThan( $last, $pos, $heading );
			$last = $pos;
		}
		foreach ( Diagnostics::facts() as $section => $facts ) {
			foreach ( $facts as $label => $value ) {
				$line = is_int( $label ) ? $value : $label . ': ' . $value;
				$this->assertStringContainsString( "\n" . $line . "\n", $text, $section );
			}
		}
		$this->assertStringContainsString( "\nVersion: " . PERFNOTICE_VERSION . "\n", $text );
		$this->assertStringContainsString( "\nState: active\n", $text );
		$this->assertStringContainsString( "\nDismissal storage: sessionStorage\n", $text );
		// The same word the scripts write with: a literal here alone would drift from them.
		$this->assertStringContainsString( "\nDismissal storage: " . EarlyScript::STORAGE_KIND . "\n", $text );
		$this->assertStringContainsString( "\nLog: none: the plugin keeps no log\n", $text );
	}

	public function test_nothing_personal() {
		$this->save(
			array(
				'message'  => 'Secret sale for alice@example.com',
				'link_url' => 'https://example.com/private?token=abc',
			)
		);
		$text = Diagnostics::text();
		$this->assertStringNotContainsString( 'Secret sale', $text );
		$this->assertStringNotContainsString( 'alice@example.com', $text );
		$this->assertStringNotContainsString( '/private', $text );
		$this->assertStringNotContainsString( 'token', $text );
		$this->assertStringContainsString( "\nMessage length: 33\n", $text );
		$this->assertStringContainsString( "\nLink: yes\n", $text );
	}

	/**
	 * Theme, page cache and state, and the problem expected (null for none).
	 *
	 * @return array<string, array{0: string, 1: bool, 2: int|null, 3: string|null}>
	 */
	public function problems_provider(): array {
		return array(
			'theme without wp_body_open'    => array( 'perfnotice-lab-no-body-open', false, null, '#wp-body-open' ),
			'page cache and scheduled'      => array( 'twentytwentyfive', true, 4102444800, '#page-cache' ),
			'block theme, active, no cache' => array( 'twentytwentyfive', false, null, null ),
		);
	}

	/**
	 * WordPress defines WP_CACHE (false) while it loads, so the page cache is passed to problems() directly.
	 *
	 * @dataProvider problems_provider
	 *
	 * @param string      $theme      Theme to switch to.
	 * @param bool        $page_cache Whether WP_CACHE is on.
	 * @param int|null    $start      Start, UTC seconds.
	 * @param string|null $anchor     The Learn more anchor expected, or null for none.
	 */
	public function test_problems( string $theme, bool $page_cache, $start, $anchor ) {
		register_theme_directory( PERFNOTICE_DIR . '/tests/e2e/fixtures/themes' );
		wp_clean_themes_cache();
		switch_theme( $theme );
		$this->save( array( 'start' => $start ) );

		$state    = Diagnostics::facts()['Performant Site Notice']['State'];
		$problems = Diagnostics::problems( Placement::theme_fires_body_open(), $state, $page_cache );
		if ( ! $page_cache ) {
			$this->assertSame( $problems, Diagnostics::facts()['Problems'] );
		}
		if ( null === $anchor ) {
			$this->assertSame( array(), $problems );
			$this->assertStringContainsString( "### Problems\nnone\n", Diagnostics::text() );
			return;
		}
		$this->assertCount( 1, $problems );
		$this->assertStringStartsWith( 'Problem: ', $problems[0] );
		$this->assertStringContainsString( ' Fix: ', $problems[0] );
		$this->assertStringEndsWith( 'Learn more: https://performantweb.com/guides/performant-site-notice/' . $anchor, $problems[0] );
	}

	public function test_wording_says_what_is_read() {
		register_theme_directory( PERFNOTICE_DIR . '/tests/e2e/fixtures/themes' );
		wp_clean_themes_cache();
		switch_theme( 'perfnotice-lab-body-open-comment' );
		$this->save( array() );
		$text = Diagnostics::text();
		$this->assertStringContainsString( "\nTheme files call wp_body_open: no\n", $text );
		$this->assertStringContainsString( "\nWP_CACHE constant: ", $text );
		$this->assertStringNotContainsString( 'Theme fires', $text );
		$this->assertStringNotContainsString( 'Page cache constant', $text );

		$problems = Diagnostics::problems( true, 'scheduled', true );
		$this->assertStringStartsWith( 'Problem: The WP_CACHE constant is on, so a page cache may keep serving pages', $problems[0] );
	}

	public function test_site_health() {
		$this->save( array() );
		// Plugin::boot() hooks this only in the admin; the test suite boots as a front-end request.
		if ( ! has_filter( 'debug_information', array( Diagnostics::class, 'site_health' ) ) ) {
			add_filter( 'debug_information', array( Diagnostics::class, 'site_health' ) );
		}
		$info = apply_filters( 'debug_information', array() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core's Site Health filter.
		$this->assertArrayHasKey( 'performant-site-notice', $info );

		$facts    = Diagnostics::facts();
		$expected = array();
		foreach ( $facts['Performant Site Notice'] as $label => $value ) {
			$expected[ $label ] = $value;
		}
		$expected['Problems'] = array() === $facts['Problems'] ? 'none' : implode( "\n", $facts['Problems'] );

		$actual = array();
		foreach ( $info['performant-site-notice']['fields'] as $field ) {
			$actual[ $field['label'] ] = $field['value'];
		}
		$this->assertSame( $expected, $actual );
		$this->assertSame( 'Performant Site Notice', $info['performant-site-notice']['label'] );
	}
}
