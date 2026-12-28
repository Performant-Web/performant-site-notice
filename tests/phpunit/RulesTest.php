<?php
/**
 * Tests for Rules: where on the front end the banner may show.
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice\Tests;

use Performant\SiteNotice\PageList;
use Performant\SiteNotice\Rules;
use WP_UnitTestCase;

/**
 * Covers Rules: front-end HTML pages show, cart and checkout hide when asked, the filter decides last.
 */
class RulesTest extends WP_UnitTestCase {

	public function tear_down() {
		remove_all_filters( 'perfnotice_show' );
		parent::tear_down();
	}

	public function test_front_end_pages() {
		$post_id = self::factory()->post->create();
		$term_id = self::factory()->category->create();

		$this->go_to( home_url( '/' ) );
		$this->assertTrue( Rules::allows( true ), 'home' );

		$this->go_to( get_permalink( $post_id ) );
		$this->assertTrue( Rules::allows( true ), 'post' );

		$page_id = self::factory()->post->create( array( 'post_type' => 'page' ) );
		$this->go_to( get_permalink( $page_id ) );
		$this->assertTrue( Rules::allows( true ), 'page' );

		$this->go_to( get_category_link( $term_id ) );
		$this->assertTrue( Rules::allows( true ), 'category archive' );

		$this->go_to( home_url( '/?s=banner' ) );
		$this->assertTrue( Rules::allows( true ), 'search' );

		$this->go_to( home_url( '/?p=999999' ) );
		$this->assertTrue( Rules::allows( true ), '404' );
	}

	/**
	 * WooCommerce caches "is this the cart or checkout page" per process, on the first call. Earlier tests make that
	 * call on other pages, so clear the cache before a test that moves to the cart or checkout.
	 */
	private function reset_woocommerce_page_cache() {
		$class = 'Automattic\\WooCommerce\\Blocks\\Utils\\CartCheckoutUtils';
		if ( ! class_exists( $class ) ) {
			return;
		}
		$reflection = new \ReflectionClass( $class );
		foreach ( array( 'is_cart_page', 'is_checkout_page' ) as $name ) {
			if ( $reflection->hasProperty( $name ) ) {
				$reflection->getProperty( $name )->setValue( null, null );
			}
		}
	}

	public function test_filter_hides_on_home() {
		$this->go_to( home_url( '/' ) );
		add_filter( 'perfnotice_show', '__return_false' );
		$this->assertFalse( Rules::allows( false ) );
	}

	public function test_filter_can_show_on_cart_when_not_hidden() {
		$this->go_to( home_url( '/' ) );
		add_filter( 'perfnotice_show', '__return_true' );
		$this->assertTrue( Rules::allows( false ) );
	}

	public function test_cart_and_checkout() {
		if ( ! function_exists( 'wc_get_page_id' ) ) {
			$this->markTestSkipped( 'WooCommerce is not active; cart and checkout rules do not apply.' );
		}
		// A fresh WooCommerce install has no cart, checkout or shop pages; the rules need them to exist and be chosen.
		$cart     = self::factory()->post->create(
			array(
				'post_type'    => 'page',
				'post_content' => '[woocommerce_cart]',
			)
		);
		$checkout = self::factory()->post->create(
			array(
				'post_type'    => 'page',
				'post_content' => '[woocommerce_checkout]',
			)
		);
		$shop     = self::factory()->post->create( array( 'post_type' => 'page' ) );
		update_option( 'woocommerce_cart_page_id', $cart );
		update_option( 'woocommerce_checkout_page_id', $checkout );
		update_option( 'woocommerce_shop_page_id', $shop );

		$this->reset_woocommerce_page_cache();
		$this->go_to( get_permalink( $cart ) );
		$this->assertFalse( Rules::allows( true ), 'cart hidden when asked' );
		$this->assertTrue( Rules::allows( false ), 'cart shown when not asked' );

		$this->reset_woocommerce_page_cache();
		$this->go_to( get_permalink( $checkout ) );
		$this->assertFalse( Rules::allows( true ), 'checkout hidden when asked' );
		$this->assertTrue( Rules::allows( false ), 'checkout shown when not asked' );

		$shortcode_page = self::factory()->post->create(
			array(
				'post_type'    => 'page',
				'post_content' => '[woocommerce_cart]',
			)
		);
		$this->reset_woocommerce_page_cache();
		$this->go_to( get_permalink( $shortcode_page ) );
		$this->assertFalse( Rules::allows( true ), 'cart shortcode page hidden when asked' );

		$this->reset_woocommerce_page_cache();
		$this->go_to( get_permalink( $shop ) );
		$this->assertTrue( Rules::allows( true ), 'shop page shown' );
	}

	public function test_no_queries_on_a_post() {
		global $wpdb;
		$post_id = self::factory()->post->create();
		$this->go_to( get_permalink( $post_id ) );

		$before = $wpdb->num_queries;
		Rules::allows( true );
		$this->assertSame( $before, $wpdb->num_queries );
	}

