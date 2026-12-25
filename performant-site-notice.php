<?php
/**
 * Plugin Name:       Performant Site Notice
 * Description:       One dismissible banner across your site for holiday hours or a shipping delay. No popup, timer, email capture or outside requests.
 * Version:           0.1.0
 * Requires at least: 6.8
 * Requires PHP:      8.0
 * Author:            Performant
 * Author URI:        https://performantweb.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       performant-site-notice
 *
 * @package Performant\SiteNotice
 */

// This file must parse on old PHP so the requirement check can run: no PHP 8 syntax here.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PERFNOTICE_VERSION', '0.1.0' );
define( 'PERFNOTICE_FILE', __FILE__ );
define( 'PERFNOTICE_DIR', __DIR__ );

require_once __DIR__ . '/src/Requirements.php';

if ( ! Performant\SiteNotice\Requirements::are_met( PHP_VERSION, get_bloginfo( 'version' ) ) ) {
	// The message is translated at display time (translations can't load this early), on the Plugins screen only.
	add_action( 'admin_notices', array( 'Performant\\SiteNotice\\Requirements', 'render_notice' ) );
	return;
}

require_once __DIR__ . '/src/Autoloader.php';
Performant\SiteNotice\Autoloader::register( __DIR__ . '/src' );

add_action( 'plugins_loaded', array( Performant\SiteNotice\Plugin::class, 'boot' ) );
