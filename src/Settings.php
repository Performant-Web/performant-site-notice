<?php
/**
 * The one autoloaded option: defaults, a validated all-or-nothing save, and the values for the screen.
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice;

use WP_Error;

/**
 * Reads and writes `perfnotice_settings`. Permissions are checked by the callers.
 */
final class Settings {

	const OPTION      = 'perfnotice_settings';
	const MAX_MESSAGE = 1000;
	const MAX_URL     = 500;

	/**
	 * Stored values with defaults for anything missing or of the wrong type. Reads the autoloaded option only.
	 *
	 * @return array<string, mixed>
	 */
	public static function get() {
		$defaults = self::defaults();
		$stored   = get_option( self::OPTION, array() );
		if ( ! is_array( $stored ) ) {
			return $defaults;
		}
		$out = $defaults;
		foreach ( $defaults as $key => $default ) {
			if ( array_key_exists( $key, $stored ) && self::fits_type( $key, $stored[ $key ] ) ) {
				$out[ $key ] = $stored[ $key ];
			}
		}
		return $out;
	}

	/**
	 * The stored values as a Notice.
	 *
	 * @return Notice
	 */
	public static function notice() {
		return Notice::from_array( self::get() );
	}

	/**
	 * Validate everything, then store everything or nothing.
	 *
	 * @param array<string, mixed> $input Message, link, local dates and flags; a missing key keeps its stored value.
	 * @return array<string, mixed>|WP_Error The stored values.
	 */
	public static function save( array $input ) {
		$current = self::get();
		$errors  = new WP_Error();
		$values  = array(
			'schema'                => Lifecycle::SCHEMA,
			'message'               => self::message( $input, $current, $errors ),
			'link_url'              => '',
			'link_label'            => '',
			'start'                 => null,
			'end'                   => null,
			'hide_on_cart_checkout' => self::flag( $input, $current, 'hide_on_cart_checkout' ),
			'keep_data'             => self::flag( $input, $current, 'keep_data' ),
			'clear_caches'          => self::flag( $input, $current, 'clear_caches' ),
			'hide_pages'            => $current['hide_pages'],
		);

		$look = Colours::sanitize( $input, $current );
		self::collect( $errors, $look );
		$values = array_merge( $values, is_array( $look ) ? $look : array_intersect_key( $current, array_flip( array( 'bg', 'fg', 'font' ) ) ) );

		if ( array_key_exists( 'hide_pages', $input ) ) {
			$pages = PageList::sanitize( $input['hide_pages'] );
			self::collect( $errors, $pages );
			$values['hide_pages'] = is_array( $pages ) ? $pages : array();
		}

		$url = self::link_url( $input, $current, $errors );
		if ( null !== $url ) {
			$values['link_url'] = $url;
			$label              = Message::link_label( self::pick( $input, $current, 'link_label' ), $url );
			self::collect( $errors, $label );
			$values['link_label'] = is_string( $label ) ? $label : '';
		}

		$dates = self::dates( $input, $current, $errors );
		if ( null !== $dates ) {
			$values['start'] = $dates[0];
			$values['end']   = $dates[1];
		}

		if ( $errors->has_errors() ) {
			return $errors;
		}
		return self::store( $values );
	}

	/**
	 * The values for the screen and REST: local dates, the version and the state.
	 *
	 * @return array<string, mixed>
	 */
	public static function for_display() {
		$values = self::get();
		$notice = Notice::from_array( $values );
		$state  = $notice->is_empty() ? 'empty' : Schedule::state( $values['start'], $values['end'], time() );

		$values['start']   = Schedule::to_local( $values['start'] );
		$values['end']     = Schedule::to_local( $values['end'] );
		$values['version'] = $notice->version();
		$values['state']   = $state;

		$values['hide_pages_missing'] = PageList::missing( $values['hide_pages'] );

		$paired                 = '' !== $values['bg'] && '' !== $values['fg'];
		$ratio                  = $paired ? Colours::ratio( $values['bg'], $values['fg'] ) : null;
		$values['contrast']     = null === $ratio ? null : round( $ratio, 2 );
		$values['low_contrast'] = null !== $ratio && $ratio < 4.5;
		return $values;
	}

	/**
	 * The defaults.
	 *
	 * @return array<string, mixed>
	 */
	private static function defaults() {
		return array(
			'schema'                => Lifecycle::SCHEMA,
			'message'               => '',
			'link_url'              => '',
			'link_label'            => '',
			'start'                 => null,
			'end'                   => null,
			'hide_on_cart_checkout' => true,
			'keep_data'             => false,
			'clear_caches'          => true,
			'hide_pages'            => array(),
			'bg'                    => '',
			'fg'                    => '',
			'font'                  => 'theme',
		);
	}

