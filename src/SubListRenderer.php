<?php
/**
 * Wraps a child list in a nested details element (SPEC §9 component 19).
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents;

/**
 * The link stays outside the summary; the browser's own marker is the control.
 */
final class SubListRenderer {

	/**
	 * The child list, wrapped when the mode asks for it.
	 *
	 * @param string $parent_text    Plain text of the parent heading.
	 * @param string $child_list_html The child list HTML.
	 * @param string $mode           off, open or closed; anything else is off.
	 */
	public function render( string $parent_text, string $child_list_html, string $mode ): string {
		if ( 'open' !== $mode && 'closed' !== $mode ) {
			return $child_list_html;
		}
		$open = 'open' === $mode ? ' open' : '';
		/* translators: %s: the heading's text. */
		$label = sprintf( __( 'Sections under %s', 'performant-table-of-contents' ), $parent_text );

		return '<details class="perftoc-sub"' . $open . '><summary><span class="perftoc-sr">' . esc_html( $label ) . '</span></summary>' . $child_list_html . '</details>';
	}
}
