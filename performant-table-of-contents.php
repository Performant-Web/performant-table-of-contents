<?php
/**
 * Plugin Name:       Performant Table of Contents
 * Description:       A table of contents block that lists a page's headings with jump links. No script, no layout shift, and nothing on pages that don't use it.
 * Version:           0.1.0
 * Requires at least: 6.8
 * Requires PHP:      8.0
 * Author:            Performant
 * Author URI:        https://performantweb.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       performant-table-of-contents
 *
 * @package Performant\TableOfContents
 */

// This file must parse on old PHP so the requirement check can run: no PHP 8 syntax here.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PERFTOC_VERSION', '0.1.0' );
define( 'PERFTOC_FILE', __FILE__ );
define( 'PERFTOC_DIR', __DIR__ );

require_once __DIR__ . '/src/Requirements.php';

if ( ! Performant\TableOfContents\Requirements::are_met( PHP_VERSION, get_bloginfo( 'version' ) ) ) {
	// The message is translated at display time (translations can't load this early), on the Plugins screen only.
	add_action( 'admin_notices', array( 'Performant\\TableOfContents\\Requirements', 'render_notice' ) );
	return;
}

require_once __DIR__ . '/src/Autoloader.php';
Performant\TableOfContents\Autoloader::register( __DIR__ . '/src' );

register_activation_hook( __FILE__, array( Performant\TableOfContents\Lifecycle::class, 'activate' ) );
add_action( 'plugins_loaded', array( Performant\TableOfContents\Plugin::class, 'boot' ) );
