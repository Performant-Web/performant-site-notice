<?php
/**
 * Tests for Placement: the banner prints once, at wp_body_open or at wp_footer when the theme lacks it.
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice\Tests;

use Performant\SiteNotice\Placement;
use WP_UnitTestCase;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- the tests fire WordPress's own wp_body_open and wp_footer.
/**
 * Covers Placement: once per request, at the top on wp_body_open, at the bottom as the wp_footer fallback.
 */
class PlacementTest extends WP_UnitTestCase {

	/**
	 * Calls the stub printer received, in order.
	 *
	 * @var string[]
	 */
	private $calls = array();

	/**
	 * The two hooks under test, with their callbacks saved before each test and put back after it.
	 */
	private const HOOKS = array( 'wp_body_open', 'wp_footer' );

	/**
	 * Hook state from before the test, by hook name. Null when the hook had no callbacks yet.
	 *
	 * @var array<string, object|null>
	 */
	private $saved_hooks = array();

	public function set_up() {
		parent::set_up();
		$this->calls = array();
		// Core's own callbacks (the skip link on wp_footer, for one) would print and trip deprecation checks;
		// the test fires the hooks as a theme would, so each starts with none.
		foreach ( self::HOOKS as $hook ) {
			$this->saved_hooks[ $hook ] = isset( $GLOBALS['wp_filter'][ $hook ] ) ? clone $GLOBALS['wp_filter'][ $hook ] : null;
			remove_all_actions( $hook );
		}
	}

	public function tear_down() {
		foreach ( self::HOOKS as $hook ) {
			if ( null === $this->saved_hooks[ $hook ] ) {
				unset( $GLOBALS['wp_filter'][ $hook ] ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- put back the hook state set_up saved.
			} else {
				$GLOBALS['wp_filter'][ $hook ] = $this->saved_hooks[ $hook ]; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- put back the hook state set_up saved.
			}
		}
		switch_theme( WP_DEFAULT_THEME );
		parent::tear_down();
	}

	/**
	 * A stub printer that records where it was asked to print.
	 *
	 * @param string $where 'top' or 'bottom'.
	 */
	public function record( string $where ): void {
		$this->calls[] = $where;
	}

	public function test_body_open_prints_once_at_top() {
		Placement::register( array( $this, 'record' ) );

		do_action( 'wp_body_open' );
		do_action( 'wp_body_open' );
		do_action( 'wp_footer' );

		$this->assertSame( array( 'top' ), $this->calls );
	}

	public function test_footer_fallback_prints_once_at_bottom() {
		Placement::register( array( $this, 'record' ) );

		do_action( 'wp_footer' );

		$this->assertSame( array( 'bottom' ), $this->calls );
	}

	public function test_footer_does_not_repeat_after_body_open() {
		Placement::register( array( $this, 'record' ) );

		do_action( 'wp_body_open' );
		do_action( 'wp_footer' );
		do_action( 'wp_footer' );

		$this->assertSame( array( 'top' ), $this->calls );
	}

	public function test_theme_fires_body_open() {
		register_theme_directory( dirname( __DIR__, 2 ) . '/tests/e2e/fixtures/themes' );
		wp_clean_themes_cache();

		switch_theme( 'perfnotice-lab-sticky-header' );
		$this->assertTrue( Placement::theme_fires_body_open(), 'classic theme with wp_body_open' );

		switch_theme( 'perfnotice-lab-no-body-open' );
		$this->assertFalse( Placement::theme_fires_body_open(), 'classic theme without wp_body_open' );

		switch_theme( 'perfnotice-lab-body-open-comment' );
		$this->assertFalse( Placement::theme_fires_body_open(), 'wp_body_open only in comments' );
	}

	public function test_block_theme_fires_body_open() {
		$block_theme = null;
		foreach ( wp_get_themes() as $slug => $theme ) {
			if ( $theme->is_block_theme() ) {
				$block_theme = $slug;
				break;
			}
		}
		if ( null === $block_theme ) {
			$this->markTestSkipped( 'No block theme installed on the tests site.' );
		}

		switch_theme( $block_theme );
		$this->assertTrue( Placement::theme_fires_body_open(), 'block theme' );
	}
}
// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
