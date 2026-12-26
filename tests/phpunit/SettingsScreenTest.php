<?php
/**
 * Tests for Admin\SettingsScreen.
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice\Tests;

// phpcs:disable WordPress.WP.GlobalVariablesOverride.Prohibited, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Tests build the admin menu the way core does.

use Performant\SiteNotice\Admin\SettingsScreen;
use WP_UnitTestCase;

/**
 * Covers the screen, its theme line, its assets and its query budget.
 */
class SettingsScreenTest extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		update_option(
			'perfnotice_settings',
			array(
				'schema'                => 1,
				'message'               => 'Back soon',
				'link_url'              => 'https://example.com/x',
				'link_label'            => 'More',
				'start'                 => null,
				'end'                   => null,
				'hide_on_cart_checkout' => true,
				'keep_data'             => false,
			)
		);
	}

	private function html(): string {
		ob_start();
		SettingsScreen::render();
		return (string) ob_get_clean();
	}

	public function test_fields_in_order() {
		$html  = $this->html();
		$order = array( 'perfnotice-message', 'perfnotice-link_url', 'perfnotice-link_label', 'perfnotice-start', 'perfnotice-end', 'perfnotice-keep_data', 'perfnotice-preview', 'perfnotice-status' );
		$last  = -1;
		foreach ( $order as $id ) {
			$pos = strpos( $html, 'id="' . $id . '"' );
			$this->assertNotFalse( $pos, $id );
			$this->assertGreaterThan( $last, $pos, $id );
			$last = $pos;
		}
		$this->assertStringContainsString( '>Back soon</textarea>', $html );
		$this->assertStringContainsString( 'value="https://example.com/x"', $html );
		$this->assertStringContainsString( 'maxlength="300"', $html );
		$this->assertStringNotContainsString( 'perfnotice-hide_on_cart_checkout', $html );
		$this->assertStringContainsString( 'A page cache may keep the old page for a while.', $html );
	}

	public function test_woocommerce_checkbox_when_active() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			eval( 'class WooCommerce {}' ); // phpcs:ignore Squiz.PHP.Eval.Discouraged -- A stub class for the test.
		}
		$html = $this->html();
		$this->assertStringContainsString( 'id="perfnotice-hide_on_cart_checkout"', $html );
		$this->assertLessThan( strpos( $html, 'perfnotice-keep_data' ), strpos( $html, 'perfnotice-hide_on_cart_checkout' ) );
	}

	public function test_theme_line() {
		register_theme_directory( PERFNOTICE_DIR . '/tests/e2e/fixtures/themes' );
		wp_clean_themes_cache();
		switch_theme( 'perfnotice-lab-no-body-open' );
		$this->assertStringContainsString( "doesn't call wp_body_open", SettingsScreen::theme_line() );

		switch_theme( 'perfnotice-lab-sticky-header' );
		$this->assertStringContainsString( 'supports wp_body_open', SettingsScreen::theme_line() );
	}

	public function test_assets_only_here() {
		global $submenu;
		$GLOBALS['menu'] = array();
		$submenu         = array();
		\Performant\SiteNotice\Admin\SettingsScreen::register_hooks();
		do_action( 'admin_menu' );
		$suffix = get_plugin_page_hookname( SettingsScreen::SLUG, 'options-general.php' );

		set_current_screen( 'dashboard' );
		foreach ( array( 'index.php', 'options-general.php' ) as $hook ) {
			wp_dequeue_script( 'perfnotice-screen' );
			do_action( 'admin_enqueue_scripts', $hook );
			$this->assertFalse( wp_script_is( 'perfnotice-screen', 'enqueued' ), $hook );
		}
		do_action( 'admin_enqueue_scripts', $suffix );
		$this->assertTrue( wp_script_is( 'perfnotice-screen', 'enqueued' ) );
	}

	public function test_diagnostics_section() {
		$html = $this->html();
		$this->assertStringContainsString( '<h2>Copy diagnostics</h2>', $html );
		$this->assertStringContainsString( '<label for="perfnotice-diagnostics">', $html );
		$this->assertMatchesRegularExpression( '/<textarea id="perfnotice-diagnostics"[^>]*\breadonly\b[^>]*>/', $html );
		$this->assertStringContainsString( '>' . esc_textarea( \Performant\SiteNotice\Diagnostics::text() ) . '</textarea>', $html );
		$this->assertMatchesRegularExpression( '/<button type="button" id="perfnotice-copy"[^>]*\bhidden\b/', $html );
		$this->assertStringContainsString( 'Nothing is sent from your site.', $html );
		$this->assertLessThan( strpos( $html, 'perfnotice-diagnostics' ), strpos( $html, 'id="perfnotice-form"' ) );
	}

	public function test_no_javascript_line_inside_form() {
		$html = $this->html();
		$this->assertStringContainsString( '<noscript><p>Saving needs JavaScript.</p></noscript>', $html );
		$this->assertGreaterThan( strpos( $html, 'id="perfnotice-form"' ), strpos( $html, '<noscript>' ) );
		$this->assertLessThan( strpos( $html, 'class="submit"' ), strpos( $html, '<noscript>' ) );
	}

	public function test_script_loads_translations() {
		global $submenu;
		$GLOBALS['menu'] = array();
		$submenu         = array();
		SettingsScreen::register_hooks();
		do_action( 'admin_menu' );
		$suffix = get_plugin_page_hookname( SettingsScreen::SLUG, 'options-general.php' );

		set_current_screen( 'dashboard' ); // Core's own admin_enqueue_scripts callbacks read the current screen.
		wp_dequeue_script( 'perfnotice-screen' );
		do_action( 'admin_enqueue_scripts', $suffix );
		$script = wp_scripts()->registered['perfnotice-screen'];
		$this->assertContains( 'wp-i18n', $script->deps );
		$this->assertContains( 'wp-api-fetch', $script->deps );
		$this->assertSame( 'performant-site-notice', $script->textdomain );
	}

	public function test_query_budget() {
		global $wpdb;
		$before = $wpdb->num_queries;
		$this->html();
		$this->assertLessThanOrEqual( 5, $wpdb->num_queries - $before );
	}
}
