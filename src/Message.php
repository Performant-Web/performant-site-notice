<?php
/**
 * The message's safety, length, and its link.
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice;

use WP_Error;

/**
 * Sanitizes and validates the banner's text and link. No storage, no output.
 */
final class Message {

	const ALLOWED = array(
		'a'      => array( 'href' => true ),
		'strong' => array(),
		'em'     => array(),
	);

	const PROTOCOLS  = array( 'http', 'https' );
	const MAX_LENGTH = 300;
	const MAX_LABEL  = 100;

	/**
	 * On save: kses with the fixed list.
	 *
	 * @param string $raw Raw message.
	 * @return string
	 */
	public static function sanitize( $raw ) {
		return trim( wp_kses( (string) $raw, self::ALLOWED, self::PROTOCOLS ) );
	}

	/**
	 * On output: the developer filter first, then kses again, so the filter can never add other markup.
	 *
	 * @param string $stored Stored message.
	 * @return string
	 */
	public static function for_output( $stored ) {
		$filtered = apply_filters( 'perfnotice_message', (string) $stored );
		return wp_kses( (string) $filtered, self::ALLOWED, self::PROTOCOLS );
	}

	/**
	 * Visible characters, not markup or link addresses.
	 *
	 * @param string $html Message HTML.
	 * @return int
	 */
	public static function length( $html ) {
		return mb_strlen( html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' ) );
	}

	/**
	 * Whether the visible text fits the limit.
	 *
	 * @param string $sanitized Sanitized message.
	 * @return true|WP_Error
	 */
	public static function validate( $sanitized ) {
		if ( self::length( $sanitized ) > self::MAX_LENGTH ) {
			return new WP_Error(
				'perfnotice_message_too_long',
				'The message is longer than 300 characters. Shorten it.',
				array(
					'status' => 400,
					'field'  => 'message',
				)
			);
		}
		return true;
	}

	/**
	 * An http(s) address, a site-relative path, or empty.
	 *
	 * @param string $raw Raw address.
	 * @return string|WP_Error
	 */
	public static function link_url( $raw ) {
		$url = trim( (string) $raw );
		if ( '' === $url ) {
			return '';
		}
		$absolute = (bool) preg_match( '#^https?://#i', $url );
		$relative = 0 === strpos( $url, '/' ) && 0 !== strpos( $url, '//' );
		if ( $absolute || $relative ) {
			$clean = esc_url_raw( $url, self::PROTOCOLS );
			if ( '' !== $clean ) {
				return $clean;
			}
		}
		return new WP_Error(
			'perfnotice_bad_link',
			'The link must start with http://, https:// or /.',
			array(
				'status' => 400,
				'field'  => 'link_url',
			)
		);
	}

	/**
	 * Required with an address, refused without one.
	 *
	 * @param string $raw Raw label.
	 * @param string $url Validated address.
	 * @return string|WP_Error
	 */
	public static function link_label( $raw, $url ) {
		$label = sanitize_text_field( (string) $raw );
		if ( '' === $url ) {
			return '' === $label ? '' : self::label_error( 'perfnotice_label_without_link', 'Remove the link label, or add a link address.', 'link_url' );
		}
		if ( '' === $label ) {
			return self::label_error( 'perfnotice_label_missing', 'Add a label for the link.', 'link_label' );
		}
		if ( mb_strlen( $label ) > self::MAX_LABEL ) {
			return self::label_error( 'perfnotice_label_too_long', 'The link label is longer than 100 characters. Shorten it.', 'link_label' );
		}
		return $label;
	}

	/**
	 * Build a label error.
	 *
	 * @param string $code    Error code.
	 * @param string $message Message.
	 * @param string $field   Field name.
	 * @return WP_Error
	 */
	private static function label_error( $code, $message, $field ) {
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
