<?php
/**
 * ListRenderer: escaped nav/details list.
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents\Tests;

use Performant\TableOfContents\ListRenderer;
use WP_UnitTestCase;

/**
 * Covers ListRenderer (SPEC §9 component 9, F1, F4, §13 Output).
 */
class ListRendererTest extends WP_UnitTestCase {

	/**
	 * The F1 tree.
	 *
	 * @return list<array<string, mixed>>
	 */
	private function tree(): array {
		$n = static fn( string $t, string $id, array $c = array() ) => array(
			'text'     => $t,
			'id'       => $id,
			'children' => $c,
		);
		return array( $n( 'Intro', 'intro' ), $n( 'Setup', 'setup', array( $n( 'Install', 'install' ) ) ), $n( 'Use', 'use' ) );
	}

	public function test_f1_tree_renders_open_details_with_links(): void {
		$html = ( new ListRenderer() )->render( $this->tree(), array( 'title' => 'Contents' ) );

		$this->assertStringContainsString( '<details class="perftoc-details" open>', $html );
		foreach ( array( 'intro', 'setup', 'install', 'use' ) as $id ) {
			$this->assertStringContainsString( 'href="#' . $id . '"', $html );
		}
		$this->assertMatchesRegularExpression( '~Setup</a><ul class="perftoc-list"><li><a href="#install">~', $html );
		$this->assertStringNotContainsString( '<script', $html );
	}

	public function test_collapsed_and_not_collapsible(): void {
		$r = new ListRenderer();

		$this->assertStringNotContainsString( ' open', $r->render( $this->tree(), array( 'collapsed' => true ) ) );

		$html = $r->render( $this->tree(), array( 'collapsible' => false ) );
		$this->assertStringNotContainsString( '<details', $html );
		$this->assertStringContainsString( '<nav class="perftoc"', $html );
		$this->assertStringContainsString( '<p class="perftoc-title">Contents</p>', $html );
	}

	public function test_empty_and_null_titles(): void {
		$r = new ListRenderer();

		$bare = array(
			'title'       => '',
			'collapsible' => false,
		);
		$this->assertStringNotContainsString( 'perftoc-title', $r->render( $this->tree(), $bare ) );
		$this->assertStringContainsString( '<span class="perftoc-sr">Contents</span>', $r->render( $this->tree(), array( 'title' => '' ) ) );
		$this->assertStringContainsString( '>Contents</summary>', $r->render( $this->tree(), array( 'title' => null ) ) );
	}

	public function test_ordered_uses_ol_at_every_level(): void {
		$html = ( new ListRenderer() )->render( $this->tree(), array( 'ordered' => true ) );

		$this->assertSame( 2, substr_count( $html, '<ol ' ) );
		$this->assertStringNotContainsString( '<ul', $html );
	}

	public function test_text_and_ids_are_escaped(): void {
		$tree = array(
			array(
				'text'     => '<script>alert(1)</script> & "x"',
				'id'       => 'a"onclick="x',
				'children' => array(),
			),
		);
		$html = ( new ListRenderer() )->render( $tree, array() );

		$this->assertStringNotContainsString( '<script', $html );
		$this->assertStringContainsString( '&lt;script&gt;', $html );
		$this->assertStringNotContainsString( 'href="#a"onclick', $html );
	}

	public function test_empty_tree_and_filter(): void {
		$r = new ListRenderer();
		$this->assertSame( '', $r->render( array(), array() ) );

		add_filter( 'perftoc_list_html', static fn() => '<p>custom</p>' );
		$this->assertSame( '<p>custom</p>', $r->render( $this->tree(), array() ) );
	}
}
