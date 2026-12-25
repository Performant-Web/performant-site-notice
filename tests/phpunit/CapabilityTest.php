<?php
/**
 * Tests for who may use the REST route (SPEC §8 flow 9).
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice\Tests;

// phpcs:disable WordPress.WP.GlobalVariablesOverride.Prohibited, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Tests build the admin menu the way core does.

use WP_REST_Request;
use WP_UnitTestCase;

/**
 * Covers the capability check on the settings route.
 */
class CapabilityTest extends WP_UnitTestCase {

	/**
	 * Dispatch a request as the current user.
	 *
	 * @param string $method HTTP method.
	 * @return int Status.
	 */
	private function status( $method ) {
		$request = new WP_REST_Request( $method, '/performant-notice/v1/settings' );
		if ( 'POST' === $method ) {
			$request->set_header( 'content-type', 'application/json' );
			$request->set_body( (string) wp_json_encode( array( 'message' => 'Changed' ) ) );
		}
		return rest_get_server()->dispatch( $request )->get_status();
	}

	public function test_signed_out_gets_401() {
		delete_option( 'perfnotice_settings' );
		wp_set_current_user( 0 );
		$this->assertSame( 401, $this->status( 'GET' ) );
		$this->assertSame( 401, $this->status( 'POST' ) );
		$this->assertFalse( get_option( 'perfnotice_settings' ) );
	}

	public function test_subscriber_and_editor_get_403() {
		delete_option( 'perfnotice_settings' );
		foreach ( array( 'subscriber', 'editor' ) as $role ) {
			wp_set_current_user( self::factory()->user->create( array( 'role' => $role ) ) );
			$this->assertSame( 403, $this->status( 'GET' ), $role );
			$this->assertSame( 403, $this->status( 'POST' ), $role );
		}
		$this->assertFalse( get_option( 'perfnotice_settings' ) );
	}

	public function test_administrator_gets_200() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$this->assertSame( 200, $this->status( 'GET' ) );
		$this->assertSame( 200, $this->status( 'POST' ) );
	}

	public function test_menu_only_for_administrators() {
		global $menu, $submenu;
		$cases = array(
			'subscriber'    => false,
			'editor'        => false,
			'administrator' => true,
		);
		foreach ( $cases as $role => $expected ) {
			wp_set_current_user( self::factory()->user->create( array( 'role' => $role ) ) );
			$menu    = array();
			$submenu = array();
			\Performant\SiteNotice\Admin\SettingsScreen::register_hooks();
			do_action( 'admin_menu' );
			$slugs = wp_list_pluck( $submenu['options-general.php'] ?? array(), 2 );
			$this->assertSame( $expected, in_array( 'performant-site-notice', $slugs, true ), $role );
		}
	}
}
