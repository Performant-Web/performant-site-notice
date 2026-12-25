<?php
/**
 * Uninstall: removes the plugin's options on every site unless that site keeps its data (SPEC §14).
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice\Tests;

use WP_UnitTestCase;

/**
 * Covers uninstall.php. Each test runs in its own process, because uninstall.php defines functions
 * and exits when WP_UNINSTALL_PLUGIN is missing.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class UninstallTest extends WP_UnitTestCase {

	private function uninstall(): void {
		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', 'performant-site-notice/performant-site-notice.php' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- WordPress's own constant.
		}
		include dirname( __DIR__, 2 ) . '/uninstall.php';
	}

	/**
	 * The stored settings for a site, with keep_data set as given.
	 *
	 * @param bool $keep_data Whether the site asks to keep its data.
	 * @return array<string, mixed>
	 */
	private function saved( bool $keep_data ): array {
		return array(
			'schema'    => 1,
			'keep_data' => $keep_data,
		);
	}

	public function test_removes_settings(): void {
		update_option( 'perfnotice_settings', $this->saved( false ) );

		$this->uninstall();

		$this->assertFalse( get_option( 'perfnotice_settings', false ) );
	}

	public function test_keeps_when_asked(): void {
		$saved = $this->saved( true );
		update_option( 'perfnotice_settings', $saved );

		$this->uninstall();

		$this->assertSame( $saved, get_option( 'perfnotice_settings' ) );
	}

	public function test_nothing_saved(): void {
		$this->uninstall();

		$this->assertFalse( get_option( 'perfnotice_settings', false ) );
	}

	public function test_broken_value_is_removed_without_a_notice(): void {
		update_option( 'perfnotice_settings', 'not an array' );

		$this->uninstall();

		$this->assertFalse( get_option( 'perfnotice_settings', false ) );
	}

	public function test_every_site(): void {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Runs in the multisite PHPUnit job only.' );
		}
		$second = self::factory()->blog->create();
		$third  = self::factory()->blog->create();

		update_option( 'perfnotice_settings', $this->saved( false ) );
		switch_to_blog( $second );
		update_option( 'perfnotice_settings', $this->saved( true ) );
		restore_current_blog();
		switch_to_blog( $third );
		update_option( 'perfnotice_settings', $this->saved( false ) );
		restore_current_blog();

		$this->uninstall();

		$this->assertFalse( get_option( 'perfnotice_settings', false ), 'Main site is removed.' );
		switch_to_blog( $second );
		$this->assertSame( $this->saved( true ), get_option( 'perfnotice_settings' ), 'Site 2 keeps its own data.' );
		restore_current_blog();
		switch_to_blog( $third );
		$this->assertFalse( get_option( 'perfnotice_settings', false ), 'Site 3 is removed.' );
		restore_current_blog();
	}
}
