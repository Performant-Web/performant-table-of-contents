<?php
/**
 * The list's design values: checks them and builds the CSS that uses them.
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents;

/**
 * Prints nothing itself. Every value is re-checked before it reaches CSS.
 */
final class Appearance {

	/**
	 * Check a hex colour.
	 *
	 * @param mixed $value Raw value.
	 * @return array{value: string, corrected: bool}
	 */
	public static function clean_color( $value ): array {
		if ( ! is_string( $value ) || '' === trim( $value ) ) {
			return array(
				'value'     => '',
				'corrected' => is_string( $value ) ? false : null !== $value,
			);
		}
		$hex = sanitize_hex_color( trim( $value ) );
		if ( ! is_string( $hex ) || '' === $hex ) {
			return array(
				'value'     => '',
				'corrected' => true,
			);
		}
		$hex = strtolower( $hex );
		return array(
			'value'     => $hex,
			'corrected' => $hex !== $value,
		);
	}

	/**
	 * Check a width or font size: a number with px, rem, em or %.
	 *
	 * @param mixed $value Raw value.
	 * @return array{value: string, corrected: bool}
	 */
	public static function clean_length( $value ): array {
		if ( ! is_string( $value ) && ! is_int( $value ) && ! is_float( $value ) ) {
			return array(
				'value'     => '',
				'corrected' => null !== $value,
			);
		}
		$text = strtolower( trim( (string) $value ) );
		if ( '' === $text ) {
			return array(
				'value'     => '',
				'corrected' => false,
			);
		}
		if ( 1 !== preg_match( '/^(\d{1,4}(?:\.\d{1,3})?)(px|rem|em|%)?$/', $text, $m ) || (float) $m[1] <= 0 ) {
			return array(
				'value'     => '',
				'corrected' => true,
			);
		}
		return array(
			'value'     => $m[1] . ( $m[2] ?? 'px' ),
			'corrected' => false,
		);
	}

	/**
	 * Strict on/off: only clear "on" values are true.
	 *
	 * @param mixed $value Raw value.
	 */
	public static function to_sticky( $value ): bool {
		if ( is_string( $value ) ) {
			return in_array( strtolower( trim( $value ) ), array( '1', 'on', 'true', 'yes' ), true );
		}
		return true === $value || 1 === $value;
	}

	/**
	 * The CSS for the design values and the sticky rule, or '' when none is set.
	 *
	 * @param array<string,mixed> $settings Settings (design values and offset).
	 * @param bool                $sticky   Whether the list sticks.
	 */
	public static function css( array $settings, bool $sticky ): string {
		$map  = array(
			'text_color'       => array( 'text', 'color' ),
			'link_color'       => array( 'link', 'color' ),
			'background_color' => array( 'bg', 'color' ),
			'border_color'     => array( 'border', 'color' ),
			'max_width'        => array( 'width', 'length' ),
			'font_size'        => array( 'size', 'length' ),
		);
		$vars = array();
		foreach ( $map as $key => $info ) {
			$clean = 'color' === $info[1] ? self::clean_color( $settings[ $key ] ?? '' ) : self::clean_length( $settings[ $key ] ?? '' );
			if ( '' !== $clean['value'] ) {
				$vars[ $info[0] ] = $clean['value'];
			}
		}
		$css = '';
		if ( $vars ) {
			$decl = '';
			foreach ( $vars as $name => $value ) {
				$decl .= '--perftoc-' . $name . ':' . $value . ';';
			}
			$css .= '.perftoc{' . rtrim( $decl, ';' ) . '}';
			$css .= isset( $vars['text'] ) ? '.perftoc{color:var(--perftoc-text)}' : '';
			$css .= isset( $vars['link'] ) ? '.perftoc a{color:var(--perftoc-link,inherit)}' : '';
			$css .= isset( $vars['bg'] ) ? '.perftoc{background:var(--perftoc-bg)}' : '';
			$css .= isset( $vars['border'] ) ? '.perftoc{border:1px solid var(--perftoc-border)}' : '';
			$css .= isset( $vars['width'] ) ? '.perftoc{max-width:var(--perftoc-width)}' : '';
			$css .= isset( $vars['size'] ) ? '.perftoc{font-size:var(--perftoc-size)}' : '';
		}
		if ( $sticky ) {
			$top  = max( 0, (int) ( $settings['offset'] ?? 0 ) );
			$css .= '.perftoc-sticky{position:sticky;top:' . $top . 'px;max-height:80vh;overflow-y:auto}';
		}
		return $css;
	}

	/**
	 * WCAG 2 contrast ratio of two hex colours.
	 *
	 * @param string $a First colour (#rgb or #rrggbb).
	 * @param string $b Second colour.
	 */
	public static function contrast_ratio( string $a, string $b ): float {
		$la = self::luminance( $a );
		$lb = self::luminance( $b );
		return ( max( $la, $lb ) + 0.05 ) / ( min( $la, $lb ) + 0.05 );
	}

	/**
	 * Relative luminance of a hex colour.
	 *
	 * @param string $hex Colour.
	 */
	private static function luminance( string $hex ): float {
		$hex = ltrim( $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		$lum     = 0.0;
		$weights = array( 0.2126, 0.7152, 0.0722 );
		foreach ( $weights as $i => $weight ) {
			$c    = hexdec( substr( $hex, $i * 2, 2 ) ) / 255;
			$lum += $weight * ( $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 ) );
		}
		return $lum;
	}
}
