<?php
/**
 * Tests for Admin\Preview.
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice\Tests;

use Performant\SiteNotice\Admin\Preview;
use Performant\SiteNotice\Renderer;
use Performant\SiteNotice\Settings;
use WP_UnitTestCase;

/**
 * Covers the preview on the settings screen (SPEC F8).
 */
class PreviewTest extends WP_UnitTestCase {

	/**
	 * Start from no stored notice.
	 */
	public function set_up() {
		parent::set_up();
		delete_option( 'perfnotice_settings' );
	}

	/**
	 * Drop palette stubs and the theme.json cache.
	 */
	public function tear_down() {
		remove_all_filters( 'wp_theme_json_data_theme' );
		remove_all_filters( 'perfnotice_message' );
		wp_clean_theme_json_cache();
		parent::tear_down();
	}

	/**
	 * Store a notice.
	 *
	 * @param array<string, mixed> $values Values for Settings::save().
	 */
	private function save( array $values ) {
		$result = Settings::save( $values );
		$this->assertIsArray( $result );
	}

	/**
	 * Stub the theme palette.
	 *
	 * @param string $contrast Contrast colour.
	 * @param string $base     Base colour.
	 */
	private function palette( $contrast, $base ) {
		add_filter(
			'wp_theme_json_data_theme',
			static function ( $data ) use ( $contrast, $base ) {
				return $data->update_with(
					array(
						'version'  => 3,
						'settings' => array(
							'color' => array(
								'palette' => array(
									array(
										'slug'  => 'contrast',
										'color' => $contrast,
										'name'  => 'Contrast',
									),
									array(
										'slug'  => 'base',
										'color' => $base,
										'name'  => 'Base',
									),
								),
							),
						),
					)
				);
			}
		);
		wp_clean_theme_json_cache();
	}

	public function test_same_markup_as_front_end() {
		$this->save(
			array(
				'message'    => 'Sale <strong>now</strong>',
				'link_url'   => 'https://example.com/',
				'link_label' => 'Shop',
			)
		);
		$html   = Preview::html();
		$banner = Renderer::html( Settings::notice(), 'top' );
		$this->assertNotSame( '', $banner );
		$this->assertMatchesRegularExpression( '/<div class="perfnotice-preview"[^>]* inert>/', $html );
		$wrapper = strpos( $html, 'class="perfnotice-preview"' );
		$this->assertNotFalse( $wrapper );
		$this->assertStringContainsString( $banner, substr( $html, $wrapper ) );
		$this->assertStringContainsString( '<h2>Preview</h2>', $html );
		$this->assertStringContainsString( 'How the notice looks to visitors. Save to update it.', $html );
	}

	public function test_empty() {
		$html = Preview::html();
		$this->assertStringContainsString( 'There is no message yet, so nothing is shown to visitors.', $html );
		$this->assertStringNotContainsString( 'class="perfnotice ', $html );
		$this->assertStringNotContainsString( 'class="perfnotice"', $html );
		$this->assertStringContainsString( '<h2>Preview</h2>', $html );
	}

	public function test_shown_outside_dates() {
		$this->save(
			array(
				'message' => 'Ended one',
				'start'   => '2001-01-01T00:00',
				'end'     => '2001-01-02T00:00',
			)
		);
		$this->assertStringContainsString( 'Ended one', Preview::html() );

		$this->save(
			array(
				'message' => 'Scheduled one',
				'start'   => '2099-01-01T00:00',
				'end'     => '',
			)
		);
		$this->assertStringContainsString( 'Scheduled one', Preview::html() );
	}

	public function test_theme_colours() {
		$this->save( array( 'message' => 'Hello' ) );
		$this->palette( '#111111', '#fefefe' );
		$html = Preview::html();
		$this->assertStringContainsString( '--wp--preset--color--contrast:#111111', $html );
		$this->assertStringContainsString( '--wp--preset--color--base:#fefefe', $html );
	}

	public function test_theme_colours_refused() {
		$this->save( array( 'message' => 'Hello' ) );
		$this->palette( 'red;color:blue', '#fff}body{x' );
		$html = Preview::html();
		$this->assertStringNotContainsString( '--wp--preset--color--contrast', $html );
		$this->assertStringNotContainsString( '--wp--preset--color--base', $html );
	}

	public function test_payloads() {
		$this->save( array( 'message' => 'Hello' ) );
		add_filter(
			'perfnotice_message',
			static function () {
				return 'Hi <script>alert(1)</script><img src=x onerror=alert(1)>';
			}
		);
		$html = Preview::html();
		$this->assertStringNotContainsString( '<script', $html );
		$this->assertStringNotContainsString( 'onerror', $html );
		$this->assertStringNotContainsString( '<img', $html );
	}

	public function test_styles_once_on_screen() {
		$css = Preview::style_tag();
		$this->assertSame( 1, substr_count( $css, 'id="perfnotice-css"' ) );
		$this->assertStringNotContainsString( '<script', $css );
	}

	public function test_style_tag_holds_own_colours() {
		Settings::save(
			array(
				'bg' => '#112233',
				'fg' => '#ffeedd',
			)
		);
		$this->assertStringContainsString( '#112233', Preview::style_tag() );
	}
}
