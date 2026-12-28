<?php
/**
 * Settings → Site Notice: the form, the theme line and the cache line (SPEC §9).
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice\Admin;

use Performant\SiteNotice\Colours;
use Performant\SiteNotice\Diagnostics;
use Performant\SiteNotice\PageList;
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
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script(
			'perfnotice-screen',
			plugins_url( 'assets/screen.js', PERFNOTICE_FILE ),
			array( 'wp-api-fetch', 'wp-i18n', 'wp-color-picker' ),
			PERFNOTICE_VERSION,
			true
		);
		// Language packs deliver the script's strings through this; without it the screen stays English.
		wp_set_script_translations( 'perfnotice-screen', 'performant-site-notice' );
		VisitorCheck::enqueue();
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
			<?php VisitorCheck::render(); ?>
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
			return __( "Your theme's files call wp_body_open, so the notice shows at the top of every page.", 'performant-site-notice' );
		}
		return __( "Your theme's files don't call wp_body_open, so the notice shows fixed at the bottom of the screen instead. A cookie consent bar there stays on top of it.", 'performant-site-notice' );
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
		self::pages_row( $v );
		self::look_rows( $v );
		self::checkbox_row( 'clear_caches', __( 'Page caches', 'performant-site-notice' ), __( 'Clear page caches when I save', 'performant-site-notice' ), ! empty( $v['clear_caches'] ) );
		self::checkbox_row( 'keep_data', __( 'Keep data', 'performant-site-notice' ), __( "Keep the notice's settings when the plugin is deleted", 'performant-site-notice' ), ! empty( $v['keep_data'] ) );
	}

	/**
	 * The F11 rows: two colours, the contrast line, the font and the button that clears both colours.
	 * The inputs are plain text, so a hex can be typed; screen.js turns them into core colour pickers.
	 *
	 * @param array<string, mixed> $v Values from Settings::for_display().
	 */
	private static function look_rows( array $v ): void {
		foreach ( array(
			'bg' => __( 'Background colour', 'performant-site-notice' ),
			'fg' => __( 'Text colour', 'performant-site-notice' ),
		) as $field => $label ) {
			self::row_start( $field, $label );
			printf(
				'<input type="text" id="perfnotice-%1$s" name="%1$s" class="perfnotice-colour" maxlength="7" value="%2$s" />',
				esc_attr( $field ),
				esc_attr( (string) ( $v[ $field ] ?? '' ) )
			);
			if ( 'fg' === $field ) {
				echo '<p class="description">' . esc_html__( "Set both colours, or leave both empty to use your theme's colours.", 'performant-site-notice' ) . '</p>';
				echo '<p id="perfnotice-contrast" role="status"></p>';
				echo '<p><button type="button" id="perfnotice-colours-reset" class="button">' . esc_html__( "Back to the theme's colours", 'performant-site-notice' ) . '</button></p>';
			}
			echo '</td></tr>';
		}

		$fonts = array(
			'theme'      => __( "Theme's font", 'performant-site-notice' ),
			'serif'      => __( 'Serif (system)', 'performant-site-notice' ),
			'sans-serif' => __( 'Sans-serif (system)', 'performant-site-notice' ),
			'monospace'  => __( 'Monospace (system)', 'performant-site-notice' ),
		);
		self::row_start( 'font', __( 'Font', 'performant-site-notice' ) );
		echo '<select id="perfnotice-font" name="font">';
		foreach ( Colours::FONTS as $font ) {
			printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $font ), selected( (string) ( $v['font'] ?? 'theme' ), $font, false ), esc_html( $fonts[ $font ] ) );
		}
		echo '</select></td></tr>';
	}

	/**
	 * The "Hide on these pages" row (F10): Front page box, the chosen list, and a search to add more.
	 * Printed without JavaScript; screen.js makes the search and Remove work.
	 *
	 * @param array<string, mixed> $v Values from Settings::for_display().
	 */
	private static function pages_row( array $v ): void {
		$ids     = array_map( 'intval', (array) $v['hide_pages'] );
		$missing = array_map( 'intval', (array) ( $v['hide_pages_missing'] ?? array() ) );
		$real    = array_values( array_diff( array_filter( $ids ), $missing ) );
		$posts   = array();
		if ( $real ) {
			// One query for every title; post__in with 'any' leaves out trashed posts, as missing() does.
			foreach ( get_posts(
				array(
					'post__in'               => $real,
					'post_type'              => 'any',
					'post_status'            => 'any',
					'posts_per_page'         => count( $real ),
					'orderby'                => 'none',
					'no_found_rows'          => true,
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
				)
			) as $post ) {
				$posts[ $post->ID ] = $post;
			}
		}

		echo '<tr><th scope="row" id="perfnotice-hide_pages-label">' . esc_html__( 'Hide on these pages', 'performant-site-notice' ) . '</th><td>';
		echo '<div id="perfnotice-hide_pages" role="group" tabindex="-1" aria-labelledby="perfnotice-hide_pages-label">';
		printf(
			'<p><label for="perfnotice-hide_front"><input type="checkbox" id="perfnotice-hide_front" name="hide_front" value="1"%s /> %s</label></p>',
			checked( in_array( 0, $ids, true ), true, false ),
			esc_html__( 'Front page', 'performant-site-notice' )
		);
		echo '<ul id="perfnotice-pages-list">';
		foreach ( $ids as $id ) {
			if ( 0 === $id ) {
				continue;
			}
			self::page_item( $id, $posts[ $id ] ?? null );
		}
		echo '</ul>';
		printf( '<p id="perfnotice-pages-empty"%s>%s</p>', array_filter( $ids ) ? ' hidden' : '', esc_html__( 'None. The notice shows on every page.', 'performant-site-notice' ) );
		echo '<p><label for="perfnotice-pages-search">' . esc_html__( 'Find a page or post', 'performant-site-notice' ) . '</label><br />';
		echo '<input type="search" id="perfnotice-pages-search" class="regular-text" autocomplete="off" /></p>';
		echo '<ul id="perfnotice-pages-results" aria-live="polite"></ul>';
		echo '<p class="description">' . esc_html(
			sprintf(
				/* translators: %d: the most pages that can be chosen. */
				__( 'Up to %d pages. The notice never shows on the pages you choose.', 'performant-site-notice' ),
				PageList::MAX
			)
		) . '</p></div></td></tr>';
	}

	/**
	 * One chosen page: its title and type, or the "missing" line.
	 *
	 * @param int           $id   Post ID.
	 * @param \WP_Post|null $post The post, or null when it is gone or trashed.
	 */
	private static function page_item( int $id, $post ): void {
		if ( ! $post ) {
			printf(
				'<li data-id="%1$d" data-missing="1"><span>%2$s</span></li>',
				(int) $id,
				/* translators: %d: a post ID. */
				esc_html( sprintf( __( 'Missing (ID %d). It will be removed when you save.', 'performant-site-notice' ), $id ) )
			);
			return;
		}
		$type  = get_post_type_object( $post->post_type );
		$label = $type ? $type->labels->singular_name : $post->post_type;
		$title = '' !== $post->post_title ? $post->post_title : __( '(no title)', 'performant-site-notice' );
		printf(
			'<li data-id="%1$d" data-title="%2$s" data-type="%3$s"><span>%2$s</span> <em>(%3$s)</em> <button type="button" class="button-link perfnotice-remove" aria-label="%4$s">%5$s</button></li>',
			(int) $id,
			esc_attr( $title ),
			esc_attr( $label ),
			/* translators: %s: a page title. */
			esc_attr( sprintf( __( 'Remove %s', 'performant-site-notice' ), $title ) ),
			esc_html__( 'Remove', 'performant-site-notice' )
		);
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
