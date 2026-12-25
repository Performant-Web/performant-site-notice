<?php
/**
 * Test-only: the leftover scan of QUALITY §3.1 for tests/e2e/org/lifecycle.spec.ts. Run with
 * `wp eval-file <this file>`, with the plugin inactive or uninstalled: it uses no plugin code.
 *
 * Prints a JSON list of what still carries our prefix, each as `<where>:<name>`: options and network
 * options, user and post meta keys, cron hooks on any site, Action Scheduler groups, tables, and an
 * uploads folder.
 *
 * @package Performant\SiteNotice
 */

// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.NamingConventions.PrefixAllGlobals -- a test-only scan.

global $wpdb;
$perfnotice_like  = '%' . $wpdb->esc_like( 'perfnotice' ) . '%';
$perfnotice_found = array();
$perfnotice_scan  = static function ( string $where, string $sql ) use ( $wpdb, &$perfnotice_found ) {
	foreach ( (array) $wpdb->get_col( $sql ) as $name ) {
		$perfnotice_found[] = $where . ':' . $name;
	}
};

$perfnotice_sites = is_multisite() ? get_sites(
	array(
		'fields' => 'ids',
		'number' => 0,
	)
) : array( get_current_blog_id() );
foreach ( $perfnotice_sites as $perfnotice_site ) {
	if ( is_multisite() ) {
		switch_to_blog( (int) $perfnotice_site );
	}
	$perfnotice_scan( 'option', $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $perfnotice_like ) );
	$perfnotice_scan( 'postmeta', $wpdb->prepare( "SELECT DISTINCT meta_key FROM {$wpdb->postmeta} WHERE meta_key LIKE %s", $perfnotice_like ) );
	wp_cache_delete( 'cron', 'options' );
	foreach ( (array) _get_cron_array() as $perfnotice_hooks ) {
		foreach ( array_keys( (array) $perfnotice_hooks ) as $perfnotice_hook ) {
			if ( false !== strpos( (string) $perfnotice_hook, 'perfnotice' ) ) {
				$perfnotice_found[] = 'cron:' . $perfnotice_hook;
			}
		}
	}
	// Tables named with this site's prefix: the database also holds other installs' (Plugin Check's `wp_pc_`).
	$perfnotice_scan( 'table', $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->prefix . 'perfnotice' ) . '%' ) );
	$perfnotice_groups = $wpdb->prefix . 'actionscheduler_groups';
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $perfnotice_groups ) ) ) ) {
		$perfnotice_scan( 'actionscheduler_group', $wpdb->prepare( "SELECT slug FROM {$perfnotice_groups} WHERE slug LIKE %s", $perfnotice_like ) );
	}
	if ( is_multisite() ) {
		restore_current_blog();
	}
}
if ( is_multisite() ) {
	$perfnotice_scan( 'sitemeta', $wpdb->prepare( "SELECT DISTINCT meta_key FROM {$wpdb->sitemeta} WHERE meta_key LIKE %s", $perfnotice_like ) );
}
$perfnotice_scan( 'usermeta', $wpdb->prepare( "SELECT DISTINCT meta_key FROM {$wpdb->usermeta} WHERE meta_key LIKE %s", $perfnotice_like ) );
foreach ( (array) glob( wp_upload_dir( null, false )['basedir'] . '/*perfnotice*' ) as $perfnotice_path ) {
	$perfnotice_found[] = 'uploads:' . basename( (string) $perfnotice_path );
}

$perfnotice_found = array_values( array_unique( $perfnotice_found ) );
sort( $perfnotice_found );
echo wp_json_encode( $perfnotice_found );
