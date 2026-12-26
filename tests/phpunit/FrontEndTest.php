<?php
/**
 * Tests for the front-end wiring in Plugin.
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice\Tests;

use Performant\SiteNotice\Plugin;
use Performant\SiteNotice\Settings;
use ReflectionProperty;
use WP_UnitTestCase;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound, WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- the tests fire WordPress's own hooks.
/**
 * Covers Plugin::front_end(): the banner prints once when active, and nothing is hooked otherwise.
 */
class FrontEndTest extends WP_UnitTestCase {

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
		delete_option( Settings::OPTION );
	}

	public function tear_down() {
		foreach ( self::HOOKS as $hook ) {
			if ( null === $this->saved_hooks[ $hook ] ) {
				unset( $GLOBALS['wp_filter'][ $hook ] ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- put back the saved hook state.
			} else {
				$GLOBALS['wp_filter'][ $hook ] = $this->saved_hooks[ $hook ]; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- put back the saved hook state.
			}
		}
		remove_all_filters( 'perfnotice_show' );
		parent::tear_down();
	}

	/**
	 * Save a notice, go to the home page and run the request's hooks.
	 *
	 * @param array $values Settings values to store.
	 * @return string What the three print hooks output.
	 */
	private function render( array $values = array() ): string {
		$values = array_merge( array( 'message' => 'Hello' ), $values );
		update_option( Settings::OPTION, array_merge( Settings::get(), $values ), true );
		$this->go_to( '/' );
		ob_start();
		do_action( 'template_redirect' );
		foreach ( self::HOOKS as $hook ) {
			do_action( $hook );
		}
		return (string) ob_get_clean();
	}

	public function test_active_banner() {
		$out = $this->render();
		$this->assertSame( 1, substr_count( $out, '<style id="perfnotice-css">' ) );
		$this->assertSame( 1, substr_count( $out, 'class="perfnotice"' ) );
	}

	/**
	 * Cases where no banner shows.
	 *
	 * @return array<string, array>
	 */
	public function no_banner_cases(): array {
		return array(
			'empty message'   => array( array( 'message' => '' ), false ),
			'end in past'     => array( array( 'end' => time() - 3600 ), false ),
			'start in future' => array( array( 'start' => time() + 3600 ), false ),
			'filter says no'  => array( array(), true ),
		);
	}

	/**
	 * Nothing is printed or hooked when the banner is not to show.
	 *
	 * @dataProvider no_banner_cases
	 *
	 * @param array $values  Settings overrides.
	 * @param bool  $filter  Whether to make perfnotice_show return false.
	 */
	public function test_nothing_without_an_active_banner( array $values, bool $filter ) {
		if ( $filter ) {
			add_filter( 'perfnotice_show', '__return_false' );
		}
		$out = $this->render( $values );
		$this->assertStringNotContainsString( 'perfnotice', $out );
		foreach ( self::HOOKS as $hook ) {
			$this->assertFalse( has_action( $hook ), "$hook has no callback" );
		}
	}

	public function test_no_option_prints_nothing() {
		delete_option( Settings::OPTION );
		$this->go_to( '/' );
		ob_start();
		do_action( 'template_redirect' );
		do_action( 'wp_head' );
		do_action( 'wp_body_open' );
		do_action( 'wp_footer' );
		$this->assertStringNotContainsString( 'perfnotice', (string) ob_get_clean() );
		$this->assertFalse( has_action( 'wp_body_open' ) );
	}

	/**
	 * With a saved notice and with no option at all (a missing row would cost a query if read with get_option).
	 *
	 * @return array<string, array>
	 */
	public function budget_cases(): array {
		return array(
			'saved notice' => array( true ),
			'no option'    => array( false ),
		);
	}

	/**
	 * The callbacks add no query.
	 *
	 * @dataProvider budget_cases
	 *
	 * @param bool $saved Whether a notice is saved.
	 */
	public function test_query_budget( bool $saved ) {
		global $wpdb;
		if ( $saved ) {
			update_option( Settings::OPTION, array_merge( Settings::get(), array( 'message' => 'Hello' ) ), true );
		}
		wp_cache_delete( 'notoptions', 'options' );
		$this->go_to( '/' );
		wp_load_alloptions();

		$run = function () use ( $wpdb ): int {
			foreach ( self::HOOKS as $hook ) {
				remove_all_actions( $hook );
			}
			$before = $wpdb->num_queries;
			ob_start();
			do_action( 'template_redirect' );
			foreach ( self::HOOKS as $hook ) {
				do_action( $hook );
			}
			ob_end_clean();
			return $wpdb->num_queries - $before;
		};

		$with = $run();
		remove_action( 'template_redirect', array( Plugin::class, 'front_end' ) );
		$without = $run();
		$this->assertSame( $without, $with );
	}

	public function test_admin_boot_adds_nothing() {
		$booted = new ReflectionProperty( Plugin::class, 'booted' );
		$booted->setAccessible( true );
		remove_action( 'template_redirect', array( Plugin::class, 'front_end' ) );
		$booted->setValue( null, false );
		set_current_screen( 'dashboard' );

		Plugin::boot();

		$this->assertFalse( has_action( 'template_redirect', array( Plugin::class, 'front_end' ) ) );
		// Leave the plugin as the test suite found it.
		set_current_screen( 'front' );
		add_action( 'template_redirect', array( Plugin::class, 'front_end' ) );
	}

	public function test_chosen_page_prints_nothing_and_costs_no_queries() {
		global $wpdb;
		$page = self::factory()->post->create( array( 'post_type' => 'page' ) );
		update_option( Settings::OPTION, array_merge( Settings::get(), array( 'message' => 'Hello' ) ), true );

		$run   = function ( array $chosen ) use ( $wpdb, $page ): array {
			update_option( Settings::OPTION, array_merge( Settings::get(), array( 'hide_pages' => $chosen ) ), true );
			$this->go_to( get_permalink( $page ) );
			$before = $wpdb->num_queries;
			ob_start();
			do_action( 'template_redirect' );
			foreach ( self::HOOKS as $hook ) {
				do_action( $hook );
			}
			return array( (string) ob_get_clean(), $wpdb->num_queries - $before );
		};
		$first = $run( array() );
		foreach ( self::HOOKS as $hook ) {
			remove_all_actions( $hook );
		}
		$second = $run( array( $page ) );
		$this->assertStringContainsString( 'perfnotice', $first[0] );
		$this->assertSame( '', $second[0] );
		$this->assertLessThanOrEqual( $first[1], $second[1] );
	}
}
