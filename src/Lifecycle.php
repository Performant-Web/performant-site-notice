<?php
/**
 * The registry of everything the plugin creates (CORE C12).
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice;

/**
 * Lists what the plugin creates, so uninstall deletes exactly that. There are no activation or
 * deactivation hooks: activation changes nothing and deactivation keeps settings (SPEC §14).
 */
final class Lifecycle {

	/**
	 * Version of the settings option's shape, stored inside it as the key `schema`.
	 */
	public const SCHEMA = 1;

	/**
	 * Everything the plugin creates, by kind.
	 *
	 * @return array<string, string[]>
	 */
	public static function created(): array {
		return array(
			'options' => array( 'perfnotice_settings' ),
		);
	}
}
