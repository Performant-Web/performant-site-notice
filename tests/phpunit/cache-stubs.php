<?php
/**
 * Stand-ins for the page caches' clear functions, loaded by CacheClearTest only when a test needs them.
 *
 * @package Performant\SiteNotice
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals, Universal.Files.SeparateFunctionsFromOO

/**
 * Count a call; throw when the test asked this cache to.
 *
 * @param string $name Cache key.
 * @throws RuntimeException When the test asked this cache to fail.
 */
function perfnotice_test_cache_call( $name ) {
	$GLOBALS['perfnotice_cache_calls'][ $name ] = ( $GLOBALS['perfnotice_cache_calls'][ $name ] ?? 0 ) + 1;
	if ( in_array( $name, $GLOBALS['perfnotice_cache_throw'] ?? array(), true ) ) {
		throw new RuntimeException( 'boom' );
	}
}

if ( ! function_exists( 'wp_cache_clear_cache' ) ) {
	/** Stub. */
	function wp_cache_clear_cache() {
		perfnotice_test_cache_call( 'wpsc' );
	}
}
if ( ! function_exists( 'rocket_clean_domain' ) ) {
	/** Stub. */
	function rocket_clean_domain() {
		perfnotice_test_cache_call( 'rocket' );
		return true;
	}
}
