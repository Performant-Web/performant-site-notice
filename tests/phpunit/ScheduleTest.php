<?php
/**
 * Tests for Schedule.
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice\Tests;

use Performant\SiteNotice\Schedule;
use WP_Error;
use WP_UnitTestCase;

/**
 * Covers Schedule: local dates in the site's zone, stored as UTC seconds.
 */
class ScheduleTest extends WP_UnitTestCase {

	/**
	 * Put the site on a named zone.
	 *
	 * @param string $zone Zone name.
	 */
	private function use_zone( $zone ) {
		update_option( 'timezone_string', $zone );
		update_option( 'gmt_offset', 0 );
	}

	/**
	 * Put the site on a manual UTC offset, with no named zone.
	 *
	 * @param int $hours Offset in hours.
	 */
	private function use_offset( $hours ) {
		update_option( 'timezone_string', '' );
		update_option( 'gmt_offset', $hours );
	}

	/**
	 * Reset the zone for the next test.
	 */
	public function tear_down() {
		update_option( 'timezone_string', '' );
		update_option( 'gmt_offset', 0 );
		parent::tear_down();
	}

	public function test_parse_round_trip() {
		$this->use_zone( 'Europe/Berlin' );
		$utc = Schedule::parse( '2027-01-10T09:30', 'start' );
		$this->assertSame( gmmktime( 8, 30, 0, 1, 10, 2027 ), $utc );
		$this->assertSame( '2027-01-10T09:30', Schedule::to_local( $utc ) );

		$this->use_offset( -5 );
		$utc = Schedule::parse( '2027-01-10T09:30', 'start' );
		$this->assertSame( gmmktime( 14, 30, 0, 1, 10, 2027 ), $utc );
		$this->assertSame( '2027-01-10T09:30', Schedule::to_local( $utc ) );
	}

	public function test_empty_means_no_date() {
		$this->assertNull( Schedule::parse( '', 'start' ) );
		$this->assertSame( '', Schedule::to_local( null ) );
	}

	/**
	 * Every bad input gets the same error, naming its field.
	 *
	 * @dataProvider bad_input
	 * @param string $bad Input that is not a local date-time.
	 */
	public function test_bad_input( $bad ) {
		$result = Schedule::parse( $bad, 'start' );
		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( 'perfnotice_bad_date', $result->get_error_code() );
		$this->assertSame( 'start', $result->get_error_data()['field'] );
	}

	/**
	 * Inputs that are not a local date-time.
	 *
	 * @return array
	 */
	public function bad_input() {
		return array(
			array( '2027-13-01T10:00' ),
			array( '2027-02-30T10:00' ),
			array( '2027-01-10T25:00' ),
			array( '2027-01-10T10:60' ),
			array( 'tomorrow' ),
			array( '2027-01-10' ),
		);
	}

	public function test_start_after_end() {
		$start = gmmktime( 10, 0, 0, 1, 10, 2027 );
		$end   = gmmktime( 9, 0, 0, 1, 10, 2027 );

		foreach ( array( array( $start, $end ), array( $start, $start ) ) as $pair ) {
			$result = Schedule::validate( $pair[0], $pair[1] );
			$this->assertInstanceOf( WP_Error::class, $result );
			$this->assertSame( 'perfnotice_start_after_end', $result->get_error_code() );
			$this->assertSame( 'end', $result->get_error_data()['field'] );
		}

		$this->assertTrue( Schedule::validate( $end, $start ) );
		$this->assertTrue( Schedule::validate( $start, null ) );
		$this->assertTrue( Schedule::validate( null, $end ) );
		$this->assertTrue( Schedule::validate( null, null ) );
	}

	public function test_state_at_the_exact_minute() {
		$start = gmmktime( 10, 0, 0, 1, 10, 2027 );
		$end   = gmmktime( 10, 0, 0, 1, 12, 2027 );

		$this->assertSame( 'scheduled', Schedule::state( $start, $end, $start - 1 ) );
		$this->assertSame( 'active', Schedule::state( $start, $end, $start ) );
		$this->assertSame( 'active', Schedule::state( $start, $end, $end - 1 ) );
		$this->assertSame( 'ended', Schedule::state( $start, $end, $end ) );
		$this->assertSame( 'active', Schedule::state( null, null, $start ) );
	}

	public function test_daylight_saving() {
		$this->use_zone( 'America/New_York' );

		// Spring forward: 02:30 does not exist; it moves forward by the gap.
		$gap = Schedule::parse( '2027-03-14T02:30', 'start' );
		$this->assertSame( gmmktime( 7, 30, 0, 3, 14, 2027 ), $gap );

		// Fall back: 01:30 happens twice; the first occurrence (EDT) is taken.
		$twice = Schedule::parse( '2027-11-07T01:30', 'start' );
		$this->assertSame( gmmktime( 5, 30, 0, 11, 7, 2027 ), $twice );
	}
}
