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
		$block = new self();
		add_action( 'init', array( $block, 'register_block' ) );
		add_action( 'enqueue_block_editor_assets', array( $block, 'editor_defaults' ) );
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
	 * Hand the editor the site's defaults, so the preview matches what the front end prints.
	 */
	public function editor_defaults(): void {
		$settings = Settings::get();
		$data     = array(
			'levels'      => array_values( array_map( 'intval', (array) $settings['levels'] ) ),
			'ordered'     => (bool) $settings['ordered'],
			'collapsed'   => (bool) $settings['collapsed'],
			'subHeadings' => (string) $settings['sub_headings'],
			'sticky'      => (bool) $settings['sticky'],
			'title'       => null === $settings['title'] ? null : (string) $settings['title'],
			'max'         => max( 1, (int) apply_filters( 'perftoc_max_headings', 100 ) ),
		);
		wp_add_inline_script(
			'performant-table-of-contents-toc-editor-script',
			'window.perftocEditor = ' . wp_json_encode( $data ) . ';',
			'before'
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
