<?php
/**
 * Tests for PageList.
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice\Tests;

use Performant\SiteNotice\PageList;
use WP_UnitTestCase;

/**
 * Covers PageList: sanitizing, the missing check and its query count.
 */
class PageListTest extends WP_UnitTestCase {

	/**
	 * Create pages.
	 *
	 * @param int $n Count.
	 * @return int[]
	 */
	private function pages( int $n ): array {
		return self::factory()->post->create_many( $n, array( 'post_type' => 'page' ) );
	}

	public function test_sanitize_dedupes_sorts_and_keeps_zero() {
		list( $a, $b ) = $this->pages( 2 );
		$this->assertSame( array( 0, $a, $b ), PageList::sanitize( array( $b, $a, (string) $b, 0 ) ) );
	}

	public function test_sanitize_accepts_an_empty_list() {
		$this->assertSame( array(), PageList::sanitize( array() ) );
	}

	public function test_sanitize_bad_input() {
		foreach ( array( array( 'x' ), array( -1 ), 'x', array( 'a' => 1 ), array( 1.5 ), array( array( 1 ) ) ) as $bad ) {
			$result = PageList::sanitize( $bad );
			$this->assertWPError( $result );
			$this->assertSame( 'perfnotice_bad_pages', $result->get_error_code() );
			$this->assertSame( 'hide_pages', $result->get_error_data()['field'] );
		}
	}

	public function test_limit_counts_existing_entries() {
		$ids = $this->pages( 21 );
		$this->assertSame( 'perfnotice_too_many_pages', PageList::sanitize( $ids )->get_error_code() );
		$trashed = array_pop( $ids );
		wp_trash_post( $trashed );
		$ids[] = 999999;
		$this->assertCount( 20, PageList::sanitize( array_merge( $ids, array( $trashed ) ) ) );
	}

	public function test_missing_one_query() {
		global $wpdb;
		$ids     = $this->pages( 20 );
		$trashed = $ids[0];
		wp_trash_post( $trashed );
		$ids[1] = 999999;
		wp_cache_flush();
		wp_load_alloptions(); // The options reload is not ours.
		$before  = $wpdb->num_queries;
		$missing = PageList::missing( $ids );
		$this->assertSame( 1, $wpdb->num_queries - $before );
		$this->assertEqualsCanonicalizing( array( $trashed, 999999 ), $missing );
		$this->assertSame( array(), PageList::missing( array( 0 ) ) );
	}
}
