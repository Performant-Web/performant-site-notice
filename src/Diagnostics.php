<?php
/**
 * Copy diagnostics (CORE C8): the facts a support request needs, as plain text and in Site Health → Info.
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice;

/**
 * Builds the facts once, in English, with nothing personal: no message text, no link address, no user.
 * Used only on the settings screen and in Site Health; nothing here is sent anywhere (SPEC §13).
 */
final class Diagnostics {

	public const SECTION_WORDPRESS = 'WordPress';
	public const SECTION_PLUGIN    = 'Performant Site Notice';
	public const SECTION_PLUGINS   = 'Plugins';
	public const SECTION_PROBLEMS  = 'Problems';

	private const LEARN_MORE = 'https://performantweb.com/guides/performant-site-notice/';

	/**
	 * The facts by section. Each section maps a label to its value; Problems is a list of lines.
	 *
	 * @return array<string, array<int|string, string>>
	 */
	public static function facts(): array {
		$notice     = Settings::notice();
		$values     = Settings::get();
		$state      = $notice->is_empty() ? 'empty' : Schedule::state( $notice->start(), $notice->end(), time() );
		$fires_open = Placement::theme_fires_body_open();

		return array(
			self::SECTION_WORDPRESS => self::wordpress(),
			self::SECTION_PLUGIN    => array(
				'Version'                       => PERFNOTICE_VERSION,
				'Settings schema'               => (string) Lifecycle::SCHEMA,
				'State'                         => $state,
				'Message length'                => (string) mb_strlen( wp_strip_all_tags( $notice->message() ) ),
				'Link'                          => '' !== $notice->link_url() ? 'yes' : 'no',
				'Start'                         => self::utc( $notice->start() ),
				'End'                           => self::utc( $notice->end() ),
				'Hide on cart and checkout'     => $notice->hide_on_cart_checkout() ? 'on' : 'off',
				'Keep data'                     => ! empty( $values['keep_data'] ) ? 'on' : 'off',
				'Notice version'                => $notice->version(),
				'Theme files call wp_body_open' => $fires_open ? 'yes' : 'no',
				'Placement'                     => $fires_open ? 'top' : 'bottom',
				'Dismissal storage'             => EarlyScript::STORAGE_KIND,
				'Log'                           => 'none: the plugin keeps no log',
			),
			self::SECTION_PLUGINS   => self::plugins(),
			self::SECTION_PROBLEMS  => self::problems( $fires_open, $state, self::page_cache_on() ),
		);
	}

	/**
	 * The facts as the plain-text block the user pastes.
	 *
	 * @return string
	 */
	public static function text(): string {
		$lines = array();
		foreach ( self::facts() as $section => $facts ) {
			if ( array() !== $lines ) {
				$lines[] = '';
			}
			$lines[] = '### ' . $section;
			if ( array() === $facts ) {
				$lines[] = 'none';
			}
			foreach ( $facts as $label => $value ) {
				$lines[] = is_int( $label ) ? $value : $label . ': ' . $value;
			}
		}
		return implode( "\n", $lines ) . "\n";
	}

	/**
	 * Add our section to Site Health → Info, from the same facts as text().
	 *
	 * @param mixed $info The sections so far.
	 * @return mixed
	 */
	public static function site_health( $info ) {
		if ( ! is_array( $info ) ) {
			return $info;
		}
		$facts  = self::facts();
		$fields = array();
		foreach ( $facts[ self::SECTION_PLUGIN ] as $label => $value ) {
			$fields[ sanitize_key( str_replace( ' ', '-', (string) $label ) ) ] = array(
				'label' => (string) $label,
				'value' => $value,
			);
		}
		$problems           = $facts[ self::SECTION_PROBLEMS ];
		$fields['problems'] = array(
			'label' => self::SECTION_PROBLEMS,
			'value' => array() === $problems ? 'none' : implode( "\n", $problems ),
		);

		$info['performant-site-notice'] = array(
			'label'  => 'Performant Site Notice',
			'fields' => $fields,
		);
		return $info;
	}

