<?php
/**
 * Uninstall: removes what the plugin created on every site, unless that site asks to keep its data (SPEC §14).
 *
 * @package Performant\SiteNotice
 */

// This file must parse on old PHP, as the bootstrap does: no PHP 8 syntax here.

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// WordPress runs this file without the plugin's bootstrap, so load the registry directly (CORE C12).
require_once __DIR__ . '/src/Lifecycle.php';

/**
 * Deletes the plugin's options on the current site, unless that site's settings keep its data.
 * A missing or broken settings value is not "keep": the options are removed.
 */
function perfnotice_uninstall_current_site(): void {
	$settings = get_option( 'perfnotice_settings' );
	if ( is_array( $settings ) && isset( $settings['keep_data'] ) && true === $settings['keep_data'] ) {
		return;
	}

	$created = \Performant\SiteNotice\Lifecycle::created();
	foreach ( $created['options'] as $option ) {
		delete_option( $option );
	}
}

// Options are per site, so each site is cleaned with its own settings. Nothing is stored network-wide.
if ( is_multisite() ) {
	$perfnotice_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $perfnotice_site_ids as $perfnotice_site_id ) {
		switch_to_blog( $perfnotice_site_id );
		perfnotice_uninstall_current_site();
		restore_current_blog();
	}
} else {
	perfnotice_uninstall_current_site();
}
