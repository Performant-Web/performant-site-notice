<?php
/**
 * No adverts, notices or bundled code (SPEC §6.4, §6.7).
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice\Tests;

// phpcs:disable WordPress.WP.GlobalVariablesOverride.Prohibited, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Tests build the admin menu the way core does.

use WP_UnitTestCase;

/**
 * Covers the menu, the admin hooks and the plugin folder.
 */
class NoAdvertsTest extends WP_UnitTestCase {

	/**
	 * Whether a callback belongs to this plugin.
	 *
	 * @param mixed $callback A hook callback.
	 */
	private function is_ours( $callback ): bool {
		if ( is_array( $callback ) ) {
			$class = is_object( $callback[0] ) ? get_class( $callback[0] ) : (string) $callback[0];
			return 0 === strpos( ltrim( $class, '\\' ), 'Performant\\SiteNotice\\' );
		}
		if ( $callback instanceof \Closure ) {
			$file = ( new \ReflectionFunction( $callback ) )->getFileName();
			return false !== strpos( (string) $file, PERFNOTICE_DIR . '/src/' );
		}
		return is_string( $callback ) && 0 === strpos( $callback, 'Performant\\SiteNotice\\' );
	}

	public function test_one_submenu_and_nothing_else() {
		global $menu, $submenu;
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$menu    = array();
		$submenu = array();
		\Performant\SiteNotice\Admin\SettingsScreen::register_hooks();
		do_action( 'admin_menu' );

		$found = array();
		foreach ( $submenu as $parent => $items ) {
			foreach ( $items as $item ) {
				if ( 'performant-site-notice' === $item[2] ) {
					$found[] = $parent;
				}
			}
		}
		$this->assertSame( array( 'options-general.php' ), $found );
		foreach ( $menu as $item ) {
			$this->assertNotSame( 'performant-site-notice', $item[2] );
		}
	}

	public function test_no_notices_widgets_or_admin_bar_items() {
		global $wp_filter;
		foreach ( array( 'admin_notices', 'network_admin_notices', 'all_admin_notices', 'wp_dashboard_setup', 'admin_bar_menu' ) as $hook ) {
			if ( empty( $wp_filter[ $hook ] ) ) {
				continue;
			}
			foreach ( $wp_filter[ $hook ]->callbacks as $callbacks ) {
				foreach ( $callbacks as $cb ) {
					$this->assertFalse( $this->is_ours( $cb['function'] ), $hook );
				}
			}
		}
	}

	public function test_no_minified_or_foreign_licensed_files() {
		$skip     = array( 'vendor', 'node_modules', 'tests' );
		$iterator = new \RecursiveIteratorIterator(
			new \RecursiveCallbackFilterIterator(
				new \RecursiveDirectoryIterator( PERFNOTICE_DIR, \FilesystemIterator::SKIP_DOTS ),
				static function ( $current ) use ( $skip ) {
					$name = $current->getFilename();
					return '.' !== $name[0] && ! ( $current->isDir() && in_array( $name, $skip, true ) );
				}
			)
		);
		foreach ( $iterator as $file ) {
			$path = $file->getPathname();
			$this->assertDoesNotMatchRegularExpression( '/\.min\.(js|css)$/', $path );
			if ( preg_match( '/\.(php|js|css)$/', $path ) ) {
				$head = implode( '', array_slice( file( $path ), 0, 5 ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
				$this->assertDoesNotMatchRegularExpression( '/(@license|SPDX-License|Copyright \(c\)|Released under)/i', $head, $path );
			}
		}
	}
}
