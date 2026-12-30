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

		// Admin only: the migrations are not needed to show a list.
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

		// WP-CLI only: nothing is hooked on a web request.
		if ( defined( 'WP_CLI' ) && WP_CLI && class_exists( 'WP_CLI' ) ) {
			\WP_CLI::add_command( 'perftoc write-ids', new WriteIdsCommand() );
		}

		/**
		 * Fires once the plugin has booted.
		 */
		do_action( 'perftoc_loaded' );
	}
}
