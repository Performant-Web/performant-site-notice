<?php
/**
 * Where the banner goes in the page: once at wp_body_open, or once at wp_footer when the theme never fires it.
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice;

use FilesystemIterator;
use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Hooks the caller's printer onto wp_body_open, with a wp_footer fallback. Prints nothing itself.
 */
final class Placement {

	/**
	 * Folders the theme-file scan skips: third-party code, not the theme's own template markup.
	 */
	private const SKIPPED_DIRECTORIES = array( 'vendor', 'node_modules' );

	/**
	 * Hook the printer onto wp_body_open, and onto wp_footer as the fallback.
	 *
	 * The two hooks share one flag, so the banner prints once per request: at the top when the theme fires
	 * wp_body_open, otherwise at the bottom from wp_footer. The flag lives in this call's closures, not in a
	 * static, so each registration keeps its own request state.
	 *
	 * @param callable $printer Receives 'top' or 'bottom' and prints the banner for that position.
	 * @return void
	 */
	public static function register( callable $printer ): void {
		$printed = false;

		add_action(
			'wp_body_open',
			static function () use ( &$printed, $printer ): void {
				if ( ! $printed ) {
					$printed = true;
					$printer( 'top' );
				}
			}
		);

		add_action(
			'wp_footer',
			static function () use ( &$printed, $printer ): void {
				if ( ! $printed ) {
					$printed = true;
					$printer( 'bottom' );
				}
			}
		);
	}

	/**
	 * Whether the active theme fires wp_body_open, for the settings screen to explain the placement.
	 *
	 * A block theme's template canvas always fires it. A classic theme is checked by reading its PHP files
	 * (its own folder, then its parent's), which only the settings screen calls: never on the front end.
	 *
	 * @return bool
	 */
	public static function theme_fires_body_open(): bool {
		if ( wp_is_block_theme() ) {
			return true;
		}

		foreach ( array_unique( array( get_stylesheet_directory(), get_template_directory() ) ) as $dir ) {
			if ( self::directory_fires_body_open( $dir ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Whether any PHP file under a folder calls wp_body_open. Stops at the first match.
	 *
	 * @param string $dir An absolute folder path.
	 * @return bool
	 */
	private static function directory_fires_body_open( string $dir ): bool {
		if ( ! is_dir( $dir ) ) {
			return false;
		}

		$files = new RecursiveIteratorIterator(
			new RecursiveCallbackFilterIterator(
				new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ),
				static function ( SplFileInfo $current ): bool {
					return ! ( $current->isDir() && in_array( $current->getFilename(), self::SKIPPED_DIRECTORIES, true ) );
				}
			),
			RecursiveIteratorIterator::LEAVES_ONLY,
			RecursiveIteratorIterator::CATCH_GET_CHILD
		);

		foreach ( $files as $file ) {
			if ( $file->isFile() && 'php' === $file->getExtension() && self::file_calls_body_open( $file->getPathname() ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Whether one file calls wp_body_open in code, not in a comment. An unreadable file counts as no; no warning is logged.
	 *
	 * @param string $path An absolute file path.
	 * @return bool
	 */
	private static function file_calls_body_open( string $path ): bool {
		if ( ! is_readable( $path ) ) {
			return false;
		}
		$contents = file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A local theme file.
		return false !== $contents && self::code_calls_body_open( $contents );
	}

	/**
	 * Whether PHP source calls wp_body_open() or does do_action( 'wp_body_open' ), ignoring comments.
	 *
	 * @param string $source PHP source.
	 * @return bool
	 */
	private static function code_calls_body_open( string $source ): bool {
		if ( false === strpos( $source, 'wp_body_open' ) ) {
			return false;
		}
		foreach ( token_get_all( $source ) as $token ) {
			if ( ! is_array( $token ) ) {
				continue;
			}
			if ( T_STRING === $token[0] && 'wp_body_open' === $token[1] ) {
				return true;
			}
			if ( T_CONSTANT_ENCAPSED_STRING === $token[0] && in_array( $token[1], array( "'wp_body_open'", '"wp_body_open"' ), true ) ) {
				return true;
			}
		}
		return false;
	}
}
