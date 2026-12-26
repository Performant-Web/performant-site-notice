<?php
/**
 * Tests for multisite: each site has its own notice, and the plugin adds nothing to the network admin (SPEC §8 flow 9).
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice\Tests;

use Closure;
use Performant\SiteNotice\Admin\SettingsScreen;
use Performant\SiteNotice\Settings;
use ReflectionFunction;
use WP_REST_Request;
use WP_UnitTestCase;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound, WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound, WordPress.WP.GlobalVariablesOverride.Prohibited -- the tests fire WordPress's own hooks and build the network menu the way core does.

/**
 * Covers the per-site notice, the per-site REST route, the absence of a network screen and a site administrator's rights.
 * Runs in the PHPUnit multisite job (WP_MULTISITE=1); skipped on single site.
 */
class MultisiteTest extends WP_UnitTestCase {

	private const HOOKS = array( 'wp_head', 'wp_body_open', 'wp_footer' );

	/**
	 * Skip unless the suite runs as multisite.
	 */
	private function require_multisite(): void {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Multisite only: runs in the PHPUnit multisite job.' );
		}
	}

	/**
	 * Run the front end of the current site and return what it prints.
	 *
	 * @return string
	 */
	private function front_end_html(): string {
		foreach ( self::HOOKS as $hook ) {
			remove_all_actions( $hook );
		}
		$this->go_to( '/' );
		ob_start();
		do_action( 'template_redirect' );
		foreach ( self::HOOKS as $hook ) {
			do_action( $hook );
		}
		return (string) ob_get_clean();
	}

	/**
	 * Dispatch a settings request as the current user.
	 *
	 * @param string               $method HTTP method.
	 * @param array<string, mixed> $params Body.
	 * @return \WP_REST_Response
	 */
	private function call( string $method, array $params = array() ) {
		$request = new WP_REST_Request( $method, '/performant-notice/v1/settings' );
		if ( $params ) {
			$request->set_header( 'content-type', 'application/json' );
			$request->set_body( (string) wp_json_encode( $params ) );
		}
		return rest_get_server()->dispatch( $request );
	}

	/**
	 * Run work on another site as a given user, then come back to the site we started on.
	 *
	 * @param int      $blog_id Site to switch to.
	 * @param int      $user_id User to be signed in there (0 for nobody).
	 * @param callable $work    Work to run on that site.
	 * @return mixed What the work returned.
	 */
	private function on_site( int $blog_id, int $user_id, callable $work ) {
		switch_to_blog( $blog_id );
		wp_set_current_user( $user_id ); // Capabilities are worked out per site, so set the user again.
		$result = $work();
		restore_current_blog();
		wp_set_current_user( $user_id );
		return $result;
	}

	/**
	 * Callbacks of ours hooked on a hook: class methods in our namespace, or closures defined in this plugin.
	 *
	 * @param string $hook Hook name.
	 * @return string[] Descriptions of what was found; empty when nothing of ours is hooked.
	 */
	private function our_callbacks_on( string $hook ): array {
		$found = array();
		if ( ! isset( $GLOBALS['wp_filter'][ $hook ] ) ) {
			return $found;
		}
		$plugin_dir = dirname( __DIR__, 2 );
		foreach ( $GLOBALS['wp_filter'][ $hook ]->callbacks as $callbacks ) {
			foreach ( $callbacks as $callback ) {
				$fn = $callback['function'];
				if ( $fn instanceof Closure ) {
					$file = (string) ( new ReflectionFunction( $fn ) )->getFileName();
					if ( 0 === strpos( $file, $plugin_dir ) ) {
						$found[] = 'closure in ' . $file;
					}
					continue;
				}
				$class = is_array( $fn ) ? ( is_object( $fn[0] ) ? get_class( $fn[0] ) : (string) $fn[0] ) : (string) $fn;
				if ( 0 === strpos( $class, 'Performant\\SiteNotice' ) ) {
					$found[] = $class;
				}
			}
		}
		return $found;
	}

	public function test_notice_is_per_site() {
		$this->require_multisite();
		$site_one = get_current_blog_id();
		$site_two = self::factory()->blog->create();

		switch_to_blog( $site_two );
		$saved = Settings::save( array( 'message' => 'Site two notice' ) );
		$this->assertIsArray( $saved );
		$two = $this->front_end_html();
		restore_current_blog();

		$this->assertFalse( get_option( Settings::OPTION ), 'site one has no option of its own' );
		$one = $this->front_end_html();

		$this->assertStringContainsString( 'Site two notice', $two );
		$this->assertStringNotContainsString( 'perfnotice', $one );
		$this->assertStringNotContainsString( 'Site two notice', $one );
		$this->assertSame( $site_one, get_current_blog_id() );
	}

	public function test_rest_is_per_site() {
		$this->require_multisite();
		$admin    = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$site_one = get_current_blog_id();
		$site_two = self::factory()->blog->create();
		add_user_to_blog( $site_two, $admin, 'administrator' );

		$messages = array(
			$site_one => 'Site one rest',
			$site_two => 'Site two rest',
		);
		foreach ( $messages as $blog => $message ) {
			$status = $this->on_site(
				$blog,
				$admin,
				function () use ( $message ) {
					return $this->call( 'POST', array( 'message' => $message ) )->get_status();
				}
			);
			$this->assertSame( 200, $status, "saved on blog $blog" );
		}
		foreach ( $messages as $blog => $message ) {
			$data = $this->on_site(
				$blog,
				$admin,
				function () {
					return $this->call( 'GET' )->get_data();
				}
			);
			$this->assertSame( $message, $data['message'], "read on blog $blog" );
		}
	}

	public function test_no_network_screen() {
		$this->require_multisite();
		global $menu, $submenu;
		$admin = self::factory()->user->create( array( 'role' => 'administrator' ) );
		grant_super_admin( $admin ); // The network admin is the super admin's screen.
		wp_set_current_user( $admin );
		$menu    = array();
		$submenu = array();
		SettingsScreen::register_hooks();

		// Positive control: the detector must find our callback where register_hooks() hooks it, or the empty-list checks below could pass for any hook.
		$this->assertContains( SettingsScreen::class, $this->our_callbacks_on( 'admin_menu' ), 'detector finds our admin_menu callback' );

		do_action( 'network_admin_menu' );

		$this->assertNotContains( SettingsScreen::SLUG, wp_list_pluck( $menu, 2 ), 'no network menu entry' );
		$this->assertNotContains( SettingsScreen::SLUG, array_keys( $submenu ), 'no network submenu' );
		foreach ( $submenu as $items ) {
			$this->assertNotContains( SettingsScreen::SLUG, wp_list_pluck( $items, 2 ), 'no network submenu item' );
		}
		$this->assertSame( array(), $this->our_callbacks_on( 'network_admin_menu' ) );
		$this->assertSame( array(), $this->our_callbacks_on( 'network_admin_notices' ) );
	}

	public function test_site_admin_rights() {
		$this->require_multisite();
		$site_one = get_current_blog_id();
		$site_two = self::factory()->blog->create();

		// An administrator of site two only: no role on site one, not a super admin.
		switch_to_blog( $site_two );
		$user = self::factory()->user->create( array( 'role' => 'administrator' ) );
		restore_current_blog();
		$this->assertFalse( is_super_admin( $user ) );

		Settings::save( array( 'message' => 'Site one original' ) );

		$own = $this->on_site(
			$site_two,
			$user,
			function () {
				return $this->call( 'POST', array( 'message' => 'Site two by its admin' ) )->get_status();
			}
		);
		$this->assertSame( 200, $own, "site two's administrator saves site two" );

		$other = $this->on_site(
			$site_one,
			$user,
			function () {
				return $this->call( 'POST', array( 'message' => 'Changed on site one' ) )->get_status();
			}
		);
		$this->assertSame( 403, $other, "site two's administrator is refused on site one" );
		$this->assertSame( 'Site one original', Settings::get()['message'] );
	}
}
