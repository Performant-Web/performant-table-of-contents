<?php
/**
 * ListRenderer inline style.
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents\Tests;

use Performant\TableOfContents\ListRenderer;
use Performant\TableOfContents\Settings;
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

	public function test_defaults_equal_v01_string(): void {
		$this->assertSame(
			'<style data-perftoc-style>.perftoc-sr{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}</style>',
			( new ListRenderer() )->style( Settings::defaults() )
		);
	}

	public function test_all_options_stay_small(): void {
		$css = ( new ListRenderer() )->style(
			array(
				'offset'           => 80,
				'smooth'           => true,
				'sticky'           => true,
				'text_color'       => '#aabbcc',
				'link_color'       => '#aabbcc',
				'background_color' => '#aabbcc',
				'border_color'     => '#aabbcc',
				'max_width'        => '9999.999rem',
				'font_size'        => '9999.999rem',
			)
		);

		$this->assertLessThanOrEqual( 2560, strlen( $css ) );
		$this->assertStringContainsString( 'top:80px', $css );
	}

	public function test_filter_cannot_break_out(): void {
		$cb  = static fn() => 'x</style><script>';
		add_filter( 'perftoc_inline_style', $cb );
		$css = ( new ListRenderer() )->style( array() );
		remove_filter( 'perftoc_inline_style', $cb );

		$this->assertStringNotContainsString( '<script', $css );
		$this->assertSame( 1, substr_count( $css, '</style>' ) );
	}
}
