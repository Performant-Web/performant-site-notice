<?php
/**
 * Own colours and a system font for the banner (F11).
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice;

use WP_Error;

/**
 * Validates and normalises the owner's colours and font; nothing else reaches the CSS.
 */
final class Colours {

	const FONTS = array( 'theme', 'serif', 'sans-serif', 'monospace' );

	/**
	 * A colour as lower-case #rrggbb.
	 *
	 * @param string $value Input.
	 * @return string|null Null when it is not #rgb or #rrggbb.
	 */
	public static function hex( string $value ): ?string {
		$value = trim( $value );
		if ( 1 !== preg_match( '/\A#([0-9a-f]{3}|[0-9a-f]{6})\z/i', $value, $m ) ) {
			return null;
		}
		$digits = strtolower( $m[1] );
		if ( 3 === strlen( $digits ) ) {
			$digits = $digits[0] . $digits[0] . $digits[1] . $digits[1] . $digits[2] . $digits[2];
		}
		return '#' . $digits;
	}

	/**
	 * Validate the colour pair and the font. A missing key keeps its stored value.
	 *
	 * @param array<string, mixed> $input   Input.
	 * @param array<string, mixed> $current Stored values.
	 * @return array{bg: string, fg: string, font: string}|WP_Error
	 */
	public static function sanitize( array $input, array $current ) {
		$errors = new WP_Error();
		$out    = array();
		foreach ( array( 'bg', 'fg' ) as $key ) {
			$raw         = array_key_exists( $key, $input ) ? trim( (string) $input[ $key ] ) : (string) ( $current[ $key ] ?? '' );
			$out[ $key ] = '';
			if ( '' === $raw ) {
				continue;
			}
			$hex = self::hex( $raw );
			if ( null === $hex ) {
				$errors->add( 'perfnotice_bad_colour', 'Use a colour like #1a2b3c.', self::data( $key ) );
			} else {
				$out[ $key ] = $hex;
			}
		}
		if ( ! $errors->has_errors() && ( '' === $out['bg'] ) !== ( '' === $out['fg'] ) ) {
			$errors->add( 'perfnotice_colour_pair', 'Set both colours, or neither.', self::data( '' === $out['bg'] ? 'bg' : 'fg' ) );
		}

		$font = array_key_exists( 'font', $input ) ? (string) $input['font'] : (string) ( $current['font'] ?? 'theme' );
		if ( ! in_array( $font, self::FONTS, true ) ) {
			$errors->add( 'perfnotice_bad_font', 'Choose a font from the list.', self::data( 'font' ) );
		}
		if ( $errors->has_errors() ) {
			return $errors;
		}
		$out['font'] = $font;
		return $out;
	}

	/**
	 * The WCAG 2 contrast ratio, 1 to 21.
	 *
	 * @param string $bg Background, #rrggbb.
	 * @param string $fg Text, #rrggbb.
	 * @return float
	 */
	public static function ratio( string $bg, string $fg ): float {
		$a = self::luminance( $bg );
		$b = self::luminance( $fg );
		return ( max( $a, $b ) + 0.05 ) / ( min( $a, $b ) + 0.05 );
	}

	/**
	 * A fixed system font stack; no font file.
	 *
	 * @param string $font One of FONTS.
	 * @return string Empty for the theme's font.
	 */
	public static function stack( string $font ): string {
		$stacks = array(
			'serif'      => 'ui-serif,Georgia,Cambria,"Times New Roman",serif',
			'sans-serif' => 'system-ui,-apple-system,"Segoe UI",Roboto,sans-serif',
			'monospace'  => 'ui-monospace,SFMono-Regular,Menlo,Consolas,monospace',
		);
		return $stacks[ $font ] ?? '';
	}

	/**
	 * Relative luminance of a #rrggbb colour.
	 *
	 * @param string $hex Colour.
	 * @return float
	 */
	private static function luminance( string $hex ): float {
		$hex = self::hex( $hex ) ?? '#000000';
		$sum = 0.0;
		foreach ( array( array( 0.2126, 1 ), array( 0.7152, 3 ), array( 0.0722, 5 ) ) as list( $weight, $at ) ) {
			$c    = hexdec( substr( $hex, $at, 2 ) ) / 255;
			$sum += $weight * ( $c <= 0.03928 ? $c / 12.92 : ( ( $c + 0.055 ) / 1.055 ) ** 2.4 );
		}
		return $sum;
	}

	/**
	 * Error data for a field.
	 *
	 * @param string $field Field.
	 * @return array<string, mixed>
	 */
	private static function data( string $field ): array {
		return array(
			'status' => 400,
			'field'  => $field,
		);
	}
}
