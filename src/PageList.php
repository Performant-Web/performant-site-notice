<?php
/**
 * The chosen pages the banner is hidden on (F10): validation, the "missing" check and the front-end match.
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice;

use WP_Error;

/**
 * A list of up to 20 post IDs, ascending; 0 stands for the front page. No state, no hooks.
 */
final class PageList {

	const MAX = 20;

	/**
	 * Validate a submitted list.
	 *
	 * Drops duplicates and posts that are gone or trashed, then enforces the limit, so an owner with a
	 * trashed entry can still save.
	 *
	 * @param mixed $ids The submitted value.
	 * @return int[]|WP_Error Ascending unique IDs.
	 */
	public static function sanitize( $ids ) {
		if ( ! is_array( $ids ) || array_keys( $ids ) !== array_keys( array_values( $ids ) ) ) {
			return self::error( 'perfnotice_bad_pages', 'Choose pages from the list.' );
		}
		$clean = array();
		foreach ( $ids as $id ) {
			if ( is_string( $id ) && 1 === preg_match( '/^\d+$/', $id ) ) {
				$id = (int) $id;
			}
			if ( ! is_int( $id ) || $id < 0 ) {
				return self::error( 'perfnotice_bad_pages', 'Choose pages from the list.' );
			}
			$clean[ $id ] = $id;
		}
		$clean = array_values( $clean );
		$clean = array_values( array_diff( $clean, self::missing( $clean ) ) );
		if ( count( $clean ) > self::MAX ) {
			return self::error( 'perfnotice_too_many_pages', 'Choose up to 20 pages.' );
		}
		sort( $clean );
		return $clean;
	}

	/**
	 * The stored IDs (not 0) whose post does not exist or is trashed, found in one query.
	 *
	 * @param int[] $ids Stored IDs.
	 * @return int[]
	 */
	public static function missing( array $ids ): array {
		$ids = array_values( array_unique( array_filter( array_map( 'intval', $ids ) ) ) );
		if ( ! $ids ) {
			return array();
		}
		$found = get_posts(
			array(
				'post__in'               => $ids,
				'post_type'              => 'any',
				'post_status'            => 'any',
				'posts_per_page'         => count( $ids ),
				'fields'                 => 'ids',
				'orderby'                => 'none',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);
		return array_values( array_diff( $ids, array_map( 'intval', $found ) ) );
	}

	/**
	 * Whether the current front-end request is a chosen page. Reads the main query only: no query of its own.
	 *
	 * @param int[] $ids Chosen IDs.
	 * @return bool
	 */
	public static function matches( array $ids ): bool {
		if ( ! $ids ) {
			return false;
		}
		if ( in_array( 0, $ids, true ) && is_front_page() ) {
			return true;
		}
		$queried = (int) get_queried_object_id();
		if ( $queried > 0 && in_array( $queried, $ids, true ) ) {
			return true;
		}
		// The shop's queried object is the product archive, not its page.
		if ( function_exists( 'is_shop' ) && function_exists( 'wc_get_page_id' ) && is_shop() ) {
			$shop = (int) wc_get_page_id( 'shop' );
			return $shop > 0 && in_array( $shop, $ids, true );
		}
		return false;
	}

	/**
	 * A 400 error on the hide_pages field.
	 *
	 * @param string $code    Code.
	 * @param string $message Message.
	 * @return WP_Error
	 */
	private static function error( string $code, string $message ): WP_Error {
		return new WP_Error(
			$code,
			$message,
			array(
				'status' => 400,
				'field'  => 'hide_pages',
			)
		);
	}
}
