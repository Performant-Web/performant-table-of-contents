<?php
/**
 * ListRenderer inline style.
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents\Tests;

use Performant\TableOfContents\ListRenderer;
use WP_UnitTestCase;

/**
 * Covers ListRenderer::style (SPEC F5, §6 rule 3, §10).
 */
class StyleTest extends WP_UnitTestCase {

	public function test_offset_sets_scroll_margin(): void {
		$r = new ListRenderer();

		$this->assertStringContainsString( 'scroll-margin-top:80px', $r->style( array( 'offset' => 80 ) ) );
		$this->assertStringNotContainsString( 'scroll-margin-top', $r->style( array( 'offset' => 0 ) ) );
	}

	public function test_smooth_is_inside_reduced_motion_query(): void {
		$r = new ListRenderer();

		$this->assertStringContainsString( '@media (prefers-reduced-motion: no-preference){html{scroll-behavior:smooth}}', $r->style( array( 'smooth' => true ) ) );
		$this->assertStringNotContainsString( 'scroll-behavior', $r->style( array( 'smooth' => false ) ) );
	}

	public function test_small_and_scriptless(): void {
		$css = ( new ListRenderer() )->style(
			array(
				'offset' => 500,
				'smooth' => true,
			)
		);

		$this->assertLessThanOrEqual( 1536, strlen( $css ) );
		$this->assertStringNotContainsString( '<script', $css );
		$this->assertStringContainsString( '.perftoc-sr', $css );
	}
}
