<?php
/**
 * The saved banner on the settings screen, as visitors get it (SPEC F8).
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice\Admin;

use Performant\SiteNotice\Renderer;
use Performant\SiteNotice\Settings;
use Performant\SiteNotice\Styles;

/**
 * Renders the stored notice with the front end's Renderer and Styles, so there is one source of truth.
 */
final class Preview {

	/**
	 * Colour values we pass into a style attribute; anything else (`;`, `}`, quotes) is dropped.
	 */
	const COLOUR = '/^[#a-zA-Z0-9(),.%\s-]+$/';

	/**
	 * The caption and the banner (or the empty-state line). Shown whatever the dates say.
	 *
	 * @return string
	 */
	public static function html(): string {
		$caption = '<h2>' . esc_html__( 'Preview', 'performant-site-notice' ) . '</h2>';
		$banner  = Renderer::html( Settings::notice(), 'top' );
		if ( '' === $banner ) {
			return $caption . '<p>' . esc_html__( 'There is no message yet, so nothing is shown to visitors.', 'performant-site-notice' ) . '</p>';
		}
		$caption .= '<p class="description">' . esc_html__( 'How the notice looks to visitors. Save to update it.', 'performant-site-notice' ) . '</p>';
		$style    = self::colour_style();
		$style    = '' === $style ? '' : ' style="' . esc_attr( $style ) . '"';
		// Inert: the close button and link can't be focused, and the region isn't announced twice.
		return $caption . '<div class="perfnotice-preview"' . $style . ' inert>' . $banner . '</div>';
	}

	/**
	 * The banner's CSS, printed once on our screen only.
	 *
	 * @return string
	 */
	public static function style_tag(): string {
		return '<style id="perfnotice-css">' . Styles::css( Settings::get() ) . '</style>';
	}

	/**
	 * The theme's contrast and base colours as the CSS variables the front end reads (F7).
	 *
	 * @return string Empty when the theme has neither, as on a classic theme.
	 */
	private static function colour_style(): string {
		$palette = function_exists( 'wp_get_global_settings' ) ? wp_get_global_settings( array( 'color', 'palette', 'theme' ) ) : array();
		if ( ! is_array( $palette ) ) {
			return '';
		}
		$style = '';
		foreach ( $palette as $entry ) {
			if ( ! is_array( $entry ) || ! isset( $entry['slug'], $entry['color'] ) || ! in_array( $entry['slug'], array( 'contrast', 'base' ), true ) ) {
				continue;
			}
			$colour = (string) $entry['color'];
			if ( 1 === preg_match( self::COLOUR, $colour ) ) {
				$style .= '--wp--preset--color--' . $entry['slug'] . ':' . $colour . ';';
			}
		}
		return $style;
	}
}
