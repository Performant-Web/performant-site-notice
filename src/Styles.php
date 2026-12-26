<?php
/**
 * The banner's one CSS block.
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice;

/**
 * The rules only; the front-end wiring wraps them in a style tag. Under 1 KB.
 */
final class Styles {

	/**
	 * The CSS. Theme colours with system-colour fallbacks; logical properties so right-to-left needs nothing.
	 *
	 * @param array<string, mixed> $settings Stored settings; own colours and font are read from bg, fg and font.
	 * @return string
	 */
	public static function css( array $settings = array() ) {
		return self::base() . self::own( $settings );
	}

	/**
	 * The rules every banner gets.
	 *
	 * @return string
	 */
	private static function base() {
		return '.perfnotice{display:flex;align-items:center;gap:.5em;padding:.5em 1em;'
			. 'background:var(--wp--preset--color--contrast,CanvasText);color:var(--wp--preset--color--base,Canvas)}'
			. '.perfnotice__message{margin:0;flex:1}'
			. '.perfnotice a{color:inherit;text-decoration:underline}'
			. '.perfnotice__close{background:none;border:0;color:inherit;font:inherit;cursor:pointer;padding:0 .25em}'
			. '.perfnotice :focus-visible{outline:2px solid currentColor;outline-offset:2px}'
			. '.perfnotice--bottom{position:fixed;inset-inline:0;bottom:0;z-index:999}'
			. 'html.perfnotice-hide .perfnotice{display:none}';
	}

	/**
	 * F11: the owner's colours as F7's variables, and a system font. Only validated values are printed.
	 *
	 * @param array<string, mixed> $settings Stored settings.
	 * @return string
	 */
	private static function own( array $settings ) {
		$out = '';
		$bg  = Colours::hex( (string) ( $settings['bg'] ?? '' ) );
		$fg  = Colours::hex( (string) ( $settings['fg'] ?? '' ) );
		if ( null !== $bg && null !== $fg ) {
			$out .= '.perfnotice{--wp--preset--color--contrast:' . $bg . ';--wp--preset--color--base:' . $fg . '}';
		}
		$stack = Colours::stack( (string) ( $settings['font'] ?? 'theme' ) );
		if ( '' !== $stack ) {
			$out .= '.perfnotice{font-family:' . $stack . '}';
		}
		return $out;
	}
}
