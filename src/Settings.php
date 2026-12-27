<?php
/**
 * The plugin's typed settings: defaults, reading, sanitising and saving.
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents;

/**
 * One option (`perftoc_settings`, autoload off), read at most once per request.
 * Does not check capabilities: the screen that calls update() does.
 */
class Settings {

	public const OPTION = 'perftoc_settings';

	/**
	 * The stored value, once read in this request.
	 *
	 * @var array<string,mixed>|null
	 */
	private static ?array $cache = null;

	/**
	 * The site the cached value belongs to: a switch to another site reads that site's option.
	 *
	 * @var int|null
	 */
	private static ?int $cache_blog = null;

	/**
	 * The default settings.
	 *
	 * @return array<string,mixed>
	 */
	public static function defaults(): array {
		return array(
			'post_types'       => array(),
			'position'         => 'before_first_heading',
			'min_headings'     => 3,
			'levels'           => array( 2, 3, 4 ),
			'ordered'          => false,
			'title'            => null,
			'collapsed'        => false,
			'offset'           => 0,
			'smooth'           => false,
			'sub_headings'     => 'off',
			'sticky'           => false,
			'text_color'       => '',
			'link_color'       => '',
			'background_color' => '',
			'border_color'     => '',
			'max_width'        => '',
			'font_size'        => '',
			'keep_data'        => false,
		);
	}

	/**
	 * Stored values over the defaults; unknown keys dropped, bad keys fall back silently.
	 *
	 * @return array<string,mixed>
	 */
	public static function get(): array {
		$stored   = self::cached();
		$defaults = self::defaults();
		$result   = $defaults;
		foreach ( $defaults as $key => $default ) {
			if ( ! array_key_exists( $key, $stored ) ) {
				continue;
			}
			$clean = self::clean_key( $key, $stored[ $key ] );
			if ( null !== $clean || 'title' === $key ) {
				$result[ $key ] = $clean['value'] ?? $default;
			}
		}
		return $result;
	}

	/**
	 * Clean a full settings array.
	 *
	 * @param array<string,mixed> $raw Submitted values.
	 * @return array{settings: array<string,mixed>, corrected: string[]} The clean settings and the keys that were corrected.
	 */
	public static function sanitize( array $raw ): array {
		$settings  = self::defaults();
		$corrected = array();
		foreach ( $settings as $key => $default ) {
			if ( ! array_key_exists( $key, $raw ) ) {
				continue;
			}
			$clean = self::clean_key( $key, $raw[ $key ] );
			if ( null === $clean ) {
				$corrected[] = $key;
				continue;
			}
			$settings[ $key ] = $clean['value'];
			if ( $clean['corrected'] ) {
				$corrected[] = $key;
			}
		}
		return array(
			'settings'  => $settings,
			'corrected' => $corrected,
		);
	}

	/**
	 * Clean and save. Returns the corrected keys.
	 *
	 * @param array<string,mixed> $raw Submitted values.
	 * @return string[]
	 */
	public static function update( array $raw ): array {
		$result = self::sanitize( $raw );
		if ( false === get_option( self::OPTION, false ) ) {
			add_option( self::OPTION, $result['settings'], '', false );
		} else {
			update_option( self::OPTION, $result['settings'], false );
		}
		self::remember( $result['settings'] );
		return $result['corrected'];
	}

	/**
	 * The stored value for the current site, read once per request and site.
	 *
	 * @return array<string,mixed>
	 */
	private static function cached(): array {
		if ( null === self::$cache || get_current_blog_id() !== self::$cache_blog ) {
			$stored = get_option( self::OPTION, array() );
			self::remember( is_array( $stored ) ? $stored : array() );
		}
		return self::$cache ?? array();
	}

	/**
	 * Keep a value as the current site's.
	 *
	 * @param array<string,mixed> $settings Stored values.
	 */
	private static function remember( array $settings ): void {
		self::$cache      = $settings;
		self::$cache_blog = get_current_blog_id();
	}

	/**
	 * Clean per-list overrides (block attributes, shortcode attributes); keys not given are dropped.
	 *
	 * @param array<string,mixed> $raw Raw attributes.
	 * @return array<string,mixed>
	 */
	public static function sanitize_list_args( array $raw ): array {
		$out = array();
		foreach ( array( 'title', 'levels', 'ordered', 'collapsed', 'collapsible' ) as $key ) {
			if ( ! array_key_exists( $key, $raw ) ) {
				continue;
			}
			if ( 'collapsible' === $key ) {
				$out[ $key ] = self::to_bool( $raw[ $key ] );
				continue;
			}
			$clean = self::clean_key( $key, $raw[ $key ] );
			if ( null !== $clean ) {
				$out[ $key ] = $clean['value'];
			}
		}
		return $out + self::sanitize_v02_args( $raw );
	}

	/**
	 * The v0.2 list args: block names (subHeadings) and shortcode names (subheadings) both map to sub_headings.
	 *
	 * @param array<string,mixed> $raw Raw attributes.
	 * @return array<string,mixed>
	 */
	private static function sanitize_v02_args( array $raw ): array {
		$out = array();
		foreach ( array( 'subHeadings', 'subheadings', 'sub_headings' ) as $name ) {
			if ( ! array_key_exists( $name, $raw ) ) {
				continue;
			}
			$clean = self::clean_key( 'sub_headings', $raw[ $name ] );
			if ( null !== $clean ) {
				$out['sub_headings'] = $clean['value'];
			}
			break;
		}
		if ( array_key_exists( 'sticky', $raw ) ) {
			$out['sticky'] = Appearance::to_sticky( $raw['sticky'] );
		}
		return $out;
	}

