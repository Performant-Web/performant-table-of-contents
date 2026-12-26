<?php
/**
 * HeadingScanner: headings and ids from HTML.
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents\Tests;

use Performant\TableOfContents\Heading;
use Performant\TableOfContents\HeadingScanner;
use WP_UnitTestCase;

/**
 * Covers HeadingScanner (SPEC §6 rule 2, F1, F6).
 */
class HeadingScannerTest extends WP_UnitTestCase {

	/**
	 * Read a fixture file.
	 *
	 * @param string $name File name without extension.
	 */
	private function fixture( string $name ): string {
		$path = __DIR__ . '/fixtures/headings/' . $name . '.html';
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local fixture.
		return (string) file_get_contents( $path );
	}

	/**
	 * Texts of the headings found.
	 *
	 * @param string $html HTML to scan.
	 * @return list<string>
	 */
	private function texts( string $html ): array {
		$result = ( new HeadingScanner() )->scan( $html );
		return array_map( static fn( Heading $h ) => $h->text, $result['headings'] );
	}

	public function test_f1_fixture_in_document_order(): void {
		$result = ( new HeadingScanner() )->scan( $this->fixture( 'f1' ) );
		$this->assertSame( array( 'Intro', 'Setup', 'Install', 'Use' ), array_map( static fn( $h ) => $h->text, $result['headings'] ) );
		$this->assertSame( array( 2, 2, 3, 2 ), array_map( static fn( $h ) => $h->level, $result['headings'] ) );
		$this->assertSame( array( 0, 1, 2, 3 ), array_map( static fn( $h ) => $h->index, $result['headings'] ) );
	}

	public function test_skip_class_is_left_out(): void {
		$this->assertSame( array( 'Keep' ), $this->texts( '<h2 class="a perftoc-skip">Hide</h2><h2>Keep</h2>' ) );
	}

	public function test_skip_filter_is_left_out(): void {
		$cb = static fn( $skip, Heading $h ) => 'Hide' === $h->text ? true : $skip;
		add_filter( 'perftoc_skip_heading', $cb, 10, 2 );
		$this->assertSame( array( 'Keep' ), $this->texts( '<h2>Hide</h2><h2>Keep</h2>' ) );
		remove_filter( 'perftoc_skip_heading', $cb, 10 );
	}

	public function test_excluded_containers_hide_their_headings(): void {
		$this->assertSame( array( 'After nav', 'After all' ), $this->texts( $this->fixture( 'excluded' ) ) );
	}

	public function test_block_shortcode_and_custom_html_headings_are_returned(): void {
		$this->assertSame( array( 'Reusable', 'From shortcode', 'Custom HTML' ), $this->texts( $this->fixture( 'blocks' ) ) );
	}

	public function test_text_is_plain(): void {
		$html = '<h2>Read <a href="/x">this</a> <img src="a.png" alt="A"> &amp; more&nbsp;now</h2>';
		$this->assertSame( array( 'Read this & more now' ), $this->texts( $html ) );
	}

	public function test_nbsp_entities_become_one_ordinary_space(): void {
		$this->assertSame( array( 'A B', 'C D' ), $this->texts( '<h2>A&nbsp;B</h2><h2>C&#160;D</h2>' ) );
	}

	public function test_amp_entity_is_decoded(): void {
		$this->assertSame( array( 'Q & A' ), $this->texts( '<h2>Q &amp; A</h2>' ) );
	}

	public function test_skip_class_is_a_whole_token_not_a_substring(): void {
		$html = '<h2 class="perftoc-skip-me">Listed</h2><h2 class="x perftoc-skip">Hidden</h2>';
		$this->assertSame( array( 'Listed' ), $this->texts( $html ) );
	}

	public function test_image_only_heading_has_empty_text(): void {
		$this->assertSame( array( '' ), $this->texts( '<h2><img src="a.png" alt="A"></h2>' ) );
	}

	public function test_existing_ids(): void {
		$result = ( new HeadingScanner() )->scan( $this->fixture( 'ids' ) );
		$this->assertSame( 'faq-start', $result['headings'][0]->id );
		$this->assertNull( $result['headings'][1]->id );
		$this->assertEqualsCanonicalizing( array( 'notes', 'faq-start' ), $result['ids'] );
	}

	public function test_empty_and_headingless_input(): void {
		$scanner = new HeadingScanner();
		$empty   = array(
			'headings' => array(),
			'ids'      => array(),
		);
		$this->assertSame( $empty, $scanner->scan( '' ) );
		$this->assertSame( $empty, $scanner->scan( '<p>No headings</p>' ) );
	}

	public function test_unclosed_aside_hides_the_rest_without_error(): void {
		$this->assertSame( array( 'Before' ), $this->texts( $this->fixture( 'unclosed' ) ) );
	}

	public function test_input_is_not_modified(): void {
		$html = $this->fixture( 'ids' );
		$copy = $html;
		$out  = ( new HeadingScanner() )->scan( $html );
		$this->assertSame( $copy, $html );
		$this->assertStringNotContainsString( '<', wp_json_encode( $out ) );
	}
}
