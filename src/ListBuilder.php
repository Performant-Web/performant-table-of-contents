<?php
/**
 * Turns headings into a nested list tree: levels, skipped levels and the cap (SPEC §9 component 8).
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents;

/**
 * No HTML here: the tree is plain data, and ListRenderer escapes and prints it.
 */
class ListBuilder {

	private const DEFAULT_MAX = 100;

	/**
	 * Build the tree from the headings a page has.
	 *
	 * @param Heading[] $headings Headings in document order, each with an id.
	 * @param int[]     $levels   Levels the caller wants (block or shortcode argument, else the setting).
	 * @return array{tree: list<array<string, mixed>>, listed: int, total: int}
	 */
	public function build( array $headings, array $levels ): array {
		$levels  = $this->levels( $levels );
		$matches = array_values( array_filter( $headings, fn( Heading $h ) => $this->is_listable( $h, $levels ) ) );
		$kept    = array_slice( $matches, 0, $this->max_headings() );

		return array(
			'tree'   => $this->nest( $kept ),
			'listed' => count( $kept ),
			'total'  => count( $matches ),
		);
	}

	/**
	 * Apply the levels filter, so the final list is decided in one place.
	 *
	 * @param int[] $levels Levels from the caller.
	 * @return int[]
	 */
	private function levels( array $levels ): array {
		$filtered = apply_filters( 'perftoc_levels', $levels );
		return array_map( 'intval', is_array( $filtered ) ? $filtered : array() );
	}

	/**
	 * The cap, at least one.
	 */
	private function max_headings(): int {
		return max( 1, (int) apply_filters( 'perftoc_max_headings', self::DEFAULT_MAX ) );
	}

	/**
	 * Wanted level, visible text and a target id. A heading without text or id would be a broken link.
	 *
	 * @param Heading $heading Heading to check.
	 * @param int[]   $levels  Levels to list.
	 */
	private function is_listable( Heading $heading, array $levels ): bool {
		return in_array( $heading->level, $levels, true )
			&& '' !== $heading->text
			&& is_string( $heading->id )
			&& '' !== $heading->id;
	}

	/**
	 * Nest in one pass: a heading goes under the nearest earlier heading with a lower level number.
	 *
	 * @param Heading[] $kept Listable headings in document order.
	 * @return list<array<string, mixed>>
	 */
	private function nest( array $kept ): array {
		$nodes    = array();
		$children = array();
		$roots    = array();
		$stack    = array(); // Pairs of [ level, node index ] for the open ancestors.

		foreach ( $kept as $heading ) {
			while ( array() !== $stack && $stack[ array_key_last( $stack ) ][0] >= $heading->level ) {
				array_pop( $stack );
			}
			$index      = count( $nodes );
			$nodes[]    = array(
				'text' => $heading->text,
				'id'   => (string) $heading->id,
			);
			$children[] = array();
			if ( array() === $stack ) {
				$roots[] = $index;
			} else {
				$parent = $stack[ array_key_last( $stack ) ][1];

				$children[ $parent ][] = $index;
			}
			$stack[] = array( $heading->level, $index );
		}

		return array_map( fn( int $root ) => $this->branch( $nodes, $children, $root ), $roots );
	}

	/**
	 * One node with its children, built from the flat lists.
	 *
	 * @param array<int, array{text: string, id: string}> $nodes    Flat nodes.
	 * @param array<int, int[]>                           $children Child indexes per node.
	 * @param int                                         $index    The node to build.
	 * @return array<string, mixed>
	 */
	private function branch( array $nodes, array $children, int $index ): array {
		return array(
			'text'     => $nodes[ $index ]['text'],
			'id'       => $nodes[ $index ]['id'],
			'children' => array_map( fn( int $child ) => $this->branch( $nodes, $children, $child ), $children[ $index ] ),
		);
	}
}
