<?php
/**
 * Plugin entry point.
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents;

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

		// Admin only: the stored version is an autoload-off option, and a front-end load must add no query (SPEC §10).
		// Until an admin screen loads, Settings falls back to the defaults, so nothing is missing.
		if ( is_admin() ) {
			Lifecycle::upgrade();
			SettingsScreen::register();
			PostOptOut::register();
			PrivacyPolicy::register();
			SiteHealthInfo::register();
		}

		Shortcode::register();
		Block::register();
		ContentFilter::register();
		AutoInsert::register();
		IdWriter::register();

		/**
		 * Fires once the plugin has booted.
		 */
		do_action( 'perftoc_loaded' );
	}
}
