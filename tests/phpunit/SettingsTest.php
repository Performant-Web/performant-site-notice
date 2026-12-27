<?php
/**
 * Tests for Settings.
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice\Tests;

use Performant\SiteNotice\Settings;
use WP_Error;
use WP_UnitTestCase;

/**
 * Covers Settings.
 */
class SettingsTest extends WP_UnitTestCase {

	/**
	 * A full valid input.
	 *
	 * @return array<string, mixed>
	 */
	private function valid() {
		return array(
			'message'               => 'Free <strong>shipping</strong> today',
			'link_url'              => 'https://example.com/sale',
			'link_label'            => 'Shop',
			'start'                 => '2030-01-01T09:00',
			'end'                   => '2030-01-02T09:00',
			'hide_on_cart_checkout' => false,
			'keep_data'             => true,
		);
	}

	public function test_defaults() {
		delete_option( 'perfnotice_settings' );
		$s = Settings::get();
		$this->assertSame( '', $s['message'] );
		$this->assertTrue( $s['hide_on_cart_checkout'] );
		$this->assertFalse( $s['keep_data'] );
		$this->assertSame( 2, $s['schema'] );
		$this->assertTrue( Settings::notice()->is_empty() );
	}

	public function test_get_runs_no_query() {
		global $wpdb;
		delete_option( 'perfnotice_settings' );
		wp_load_alloptions();
		// WordPress looks a missing option up once, then caches the miss in notoptions.
		Settings::get();
		$before = $wpdb->num_queries;
		Settings::get();
		Settings::notice();
		$this->assertSame( $before, $wpdb->num_queries );

		Settings::save( $this->valid() );
		wp_cache_flush();
		wp_load_alloptions();
		$before = $wpdb->num_queries;
		Settings::get();
		Settings::notice();
		$this->assertSame( $before, $wpdb->num_queries );
	}

	public function test_save_valid() {
		update_option( 'timezone_string', 'Europe/Paris' );
		$saved = Settings::save( $this->valid() );
		$this->assertIsArray( $saved );
		$this->assertSame( 2, $saved['schema'] );
		$this->assertSame( gmmktime( 8, 0, 0, 1, 1, 2030 ), $saved['start'] );
		wp_cache_flush();
		$this->assertArrayHasKey( 'perfnotice_settings', wp_load_alloptions() );

		$d = Settings::for_display();
		$this->assertSame( '2030-01-01T09:00', $d['start'] );
		$this->assertSame( '2030-01-02T09:00', $d['end'] );
		$this->assertSame( Settings::notice()->version(), $d['version'] );
		$this->assertSame( 'scheduled', $d['state'] );
	}

	public function test_state_empty() {
		delete_option( 'perfnotice_settings' );
		$this->assertSame( 'empty', Settings::for_display()['state'] );
	}

	/**
	 * Bad input is refused and nothing changes.
	 *
	 * @dataProvider bad_inputs
	 * @param array<string, mixed> $change Changes to a valid input.
	 * @param string[]             $fields Fields expected in the error.
	 */
	public function test_save_refuses_and_changes_nothing( $change, $fields ) {
		Settings::save( $this->valid() );
		$before = get_option( 'perfnotice_settings' );
		$result = Settings::save( array_merge( $this->valid(), $change ) );
		$this->assertInstanceOf( WP_Error::class, $result );
		$got = array();
		foreach ( $result->get_error_codes() as $code ) {
			$got[] = $result->get_error_data( $code )['field'];
		}
		sort( $got );
		sort( $fields );
		$this->assertSame( $fields, $got );
		$this->assertSame( $before, get_option( 'perfnotice_settings' ) );
	}

