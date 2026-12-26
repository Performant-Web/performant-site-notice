<?php
/**
 * Tests for Admin\VisitorCheck.
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice\Tests;

// phpcs:disable WordPress.WP.GlobalVariablesOverride.Prohibited, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Tests fire core's admin hook.

use Performant\SiteNotice\Admin\SettingsScreen;
use Performant\SiteNotice\Admin\VisitorCheck;
use WP_UnitTestCase;

/**
 * Covers the F12 section: where the script loads, what it is given, and that the server requests nothing.
 */
class VisitorCheckTest extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		update_option(
			'perfnotice_settings',
			array(
				'schema'                => 2,
				'message'               => 'Secret sale wording',
				'start'                 => null,
				'end'                   => null,
				'hide_on_cart_checkout' => false,
				'hide_pages'            => array( 0, 5 ),
				'keep_data'             => false,
			)
		);
		set_current_screen( 'dashboard' );
		$GLOBALS['menu']    = array();
		$GLOBALS['submenu'] = array();
		SettingsScreen::register_hooks();
		do_action( 'admin_menu' );
		wp_dequeue_script( VisitorCheck::HANDLE );
	}

	public function test_script_loads_on_our_screen_only() {
		$suffix = get_plugin_page_hookname( SettingsScreen::SLUG, 'options-general.php' );
		do_action( 'admin_enqueue_scripts', 'index.php' );
		$this->assertFalse( wp_script_is( VisitorCheck::HANDLE, 'enqueued' ) );
		do_action( 'admin_enqueue_scripts', $suffix );
		$this->assertTrue( wp_script_is( VisitorCheck::HANDLE, 'enqueued' ) );
	}

	public function test_data_has_the_facts_and_no_message() {
		$data = VisitorCheck::data();
		$this->assertSame( home_url( '/' ), $data['home'] );
		$this->assertSame( 'active', $data['state'] );
		$this->assertTrue( $data['hidesFront'] );
		$this->assertTrue( $data['hasChosen'] );
		$this->assertFalse( $data['hidesCartCheckout'] );
		$this->assertIsBool( $data['bodyOpen'] );
		$this->assertArrayHasKey( 'version', $data );
		$this->assertStringNotContainsString( 'Secret sale', wp_json_encode( $data ) );
	}

	public function test_inline_data_is_printed_before_the_script() {
		$suffix = get_plugin_page_hookname( SettingsScreen::SLUG, 'options-general.php' );
		do_action( 'admin_enqueue_scripts', $suffix );
		$before = wp_scripts()->get_inline_script_data( VisitorCheck::HANDLE, 'before' );
		$this->assertStringContainsString( '"home"', $before );
		$this->assertStringNotContainsString( 'Secret sale', $before );
	}

	public function test_section_prints_button_and_status() {
		ob_start();
		VisitorCheck::render();
		$html = (string) ob_get_clean();
		$this->assertStringContainsString( 'What visitors see', $html );
		$this->assertStringContainsString( 'Check what visitors see', $html );
		$this->assertStringContainsString( 'id="perfnotice-check-result" role="status"', $html );
	}

	public function test_server_makes_no_request() {
		$source = (string) file_get_contents( dirname( __DIR__, 2 ) . '/src/Admin/VisitorCheck.php' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A local source file, not a URL.
		$this->assertStringNotContainsString( 'wp_remote_', $source );
	}
}
