<?php
/**
 * Shortcode: [perftoc] printed through the_content.
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents\Tests;

use WP_UnitTestCase;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- the_content is core's hook.

/**
 * Covers Shortcode (SPEC §9 component 11, F1).
 */
class ShortcodeTest extends WP_UnitTestCase {

	private const BODY = "<h2>Intro</h2>\n<p>a</p>\n<h2>Setup</h2>\n<h3>Install</h3>\n<h2>Use</h2>";

	/**
	 * Render content as the single post.
	 *
	 * @param string $content Post content.
	 */
	private function render( string $content ): string {
		$id = self::factory()->post->create( array( 'post_content' => $content ) );
		$this->go_to( get_permalink( $id ) );
		setup_postdata( get_post( $id ) );
		return apply_filters( 'the_content', $content );
	}

	/**
	 * F1: one nested list whose links match ids now on the headings.
	 */
	public function test_prints_the_list_with_matching_ids(): void {
		$html = $this->render( "[perftoc]\n\n" . self::BODY );
		$this->assertSame( 1, substr_count( $html, '<nav class="perftoc"' ) );
		foreach ( array( 'intro', 'setup', 'install', 'use' ) as $id ) {
			$this->assertStringContainsString( 'href="#' . $id . '"', $html );
			$this->assertMatchesRegularExpression( '/<h[23] id="' . $id . '"/', $html );
		}
		$this->assertStringNotContainsString( '<p><nav', $html );
		$this->assertStringNotContainsString( 'perftoc:', $html );
	}

	/**
	 * Attributes: levels, title, collapsible; unknown ones ignored.
	 */
	public function test_attributes(): void {
		$html = $this->render( '[perftoc levels="2" title="" collapsible="no" bogus="x"]' . self::BODY );
		$this->assertStringNotContainsString( 'href="#install"', $html );
		$this->assertStringNotContainsString( 'perftoc-title', $html );
		$this->assertStringNotContainsString( '<details', $html );
		$this->assertStringContainsString( '<nav class="perftoc"', $html );
	}

	/**
	 * F9 and F10: subheadings and sticky, with the block's names (lower-cased by WordPress).
	 */
	public function test_subheadings_and_sticky_attributes(): void {
		$html = $this->render( '[perftoc subheadings="closed" sticky="on"]' . self::BODY );
		$this->assertMatchesRegularExpression( '/<details class="perftoc-sub"(?![^>]*\bopen\b)/', $html );
		$this->assertStringContainsString( '<nav class="perftoc perftoc-sticky"', $html );

		$html = $this->render( '[perftoc subHeadings="open"]' . self::BODY );
		$this->assertMatchesRegularExpression( '/<details class="perftoc-sub" open>/', $html );

		$html = $this->render( '[perftoc sticky="sideways"]' . self::BODY );
		$this->assertStringNotContainsString( 'perftoc-sticky', $html );
	}
}
