<?php
/**
 * Tests for when the inline scripts are printed.
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice\Tests;

use Performant\SiteNotice\Settings;
use WP_UnitTestCase;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound, WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- the tests fire WordPress's own hooks.
/**
 * Covers the scripts' printing in Plugin::front_end().
 */
class DismissScriptTest extends WP_UnitTestCase {

	private const HOOKS = array( 'wp_head', 'wp_body_open', 'wp_footer' );

	/**
	 * Hook state from before the test.
	 *
	 * @var array<string, object|null>
	 */
	private $saved_hooks = array();

	public function set_up() {
		parent::set_up();
		foreach ( self::HOOKS as $hook ) {
			$this->saved_hooks[ $hook ] = isset( $GLOBALS['wp_filter'][ $hook ] ) ? clone $GLOBALS['wp_filter'][ $hook ] : null;
			remove_all_actions( $hook );
		}
	}

	public function tear_down() {
		foreach ( self::HOOKS as $hook ) {
			if ( null === $this->saved_hooks[ $hook ] ) {
				unset( $GLOBALS['wp_filter'][ $hook ] ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- put back the saved hook state.
			} else {
				$GLOBALS['wp_filter'][ $hook ] = $this->saved_hooks[ $hook ]; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- put back the saved hook state.
			}
		}
		parent::tear_down();
	}

	private function render( array $values ): string {
		update_option( Settings::OPTION, array_merge( Settings::get(), $values ), true );
		$this->go_to( '/' );
		ob_start();
		do_action( 'template_redirect' );
		foreach ( self::HOOKS as $hook ) {
			do_action( $hook );
		}
		return (string) ob_get_clean();
	}

	public function test_printed_only_with_an_active_banner() {
		$cases = array(
			array( 'message' => '' ),
			array(
				'message' => 'Hi',
				'end'     => time() - 3600,
			),
			array(
				'message' => 'Hi',
				'start'   => time() + 3600,
			),
		);
		foreach ( $cases as $values ) {
			remove_all_actions( 'template_redirect' );
			add_action( 'template_redirect', array( \Performant\SiteNotice\Plugin::class, 'front_end' ) );
			foreach ( self::HOOKS as $hook ) {
				remove_all_actions( $hook );
			}
			$out = $this->render( $values );
			$this->assertStringNotContainsString( 'perfnotice', $out );
		}
	}

	public function test_active_banner_prints_both_scripts_in_order() {
		$out = $this->render( array( 'message' => 'Hi' ) );
		$this->assertSame( 2, substr_count( $out, '<script' ) );
		$this->assertLessThan( strpos( $out, '<style id="perfnotice-css">' ), strpos( $out, '<script' ) );
		$this->assertGreaterThan( strpos( $out, 'class="perfnotice"' ), strrpos( $out, '<script' ) );
	}
}