	public function bad_inputs() {
		return array(
			'start after end' => array( array( 'start' => '2030-01-03T09:00' ), array( 'end' ) ),
			'long message'    => array( array( 'message' => str_repeat( 'a', 301 ) ), array( 'message' ) ),
			'js link'         => array( array( 'link_url' => 'javascript:alert(1)' ), array( 'link_url' ) ),
			'label no link'   => array(
				array(
					'link_url'   => '',
					'link_label' => 'Shop',
				),
				array( 'link_url' ),
			),
			'bad date'        => array( array( 'start' => 'tomorrow' ), array( 'start' ) ),
			'two bad fields'  => array(
				array(
					'message'  => str_repeat( 'a', 301 ),
					'link_url' => 'javascript:x',
				),
				array( 'message', 'link_url' ),
			),
		);
	}

	public function test_payloads_are_not_stored() {
		$payloads = array(
			'<script>alert(1)</script>',
			'<img src=x onerror=alert(1)>',
			'<a href="javascript:alert(1)">x</a>',
			'<a href="JaVaScRiPt:alert(1)">x</a>',
			'<a href="/" onclick="x()">x</a>',
			'<svg onload=alert(1)>',
		);
		foreach ( $payloads as $payload ) {
			Settings::save( array( 'message' => $payload ) );
			$stored = Settings::get()['message'];
			foreach ( array( '<script', 'onerror', 'javascript:' ) as $needle ) {
				$this->assertStringNotContainsStringIgnoringCase( $needle, $stored );
			}
		}
	}

	public function test_size() {
		$message = str_repeat( '<em>a</em>', 50 ) . str_repeat( 'b', 250 );
		$input   = array(
			'message'    => $message,
			'link_url'   => 'https://example.com/' . str_repeat( 'a', 480 ),
			'link_label' => str_repeat( 'é', 100 ),
			'start'      => '2030-01-01T09:00',
			'end'        => '2030-01-02T09:00',
		);
		$saved   = Settings::save( $input );
		$this->assertIsArray( $saved );
		$this->assertLessThanOrEqual( 1000, strlen( $saved['message'] ) );
		$this->assertLessThan( 2048, strlen( maybe_serialize( $saved ) ) );
	}

	public function test_size_caps() {
		$long = Settings::save( array( 'message' => str_repeat( '<em>a</em>', 120 ) ) );
		$this->assertSame( 'perfnotice_message_too_long', $long->get_error_code() );
		$url = Settings::save(
			array(
				'link_url'   => 'https://example.com/' . str_repeat( 'a', 500 ),
				'link_label' => 'x',
			)
		);
		$this->assertSame( 'perfnotice_bad_link', $url->get_error_code() );
	}

	public function test_corrupt_option() {
		update_option( 'perfnotice_settings', 'junk' );
		$this->assertSame( '', Settings::get()['message'] );
		update_option(
			'perfnotice_settings',
			array(
				'message'               => array( 'x' ),
				'start'                 => 'soon',
				'hide_on_cart_checkout' => 'yes',
				'link_label'            => 'Kept',
			)
		);
		$s = Settings::get();
		$this->assertSame( '', $s['message'] );
		$this->assertNull( $s['start'] );
		$this->assertTrue( $s['hide_on_cart_checkout'] );
		$this->assertSame( 'Kept', $s['link_label'] );
		$this->assertTrue( Settings::notice()->is_empty() );
	}

	public function test_partial_save() {
		Settings::save( $this->valid() );
		$before = Settings::get();
		$saved  = Settings::save( array( 'hide_on_cart_checkout' => true ) );
		$this->assertSame( $before['message'], $saved['message'] );
		$this->assertSame( $before['start'], $saved['start'] );
		$this->assertSame( $before['end'], $saved['end'] );
		$this->assertTrue( $saved['hide_on_cart_checkout'] );
	}

	public function test_identical_save_is_success() {
		Settings::save( $this->valid() );
		$this->assertIsArray( Settings::save( $this->valid() ) );
	}

	public function test_hide_pages() {
		update_option(
			Settings::OPTION,
			array(
				'schema'  => 1,
				'message' => 'Hi',
			)
		);
		$this->assertSame( array(), Settings::get()['hide_pages'] );
		$ids   = self::factory()->post->create_many( 2, array( 'post_type' => 'page' ) );
		$saved = Settings::save( array( 'hide_pages' => $ids ) );
		$this->assertSame( 2, $saved['schema'] );
		$this->assertSame( $ids, $saved['hide_pages'] );
		$kept = Settings::save( array( 'message' => 'Other' ) );
		$this->assertSame( $ids, $kept['hide_pages'] );
		$this->assertSame( array(), Settings::for_display()['hide_pages_missing'] );
	}