	/**
	 * The WordPress section.
	 *
	 * @return array<string, string>
	 */
	private static function wordpress(): array {
		global $wpdb;
		$theme  = wp_get_theme();
		$parent = $theme->parent();
		$server = isset( $_SERVER['SERVER_SOFTWARE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) ) : '';
		$home   = wp_parse_url( home_url() );

		return array(
			'WordPress'            => get_bloginfo( 'version' ),
			'PHP'                  => PHP_VERSION,
			'Database'             => (string) $wpdb->db_server_info(),
			'Web server'           => '' !== $server ? $server : 'unknown',
			'Multisite'            => is_multisite() ? 'yes' : 'no',
			'Object cache drop-in' => wp_using_ext_object_cache() ? 'yes' : 'no',
			'WP_CACHE constant'    => self::page_cache_on() ? 'on' : 'off',
			'Home URL'             => ( $home['scheme'] ?? '' ) . '://' . ( $home['host'] ?? '' ),
			'WooCommerce'          => defined( 'WC_VERSION' ) ? (string) constant( 'WC_VERSION' ) : 'not active',
			'Theme'                => $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' ) . ' (' . ( wp_is_block_theme() ? 'block' : 'classic' ) . ')',
			'Parent theme'         => $parent ? $parent->get( 'Name' ) . ' ' . $parent->get( 'Version' ) : 'none',
		);
	}

	/**
	 * Active plugins as name and version; network-active ones marked.
	 *
	 * @return array<string, string>
	 */
	private static function plugins(): array {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$all     = get_plugins();
		$network = is_multisite() ? array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) : array();
		$active  = array_unique( array_merge( (array) get_option( 'active_plugins', array() ), $network ) );
		$out     = array();
		foreach ( $active as $file ) {
			if ( ! isset( $all[ $file ] ) ) {
				continue;
			}
			$name         = $all[ $file ]['Name'] . ( in_array( $file, $network, true ) ? ' (network)' : '' );
			$out[ $name ] = (string) $all[ $file ]['Version'];
		}
		ksort( $out );
		return $out;
	}

	/**
	 * The problems the plugin can detect, each with its cause, fix and Learn more link (design-guidance 14).
	 *
	 * Public, with the page cache passed in, because WordPress defines WP_CACHE before any test can.
	 *
	 * @param bool   $fires_open Whether the theme fires wp_body_open.
	 * @param string $state      The notice's state.
	 * @param bool   $page_cache Whether WP_CACHE is on.
	 * @return string[]
	 */
	public static function problems( bool $fires_open, string $state, bool $page_cache ): array {
		$out = array();
		if ( ! $fires_open ) {
			$out[] = 'Problem: The notice shows at the bottom of the screen because the theme\'s files do not call wp_body_open. Fix: ask the theme\'s author to add wp_body_open() after <body>, or switch to a theme that does. Learn more: ' . self::LEARN_MORE . '#wp-body-open';
		}
		if ( $page_cache && Schedule::STATE_SCHEDULED === $state ) {
			$out[] = 'Problem: The WP_CACHE constant is on, so a page cache may keep serving pages without the notice after its start date until the cache refreshes. Fix: clear the page cache once the notice starts. Learn more: ' . self::LEARN_MORE . '#page-cache';
		}
		return $out;
	}

	/**
	 * Whether WP_CACHE is on.
	 *
	 * @return bool
	 */
	private static function page_cache_on(): bool {
		return defined( 'WP_CACHE' ) && constant( 'WP_CACHE' );
	}

	/**
	 * A UTC timestamp as ISO 8601, or none.
	 *
	 * @param int|null $time UTC seconds.
	 * @return string
	 */
	private static function utc( $time ): string {
		return null === $time ? 'none' : gmdate( 'Y-m-d\TH:i\Z', $time );
	}
}
