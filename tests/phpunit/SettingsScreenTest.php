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
				'schema'                => 2,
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
		$order = array( 'perfnotice-message', 'perfnotice-link_url', 'perfnotice-link_label', 'perfnotice-start', 'perfnotice-end', 'perfnotice-clear_caches', 'perfnotice-keep_data', 'perfnotice-preview', 'perfnotice-status' );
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
		// The cart and checkout checkbox is there only when WooCommerce is active (test_woocommerce_checkbox_when_active).
		// Checks the real WooCommerce function, not the class, which a stub in another test can define.
		if ( function_exists( 'wc_get_page_id' ) ) {
			$this->assertStringContainsString( 'perfnotice-hide_on_cart_checkout', $html );
		} else {
			$this->assertStringNotContainsString( 'perfnotice-hide_on_cart_checkout', $html );
		}
		$this->assertStringContainsString( 'A page cache may keep the old page for a while.', $html );
	}

	public function test_clear_caches_checkbox_defaults_to_ticked() {
		$html = $this->html();
		$this->assertMatchesRegularExpression( '/id="perfnotice-clear_caches" name="clear_caches" value="1" checked=.checked. \/> Clear page caches when I save/', $html );
		$this->assertStringContainsString( '<th scope="row">Page caches</th>', $html );
	}

	public function test_clear_caches_checkbox_unticked_when_stored_false() {
		$settings                 = get_option( 'perfnotice_settings' );
		$settings['clear_caches'] = false;
		update_option( 'perfnotice_settings', $settings );
		$html = $this->html();
		$this->assertStringContainsString( 'id="perfnotice-clear_caches" name="clear_caches" value="1" />', $html );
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
		$this->assertSame( "Your theme's files don't call wp_body_open, so the notice shows fixed at the bottom of the screen instead. A cookie consent bar there stays on top of it.", SettingsScreen::theme_line() );

		switch_theme( 'perfnotice-lab-sticky-header' );
		$this->assertSame( "Your theme's files call wp_body_open, so the notice shows at the top of every page.", SettingsScreen::theme_line() );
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
			wp_dequeue_script( 'wp-color-picker' );
			do_action( 'admin_enqueue_scripts', $hook );
			$this->assertFalse( wp_script_is( 'perfnotice-screen', 'enqueued' ), $hook );
			$this->assertFalse( wp_script_is( 'wp-color-picker', 'enqueued' ), $hook );
		}
		do_action( 'admin_enqueue_scripts', $suffix );
		$this->assertTrue( wp_script_is( 'perfnotice-screen', 'enqueued' ) );
		$this->assertTrue( wp_script_is( 'wp-color-picker', 'enqueued' ) );
		$this->assertTrue( wp_style_is( 'wp-color-picker', 'enqueued' ) );
	}

	public function test_colour_and_font_rows() {
		$html = $this->html();
		foreach ( array( 'Background colour', 'Text colour', 'Font', "Back to the theme's colours" ) as $text ) {
			$this->assertStringContainsString( esc_html( $text ), $html );
		}
		$this->assertStringContainsString( 'id="perfnotice-bg" name="bg"', $html );
		$this->assertStringContainsString( 'id="perfnotice-fg" name="fg"', $html );
		$this->assertStringContainsString( 'id="perfnotice-contrast" role="status"', $html );
		$this->assertStringContainsString( esc_html( "Set both colours, or leave both empty to use your theme's colours." ), $html );
		$fonts = array(
			'theme'      => "Theme's font",
			'serif'      => 'Serif (system)',
			'sans-serif' => 'Sans-serif (system)',
			'monospace'  => 'Monospace (system)',
		);
		foreach ( $fonts as $value => $label ) {
			$this->assertStringContainsString( '<option value="' . $value . '"', $html );
			$this->assertStringContainsString( '>' . esc_html( $label ) . '</option>', $html );
		}
		$this->assertLessThan( strpos( $html, 'id="perfnotice-font"' ), strpos( $html, 'id="perfnotice-fg"' ) );
	}

	public function test_saved_colours_are_filled_in() {
		$settings         = get_option( 'perfnotice_settings' );
		$settings['bg']   = '#112233';
		$settings['fg']   = '#ffeedd';
		$settings['font'] = 'monospace';
		update_option( 'perfnotice_settings', $settings );
		$html = $this->html();
		$this->assertStringContainsString( 'value="#112233"', $html );
		$this->assertStringContainsString( 'value="#ffeedd"', $html );
		$this->assertMatchesRegularExpression( '/<option value="monospace" selected=.selected.>/', $html );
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
	private function store_pages( array $ids ): void {
		$o               = get_option( 'perfnotice_settings' );
		$o['hide_pages'] = $ids;
		update_option( 'perfnotice_settings', $o );
	}

	public function test_pages_row_after_cart_checkout_with_front_page_ticked() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			eval( 'class WooCommerce {}' ); // phpcs:ignore Squiz.PHP.Eval.Discouraged -- A stub class for the test.
		}
		$args = array(
			'post_type'  => 'page',
			'post_title' => 'About us',
		);
		$page = self::factory()->post->create( $args );
		$this->store_pages( array( 0, $page ) );
		$html = $this->html();
		$this->assertGreaterThan( strpos( $html, 'perfnotice-hide_on_cart_checkout' ), strpos( $html, 'perfnotice-hide_pages' ) );
		$this->assertLessThan( strpos( $html, 'perfnotice-keep_data' ), strpos( $html, 'perfnotice-hide_pages' ) );
		$this->assertMatchesRegularExpression( '/id="perfnotice-hide_front" name="hide_front" value="1" checked/', $html );
		$this->assertStringContainsString( 'About us', $html );
		$this->assertStringContainsString( 'aria-label="Remove About us"', $html );
		$this->assertStringContainsString( '(Page)', $html );
	}

	public function test_trashed_page_is_missing() {
		$args = array(
			'post_type'  => 'page',
			'post_title' => 'Gone soon',
		);
		$page = self::factory()->post->create( $args );
		$this->store_pages( array( $page ) );
		wp_trash_post( $page );
		$html = $this->html();
		$this->assertStringContainsString( "Missing (ID $page). It will be removed when you save.", $html );
		$this->assertStringNotContainsString( 'Gone soon', $html );
	}

	public function test_empty_state() {
		$this->store_pages( array() );
		$html = $this->html();
		$this->assertStringContainsString( 'None. The notice shows on every page.', $html );
		$this->assertDoesNotMatchRegularExpression( '/id="perfnotice-hide_front"[^>]* checked/', $html );
	}

	public function test_query_budget_with_20_pages() {
		global $wpdb;
		$ids = self::factory()->post->create_many( 20, array( 'post_type' => 'page' ) );
		$this->store_pages( $ids );
		$before = $wpdb->num_queries;
		$this->html();
		$this->assertLessThanOrEqual( 5, $wpdb->num_queries - $before );
	}
}
