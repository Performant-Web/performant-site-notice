<?php
/**
 * Tests for Rest.
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice\Tests;

use WP_REST_Request;
use WP_UnitTestCase;

/**
 * Covers the settings route.
 */
class RestTest extends WP_UnitTestCase {

	/**
	 * Sign in as an administrator and clear the option.
	 */
	public function set_up() {
		parent::set_up();
		delete_option( 'perfnotice_settings' );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
	}

	/**
	 * Dispatch a request to the route.
	 *
	 * @param string               $method HTTP method.
	 * @param array<string, mixed> $params Body.
	 * @return \WP_REST_Response
	 */
	private function call( $method, array $params = array() ) {
		$request = new WP_REST_Request( $method, '/performant-notice/v1/settings' );
		if ( $params ) {
			$request->set_header( 'content-type', 'application/json' );
			$request->set_body( (string) wp_json_encode( $params ) );
		}
		return rest_get_server()->dispatch( $request );
	}

	public function test_get_defaults() {
		$response = $this->call( 'GET' );
		$data     = $response->get_data();
		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( '', $data['message'] );
		$this->assertTrue( $data['hide_on_cart_checkout'] );
		$this->assertSame( 'empty', $data['state'] );
	}

	public function test_post_saves() {
		update_option( 'timezone_string', 'America/New_York' );
		$start    = gmdate( 'Y-m-d\TH:i', time() - DAY_IN_SECONDS );
		$end      = gmdate( 'Y-m-d\TH:i', time() + DAY_IN_SECONDS );
		$response = $this->call(
			'POST',
			array(
				'message' => 'Free shipping',
				'start'   => $start,
				'end'     => $end,
			)
		);
		$this->assertSame( 200, $response->get_status() );
		$data = $response->get_data();
		$this->assertSame( $start, $data['start'] );
		$this->assertSame( $end, $data['end'] );
		$this->assertSame( 'active', $data['state'] );
		unset( $data['caches'] ); // Only a save answers with what it cleared.
		$this->assertSame( $data, $this->call( 'GET' )->get_data() );
	}

	/**
	 * Refused inputs.
	 *
	 * @return array<string, array{0: array<string, mixed>, 1: int, 2: string, 3: string}>
	 */
	public function refused() {
		return array(
			'start after end'    => array(
				array(
					'message' => 'Hi',
					'start'   => '2030-01-02T09:00',
					'end'     => '2030-01-01T09:00',
				),
				400,
				'perfnotice_start_after_end',
				'end',
			),
			'long message'       => array( array( 'message' => str_repeat( 'a', 301 ) ), 400, '', 'message' ),
			'javascript link'    => array(
				array(
					'message'  => 'Hi',
					'link_url' => 'javascript:alert(1)',
				),
				400,
				'',
				'link_url',
			),
			'wrong type of flag' => array( array( 'hide_on_cart_checkout' => 'maybe' ), 400, 'rest_invalid_param', '' ),
		);
	}

	/**
	 * A refused input changes nothing and names the problem.
	 *
	 * @dataProvider refused
	 *
	 * @param array<string, mixed> $params Body.
	 * @param int                  $status Status.
	 * @param string               $code   Error code, when fixed.
	 * @param string               $field  Field, when named.
	 */
	public function test_post_refuses( $params, $status, $code, $field ) {
		$before   = get_option( 'perfnotice_settings' );
		$response = $this->call( 'POST', $params );
		$data     = $response->get_data();
		$this->assertSame( $status, $response->get_status() );
		if ( '' !== $code ) {
			$this->assertSame( $code, $data['code'] );
		}
		if ( '' !== $field ) {
			$this->assertSame( $field, $data['data']['field'] );
		}
		$this->assertSame( $before, get_option( 'perfnotice_settings' ) );
	}

	public function test_two_bad_fields_are_both_reported() {
		$response = $this->call(
			'POST',
			array(
				'message'  => str_repeat( 'a', 301 ),
				'link_url' => 'javascript:alert(1)',
			)
		);
		$data     = $response->get_data();
		$this->assertSame( 400, $response->get_status() );
		$this->assertNotEmpty( $data['additional_errors'] );
		$this->assertFalse( get_option( 'perfnotice_settings' ) );
	}

	public function test_post_strips_payloads() {
		$response = $this->call( 'POST', array( 'message' => 'Hi <script>alert(1)</script><img src=x onerror=alert(1)>there' ) );
		$this->assertSame( 200, $response->get_status() );
		$message = $response->get_data()['message'];
		$this->assertStringNotContainsString( 'script', $message );
		$this->assertStringNotContainsString( 'onerror', $message );
		$this->assertStringContainsString( 'there', $message );
	}

	public function test_get_and_post_include_preview() {
		$response = $this->call( 'GET' );
		$this->assertSame( \Performant\SiteNotice\Admin\Preview::html(), $response->get_data()['preview'] );

		$response = $this->call( 'POST', array( 'message' => 'Preview me' ) );
		$this->assertSame( 200, $response->get_status() );
		$preview = $response->get_data()['preview'];
		$this->assertSame( \Performant\SiteNotice\Admin\Preview::html(), $preview );
		$this->assertStringContainsString( 'Preview me', $preview );
	}

	public function test_only_get_and_post() {
		foreach ( array( 'PUT', 'DELETE' ) as $method ) {
			$response = $this->call( $method );
			$this->assertSame( 404, $response->get_status(), $method );
			$this->assertSame( 'rest_no_route', $response->get_data()['code'], $method );
		}
	}

	public function test_hide_pages_round_trip() {
		$ids      = self::factory()->post->create_many( 2, array( 'post_type' => 'page' ) );
		$response = $this->call( 'POST', array( 'hide_pages' => $ids ) );
		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( $ids, $response->get_data()['hide_pages'] );
		$this->assertSame( array(), $this->call( 'GET' )->get_data()['hide_pages_missing'] );
	}

	public function test_clearing_hide_pages_through_rest() {
		$ids = self::factory()->post->create_many( 2, array( 'post_type' => 'page' ) );
		$this->assertSame( 200, $this->call( 'POST', array( 'hide_pages' => $ids ) )->get_status() );
		$response = $this->call( 'POST', array( 'hide_pages' => array() ) );
		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( array(), $response->get_data()['hide_pages'] );
		$this->assertSame( array(), $this->call( 'GET' )->get_data()['hide_pages'] );
	}

	public function test_hide_pages_too_many() {
		$response = $this->call( 'POST', array( 'hide_pages' => self::factory()->post->create_many( 21 ) ) );
		$this->assertSame( 400, $response->get_status() );
		$this->assertSame( 'hide_pages', $response->get_data()['data']['field'] );
	}

	public function test_hide_pages_editor_forbidden() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$this->assertSame( 403, $this->call( 'POST', array( 'hide_pages' => array( 1 ) ) )->get_status() );
	}

	public function test_contrast_fields() {
		$data = $this->call( 'GET' )->get_data();
		$this->assertNull( $data['contrast'] );
		$this->assertFalse( $data['low_contrast'] );
		$response = $this->call(
			'POST',
			array(
				'bg' => '#777777',
				'fg' => '#ffffff',
			)
		);
		$this->assertSame( 200, $response->get_status() );
		$data = $this->call( 'GET' )->get_data();
		$this->assertSame( 4.48, $data['contrast'] );
		$this->assertTrue( $data['low_contrast'] );
	}
}
