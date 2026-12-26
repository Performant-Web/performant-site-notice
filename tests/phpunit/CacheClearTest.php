<?php
/**
 * Tests for CacheClear and the save path that calls it (flow 13).
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice\Tests;

use Performant\SiteNotice\CacheClear;
use Performant\SiteNotice\Plugin;
use Performant\SiteNotice\Settings;
use WP_REST_Request;
use WP_UnitTestCase;

/**
 * Clear runs once on a good save only, a throw is caught, and nothing runs on a page load.
 */
class CacheClearTest extends WP_UnitTestCase {

	/**
	 * Admin, empty option, clean counters.
	 */
	public function set_up() {
		parent::set_up();
		delete_option( Settings::OPTION );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$GLOBALS['perfnotice_cache_calls'] = array();
		$GLOBALS['perfnotice_cache_throw'] = array();
	}

	/**
	 * Define the stand-ins.
	 */
	private function stubs(): void {
		require_once __DIR__ . '/cache-stubs.php';
	}

	/**
	 * POST the settings route.
	 *
	 * @param array<string, mixed> $params Body.
	 * @return \WP_REST_Response
	 */
	private function post( array $params ) {
		$request = new WP_REST_Request( 'POST', '/performant-notice/v1/settings' );
		$request->set_header( 'content-type', 'application/json' );
		$request->set_body( (string) wp_json_encode( $params ) );
		return rest_get_server()->dispatch( $request );
	}

	/**
	 * With no known cache installed (a fresh process, since a defined function cannot be removed).
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_none_present() {
		$data = $this->post( array( 'message' => 'Hi' ) )->get_data();
		$this->assertSame(
			array(
				'found'   => array(),
				'cleared' => array(),
				'failed'  => array(),
			),
			$data['caches']
		);
	}

	public function test_one_present_cleared_once() {
		$this->stubs();
		$data = $this->post( array( 'message' => 'Hi' ) )->get_data();
		$this->assertSame( 1, $GLOBALS['perfnotice_cache_calls']['wpsc'] );
		$this->assertContains( 'WP Super Cache', $data['caches']['cleared'] );
		$this->assertTrue( $data['clear_caches'] );
	}

	public function test_off_clears_nothing() {
		$this->stubs();
		$data = $this->post(
			array(
				'message'      => 'Hi',
				'clear_caches' => false,
			)
		)->get_data();
		$this->assertSame( array(), $GLOBALS['perfnotice_cache_calls'] );
		$this->assertNull( $data['caches'] );
		$this->assertSame( 1, did_action( 'perfnotice_saved' ) );
	}

	public function test_throw_is_caught_and_next_still_runs() {
		$this->stubs();
		$GLOBALS['perfnotice_cache_throw'] = array( 'wpsc' );
		$response                          = $this->post( array( 'message' => 'Hi' ) );
		$data                              = $response->get_data();
		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( 'Hi', $data['message'] );
		$this->assertContains( 'WP Super Cache', $data['caches']['failed'] );
		$this->assertContains( 'WP Rocket', $data['caches']['cleared'] );
		$this->assertSame( 1, $GLOBALS['perfnotice_cache_calls']['rocket'] );
	}

	public function test_refused_save_clears_nothing() {
		$this->stubs();
		$response = $this->post( array( 'message' => str_repeat( 'a', 301 ) ) );
		$this->assertSame( 400, $response->get_status() );
		$this->assertSame( array(), $GLOBALS['perfnotice_cache_calls'] );
		$this->assertSame( 0, did_action( 'perfnotice_saved' ) );
	}

	public function test_failed_write_clears_nothing() {
		$this->stubs();
		add_filter( 'pre_update_option_' . Settings::OPTION, '__return_false' );
		$response = $this->post( array( 'message' => 'Hi' ) );
		$this->assertSame( 500, $response->get_status() );
		$this->assertSame( 'perfnotice_save_failed', $response->get_data()['code'] );
		$this->assertSame( array(), $GLOBALS['perfnotice_cache_calls'] );
		$this->assertSame( 0, did_action( 'perfnotice_saved' ) );
	}

	public function test_saved_action_fires_once_with_stored_values() {
		$seen = array();
		add_action(
			'perfnotice_saved',
			static function ( $settings ) use ( &$seen ) {
				$seen[] = $settings;
			}
		);
		$this->post(
			array(
				'message'      => 'Hi',
				'clear_caches' => false,
			)
		);
		$this->assertCount( 1, $seen );
		$this->assertSame( Settings::get(), $seen[0] );
	}

	public function test_front_end_clears_nothing() {
		$this->stubs();
		Settings::save( array( 'message' => 'Hi' ) );
		$GLOBALS['perfnotice_cache_calls'] = array();
		$before                            = did_action( 'perfnotice_saved' );
		wp_set_current_user( 0 );
		$this->go_to( '/' );
		ob_start();
		Plugin::front_end();
		ob_end_clean();
		$this->assertSame( array(), $GLOBALS['perfnotice_cache_calls'] );
		$this->assertSame( $before, did_action( 'perfnotice_saved' ) );
	}
}