	public function test_clearing_hide_pages_saves_an_empty_list() {
		$ids = self::factory()->post->create_many( 2, array( 'post_type' => 'page' ) );
		Settings::save( array( 'hide_pages' => $ids ) );
		$cleared = Settings::save( array( 'hide_pages' => array() ) );
		$this->assertIsArray( $cleared );
		$this->assertSame( array(), $cleared['hide_pages'] );
		$this->assertSame( array(), Settings::get()['hide_pages'] );
	}

	public function test_hide_pages_error_writes_nothing() {
		Settings::save( array( 'message' => 'Keep' ) );
		$result = Settings::save(
			array(
				'message'    => str_repeat( '<em>a</em>', 120 ),
				'hide_pages' => array( 'x' ),
			)
		);
		$this->assertContains( 'perfnotice_bad_pages', $result->get_error_codes() );
		$this->assertCount( 2, $result->get_error_codes() );
		$this->assertSame( 'Keep', Settings::get()['message'] );
	}

	public function test_size_with_twenty_pages() {
		$ids = range( 1000000, 1000019 );

		$saved = Settings::save(
			array(
				'message'    => str_repeat( '<em>a</em>', 50 ) . str_repeat( 'b', 250 ),
				'link_url'   => 'https://example.com/' . str_repeat( 'a', 480 ),
				'link_label' => str_repeat( 'é', 100 ),
				'start'      => '2030-01-01T09:00',
				'end'        => '2030-01-02T09:00',
			)
		);
		$full  = array_merge( $saved, array( 'hide_pages' => $ids ) );
		$this->assertLessThan( 2048, strlen( maybe_serialize( $full ) ) );
	}

	public function test_own_colours() {
		$saved = Settings::save(
			array(
				'bg'   => '#ABC',
				'fg'   => '#FFFFFF',
				'font' => 'serif',
			)
		);
		$this->assertSame( '#aabbcc', $saved['bg'] );
		$this->assertSame( '#ffffff', Settings::get()['fg'] );
		$cleared = Settings::save(
			array(
				'bg' => '',
				'fg' => '',
			)
		);
		$this->assertSame( '', $cleared['bg'] );
		$this->assertSame( 'serif', $cleared['font'] );
	}

	public function test_bad_colour_writes_nothing() {
		Settings::save( array( 'message' => 'Keep' ) );
		$result = Settings::save(
			array(
				'message' => 'Changed',
				'bg'      => 'red',
				'fg'      => '#fff',
			)
		);
		$this->assertWPError( $result );
		$this->assertSame( 'perfnotice_bad_colour', $result->get_error_code() );
		$this->assertSame( 'bg', $result->get_error_data()['field'] );
		$this->assertSame( 'Keep', Settings::get()['message'] );
		$this->assertSame( '', Settings::get()['bg'] );
	}

	public function test_one_colour_alone_and_one_to_one() {
		$this->assertSame( 'perfnotice_colour_pair', Settings::save( array( 'bg' => '#fff' ) )->get_error_code() );
		$saved = Settings::save(
			array(
				'bg' => '#123456',
				'fg' => '#123456',
			)
		);
		$this->assertSame( '#123456', $saved['bg'] );
		$this->assertTrue( Settings::for_display()['low_contrast'] );
	}

	public function test_clear_caches_default_and_round_trip() {
		update_option(
			Settings::OPTION,
			array(
				'schema'  => 1,
				'message' => 'Hi',
			)
		);
		$this->assertTrue( Settings::get()['clear_caches'] );
		$this->assertFalse( Settings::save( array( 'clear_caches' => false ) )['clear_caches'] );
		$this->assertFalse( Settings::get()['clear_caches'] );
		$this->assertTrue( Settings::save( array( 'clear_caches' => true ) )['clear_caches'] );
	}
}
