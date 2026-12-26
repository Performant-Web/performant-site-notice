<?php
/**
 * Tests for Colours.
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice\Tests;

use Performant\SiteNotice\Colours;
use WP_UnitTestCase;

/**
 * Covers Colours.
 */
class ColoursTest extends WP_UnitTestCase {

	public function test_hex_normalises() {
		foreach ( array( '#FFF', '#fff', '#FFFFFF', ' #ffffff ' ) as $in ) {
			$this->assertSame( '#ffffff', Colours::hex( $in ), $in );
		}
	}

	public function test_hex_refuses() {
		foreach ( array( 'red', 'url(x)', '#12', '#1234', '#12345g', '#fff;}', 'rgb(1,2,3)', '' ) as $in ) {
			$this->assertNull( Colours::hex( $in ), $in );
		}
	}

	public function test_ratio() {
		$this->assertEqualsWithDelta( 21.0, Colours::ratio( '#000000', '#ffffff' ), 0.001 );
		$this->assertEqualsWithDelta( 1.0, Colours::ratio( '#336699', '#336699' ), 0.001 );
		$low = Colours::ratio( '#777777', '#ffffff' );
		$this->assertGreaterThan( 4.47, $low );
		$this->assertLessThan( 4.49, $low );
	}

	public function test_sanitize_one_alone() {
		$result = Colours::sanitize( array( 'bg' => '#fff' ), array() );
		$this->assertWPError( $result );
		$this->assertSame( 'perfnotice_colour_pair', $result->get_error_code() );
		$this->assertSame( 'fg', $result->get_error_data()['field'] );
	}

	public function test_sanitize_bad_font_and_colour() {
		$result = Colours::sanitize( array( 'font' => 'serif2' ), array() );
		$this->assertSame( 'perfnotice_bad_font', $result->get_error_code() );
		$result = Colours::sanitize(
			array(
				'bg' => 'red',
				'fg' => '#fff',
			),
			array()
		);
		$this->assertSame( 'perfnotice_bad_colour', $result->get_error_code() );
		$this->assertSame( 'bg', $result->get_error_data()['field'] );
	}

	public function test_sanitize_both_empty() {
		$result = Colours::sanitize(
			array(
				'bg' => '',
				'fg' => '',
			),
			array(
				'bg'   => '#000000',
				'fg'   => '#ffffff',
				'font' => 'serif',
			)
		);
		$this->assertSame(
			array(
				'bg'   => '',
				'fg'   => '',
				'font' => 'serif',
			),
			$result
		);
	}
}
