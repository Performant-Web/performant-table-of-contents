<?php
/**
 * Activation defaults, versioned migrations and the list of what the plugin stores.
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents;

/**
 * Deactivation needs nothing (no events, no cron, no transients), so there is no hook for it.
 */
class Lifecycle {

	public const VERSION_OPTION = 'perftoc_db_version';

	/**
	 * Everything the plugin stores. uninstall.php keeps its own copy (it must parse on old PHP); a test keeps them equal.
	 *
	 * @return array{options: string[], post_meta: string[]}
	 */
	public static function registry(): array {
		return array(
			'options'   => array( Settings::OPTION, self::VERSION_OPTION ),
			'post_meta' => array( '_perftoc_off' ),
		);
	}

	/**
	 * Migrations by the version that needs them. Each must be safe to run twice. None yet.
	 *
	 * @return array<string,callable>
	 */
	public static function migrations(): array {
		return array();
	}

	/**
	 * Activation: the same work as the boot-time check, and silent.
	 */
	public static function activate(): void {
		self::upgrade();
	}

	/**
	 * Write the defaults if missing, run the migrations above the stored version, store the current version.
	 * Cheap when current: one option read. On a network each site gets this the first time an admin screen loads there.
	 *
	 * @param array<string,callable>|null $migrations Defaults to migrations(); tests pass their own.
	 */
	public static function upgrade( ?array $migrations = null ): void {
		$stored = get_option( self::VERSION_OPTION, false );
		if ( is_string( $stored ) && version_compare( $stored, PERFTOC_VERSION, '>=' ) ) {
			return;
		}

		add_option( Settings::OPTION, Settings::defaults(), '', false ); // Does nothing when it exists.
		Settings::reset();

		$migrations = $migrations ?? self::migrations();
		uksort( $migrations, static fn( $a, $b ): int => version_compare( (string) $a, (string) $b ) );
		foreach ( $migrations as $version => $migration ) {
			if ( ! is_string( $stored ) || version_compare( (string) $version, $stored, '>' ) ) {
				$migration();
			}
		}

		update_option( self::VERSION_OPTION, PERFTOC_VERSION, false );
	}
}