	/**
	 * Boolean from true/false/1/0/"yes"/"no" and similar.
	 *
	 * @param mixed $value Raw value.
	 */
	private static function to_bool( $value ): bool {
		if ( is_string( $value ) ) {
			return ! in_array( strtolower( trim( $value ) ), array( '', '0', 'false', 'no', 'off' ), true );
		}
		return wp_validate_boolean( $value );
	}

	/**
	 * Forget the value read in this request (for tests).
	 */
	public static function reset(): void {
		self::$cache      = null;
		self::$cache_blog = null;
	}

	/**
	 * Clean one value.
	 *
	 * @param string $key   Setting key.
	 * @param mixed  $value Raw value.
	 * @return array{value: mixed, corrected: bool}|null Null when the value is unusable and the default applies.
	 */
	private static function clean_key( string $key, $value ): ?array {
		switch ( $key ) {
			case 'post_types':
				$clean = self::clean_post_types( $value );
				return self::result( $clean, ( is_array( $value ) ? array_values( $value ) : null ) !== $clean );
			case 'position':
				$ok = in_array( $value, array( 'before_first_heading', 'top' ), true );
				return $ok ? self::result( $value, false ) : null;
			case 'min_headings':
				return self::clamp( $value, 1, 100, 3 );
			case 'offset':
				return self::clamp( $value, 0, 500, 0 );
			case 'levels':
				$clean = self::clean_levels( $value );
				$raw   = is_string( $value ) ? self::split( $value ) : $value;
				return self::result( $clean, $clean !== $raw && array_map( 'intval', (array) $raw ) !== $clean );
			case 'title':
				return self::result( is_scalar( $value ) ? sanitize_text_field( (string) $value ) : null, false );
			case 'ordered':
			case 'collapsed':
			case 'smooth':
			case 'keep_data':
				return self::result( self::to_bool( $value ), false );
			case 'sub_headings':
				$ok = in_array( $value, array( 'off', 'open', 'closed' ), true );
				return $ok ? self::result( $value, false ) : null;
			case 'sticky':
				return self::result( Appearance::to_sticky( $value ), false );
			case 'text_color':
			case 'link_color':
			case 'background_color':
			case 'border_color':
				return Appearance::clean_color( $value );
			case 'max_width':
			case 'font_size':
				return Appearance::clean_length( $value );
		}
		return null;
	}

	/**
	 * Build a clean-value result.
	 *
	 * @param mixed $value     Clean value.
	 * @param bool  $corrected Whether the input was changed.
	 * @return array{value: mixed, corrected: bool}
	 */
	private static function result( $value, bool $corrected ): array {
		return array(
			'value'     => $value,
			'corrected' => $corrected,
		);
	}

	/**
	 * Clamp a number to a range; non-numeric gives the default.
	 *
	 * @param mixed $value   Raw value.
	 * @param int   $min     Lowest allowed.
	 * @param int   $max     Highest allowed.
	 * @param int   $fallback Used when not numeric.
	 * @return array{value: mixed, corrected: bool}
	 */
	private static function clamp( $value, int $min, int $max, int $fallback ): array {
		if ( ! is_numeric( $value ) ) {
			return self::result( $fallback, true );
		}
		$int = (int) $value;
		$new = max( $min, min( $max, $int ) );
		return self::result( $new, $new !== $int || (float) $value !== (float) $int );
	}

	/**
	 * Split a comma separated string.
	 *
	 * @param string $value Raw string.
	 * @return string[]
	 */
	private static function split( string $value ): array {
		return array_values( array_filter( array_map( 'trim', explode( ',', $value ) ), fn( string $part ): bool => '' !== $part ) );
	}

	/**
	 * Unique ints 2–6, ascending; empty gives the default.
	 *
	 * @param mixed $value Array or comma separated string.
	 * @return int[]
	 */
	private static function clean_levels( $value ): array {
		$list = is_string( $value ) ? self::split( $value ) : ( is_array( $value ) ? $value : array() );
		$ints = array();
		foreach ( $list as $item ) {
			if ( is_numeric( $item ) && (int) $item >= 2 && (int) $item <= 6 ) {
				$ints[] = (int) $item;
			}
		}
		$ints = array_values( array_unique( $ints ) );
		sort( $ints );
		return $ints ? $ints : self::defaults()['levels'];
	}

	/**
	 * Keep registered public post types, minus attachment.
	 *
	 * @param mixed $value Raw list.
	 * @return string[]
	 */
	private static function clean_post_types( $value ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}
		$allowed = array_diff( get_post_types( array( 'public' => true ) ), array( 'attachment' ) );
		$out     = array();
		foreach ( $value as $type ) {
			if ( is_string( $type ) && in_array( $type, $allowed, true ) && ! in_array( $type, $out, true ) ) {
				$out[] = $type;
			}
		}
		return $out;
	}
}
