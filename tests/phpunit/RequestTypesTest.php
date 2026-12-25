<?php
/**
 * Request types the banner must never print on (SPEC §6.6, P2, flow 8).
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice\Tests;

use Performant\SiteNotice\Rules;
use WP_UnitTestCase;

/**
 * Each non-HTML or admin request gets no banner, even when the filter asks for one.
 */
class RequestTypesTest extends WP_UnitTestCase {

	/**
	 * A perfnotice_show filter that always says yes, to prove the hard rules win.
	 */
	private function force_show_filter() {
		add_filter( 'perfnotice_show', '__return_true' );
	}

	public function tear_down() {
		remove_all_filters( 'perfnotice_show' );
		remove_all_filters( 'wp_doing_ajax' );
		remove_all_filters( 'wp_doing_cron' );
		$GLOBALS['pagenow'] = 'index.php'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- restore what WordPress sets.
		parent::tear_down();
	}

	public function test_admin_request_is_never_shown() {
		set_current_screen( 'dashboard' );
		$this->assertFalse( Rules::allows( true ) );
		$this->assertFalse( Rules::allows( false ) );
		$this->force_show_filter();
		$this->assertFalse( Rules::allows( false ) );
	}

	public function test_ajax_request_is_never_shown() {
		add_filter( 'wp_doing_ajax', '__return_true' );
		$this->assertFalse( Rules::allows( true ) );
		$this->assertFalse( Rules::allows( false ) );
		$this->force_show_filter();
		$this->assertFalse( Rules::allows( false ) );
	}

	public function test_cron_request_is_never_shown() {
		add_filter( 'wp_doing_cron', '__return_true' );
		$this->assertFalse( Rules::allows( true ) );
		$this->assertFalse( Rules::allows( false ) );
		$this->force_show_filter();
		$this->assertFalse( Rules::allows( false ) );
	}

	/**
	 * REST_REQUEST is a constant, so this runs in its own process.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_rest_request_is_never_shown() {
		define( 'REST_REQUEST', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- WordPress's own constant name.
		$this->assertFalse( Rules::allows( true ) );
		add_filter( 'perfnotice_show', '__return_true' );
		$this->assertFalse( Rules::allows( false ) );
	}

	public function test_login_page_is_never_shown() {
		$GLOBALS['pagenow'] = 'wp-login.php'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- the request type under test.
		$this->assertFalse( Rules::allows( true ) );
		$this->assertFalse( Rules::allows( false ) );
		$this->force_show_filter();
		$this->assertFalse( Rules::allows( false ) );
	}

	public function test_feed_is_never_shown() {
		$this->go_to( get_feed_link() );
		$this->assertFalse( Rules::allows( true ) );
		$this->assertFalse( Rules::allows( false ) );
		$this->force_show_filter();
		$this->assertFalse( Rules::allows( false ) );
	}

	public function test_robots_is_never_shown() {
		$this->go_to( home_url( '/?robots=1' ) );
		$this->assertFalse( Rules::allows( true ) );
		$this->assertFalse( Rules::allows( false ) );
		$this->force_show_filter();
		$this->assertFalse( Rules::allows( false ) );
	}

	public function test_embed_is_never_shown() {
		$post_id = self::factory()->post->create();
		$this->go_to( get_post_embed_url( $post_id ) );
		$this->assertFalse( Rules::allows( true ) );
		$this->assertFalse( Rules::allows( false ) );
		$this->force_show_filter();
		$this->assertFalse( Rules::allows( false ) );
	}

	public function test_xml_sitemap_is_never_shown() {
		// Core registers the sitemap query var at init, which the test site's privacy setting keeps off; set it on the request.
		$this->go_to( home_url( '/' ) );
		set_query_var( 'sitemap', 'posts' );
		$this->assertFalse( Rules::allows( true ) );
		$this->assertFalse( Rules::allows( false ) );
		$this->force_show_filter();
		$this->assertFalse( Rules::allows( false ) );
	}
}
