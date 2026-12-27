<?php
/**
 * The Copy diagnostics text (CORE C8).
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents;

/**
 * Builds a plain-text summary for a support request. Nothing personal: no post content, URLs, user names or emails,
 * and the title is shown as set/empty because it is free text (SPEC F7).
 */
final class Diagnostics {

	/**
	 * The block, one `key: value` per line.
	 */
	public static function text(): string {
		$lines = array();
		foreach ( self::pairs() as $key => $value ) {
			$lines[] = $key . ': ' . $value;
		}
		return implode( "\n", $lines );
	}

	/**
	 * The same facts as label => value, in the order of the text (Site Health prints these).
	 *
	 * @return array<string,string>
	 */
	public static function pairs(): array {
		global $wpdb;
		$theme = wp_get_theme();
		$pairs = array(
			'Plugin version'     => PERFTOC_VERSION,
			'WordPress version'  => get_bloginfo( 'version' ),
			'PHP version'        => PHP_VERSION,
			'Database'           => (string) $wpdb->db_server_info(),
			'Web server'         => isset( $_SERVER['SERVER_SOFTWARE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) ) : 'unknown',
			'Multisite'          => is_multisite() ? 'yes' : 'no',
			'Theme'              => $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' ),
			'Active plugins'     => self::plugins(),
			'perftoc_db_version' => (string) get_option( Lifecycle::VERSION_OPTION, '' ),
		);
		foreach ( Settings::get() as $key => $value ) {
			$pairs[ 'perftoc_settings.' . $key ] = self::format( $key, $value );
		}
		$pairs['ContentFilter::PRIORITY'] = (string) ContentFilter::PRIORITY;
		return $pairs;
	}

	/**
	 * Active plugins, name and version only.
	 */
	private static function plugins(): string {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$all    = get_plugins();
		$active = (array) get_option( 'active_plugins', array() );
		$out    = array();
		foreach ( $active as $file ) {
			if ( isset( $all[ $file ] ) ) {
				$out[] = $all[ $file ]['Name'] . ' ' . $all[ $file ]['Version'];
			}
		}
		return implode( ', ', $out );
	}

	/**
	 * One settings value as text.
	 *
	 * @param string $key   Settings key.
	 * @param mixed  $value Value.
	 */
	private static function format( string $key, $value ): string {
		if ( 'title' === $key ) {
			return ( null === $value || '' === $value ) ? 'empty' : 'set';
		}
		if ( is_bool( $value ) ) {
			return $value ? 'yes' : 'no';
		}
		if ( is_array( $value ) ) {
			return implode( ', ', array_map( 'strval', $value ) );
		}
		return (string) $value;
	}
}
