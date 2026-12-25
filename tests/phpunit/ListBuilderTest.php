<?php
/**
 * ListBuilder: headings into a nested tree, with levels, skipped levels and the cap.
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents\Tests;

use Performant\TableOfContents\Heading;
use Performant\TableOfContents\ListBuilder;
use WP_UnitTestCase;

/**
 * Covers ListBuilder (SPEC §9 component 8, F1 lines 1–4 and 8–9, §10 "Work per page").
 */
class ListBuilderTest extends WP_UnitTestCase {

	/**
	 * Build a heading with a generated id.
	 *
	 * @param int    $level Level.
	 * @param string $text  Text.
	 */
	private function h( int $level, string $text ): Heading {
		return new Heading( $level, $text, strtolower( str_replace( ' ', '-', $text ) ), 0 );
	}

	/**
	 * Texts of a list of nodes, flat, for simple comparisons.
	 *
	 * @param array<int, array<string, mixed>> $nodes Tree nodes.
	 * @return list<string>
	 */
	private function texts( array $nodes ): array {
		return array_map( static fn( array $n ) => $n['text'], $nodes );
	}

	public function test_f1_headings_nest_under_their_parent(): void {
		$headings = array( $this->h( 2, 'Intro' ), $this->h( 2, 'Setup' ), $this->h( 3, 'Install' ), $this->h( 2, 'Use' ) );
		$result   = ( new ListBuilder() )->build( $headings, array( 2, 3, 4 ) );

		$this->assertSame( array( 'Intro', 'Setup', 'Use' ), $this->texts( $result['tree'] ) );
		$this->assertSame( array( 'Install' ), $this->texts( $result['tree'][1]['children'] ) );
		$this->assertSame( array(), $result['tree'][0]['children'] );
		$this->assertSame( 4, $result['listed'] );
		$this->assertSame( 4, $result['total'] );
	}

	public function test_levels_leave_out_other_levels(): void {
		$headings = array( $this->h( 2, 'A' ), $this->h( 3, 'B' ), $this->h( 4, 'C' ) );
		$builder  = new ListBuilder();

		$two_three = $builder->build( $headings, array( 2, 3 ) );
		$this->assertSame( array( 'A', 'B' ), array_merge( $this->texts( $two_three['tree'] ), $this->texts( $two_three['tree'][0]['children'] ) ) );
		$this->assertSame( 2, $two_three['listed'] );

		$two_only = $builder->build( $headings, array( 2 ) );
		$this->assertSame( array( 'A' ), $this->texts( $two_only['tree'] ) );
		$this->assertSame( array(), $two_only['tree'][0]['children'] );
	}

	public function test_skipped_level_nests_one_step_under_the_parent(): void {
		$result = ( new ListBuilder() )->build( array( $this->h( 2, 'Top' ), $this->h( 4, 'Deep' ) ), array( 2, 3, 4 ) );

		$this->assertSame( array( 'Top' ), $this->texts( $result['tree'] ) );
		$this->assertSame( array( 'Deep' ), $this->texts( $result['tree'][0]['children'] ) );
		$this->assertSame( array(), $result['tree'][0]['children'][0]['children'] );
	}

	public function test_first_heading_deeper_than_later_ones_gives_siblings(): void {
		$result = ( new ListBuilder() )->build( array( $this->h( 3, 'Deep first' ), $this->h( 2, 'Shallow' ) ), array( 2, 3 ) );

		$this->assertSame( array( 'Deep first', 'Shallow' ), $this->texts( $result['tree'] ) );
		$this->assertSame( array(), $result['tree'][0]['children'] );
		$this->assertSame( array(), $result['tree'][1]['children'] );
	}

	public function test_h1_is_listed_only_when_the_levels_filter_allows_it(): void {
		$headings = array( $this->h( 1, 'Title' ), $this->h( 2, 'Part' ) );
		$builder  = new ListBuilder();

		$default = $builder->build( $headings, array( 2, 3 ) );
		$this->assertSame( array( 'Part' ), $this->texts( $default['tree'] ) );

		$cb      = static fn() => array( 1, 2, 3 );
		add_filter( 'perftoc_levels', $cb );
		$allowed = $builder->build( $headings, array( 2, 3 ) );
		remove_filter( 'perftoc_levels', $cb );

		$this->assertSame( array( 'Title' ), $this->texts( $allowed['tree'] ) );
		$this->assertSame( array( 'Part' ), $this->texts( $allowed['tree'][0]['children'] ) );
		$this->assertSame( 2, $allowed['listed'] );
	}

	public function test_cap_keeps_the_first_hundred_in_document_order(): void {
		$headings = array();
		for ( $i = 1; $i <= 150; $i++ ) {
			$headings[] = $this->h( 2, "Item $i" );
		}
		$result = ( new ListBuilder() )->build( $headings, array( 2 ) );

		$this->assertSame( 100, $result['listed'] );
		$this->assertSame( 150, $result['total'] );
		$this->assertSame( 'Item 1', $result['tree'][0]['text'] );
		$this->assertSame( 'Item 100', $result['tree'][99]['text'] );
		$this->assertCount( 100, $result['tree'] );
	}

	public function test_cap_filter_sets_the_limit(): void {
		$headings = array();
		for ( $i = 1; $i <= 10; $i++ ) {
			$headings[] = $this->h( 2, "Item $i" );
		}
		$cb     = static fn() => 5;
		add_filter( 'perftoc_max_headings', $cb );
		$result = ( new ListBuilder() )->build( $headings, array( 2 ) );
		remove_filter( 'perftoc_max_headings', $cb );

		$this->assertSame( 5, $result['listed'] );
		$this->assertSame( 10, $result['total'] );
	}

	public function test_cap_is_at_least_one(): void {
		$cb     = static fn() => 0;
		add_filter( 'perftoc_max_headings', $cb );
		$result = ( new ListBuilder() )->build( array( $this->h( 2, 'Only' ) ), array( 2 ) );
		remove_filter( 'perftoc_max_headings', $cb );

		$this->assertSame( 1, $result['listed'] );
	}

	public function test_large_input_is_capped_without_nested_scans(): void {
		$headings = array();
		for ( $i = 1; $i <= 5000; $i++ ) {
			$headings[] = $this->h( 2 + ( $i % 2 ), "Heading $i" );
		}
		$result = ( new ListBuilder() )->build( $headings, array( 2, 3 ) );

		$this->assertSame( 100, $result['listed'] );
		$this->assertSame( 5000, $result['total'] );
	}

	public function test_empty_text_and_missing_id_are_left_out(): void {
		$headings = array(
			new Heading( 2, '', 'blank', 0 ),
			new Heading( 2, 'No id', null, 1 ),
			$this->h( 2, 'Kept' ),
		);

		$result = ( new ListBuilder() )->build( $headings, array( 2 ) );

		$this->assertSame( array( 'Kept' ), $this->texts( $result['tree'] ) );
		$this->assertSame( 1, $result['total'] );
	}

	public function test_empty_input_gives_empty_tree(): void {
		$result = ( new ListBuilder() )->build( array(), array( 2, 3 ) );

		$this->assertSame( array(), $result['tree'] );
		$this->assertSame( 0, $result['listed'] );
		$this->assertSame( 0, $result['total'] );
	}
}
