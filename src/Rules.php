<?php
/**
 * Where the banner may show: front-end HTML pages only, minus cart and checkout when asked, then the filter.
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice;

/**
 * One decision: may the banner be printed on this request? No output, no hooks of its own.
 */
final class Rules {

	/**
	 * Decide whether the banner may print on the current request.
	 *
	 * The hard rules run first and the perfnotice_show filter cannot override them: a developer can hide the
	 * banner anywhere, but cannot make it appear on an admin, AJAX, REST, cron, login or feed request (SPEC §6.6).
	 *
	 * @param bool  $hide_on_cart_checkout The "Hide on cart and checkout" option.
	 * @param int[] $hide_pages            Chosen page IDs (0 is the front page).
	 * @return bool
	 */
	public static function allows( bool $hide_on_cart_checkout, array $hide_pages = array() ): bool {
		if ( self::is_never_request() ) {
			return false;
		}

		$chosen = PageList::matches( $hide_pages );
		$result = ! ( ( $hide_on_cart_checkout && self::is_cart_or_checkout() ) || $chosen );

		/**
		 * Filters whether the banner shows on the current front-end page.
		 *
		 * Only runs for front-end HTML pages that passed the built-in rules, so it can hide the banner
		 * but cannot show it on an admin, AJAX, REST, cron, login or feed request.
		 *
		 * @param bool $result Whether the banner would show.
		 * @param bool $chosen Whether this page is one of the chosen pages.
		 */
		return (bool) apply_filters( 'perfnotice_show', $result, $chosen );
	}

	/**
	 * Requests the banner never touches (SPEC §6.6): admin, AJAX, REST, cron, CLI, XML-RPC, login, feeds and
	 * other non-HTML responses. An embed is another site's card, so it is not one of this site's pages.
	 *
	 * @return bool
	 */
	private static function is_never_request(): bool {
		if ( is_admin() || wp_doing_ajax() || wp_is_serving_rest_request() || wp_doing_cron() ) {
			return true;
		}
		if ( ( defined( 'WP_CLI' ) && WP_CLI ) || defined( 'XMLRPC_REQUEST' ) ) {
			return true;
		}
		if ( isset( $GLOBALS['pagenow'] ) && 'wp-login.php' === $GLOBALS['pagenow'] ) {
			return true;
		}
		if ( is_feed() || is_robots() || is_favicon() || is_trackback() || is_embed() ) {
			return true;
		}
		return '' !== (string) get_query_var( 'sitemap' );
	}

	/**
	 * WooCommerce's cart and checkout, including the block versions. False when WooCommerce is absent.
	 *
	 * @return bool
	 */
	private static function is_cart_or_checkout(): bool {
		if ( ! function_exists( 'is_cart' ) || ! function_exists( 'is_checkout' ) ) {
			return false;
		}
		return is_cart() || is_checkout();
	}
}
