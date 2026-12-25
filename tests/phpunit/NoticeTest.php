<?php
/**
 * Tests for the Notice value object.
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice\Tests;

use Performant\SiteNotice\Notice;
use WP_UnitTestCase;

/**
 * Covers Notice.
 */
class NoticeTest extends WP_UnitTestCase {

	private function base() {
		return array(
			'message'               => 'Open late',
			'link_url'              => 'https://example.com',
			'link_label'            => 'More',
			'start'                 => 100,
			'end'                   => 200,
			'hide_on_cart_checkout' => true,
		);
	}

	public function test_defaults() {
		$notice = Notice::from_array( array() );
		$this->assertSame( '', $notice->message() );
		$this->assertSame( '', $notice->link_url() );
		$this->assertSame( '', $notice->link_label() );
		$this->assertNull( $notice->start() );
		$this->assertNull( $notice->end() );
		$this->assertTrue( $notice->hide_on_cart_checkout() );
	}

	public function test_version_format_and_equality() {
		$a = Notice::from_array( $this->base() )->version();
		$this->assertMatchesRegularExpression( '/^[0-9a-f]{8}$/', $a );
		$this->assertSame( $a, Notice::from_array( $this->base() )->version() );
	}

	/**
	 * Any visible field changes the version.
	 *
	 * @dataProvider changes
	 * @param string $key   Key.
	 * @param mixed  $value New value.
	 */
	public function test_version_changes( $key, $value ) {
		$changed = array_merge( $this->base(), array( $key => $value ) );
		$this->assertNotSame( Notice::from_array( $this->base() )->version(), Notice::from_array( $changed )->version() );
	}

	public function changes() {
		return array(
			array( 'message', 'Other' ),
			array( 'link_url', 'https://example.org' ),
			array( 'link_label', 'Less' ),
			array( 'start', 101 ),
			array( 'end', 201 ),
		);
	}

	public function test_version_ignores_cart_setting() {
		$changed = array_merge( $this->base(), array( 'hide_on_cart_checkout' => false ) );
		$this->assertSame( Notice::from_array( $this->base() )->version(), Notice::from_array( $changed )->version() );
	}

	public function test_is_empty() {
		foreach ( array( '', '   ', '<strong></strong>' ) as $m ) {
			$this->assertTrue( Notice::from_array( array( 'message' => $m ) )->is_empty(), $m );
		}
		$this->assertFalse( Notice::from_array( array( 'message' => 'Closed' ) )->is_empty() );
	}
}
