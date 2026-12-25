<?php
/**
 * Start and end dates: local input, UTC storage, and whether the notice is scheduled, active or ended.
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice;

use DateTimeImmutable;
use WP_Error;

/**
 * Converts the screen's local date-time to UTC seconds and back. No storage, no output.
 */
final class Schedule {

	/**
	 * What an HTML datetime-local field sends: minute precision, no zone.
	 */
	const FORMAT = 'Y-m-d\TH:i';

	const PATTERN = '/^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})$/';

	const STATE_SCHEDULED = 'scheduled';
	const STATE_ACTIVE    = 'active';
	const STATE_ENDED     = 'ended';

	/**
	 * Local date-time in the site's zone to UTC Unix seconds.
	 *
	 * The spring-forward gap moves forward by the gap and the repeated fall-back hour takes its first
	 * occurrence, as DateTimeImmutable does; neither is an error.
	 *
	 * @param string $local Local date-time, or '' for no date.
	 * @param string $field Form field name, for the error.
	 * @return int|null|WP_Error
	 */
	public static function parse( $local, $field ) {
		if ( '' === $local ) {
			return null;
		}
		if ( ! self::is_valid_local( (string) $local ) ) {
			return self::bad_date( $field );
		}

		$date = DateTimeImmutable::createFromFormat( '!' . self::FORMAT, (string) $local, wp_timezone() );
		if ( false === $date ) {
			return self::bad_date( $field );
		}
		return $date->getTimestamp();
	}

	/**
	 * UTC Unix seconds to the local date-time the screen shows.
	 *
	 * @param int|null $utc Stored time, or null for no date.
	 * @return string
	 */
	public static function to_local( $utc ) {
		if ( null === $utc ) {
			return '';
		}
		return ( new DateTimeImmutable( '@' . (int) $utc ) )
			->setTimezone( wp_timezone() )
			->format( self::FORMAT );
	}

	/**
	 * Refuses a window that could never show: the end must be after the start.
	 *
	 * @param int|null $start Start, UTC seconds.
	 * @param int|null $end   End, UTC seconds.
	 * @return true|WP_Error
	 */
	public static function validate( $start, $end ) {
		if ( null !== $start && null !== $end && $start >= $end ) {
			return new WP_Error(
				'perfnotice_start_after_end',
				'The end must be after the start. Change the end date.',
				array(
					'status' => 400,
					'field'  => 'end',
				)
			);
		}
		return true;
	}

	/**
	 * Where the notice is at a given moment. The start minute is in; the end minute is out.
	 *
	 * @param int|null $start Start, UTC seconds.
	 * @param int|null $end   End, UTC seconds.
	 * @param int      $now   Current time, UTC seconds.
	 * @return string One of the STATE_ constants.
	 */
	public static function state( $start, $end, $now ) {
		if ( null !== $start && $now < $start ) {
			return self::STATE_SCHEDULED;
		}
		if ( null !== $end && $now >= $end ) {
			return self::STATE_ENDED;
		}
		return self::STATE_ACTIVE;
	}

	/**
	 * Shape and calendar check, before PHP can roll an invalid date over (month 13, 30 February).
	 *
	 * @param string $local Input.
	 * @return bool
	 */
	private static function is_valid_local( $local ) {
		if ( ! preg_match( self::PATTERN, $local, $parts ) ) {
			return false;
		}
		return checkdate( (int) $parts[2], (int) $parts[3], (int) $parts[1] )
			&& (int) $parts[4] <= 23
			&& (int) $parts[5] <= 59;
	}

	/**
	 * The error for a date the screen could not read.
	 *
	 * @param string $field Form field name.
	 * @return WP_Error
	 */
	private static function bad_date( $field ) {
		return new WP_Error(
			'perfnotice_bad_date',
			'Enter the date as YYYY-MM-DD HH:MM.',
			array(
				'status' => 400,
				'field'  => $field,
			)
		);
	}
}
