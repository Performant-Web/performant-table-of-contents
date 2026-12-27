<?php
/**
 * The [perftoc] shortcode: prints a marker, nothing else (SPEC §9 component 11).
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents;

/**
 * ContentFilter swaps the marker for the list late on the_content. A marker that never gets there
 * (a widget, say) stays an invisible comment.
 */
class Shortcode {

	public const TAG = 'perftoc';

	/**
	 * Register the shortcode.
	 */
	public static function register(): void {
		add_shortcode( self::TAG, array( new self(), 'render' ) );
	}

	/**
	 * Marker comment for list arguments, shared with the block and auto-insert.
	 *
	 * @param string               $kind 'placed' or 'auto'.
	 * @param array<string, mixed> $args Clean list arguments.
	 */
	public static function marker( string $kind, array $args ): string {
		$json = array() === $args ? '{}' : (string) wp_json_encode( $args );
		return '<!-- perftoc:' . $kind . ':' . base64_encode( $json ) . ' -->'; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- keeps `--` and `>` out of the comment.
	}

	/**
	 * Shortcode callback.
	 *
	 * @param array<string, mixed>|string $atts Attributes.
	 */
	public function render( $atts ): string {
		$atts = shortcode_atts(
			array(
				'title'       => null,
				'levels'      => null,
				'ordered'     => null,
				'collapsed'   => null,
				'collapsible' => null,
				'subheadings' => null,
				'sticky'      => null,
			),
			is_array( $atts ) ? $atts : array(),
			self::TAG
		);
		$atts = array_filter( $atts, static fn( $v ) => null !== $v );
		return self::marker( 'placed', Settings::sanitize_list_args( $atts ) );
	}
}