	/**
	 * Whether a stored value has the right type for its key.
	 *
	 * @param string $key   Key.
	 * @param mixed  $value Value.
	 * @return bool
	 */
	private static function fits_type( $key, $value ) {
		switch ( $key ) {
			case 'schema':
				return is_int( $value );
			case 'start':
			case 'end':
				return null === $value || is_int( $value );
			case 'hide_pages':
				return is_array( $value ) && array_filter( $value, 'is_int' ) === $value;
			case 'hide_on_cart_checkout':
			case 'keep_data':
			case 'clear_caches':
				return is_bool( $value );
			default:
				return is_string( $value );
		}
	}

	/**
	 * Write the option and report a failed write.
	 *
	 * @param array<string, mixed> $values Validated values.
	 * @return array<string, mixed>|WP_Error
	 */
	private static function store( array $values ) {
		if ( ! update_option( self::OPTION, $values, true ) && get_option( self::OPTION ) !== $values ) {
			return new WP_Error(
				'perfnotice_save_failed',
				'The notice could not be saved. Nothing was changed.',
				array( 'status' => 500 )
			);
		}
		return $values;
	}

	/**
	 * Input value for a key, else the stored one.
	 *
	 * @param array<string, mixed> $input   Input.
	 * @param array<string, mixed> $current Stored values.
	 * @param string               $key     Key.
	 * @return string
	 */
	private static function pick( array $input, array $current, $key ) {
		return array_key_exists( $key, $input ) ? (string) $input[ $key ] : (string) $current[ $key ];
	}

	/**
	 * A boolean setting.
	 *
	 * @param array<string, mixed> $input   Input.
	 * @param array<string, mixed> $current Stored values.
	 * @param string               $key     Key.
	 * @return bool
	 */
	private static function flag( array $input, array $current, $key ) {
		return array_key_exists( $key, $input ) ? (bool) $input[ $key ] : (bool) $current[ $key ];
	}

	/**
	 * Sanitized message, with its errors collected.
	 *
	 * @param array<string, mixed> $input   Input.
	 * @param array<string, mixed> $current Stored values.
	 * @param WP_Error             $errors  Collector.
	 * @return string
	 */
	private static function message( array $input, array $current, WP_Error $errors ) {
		$message = Message::sanitize( self::pick( $input, $current, 'message' ) );
		$result  = Message::validate( $message );
		if ( true === $result && strlen( $message ) > self::MAX_MESSAGE ) {
			$result = self::error(
				'perfnotice_message_too_long',
				'The message has too much formatting or too many links. Shorten it.',
				'message'
			);
		}
		self::collect( $errors, $result );
		return $message;
	}

	/**
	 * Validated link address, or null when it failed.
	 *
	 * @param array<string, mixed> $input   Input.
	 * @param array<string, mixed> $current Stored values.
	 * @param WP_Error             $errors  Collector.
	 * @return string|null
	 */
	private static function link_url( array $input, array $current, WP_Error $errors ) {
		$url = Message::link_url( self::pick( $input, $current, 'link_url' ) );
		if ( is_string( $url ) && strlen( $url ) > self::MAX_URL ) {
			$url = self::error( 'perfnotice_bad_link', 'The link address is too long. Shorten it.', 'link_url' );
		}
		if ( is_wp_error( $url ) ) {
			self::collect( $errors, $url );
			return null;
		}
		return $url;
	}

	/**
	 * Parsed start and end (UTC), or null when a field failed.
	 *
	 * @param array<string, mixed> $input   Input.
	 * @param array<string, mixed> $current Stored values.
	 * @param WP_Error             $errors  Collector.
	 * @return array{0: int|null, 1: int|null}|null
	 */
	private static function dates( array $input, array $current, WP_Error $errors ) {
		$parsed = array();
		foreach ( array( 'start', 'end' ) as $key ) {
			$parsed[ $key ] = array_key_exists( $key, $input )
				? Schedule::parse( (string) $input[ $key ], $key )
				: $current[ $key ];
		}
		self::collect( $errors, $parsed['start'] );
		self::collect( $errors, $parsed['end'] );
		if ( is_wp_error( $parsed['start'] ) || is_wp_error( $parsed['end'] ) ) {
			return null;
		}
		$order = Schedule::validate( $parsed['start'], $parsed['end'] );
		if ( is_wp_error( $order ) ) {
			self::collect( $errors, $order );
			return null;
		}
		return array( $parsed['start'], $parsed['end'] );
	}

	/**
	 * Add a WP_Error's errors to the collector; other values pass.
	 *
	 * @param WP_Error $errors Collector.
	 * @param mixed    $result A validation result.
	 * @return void
	 */
	private static function collect( WP_Error $errors, $result ): void {
		if ( ! is_wp_error( $result ) ) {
			return;
		}
		foreach ( $result->get_error_codes() as $code ) {
			$errors->add( $code, $result->get_error_message( $code ), $result->get_error_data( $code ) );
		}
	}

	/**
	 * A 400 error for a field.
	 *
	 * @param string $code    Code.
	 * @param string $message Message.
	 * @param string $field   Field.
	 * @return WP_Error
	 */
	private static function error( $code, $message, $field ) {
		return new WP_Error(
			$code,
			$message,
			array(
				'status' => 400,
				'field'  => $field,
			)
		);
	}
}
