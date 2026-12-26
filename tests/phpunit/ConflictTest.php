<?php
/**
 * Simulated conflicts: id-adding plugins, builders, page caches, classic content.
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents\Tests;

use Performant\TableOfContents\Settings;
use Performant\TableOfContents\Shortcode;
use WP_UnitTestCase;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- the_content is core's hook.

/**
 * Covers SPEC §11 (runs alongside), §15 Q1 and Q3, §6 rules 2 and 4, §7.
 * The named plugins are simulated with test-only callbacks; the real ones are tried at the release gate.
 */
class ConflictTest extends WP_UnitTestCase {

	private const BODY = '<h2>Intro</h2><p>a</p><h2>Second</h2><p>b</p><h2>Third</h2>';

	/**
	 * Callbacks added by a test: array of array( hook, callback, priority ).
	 *
	 * @var array
	 */
	private array $added = array();

	/**
	 * Start from default settings.
	 */
	public function set_up(): void {
		parent::set_up();
		Settings::reset();
	}

	/**
	 * Remove every test-only callback.
	 */
	public function tear_down(): void {
		foreach ( $this->added as $a ) {
			remove_filter( $a[0], $a[1], $a[2] );
		}
		$this->added = array();
		Settings::reset();
		parent::tear_down();
	}

	/**
	 * Add a test-only filter, removed in tear_down().
	 *
	 * @param callable $cb       Callback.
	 * @param int      $priority Priority.
	 */
	private function on_content( callable $cb, int $priority ): void {
		add_filter( 'the_content', $cb, $priority );
		$this->added[] = array( 'the_content', $cb, $priority );
	}

	/**
	 * Render content as a new post's page.
	 *
	 * @param string $content Content.
	 */
	private function render( string $content ): string {
		$id = self::factory()->post->create( array( 'post_content' => $content ) );
		$this->go_to( get_permalink( $id ) );
		setup_postdata( get_post( $id ) );
		return apply_filters( 'the_content', $content );
	}

	/**
	 * A placed marker.
	 */
	private function placed(): string {
		return Shortcode::marker( 'placed', array() );
	}

	/**
	 * The list's HTML.
	 *
	 * @param string $html Page HTML.
	 */
	private function list_html( string $html ): string {
		return preg_match( '#<nav class="perftoc".*?</nav>#s', $html, $m ) ? $m[0] : '';
	}

	/**
	 * An id added before us is linked and kept (§6 rule 4).
	 */
	public function test_id_added_before_us_is_kept(): void {
		$this->on_content(
			static function ( $c ) {
				return preg_replace( '/<h2>Second/', '<h2 id="yoast-x">Second', $c, 1 );
			},
			20
		);
		$html = $this->render( $this->placed() . self::BODY );
		$this->assertStringContainsString( 'href="#yoast-x"', $html );
		$this->assertStringContainsString( '<h2 id="yoast-x">Second', $html );
		$this->assertStringNotContainsString( 'id="second"', $html );
	}

	/**
	 * A filter after us that rewrites nothing leaves our ids.
	 */
	public function test_filter_after_us_leaves_our_ids(): void {
		$this->on_content(
			static function ( $c ) {
				return $c;
			},
			999
		);
		$html = $this->render( $this->placed() . self::BODY );
		$this->assertStringContainsString( '<h2 id="second">Second', $html );
		$this->assertStringContainsString( 'href="#second"', $html );
	}

	/**
	 * A builder that uses the_content: listed, wrapper byte-identical (§6 rule 2).
	 */
	public function test_builder_markup_listed_and_untouched(): void {
		$wrapper = '<div class="elementor-widget-container">';
		$body    = $wrapper . '<h2>Intro</h2></div>' . $wrapper . '<h2>Second</h2></div>';
		$html    = $this->render( $this->placed() . $body );
		$this->assertStringContainsString( 'href="#intro"', $html );
		$this->assertStringContainsString( 'href="#second"', $html );
		$this->assertSame( 2, substr_count( $html, $wrapper ) );
		// Core's own formatting (wpautop) is the baseline; only the ids may differ from it.
		$baseline = apply_filters( 'the_content', $body );
		$page     = trim( str_replace( array( ' id="intro"', ' id="second"' ), '', preg_replace( '#^.*?</nav>#s', '', $html ) ) );
		$this->assertSame( trim( $baseline ), $page );
	}

	/**
	 * Headings printed after our filter are not listed; nothing prints when no other heading exists (§7).
	 */
	public function test_late_builder_headings_not_listed(): void {
		$this->on_content(
			static function ( $c ) {
				return $c . '<h2>Builder heading</h2>';
			},
			1000
		);
		$html = $this->render( $this->placed() . self::BODY );
		$this->assertStringNotContainsString( 'Builder heading</a>', $html );
		$this->assertStringContainsString( '<h2>Builder heading</h2>', $html );

		$only = $this->render( $this->placed() . '<p>No headings</p>' );
		$this->assertStringNotContainsString( '<nav', $only );
		$this->assertStringNotContainsString( 'perftoc', str_replace( 'data-perftoc', '', $only ) );
	}

	/**
	 * Page cache: same list for repeated renders and for different users (§11).
	 */
	public function test_output_varies_only_by_post(): void {
		$id = self::factory()->post->create( array( 'post_content' => $this->placed() . self::BODY ) );
		$this->go_to( get_permalink( $id ) );
		setup_postdata( get_post( $id ) );
		$content = get_post( $id )->post_content;

		$first  = apply_filters( 'the_content', $content );
		$second = apply_filters( 'the_content', $content );
		$this->assertNotSame( '', $this->list_html( $first ) );
		$this->assertSame( $first, $second );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$admin = apply_filters( 'the_content', $content );
		wp_set_current_user( 0 );
		$guest = apply_filters( 'the_content', $content );
		$this->assertSame( $admin, $guest );
		$this->assertSame( $first, $guest );
	}

	/**
	 * Classic Editor content in a ticked post type gets ids on save (§15 Q1, §9 row 7).
	 */
	public function test_classic_content_gets_ids_on_save(): void {
		Settings::update( array( 'post_types' => array( 'post' ) ) ); // SPEC §9 row 7: a block, or a ticked type.
		$id = self::factory()->post->create( array( 'post_content' => 'x' ) );
		wp_update_post(
			array(
				'ID'           => $id,
				'post_content' => wp_slash( "[perftoc]\n\n<h2>Setup</h2>\n<p>Text</p>\n<h2>Usage</h2>" ),
			)
		);
		$content = get_post( $id )->post_content;
		$this->assertStringContainsString( '<h2 id="setup">Setup</h2>', $content );
		$this->assertStringContainsString( '<h2 id="usage">Usage</h2>', $content );
		$this->assertStringContainsString( '<p>Text</p>', $content );
	}
}
