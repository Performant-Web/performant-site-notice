<?php
/**
 * Settings → Site Notice: the form, the theme line and the cache line (SPEC §9).
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice\Admin;

use Performant\SiteNotice\Diagnostics;
use Performant\SiteNotice\Placement;
use Performant\SiteNotice\Settings;

/**
 * Registers the one submenu and prints its server-rendered screen. Saving is done by screen.js through REST.
 */
final class SettingsScreen {

	const SLUG = 'performant-site-notice';

	/**
	 * The hook suffix add_options_page() returned.
	 *
	 * @var string|false
	 */
	private static $hook_suffix = false;

	/**
	 * Hook the menu and the assets. Called only in the admin.
	 */
	public static function register_hooks(): void {
		add_action( 'admin_menu', array( self::class, 'add_menu' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue' ) );
	}

	/**
	 * Add Settings → Site Notice.
	 */
	public static function add_menu(): void {
		self::$hook_suffix = add_options_page(
			__( 'Site Notice', 'performant-site-notice' ),
			__( 'Site Notice', 'performant-site-notice' ),
			'manage_options',
			self::SLUG,
			array( self::class, 'render' )
		);
	}

	/**
	 * Enqueue the screen's script and style on our screen only.
	 *
	 * @param string $hook_suffix The current admin page.
	 */
	public static function enqueue( $hook_suffix ): void {
		if ( ! self::$hook_suffix || self::$hook_suffix !== $hook_suffix ) {
			return;
		}
		wp_enqueue_script(
			'perfnotice-screen',
			plugins_url( 'assets/screen.js', PERFNOTICE_FILE ),
			array( 'wp-api-fetch', 'wp-i18n' ),
			PERFNOTICE_VERSION,
			true
		);
		// Language packs deliver the script's strings through this; without it the screen stays English.
		wp_set_script_translations( 'perfnotice-screen', 'performant-site-notice' );
	}

	/**
	 * Print the screen.
	 */
	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$values = Settings::for_display();
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'Site Notice', 'performant-site-notice' ); ?></h1>
			<p><?php echo esc_html( self::theme_line() ); ?></p>
			<p><?php echo esc_html__( 'A page cache may keep the old page for a while.', 'performant-site-notice' ); ?></p>
			<form id="perfnotice-form" method="post" action="">
				<table class="form-table" role="presentation">
					<?php self::fields( $values ); ?>
				</table>
				<?php echo Preview::style_tag(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- our fixed CSS. ?>
				<div id="perfnotice-preview"><?php echo Preview::html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer's escaped, kses-filtered markup. ?></div>
				<noscript><p><?php echo esc_html__( 'Saving needs JavaScript.', 'performant-site-notice' ); ?></p></noscript>
				<p class="submit"><button type="submit" class="button button-primary"><?php echo esc_html__( 'Save', 'performant-site-notice' ); ?></button></p>
				<div id="perfnotice-status" role="status" aria-live="polite"></div>
			</form>
			<?php self::diagnostics(); ?>
		</div>
		<?php
	}

	/**
	 * The Copy diagnostics section (CORE C8): a read-only block that works without JavaScript, and a Copy
	 * button screen.js shows when the clipboard is available. Nothing is sent from the site.
	 */
	private static function diagnostics(): void {
		?>
		<h2><?php echo esc_html__( 'Copy diagnostics', 'performant-site-notice' ); ?></h2>
		<p><?php echo esc_html__( 'Paste this into a support request. Nothing is sent from your site.', 'performant-site-notice' ); ?></p>
		<p><label for="perfnotice-diagnostics"><?php echo esc_html__( 'Diagnostics', 'performant-site-notice' ); ?></label></p>
		<textarea id="perfnotice-diagnostics" class="large-text code" rows="20" readonly><?php echo esc_textarea( Diagnostics::text() ); ?></textarea>
		<p><button type="button" id="perfnotice-copy" class="button" hidden><?php echo esc_html__( 'Copy diagnostics', 'performant-site-notice' ); ?></button></p>
		<?php
	}

	/**
	 * The line saying where the notice shows.
	 *
	 * @return string
	 */
	public static function theme_line(): string {
		if ( Placement::theme_fires_body_open() ) {
			return __( 'Your theme supports wp_body_open, so the notice shows at the top of every page.', 'performant-site-notice' );
		}
		return __( "Your theme doesn't call wp_body_open, so the notice shows fixed at the bottom of the screen instead. A cookie consent bar there stays on top of it.", 'performant-site-notice' );
	}

	/**
	 * Print the form rows in the order of SPEC §9.
	 *
	 * @param array<string, mixed> $v Values from Settings::for_display().
	 */
	private static function fields( array $v ): void {
		$tz = wp_timezone_string();
		/* translators: %s: the site's time zone. */
		$when = sprintf( __( "In the site's time zone (%s). Leave empty for no limit.", 'performant-site-notice' ), $tz );

		self::row_start( 'message', __( 'Message', 'performant-site-notice' ) );
		printf(
			'<textarea id="perfnotice-message" name="message" class="large-text" rows="3" maxlength="300">%s</textarea>',
			esc_textarea( (string) $v['message'] )
		);
		echo '<p class="description">' . esc_html__( 'Bold, italic and links are kept; nothing else. Up to 300 characters.', 'performant-site-notice' ) . '</p></td></tr>';

		self::text_row( 'link_url', __( 'Link address', 'performant-site-notice' ), 'url', (string) $v['link_url'] );
		self::text_row( 'link_label', __( 'Link label', 'performant-site-notice' ), 'text', (string) $v['link_label'] );
		self::text_row( 'start', __( 'Start', 'performant-site-notice' ), 'datetime-local', (string) $v['start'], $when );
		self::text_row( 'end', __( 'End', 'performant-site-notice' ), 'datetime-local', (string) $v['end'], $when );

		if ( class_exists( 'WooCommerce' ) ) {
			self::checkbox_row( 'hide_on_cart_checkout', __( 'Hide on cart and checkout', 'performant-site-notice' ), __( 'Hide the notice on the cart and checkout pages', 'performant-site-notice' ), ! empty( $v['hide_on_cart_checkout'] ) );
		}
		self::checkbox_row( 'keep_data', __( 'Keep data', 'performant-site-notice' ), __( "Keep the notice's settings when the plugin is deleted", 'performant-site-notice' ), ! empty( $v['keep_data'] ) );
	}

	/**
	 * Open a row with its label.
	 *
	 * @param string $field Field name.
	 * @param string $label Label text.
	 */
	private static function row_start( string $field, string $label ): void {
		printf( '<tr><th scope="row"><label for="perfnotice-%s">%s</label></th><td>', esc_attr( $field ), esc_html( $label ) );
	}

	/**
	 * A row with one input.
	 *
	 * @param string $field Field name.
	 * @param string $label Label text.
	 * @param string $type  Input type.
	 * @param string $value Saved value.
	 * @param string $help  Optional description.
	 */
	private static function text_row( string $field, string $label, string $type, string $value, string $help = '' ): void {
		self::row_start( $field, $label );
		printf(
			'<input type="%1$s" id="perfnotice-%2$s" name="%2$s" class="regular-text" value="%3$s" />',
			esc_attr( $type ),
			esc_attr( $field ),
			esc_attr( $value )
		);
		if ( '' !== $help ) {
			echo '<p class="description">' . esc_html( $help ) . '</p>';
		}
		echo '</td></tr>';
	}

	/**
	 * A row with one checkbox.
	 *
	 * @param string $field   Field name.
	 * @param string $label   Row label.
	 * @param string $text    Text beside the box.
	 * @param bool   $checked Whether ticked.
	 */
	private static function checkbox_row( string $field, string $label, string $text, bool $checked ): void {
		printf( '<tr><th scope="row">%s</th><td>', esc_html( $label ) );
		printf(
			'<label for="perfnotice-%1$s"><input type="checkbox" id="perfnotice-%1$s" name="%1$s" value="1"%2$s /> %3$s</label>',
			esc_attr( $field ),
			checked( $checked, true, false ),
			esc_html( $text )
		);
		echo '</td></tr>';
	}
}
