<?php
/**
 * The banner's values as one immutable object.
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice;

/**
 * Message, link, dates and the cart setting; knows its version hash.
 */
final class Notice {

	/**
	 * The message HTML.
	 *
	 * @var string
	 */
	private $message;
	/**
	 * The link address.
	 *
	 * @var string
	 */
	private $link_url;
	/**
	 * The link label.
	 *
	 * @var string
	 */
	private $link_label;
	/**
	 * Start, UTC Unix seconds.
	 *
	 * @var int|null
	 */
	private $start;
	/**
	 * End, UTC Unix seconds.
	 *
	 * @var int|null
	 */
	private $end;
	/**
	 * Whether to hide on cart and checkout.
	 *
	 * @var bool
	 */
	private $hide_on_cart_checkout;

	/**
	 * Use from_array().
	 *
	 * @param array<string, mixed> $v Values.
	 */
	private function __construct( array $v ) {
		$this->message               = isset( $v['message'] ) ? (string) $v['message'] : '';
		$this->link_url              = isset( $v['link_url'] ) ? (string) $v['link_url'] : '';
		$this->link_label            = isset( $v['link_label'] ) ? (string) $v['link_label'] : '';
		$this->start                 = isset( $v['start'] ) ? (int) $v['start'] : null;
		$this->end                   = isset( $v['end'] ) ? (int) $v['end'] : null;
		$this->hide_on_cart_checkout = isset( $v['hide_on_cart_checkout'] ) ? (bool) $v['hide_on_cart_checkout'] : true;
	}

	/**
	 * Build from the option's keys; missing keys take their defaults.
	 *
	 * @param array<string, mixed> $values Values.
	 * @return Notice
	 */
	public static function from_array( array $values ) {
		return new self( $values );
	}

	/**
	 * The message HTML.
	 *
	 * @return string
	 */
	public function message() {
		return $this->message;
	}

	/**
	 * The link address.
	 *
	 * @return string
	 */
	public function link_url() {
		return $this->link_url;
	}

	/**
	 * The link label.
	 *
	 * @return string
	 */
	public function link_label() {
		return $this->link_label;
	}

	/**
	 * Start, UTC Unix seconds.
	 *
	 * @return int|null
	 */
	public function start() {
		return $this->start;
	}

	/**
	 * End, UTC Unix seconds.
	 *
	 * @return int|null
	 */
	public function end() {
		return $this->end;
	}

	/**
	 * Whether to hide on cart and checkout.
	 *
	 * @return bool
	 */
	public function hide_on_cart_checkout() {
		return $this->hide_on_cart_checkout;
	}

	/**
	 * Whether the message has no visible text (an empty message prints nothing).
	 *
	 * @return bool
	 */
	public function is_empty() {
		return '' === trim( wp_strip_all_tags( $this->message ) );
	}

	/**
	 * Short hash of what a visitor sees, so a changed notice shows again. The cart setting is not part of it.
	 *
	 * @return string Eight lowercase hex characters.
	 */
	public function version() {
		$data = array( $this->message, $this->link_url, $this->link_label, $this->start, $this->end );
		return substr( md5( (string) wp_json_encode( $data ) ), 0, 8 );
	}
}
