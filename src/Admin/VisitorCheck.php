<?php
/**
 * The "What visitors see" section of the settings screen (SPEC F12).
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice\Admin;

use Performant\SiteNotice\Placement;
use Performant\SiteNotice\Settings;

/**
 * Prints the button and hands the browser script a few facts. The page is fetched by the administrator's
 * browser, never by the server, and only when the button is pressed.
 */
final class VisitorCheck {

	const HANDLE = 'perfnotice-visitor-check';

	/**
	 * Enqueue the script and its data. Called from SettingsScreen::enqueue(), on our screen only.
	 */
	public static function enqueue(): void {
		wp_enqueue_script(
			self::HANDLE,
			plugins_url( 'assets/visitor-check.js', PERFNOTICE_FILE ),
			array( 'wp-i18n' ),
			PERFNOTICE_VERSION,
			true
		);
		wp_set_script_translations( self::HANDLE, 'performant-site-notice' );
		wp_add_inline_script( self::HANDLE, 'window.perfnoticeVisitorCheck = ' . wp_json_encode( self::data() ) . ';', 'before' );
	}

	/**
	 * What the script needs. No message text and no address but the home URL.
	 *
	 * @return array<string, mixed>
	 */
	public static function data(): array {
		$values = Settings::for_display();
		$pages  = array_map( 'intval', (array) $values['hide_pages'] );
		return array(
			'home'              => home_url( '/' ),
			'version'           => (string) $values['version'],
			'state'             => (string) $values['state'],
			'hidesFront'        => in_array( 0, $pages, true ),
			'hasChosen'         => (bool) array_filter( $pages ),
			'hidesCartCheckout' => ! empty( $values['hide_on_cart_checkout'] ) && class_exists( 'WooCommerce' ),
			'bodyOpen'          => Placement::theme_fires_body_open(),
		);
	}

	/**
	 * Print the section: nothing runs until the button is pressed.
	 */
	public static function render(): void {
		?>
		<h2><?php echo esc_html__( 'What visitors see', 'performant-site-notice' ); ?></h2>
		<p><?php echo esc_html__( 'Loads a page of your site without your login, the way a visitor gets it, and says whether the notice is there. Nothing is sent from your site.', 'performant-site-notice' ); ?></p>
		<p>
			<label for="perfnotice-check-path"><?php echo esc_html__( 'Another page on this site (optional)', 'performant-site-notice' ); ?></label><br />
			<code><?php echo esc_html( home_url( '/' ) ); ?></code>
			<input type="text" id="perfnotice-check-path" class="regular-text" placeholder="/about/" autocomplete="off" />
		</p>
		<p><button type="button" id="perfnotice-check" class="button"><?php echo esc_html__( 'Check what visitors see', 'performant-site-notice' ); ?></button></p>
		<div id="perfnotice-check-result" role="status" aria-live="polite"></div>
		<?php
	}
}
