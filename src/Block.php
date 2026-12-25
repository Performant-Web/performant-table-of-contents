<?php
/**
 * The dynamic Table of Contents block (SPEC §9 component 10).
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents;

/**
 * Saves no HTML. It renders the shared "placed" marker, and ContentFilter prints the list.
 */
class Block {

	/**
	 * Block name; saved posts hold it, so it never changes (SPEC §14).
	 */
	public const NAME = 'performant-table-of-contents/toc';

	/**
	 * Register the block on init.
	 */
	public static function register(): void {
		add_action( 'init', array( new self(), 'register_block' ) );
	}

	/**
	 * Register the block type from block.json.
	 */
	public function register_block(): void {
		register_block_type(
			PERFTOC_DIR . '/assets/editor',
			array( 'render_callback' => array( $this, 'render' ) )
		);
	}

	/**
	 * Render callback: the marker, nothing else.
	 *
	 * @param mixed $attributes Block attributes.
	 */
	public function render( $attributes = array() ): string {
		return Shortcode::marker( 'placed', Settings::sanitize_list_args( is_array( $attributes ) ? $attributes : array() ) );
	}
}
