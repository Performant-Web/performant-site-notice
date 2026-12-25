<?php
/**
 * Lifecycle: what the plugin creates, and that (de)activation does nothing.
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice\Tests;

use Performant\SiteNotice\Lifecycle;
use WP_UnitTestCase;

/**
 * Covers Lifecycle.
 */
class LifecycleTest extends WP_UnitTestCase {

	private const BASENAME = 'performant-site-notice/performant-site-notice.php';

	public function test_created_lists_the_settings_option() {
		$this->assertSame( array( 'options' => array( 'perfnotice_settings' ) ), Lifecycle::created() );
		$this->assertSame( 1, Lifecycle::SCHEMA );
	}

	private function perfnotice_options(): array {
		global $wpdb;
		return $wpdb->get_col( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE '%perfnotice%' ORDER BY option_name" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	public function test_activation_writes_nothing() {
		$before = $this->perfnotice_options();
		do_action( 'activate_' . self::BASENAME ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- Core's hook.
		$this->assertSame( $before, $this->perfnotice_options() );
	}

	public function test_deactivation_keeps_settings() {
		update_option( 'perfnotice_settings', array( 'schema' => 1 ) );
		do_action( 'deactivate_' . self::BASENAME ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- Core's hook.
		$this->assertSame( array( 'schema' => 1 ), get_option( 'perfnotice_settings' ) );
	}
}
