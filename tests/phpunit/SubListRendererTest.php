<?php
/**
 * SubListRenderer and its wiring in ListRenderer.
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents\Tests;

use Performant\TableOfContents\ListRenderer;
use Performant\TableOfContents\SubListRenderer;
use WP_UnitTestCase;

/**
 * Covers SPEC F9.
 */
class SubListRendererTest extends WP_UnitTestCase {

	/**
	 * The F1 tree.
	 *
	 * @param string $setup Text of the parent.
	 * @return list<array<string, mixed>>
	 */
	private function tree( string $setup = 'Setup' ): array {
		$n = static fn( string $t, string $id, array $c = array() ) => array(
			'text'     => $t,
			'id'       => $id,
			'children' => $c,
		);
		return array( $n( 'Intro', 'intro' ), $n( $setup, 'setup', array( $n( 'Install', 'install' ) ) ) );
	}

	private function html( string $mode, array $args = array(), ?array $tree = null ): string {
		return ( new ListRenderer() )->render( $tree ?? $this->tree(), array_merge( array( 'sub_headings' => $mode ), $args ) );
	}

	public function test_off_and_unknown_are_the_v01_output(): void {
		$v01 = ( new ListRenderer() )->render( $this->tree(), array() );

		$this->assertSame( $v01, $this->html( 'off' ) );
		$this->assertSame( $v01, $this->html( 'sideways' ) );
		$this->assertStringNotContainsString( 'perftoc-sub', $v01 );
	}

	public function test_closed(): void {
		$html = $this->html( 'closed' );

		$this->assertStringContainsString( '<a href="#setup">Setup</a><details class="perftoc-sub"><summary><span class="perftoc-sr">Sections under Setup</span></summary><ul class="perftoc-list"><li><a href="#install">', $html );
		$this->assertSame( 1, substr_count( $html, 'perftoc-sub' ) );
	}

	public function test_open(): void {
		$this->assertStringContainsString( '<details class="perftoc-sub" open>', $this->html( 'open' ) );
	}

	public function test_flat_tree_has_none(): void {
		$tree = array(
			array(
				'text'     => 'A',
				'id'       => 'a',
				'children' => array(),
			),
		);

		$this->assertStringNotContainsString( 'perftoc-sub', $this->html( 'closed', array(), $tree ) );
	}

	public function test_nested_inside_list_details(): void {
		$html = $this->html( 'closed', array( 'collapsible' => true ) );

		$this->assertLessThan( strpos( $html, 'perftoc-sub' ), strpos( $html, 'perftoc-details' ) );
		$this->assertStringContainsString( '</details></li></ul></details>', $html );
	}

	public function test_summary_is_escaped(): void {
		$out = ( new SubListRenderer() )->render( '<b>&amp;', '<ul></ul>', 'closed' );

		$this->assertStringNotContainsString( '<b>', $out );
		$this->assertStringContainsString( 'Sections under &lt;b&gt;&amp;', $out );
	}
}
