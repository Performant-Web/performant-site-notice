<?php
/**
 * Tests for Message.
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice\Tests;

use Performant\SiteNotice\Message;
use WP_UnitTestCase;

/**
 * Covers Message.
 */
class MessageTest extends WP_UnitTestCase {

	/**
	 * Hostile input never survives.
	 *
	 * @dataProvider payloads
	 * @param string $payload Hostile input.
	 */
	public function test_payloads_are_removed( $payload ) {
		$bad = array( '<script', 'onerror', 'onclick', 'onload', 'javascript:', 'data:', '<img', '<svg', '<iframe', '<style' );
		foreach ( array( Message::sanitize( $payload ), Message::for_output( $payload ) ) as $out ) {
			foreach ( $bad as $needle ) {
				$this->assertStringNotContainsStringIgnoringCase( $needle, $out );
			}
		}
	}

	public function payloads() {
		return array(
			array( '<script>alert(1)</script>' ),
			array( '<img src=x onerror=alert(1)>' ),
			array( '<a href="javascript:alert(1)">x</a>' ),
			array( '<a href="JaVaScRiPt:alert(1)">x</a>' ),
			array( '<a href=" javascript:alert(1)">x</a>' ),
			array( '<a href="data:text/html,x">x</a>' ),
			array( '<a href="/" onclick="x()">x</a>' ),
			array( '<svg onload=alert(1)>' ),
			array( '<iframe src=//example.com>' ),
			array( '<style>body{}</style>' ),
		);
	}

	public function test_allowed_markup_is_kept() {
		foreach ( array( '<strong>a</strong>', '<em>a</em>', '<a href="https://example.com/?a=1#b">a</a>', '<a href="/shop">a</a>' ) as $html ) {
			$this->assertSame( $html, Message::sanitize( $html ) );
			$this->assertSame( $html, Message::for_output( $html ) );
		}
	}

	public function test_filter_cannot_add_markup() {
		$add = static function ( $m ) {
			return $m . '<script>x</script>';
		};
		add_filter( 'perfnotice_message', $add );
		$this->assertStringNotContainsString( '<script', Message::for_output( 'Hi' ) );
		$this->assertSame( 'Hi', Message::sanitize( 'Hi' ) );
		remove_filter( 'perfnotice_message', $add );
	}

	public function test_length() {
		$ok = '<strong>' . str_repeat( 'a', 100 ) . '</strong><a href="/x">' . str_repeat( 'b', 200 ) . '</a>';
		$this->assertTrue( Message::validate( Message::sanitize( $ok ) ) );
		$long = Message::validate( Message::sanitize( str_repeat( 'a', 301 ) ) );
		$this->assertWPError( $long );
		$this->assertSame( 'perfnotice_message_too_long', $long->get_error_code() );
		$this->assertSame( 'message', $long->get_error_data()['field'] );
		$this->assertTrue( Message::validate( str_repeat( 'é', 300 ) ) );
	}

	public function test_link_url() {
		foreach ( array( 'https://example.com/a?b=1#c', 'http://example.com', '/contact', '' ) as $url ) {
			$this->assertSame( $url, Message::link_url( $url ) );
		}
		foreach ( array( 'javascript:alert(1)', 'data:x', '//evil.example', 'ftp://x', 'example.com', 'contact' ) as $url ) {
			$r = Message::link_url( $url );
			$this->assertWPError( $r, $url );
			$this->assertSame( 'perfnotice_bad_link', $r->get_error_code() );
		}
	}

	public function test_link_label() {
		$this->assertSame( 'More', Message::link_label( 'More', '/x' ) );
		$this->assertSame( 'alert', Message::link_label( '<b>alert</b>', '/x' ) );
		$this->assertSame( 'perfnotice_label_missing', Message::link_label( '', '/x' )->get_error_code() );
		$r = Message::link_label( 'x', '' );
		$this->assertSame( 'perfnotice_label_without_link', $r->get_error_code() );
		$this->assertSame( 'link_url', $r->get_error_data()['field'] );
		$this->assertTrue( ! is_wp_error( Message::link_label( str_repeat( 'a', 100 ), '/x' ) ) );
		$this->assertSame( 'perfnotice_label_too_long', Message::link_label( str_repeat( 'a', 101 ), '/x' )->get_error_code() );
		$this->assertSame( '', Message::link_label( '', '' ) );
	}
}
