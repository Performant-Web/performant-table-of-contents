<?php
/**
 * AutoInsert: the automatic list marker.
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents\Tests;

use Performant\TableOfContents\Settings;
use WP_UnitTestCase;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- the_content is core's hook.

/**
 * Covers AutoInsert (SPEC §9 component 12, §12 F2).
 */
class AutoInsertTest extends WP_UnitTestCase {

	private const THREE = '<p>Hi</p><h2>One</h2><p>a</p><h2>Two</h2><p>b</p><h2>Three</h2>';

	/**
	 * Forget the settings read in this request so they don't leak into other tests.
	 */
	public function tear_down(): void {
		Settings::reset();
		parent::tear_down();
	}

	/**
	 * Tick post types and set the position.
	 *
	 * @param array $settings Overrides.
	 */
	private function configure( array $settings = array() ): void {
		Settings::update( array_merge( array( 'post_types' => array( 'post' ) ), $settings ) );
	}

	/**
	 * Single view of a new post, rendered as the loop does.
	 *
	 * @param string $content Content.
	 * @param array  $meta    Post meta.
	 */
	private function render( string $content, array $meta = array() ): string {
		$id = self::factory()->post->create(
			array(
				'post_content' => $content,
				'meta_input'   => $meta,
			)
		);
		$this->go_to( get_permalink( $id ) );
		$GLOBALS['wp_query']->in_the_loop = true;
		setup_postdata( get_post( $id ) );
		return apply_filters( 'the_content', $content );
	}

	/**
	 * Remove lists and ids so output compares with input.
	 *
	 * @param string $html Output.
	 */
	private function strip( string $html ): string {
		$html = preg_replace( '#<style data-perftoc-style>.*?</style>#s', '', $html );
		$html = preg_replace( '#<nav class="perftoc".*?</nav>#s', '', $html );
		return preg_replace( '/ id="[a-z-]+"/', '', $html );
	}

	/**
	 * F2 line 1.
	 */
	public function test_fresh_install_prints_nothing(): void {
		$this->assertStringNotContainsString( 'perftoc', $this->render( self::THREE . '<h2>Four</h2><h2>Five</h2>' ) );
	}

	/**
	 * F2 line 2.
	 */
	public function test_list_before_first_heading_with_minimum(): void {
		$this->configure();
		$html = $this->render( self::THREE );
		$this->assertMatchesRegularExpression( '#<p>Hi</p>\s*<style[^>]*>.*?</style><(nav|details)[^>]*perftoc.*?</\1>\s*<h2 id="one">One#s', $html );
		$two = '<h2>One</h2><p>a</p><h2>Two</h2>';
		$this->assertSame( trim( apply_filters( 'the_content', $two ) ), trim( $this->render( $two ) ) );
	}

	/**
	 * F2 line 3.
	 */
	public function test_not_on_index_or_archive_or_search_or_feed(): void {
		$this->configure();
		$id = self::factory()->post->create( array( 'post_content' => self::THREE ) );
		foreach ( array( home_url( '/' ), get_category_link( 1 ), home_url( '/?s=Hi' ), get_feed_link() ) as $url ) {
			$this->go_to( $url );
			$this->assertStringNotContainsString( 'perftoc', apply_filters( 'the_content', self::THREE ), $url );
		}
		$this->go_to( get_permalink( $id ) );
		$request  = new \WP_REST_Request( 'GET', '/wp/v2/posts/' . $id );
		$response = rest_do_request( $request );
		$this->assertStringNotContainsString( 'perftoc', wp_json_encode( $response->get_data() ) );
	}

	/**
	 * F2 line 4.
	 */
	public function test_one_list_with_block(): void {
		$this->configure();
		$html = $this->render( '<!-- wp:performant/table-of-contents /-->' . self::THREE );
		$this->assertSame( 1, preg_match_all( '#<nav class="perftoc"#', $html ) );
	}

	/**
	 * F2 line 5.
	 */
	public function test_opt_out(): void {
		$this->configure();
		$this->assertStringNotContainsString( 'perftoc', $this->render( self::THREE, array( '_perftoc_off' => '1' ) ) );
	}

	/**
	 * F2 line 6.
	 */
	public function test_top(): void {
		$this->configure( array( 'position' => 'top' ) );
		$html = $this->render( self::THREE );
		$this->assertMatchesRegularExpression( '#^\s*<style#', $html );
		$this->assertLessThan( strpos( $html, '<p>Hi</p>' ), strpos( $html, 'perftoc' ) );
	}

	/**
	 * A skipped first heading is not "first".
	 */
	public function test_skips_unlisted_first_heading(): void {
		$this->configure();
		$html = $this->render( '<nav><h2>Menu</h2></nav><h2 class="perftoc-skip">Skip</h2><h2>A</h2><h2>B</h2><h2>C</h2>' );
		$this->assertLessThan( strpos( $html, '<h2 id="a">' ), strpos( $html, 'class="perftoc' ) );
		$this->assertGreaterThan( strpos( $html, 'perftoc-skip' ), strpos( $html, 'class="perftoc"' ) );
	}

	/**
	 * §6 rule 2: only the list and ids differ.
	 */
	public function test_changes_only_list_and_ids(): void {
		$this->configure();
		$html = $this->render( self::THREE );
		$this->assertSame( trim( wpautop( self::THREE ) ), trim( $this->strip( $html ) ) );
	}

	/**
	 * SPEC §10: no extra queries once warm.
	 */
	public function test_no_extra_queries(): void {
		$this->configure();
		$id = self::factory()->post->create( array( 'post_content' => self::THREE ) );
		$this->go_to( get_permalink( $id ) );
		$view = function () use ( $id ) {
			global $wpdb;
			$GLOBALS['wp_query']->in_the_loop = true;
			setup_postdata( get_post( $id ) );
			$before = $wpdb->num_queries;
			apply_filters( 'the_content', self::THREE );
			return $wpdb->num_queries - $before;
		};
		$view();
		$with = $view();
		$this->assertSame( 0, $with );
	}
}
