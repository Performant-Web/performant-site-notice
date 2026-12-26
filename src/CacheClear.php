<?php
/**
 * Asks the known page caches to clear after a save (SPEC F13).
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice;

/**
 * One adapter per page cache whose clear-everything function or action is confirmed in its own source.
 * Nothing here is hooked: it runs only when Rest::post() calls it after a good save.
 */
final class CacheClear {

	/**
	 * Which known caches are present, which cleared and which threw.
	 *
	 * @return array{found: string[], cleared: string[], failed: string[]}
	 */
	public static function run(): array {
		$out = array(
			'found'   => array(),
			'cleared' => array(),
			'failed'  => array(),
		);
		foreach ( self::adapters() as $name => $adapter ) {
			if ( ! call_user_func( $adapter['found'] ) ) {
				continue;
			}
			$out['found'][] = $name;
			try {
				call_user_func( $adapter['clear'] );
				$out['cleared'][] = $name;
			} catch ( \Throwable $e ) {
				$out['failed'][] = $name;
			}
		}
		return $out;
	}

	/**
	 * The adapters, in display order. Sources are listed in the PR for #70.
	 *
	 * @return array<string, array{found: callable, clear: callable}>
	 */
	private static function adapters(): array {
		return array(
			'WP Super Cache'   => array(
				'found' => static fn() => function_exists( 'wp_cache_clear_cache' ),
				'clear' => static fn() => wp_cache_clear_cache(),
			),
			'W3 Total Cache'   => array(
				'found' => static fn() => function_exists( 'w3tc_flush_all' ),
				'clear' => static fn() => w3tc_flush_all(),
			),
			'WP Rocket'        => array(
				'found' => static fn() => function_exists( 'rocket_clean_domain' ),
				'clear' => static fn() => rocket_clean_domain(),
			),
			'WP Fastest Cache' => array(
				'found' => static fn() => function_exists( 'wpfc_clear_all_cache' ),
				'clear' => static fn() => wpfc_clear_all_cache( true ),
			),
			'LiteSpeed Cache'  => array(
				'found' => static fn() => defined( 'LSCWP_V' ),
				// An action the plugin itself listens for; nothing happens if it is not active.
				'clear' => static fn() => do_action( 'litespeed_purge_all' ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
			),
		);
	}
}