	public function test_chosen_pages() {
		list( $a, $b ) = self::factory()->post->create_many( 2, array( 'post_type' => 'page' ) );
		$seen          = null;
		add_filter(
			'perfnotice_show',
			static function ( $result, $chosen ) use ( &$seen ) {
				$seen = $chosen;
				return $result;
			},
			10,
			2
		);
		$this->go_to( get_permalink( $a ) );
		$this->assertFalse( Rules::allows( false, array( $a ) ) );
		$this->assertTrue( $seen );
		$this->go_to( get_permalink( $b ) );
		$this->assertTrue( Rules::allows( false, array( $a ) ) );
		$this->assertFalse( $seen );
		$this->assertTrue( Rules::allows( false, array() ) );
		$this->go_to( get_permalink( $a ) );
		add_filter( 'perfnotice_show', '__return_true', 20 );
		$this->assertTrue( Rules::allows( false, array( $a ) ) );
	}

	public function test_shop_archive_hidden_when_the_shop_page_is_chosen() {
		if ( ! function_exists( 'wc_get_page_id' ) ) {
			$this->markTestSkipped( 'WooCommerce is not active; the shop archive rule does not apply.' );
		}
		$shop  = self::factory()->post->create( array( 'post_type' => 'page' ) );
		$other = self::factory()->post->create( array( 'post_type' => 'page' ) );
		update_option( 'woocommerce_shop_page_id', $shop );

		// WooCommerce gives the product post type its archive when it registers, before this test sets the
		// option, so turn the archive on here and put it back after.
		$type = get_post_type_object( 'product' );
		$had  = $type->has_archive;

		$type->has_archive = 'shop';
		try {
			// The behaviour the issue asks for: the shop page's ID hides the shop, and an unchosen shop shows.
			$this->go_to( home_url( '/?post_type=product' ) );
			$this->assertTrue( is_shop(), 'the product archive is the shop' );
			$this->assertFalse( Rules::allows( false, array( $shop ) ), 'shop archive hidden when the shop page is chosen' );
			$this->assertTrue( Rules::allows( false, array( $other ) ), 'shop archive shown when only another page is chosen' );
			$this->assertTrue( Rules::allows( false, array() ), 'shop archive shown when nothing is chosen' );
		} finally {
			$type->has_archive = $had;
		}
	}

	/**
	 * Isolates PageList::matches() lines 96–99: the shop archive is the main query, its queried object is not the
	 * shop page, so only the is_shop() branch can decide.
	 */
	public function test_shop_archive_matches_only_when_the_shop_page_is_chosen() {
		if ( ! function_exists( 'wc_get_page_id' ) ) {
			$this->markTestSkipped( 'WooCommerce is not active; the shop archive rule does not apply.' );
		}
		$shop  = self::factory()->post->create( array( 'post_type' => 'page' ) );
		$other = self::factory()->post->create( array( 'post_type' => 'page' ) );

		$type = get_post_type_object( 'product' );
		$had  = $type->has_archive;

		$type->has_archive = 'shop';
		try {
			// With the shop page already chosen, WooCommerce makes the product archive's queried object that page,
			// which the line above the branch catches. Set the option after the request, so the archive is queried
			// with no shop page and only the is_shop() branch can match.
			delete_option( 'woocommerce_shop_page_id' );
			$this->go_to( home_url( '/?post_type=product' ) );
			update_option( 'woocommerce_shop_page_id', $shop );
			$this->assertTrue( is_shop(), 'the product archive is the shop' );
			$this->assertNotSame( $shop, (int) get_queried_object_id(), 'the queried object is not the shop page' );
			$this->assertTrue( PageList::matches( array( $shop ) ), 'shop archive matches when the shop page is chosen' );
			$this->assertFalse( PageList::matches( array( $other ) ), 'shop archive does not match when only another page is chosen' );
			$this->assertFalse( PageList::matches( array() ), 'shop archive does not match when nothing is chosen' );
		} finally {
			$type->has_archive = $had;
		}
	}

	public function test_front_page_and_posts_page() {
		$front = self::factory()->post->create( array( 'post_type' => 'page' ) );
		$posts = self::factory()->post->create( array( 'post_type' => 'page' ) );
		$post  = self::factory()->post->create();
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $front );
		update_option( 'page_for_posts', $posts );
		$this->go_to( home_url( '/' ) );
		$this->assertFalse( Rules::allows( false, array( 0 ) ) );
		$this->assertFalse( Rules::allows( false, array( $front, 0 ) ) );
		$this->go_to( get_permalink( $post ) );
		$this->assertTrue( Rules::allows( false, array( 0 ) ) );
		$this->go_to( get_permalink( $posts ) );
		$this->assertFalse( Rules::allows( false, array( $posts ) ) );
		$this->go_to( home_url( '/?p=999999' ) );
		$this->assertTrue( Rules::allows( false, array( 0 ) ), '404' );
		$this->go_to( home_url( '/?s=x' ) );
		$this->assertTrue( Rules::allows( false, array( 0 ) ), 'search' );
	}
}
