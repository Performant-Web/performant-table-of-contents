<?php
/**
 * Prints the list tree as escaped HTML, and the small inline style that goes with it (SPEC §9 component 9).
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents;

/**
 * No script, no enqueue. The caller decides whether and where to print.
 */
class ListRenderer {

	/**
	 * The list HTML, or '' for an empty tree (no title, no box).
	 *
	 * @param list<array<string, mixed>> $tree Tree from ListBuilder.
	 * @param array<string, mixed>       $args title (?string), ordered, collapsible, collapsed.
	 */
	public function render( array $tree, array $args ): string {
		if ( array() === $tree ) {
			return '';
		}

		$title       = $args['title'] ?? null;
		$title       = null === $title ? __( 'Contents', 'performant-table-of-contents' ) : (string) $title;
		$label       = '' === $title ? __( 'Contents', 'performant-table-of-contents' ) : $title;
		$ordered     = ! empty( $args['ordered'] );
		$collapsible = ! array_key_exists( 'collapsible', $args ) || ! empty( $args['collapsible'] );
		$mode        = (string) ( $args['sub_headings'] ?? 'off' );
		$list        = $this->list( $tree, $ordered, $mode );

		if ( $collapsible ) {
			$open    = ! empty( $args['collapsed'] ) ? '' : ' open';
			$summary = '' === $title
				? '<span class="perftoc-sr">' . esc_html( $label ) . '</span>'
				: esc_html( $title );
			$inner   = '<details class="perftoc-details"' . $open . '><summary class="perftoc-title">' . $summary . '</summary>' . $list . '</details>';
		} else {
			$inner = ( '' === $title ? '' : '<p class="perftoc-title">' . esc_html( $title ) . '</p>' ) . $list;
		}

		$html = '<nav class="perftoc' . ( ! empty( $args['sticky'] ) ? ' perftoc-sticky' : '' ) . '" aria-label="' . esc_attr( $label ) . '">' . $inner . '</nav>';

		return (string) apply_filters( 'perftoc_list_html', $html, $tree, $args );
	}

	/**
	 * The one style element: hidden label, scroll offset and smooth scroll, only what is on.
	 *
	 * @param array<string, mixed> $args offset, smooth, sticky and the design values.
	 */
	public function style( array $args ): string {
		$offset = max( 0, (int) ( $args['offset'] ?? 0 ) );
		$css    = '.perftoc-sr{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}';
		if ( $offset > 0 ) {
			$css .= ':where(h1,h2,h3,h4,h5,h6)[id]{scroll-margin-top:' . $offset . 'px}';
		}
		if ( ! empty( $args['smooth'] ) ) {
			$css .= '@media (prefers-reduced-motion: no-preference){html{scroll-behavior:smooth}}';
		}
		$css .= Appearance::css( $args, ! empty( $args['sticky'] ) );
		// Cleaned again after the filter: a filter must not be able to close the element.
		$css = wp_strip_all_tags( (string) apply_filters( 'perftoc_inline_style', $css ) );

		return '<style data-perftoc-style>' . $css . '</style>';
	}

	/**
	 * One list level, recursive.
	 *
	 * @param array<int, array<string, mixed>> $nodes   Nodes.
	 * @param bool                             $ordered ol instead of ul.
	 * @param string                           $mode    Sub-heading mode: off, open or closed.
	 */
	private function list( array $nodes, bool $ordered, string $mode ): string {
		$tag  = $ordered ? 'ol' : 'ul';
		$html = '<' . $tag . ' class="perftoc-list">';
		foreach ( $nodes as $node ) {
			$html .= '<li><a href="#' . esc_attr( (string) $node['id'] ) . '">' . esc_html( (string) $node['text'] ) . '</a>';
			if ( ! empty( $node['children'] ) ) {
				$html .= ( new SubListRenderer() )->render( (string) $node['text'], $this->list( $node['children'], $ordered, $mode ), $mode );
			}
			$html .= '</li>';
		}
		return $html . '</' . $tag . '>';
	}
}
