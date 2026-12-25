<?php
/**
 * Tests for Renderer.
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice\Tests;

use DOMDocument;
use DOMXPath;
use Performant\SiteNotice\Notice;
use Performant\SiteNotice\Renderer;
use WP_UnitTestCase;

/**
 * Covers Renderer.
 */
class RendererTest extends WP_UnitTestCase {

	/**
	 * Parse the markup.
	 *
	 * @param string $html Markup.
	 * @return DOMXPath
	 */
	private function xpath( $html ) {
		$doc = new DOMDocument();
		$doc->loadHTML( '<?xml encoding="UTF-8"><body>' . $html . '</body>' );
		return new DOMXPath( $doc );
	}

	public function test_markup() {
		$notice = Notice::from_array(
			array(
				'message' => 'Hi <strong>there</strong> <em>you</em> <a href="/x">x</a>',
				'start'   => 1700000000,
				'end'     => 1800000000,
			)
		);
		$x      = $this->xpath( Renderer::html( $notice, 'top' ) );
		$this->assertSame( 1, $x->query( '//div[contains(@class,"perfnotice")][@role="region"][@aria-label="Notice"]' )->length );
		$div = $x->query( '//div[@role="region"]' )->item( 0 );
		$this->assertSame( $notice->version(), $div->getAttribute( 'data-version' ) );
		$this->assertSame( '1700000000', $div->getAttribute( 'data-start' ) );
		$this->assertSame( '1800000000', $div->getAttribute( 'data-end' ) );
		$this->assertSame( 1, $x->query( '//button[@type="button"][@aria-label="Close notice"]' )->length );
		$this->assertSame( 1, $x->query( '//strong' )->length );
		$this->assertSame( 1, $x->query( '//em' )->length );
		$this->assertSame( 1, $x->query( '//p//a[@href="/x"]' )->length );
	}

	public function test_link() {
		$url  = 'https://example.com/a?b=1&c=2#d';
		$html = Renderer::html(
			Notice::from_array(
				array(
					'message'    => 'Hi',
					'link_url'   => $url,
					'link_label' => '<b>Go</b>',
				)
			),
			'top'
		);
		$this->assertStringContainsString( 'href="https://example.com/a?b=1&#038;c=2#d"', $html );
		$this->assertStringContainsString( '&lt;b&gt;Go&lt;/b&gt;', $html );
		$this->assertSame( $url, $this->xpath( $html )->query( '//a[@class="perfnotice__link"]' )->item( 0 )->getAttribute( 'href' ) );

		$values = array(
			'message'    => 'Hi',
			'link_url'   => '/contact',
			'link_label' => 'Contact',
		);
		$rel    = Renderer::html( Notice::from_array( $values ), 'top' );
		$this->assertSame( 1, $this->xpath( $rel )->query( '//a[@href="/contact"]' )->length );

		$none = Renderer::html( Notice::from_array( array( 'message' => 'Hi' ) ), 'top' );
		$this->assertSame( 0, $this->xpath( $none )->query( '//a[@class="perfnotice__link"]' )->length );
	}

	public function test_dates_left_out() {
		$html = Renderer::html( Notice::from_array( array( 'message' => 'Hi' ) ), 'top' );
		$this->assertStringNotContainsString( 'data-start', $html );
		$this->assertStringNotContainsString( 'data-end', $html );
	}

	public function test_bottom() {
		$n = Notice::from_array( array( 'message' => 'Hi' ) );
		$this->assertStringContainsString( 'perfnotice--bottom', Renderer::html( $n, 'bottom' ) );
		$this->assertStringNotContainsString( 'perfnotice--bottom', Renderer::html( $n, 'top' ) );
	}

	/**
	 * Stored or filtered hostile markup is removed on output.
	 *
	 * @dataProvider payloads
	 * @param string $payload Hostile input.
	 */
	public function test_unsafe_stored_message( $payload ) {
		$add = static function ( $m ) {
			return $m . '<script>x</script>';
		};
		add_filter( 'perfnotice_message', $add );
		$html = Renderer::html( Notice::from_array( array( 'message' => 'Hi ' . $payload ) ), 'top' );
		foreach ( array( '<script', 'onerror', 'javascript:' ) as $needle ) {
			$this->assertStringNotContainsStringIgnoringCase( $needle, $html );
		}
	}

	public function payloads() {
		return ( new MessageTest() )->payloads();
	}

	public function test_empty() {
		$this->assertSame( '', Renderer::html( Notice::from_array( array( 'message' => '  <em></em> ' ) ), 'top' ) );
	}
}
