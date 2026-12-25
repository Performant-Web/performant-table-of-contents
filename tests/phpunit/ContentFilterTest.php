<?php
/**
 * ContentFilter: markers to lists, ids for this view only.
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents\Tests;

use Performant\TableOfContents\Shortcode;
use WP_UnitTestCase;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- the_content is core's hook.

/**
 * Covers ContentFilter (SPEC §9 component 13, §12 P1, F1, F2, F3, F6).
 */
class ContentFilterTest extends WP_UnitTestCase {

	private const BODY = '<h2>Intro</h2><p><a href="/x"><img src="/a.png" alt=""></a></p><button>Go</button><h2 id="faq-start">FAQ</h2><h3>More</h3>';

	/**
	 * Go to a new post and render content as it.
	 *
	 * @param string $content Post content (already HTML).
	 * @param array  $post    Extra post fields.
	 */
	private function render( string $content, array $post = array() ): string {
		$id = self::factory()->post->create( array_merge( array( 'post_content' => $content ), $post ) );
		$this->go_to( get_permalink( $id ) );
		setup_postdata( get_post( $id ) );
		return apply_filters( 'the_content', $content );
	}

	/**
	 * A placed marker.
	 *
	 * @param array $args List args.
	 */
	private function placed( array $args = array() ): string {
		return Shortcode::marker( 'placed', $args );
	}

	/**
	 * P1: only ids and the list differ.
	 */
	public function test_changes_only_ids_and_marker(): void {
		$html = $this->render( $this->placed() . self::BODY );
		$out  = preg_replace( '#<style data-perftoc-style>.*?</style><nav class="perftoc".*?</nav>#s', '', $html );
		$out  = str_replace( array( ' id="intro"', ' id="more"' ), '', $out );
		$this->assertSame( trim( apply_filters( 'the_content', self::BODY ) ), trim( $out ) );
		$this->assertStringContainsString( 'id="faq-start"', $html );
		$this->assertStringContainsString( 'href="#faq-start"', $html );
	}

	/**
	 * Two lists share ids; the style is printed once.
	 */
	public function test_two_markers(): void {
		$html = $this->render( $this->placed() . self::BODY . $this->placed() );
		$this->assertSame( 2, substr_count( $html, '<nav class="perftoc"' ) );
		$this->assertSame( 1, substr_count( $html, '<style data-perftoc-style>' ) );
		$this->assertSame( 2, substr_count( $html, 'href="#intro"' ) );
	}

	/**
	 * Fast path: untouched and no queries.
	 */
	public function test_no_marker_is_untouched_and_free(): void {
		global $wpdb;
		$content = '<h2>Intro</h2><p>x</p>';
		$before  = $wpdb->num_queries;
		$this->assertSame( $content, ( new \Performant\TableOfContents\ContentFilter() )->filter( $content ) );
		$this->assertSame( $before, $wpdb->num_queries );
	}

	/**
	 * One heading prints; none prints nothing.
	 */
	public function test_one_heading_and_none(): void {
		$this->assertStringContainsString( '<nav class="perftoc"', $this->render( $this->placed() . '<h2>Only</h2>' ) );
		$html = $this->render( $this->placed() . '<p>nothing</p>' );
		$this->assertStringNotContainsString( 'perftoc', $html );
		$this->assertStringNotContainsString( '<nav', $html );
	}

	/**
	 * Auto next to placed: one list. Auto below min_headings: nothing.
	 */
	public function test_auto_markers(): void {
		$html = $this->render( Shortcode::marker( 'auto', array() ) . $this->placed() . self::BODY );
		$this->assertSame( 1, substr_count( $html, '<nav class="perftoc"' ) );

		add_filter( 'perftoc_should_print', '__return_true' );
		$html = $this->render( Shortcode::marker( 'auto', array() ) . '<h2>A</h2><h2>B</h2>' );
		remove_filter( 'perftoc_should_print', '__return_true' );
		$this->assertStringNotContainsString( '<nav', $html );
	}

	/**
	 * Feeds get no list and no marker.
	 */
	public function test_feed(): void {
		$id = self::factory()->post->create();
		$this->go_to( get_feed_link() );
		$this->assertTrue( is_feed() );
		$html = apply_filters( 'the_content', $this->placed() . self::BODY );
		$this->assertStringNotContainsString( '<nav', $html );
		$this->assertStringNotContainsString( 'perftoc:', $html );
		$this->assertStringNotContainsString( 'id="intro"', $html );
		unset( $id );
	}

	/**
	 * Paginated: page 2's list holds page 2's headings only.
	 */
	public function test_paginated_post(): void {
		$id = self::factory()->post->create( array( 'post_content' => "<h2>One</h2>\n<!--nextpage-->\n[perftoc]<h2>Two</h2>" ) );
		$this->go_to( add_query_arg( 'page', 2, get_permalink( $id ) ) );
		the_post();
		$html = apply_filters( 'the_content', get_the_content() );
		$this->assertStringContainsString( 'href="#two"', $html );
		$this->assertStringNotContainsString( 'href="#one"', $html );
	}

	/**
	 * Viewing never writes.
	 */
	public function test_view_does_not_write(): void {
		$content = '[perftoc]<h2>Intro</h2>';
		$id      = self::factory()->post->create( array( 'post_content' => $content ) );
		$this->go_to( get_permalink( $id ) );
		setup_postdata( get_post( $id ) );
		apply_filters( 'the_content', $content );
		clean_post_cache( $id );
		$this->assertSame( $content, get_post( $id )->post_content );
	}
}
