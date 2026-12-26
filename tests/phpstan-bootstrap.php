<?php
/**
 * Constants PHPStan can't see (defined by WordPress at runtime).
 *
 * @package Performant\SiteNotice
 */

define( 'WP_UNINSTALL_PLUGIN', 'performant-site-notice/performant-site-notice.php' );

// Page-cache functions CacheClear calls only after checking they exist; the caches are not installed here.
function wp_cache_clear_cache() {}
function w3tc_flush_all() {}
function rocket_clean_domain() {}
function wpfc_clear_all_cache( $minified = false ) {}
