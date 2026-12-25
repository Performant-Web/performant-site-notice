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
	 * @return string
	 */
	public static function css() {
		return '.perfnotice{display:flex;align-items:center;gap:.5em;padding:.5em 1em;'
			. 'background:var(--wp--preset--color--contrast,CanvasText);color:var(--wp--preset--color--base,Canvas)}'
			. '.perfnotice__message{margin:0;flex:1}'
			. '.perfnotice a{color:inherit;text-decoration:underline}'
			. '.perfnotice__close{background:none;border:0;color:inherit;font:inherit;cursor:pointer;padding:0 .25em}'
			. '.perfnotice :focus-visible{outline:2px solid currentColor;outline-offset:2px}'
			. '.perfnotice--bottom{position:fixed;inset-inline:0;bottom:0;z-index:999}'
			. 'html.perfnotice-hide .perfnotice{display:none}';
	}
}
