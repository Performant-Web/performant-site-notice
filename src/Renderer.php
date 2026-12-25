<?php
/**
 * The banner's HTML.
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice;

/**
 * Builds the markup from a Notice and a position. Prints nothing itself.
 */
final class Renderer {

	/**
	 * The banner HTML, or an empty string for an empty notice.
	 *
	 * @param Notice $notice   The notice.
	 * @param string $position 'top' or 'bottom'.
	 * @return string
	 */
	public static function html( Notice $notice, $position ) {
		if ( $notice->is_empty() ) {
			return '';
		}
		$class = 'bottom' === $position ? 'perfnotice perfnotice--bottom' : 'perfnotice';
		$attrs = ' data-version="' . esc_attr( $notice->version() ) . '"';
		if ( null !== $notice->start() ) {
			$attrs .= ' data-start="' . esc_attr( (string) $notice->start() ) . '"';
		}
		if ( null !== $notice->end() ) {
			$attrs .= ' data-end="' . esc_attr( (string) $notice->end() ) . '"';
		}

		return '<div class="' . esc_attr( $class ) . '" role="region" aria-label="' . esc_attr__( 'Notice', 'performant-site-notice' ) . '"' . $attrs . '>'
			. '<p class="perfnotice__message">' . Message::for_output( $notice->message() ) . self::link( $notice ) . '</p>'
			. '<button type="button" class="perfnotice__close" aria-label="' . esc_attr__( 'Close notice', 'performant-site-notice' ) . '">'
			. '<span aria-hidden="true">&times;</span></button></div>';
	}

	/**
	 * The optional link, with a leading space.
	 *
	 * @param Notice $notice The notice.
	 * @return string
	 */
	private static function link( Notice $notice ) {
		$url = $notice->link_url();
		if ( '' === $url ) {
			return '';
		}
		return ' <a class="perfnotice__link" href="' . esc_url( $url, Message::PROTOCOLS ) . '">' . esc_html( $notice->link_label() ) . '</a>';
	}
}
