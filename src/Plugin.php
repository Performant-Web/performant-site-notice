<?php
/**
 * Plugin entry point.
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice;

/**
 * Wires the components together on plugins_loaded. Components are added as they're built (SPEC §9, ROADMAP).
 */
final class Plugin {

	/**
	 * Whether boot() has run.
	 *
	 * @var bool
	 */
	private static bool $booted = false;

	/**
	 * Hook everything up, once.
	 */
	public static function boot(): void {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;

		Rest::register_hooks();

		if ( is_admin() ) {
			Admin\SettingsScreen::register_hooks();
			add_filter( 'debug_information', array( Diagnostics::class, 'site_health' ) );
		} else {
			add_action( 'template_redirect', array( self::class, 'front_end' ) );
		}

		/**
		 * Fires once the plugin has booted.
		 */
		do_action( 'perfnotice_loaded' );
	}

	/**
	 * On a front-end request, hook the banner and its CSS, but only when there is something to show.
	 * Stops at the first "no" so a page with no active banner gets nothing hooked (SPEC §6.9).
	 */
	public static function front_end(): void {
		// A missing option read with get_option() is a query; the autoload cache is already loaded, so look there.
		if ( ! isset( wp_load_alloptions()[ Settings::OPTION ] ) ) {
			return;
		}
		$notice = Settings::notice();
		if ( $notice->is_empty() ) {
			return;
		}
		if ( Schedule::STATE_ACTIVE !== Schedule::state( $notice->start(), $notice->end(), time() ) ) {
			return;
		}
		if ( ! Rules::allows( $notice->hide_on_cart_checkout(), Settings::get()['hide_pages'] ) ) {
			return;
		}

		add_action( 'wp_head', array( self::class, 'print_css' ), 2 );
		add_action(
			'wp_head',
			static function () use ( $notice ): void {
				wp_print_inline_script_tag( EarlyScript::script( $notice ) );
			},
			1
		);
		add_action(
			'wp_footer',
			static function (): void {
				wp_print_inline_script_tag( DismissScript::script() );
			},
			20
		);
		Placement::register(
			static function ( $position ) use ( $notice ): void {
				echo Renderer::html( $notice, $position ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escapes and filters everything it builds.
			}
		);
	}

	/**
	 * Print the banner's CSS inline: no file, no extra request (SPEC §10).
	 */
	public static function print_css(): void {
		echo '<style id="perfnotice-css">' . Styles::css( Settings::get() ) . '</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built in Styles from validated values only.
	}
}
