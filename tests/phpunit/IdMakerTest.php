<?php
/**
 * IdMaker: unique, language-friendly heading ids (SPEC §9 component 6, F3).
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents\Tests;

use Performant\TableOfContents\IdMaker;
use WP_UnitTestCase;

/**
 * Covers IdMaker (SPEC §9 component 6, F3, P6).
 */
class IdMakerTest extends WP_UnitTestCase {

	/**
	 * Make ids for headings in order, adding each to the used set as the caller would.
	 *
	 * @param string[] $texts Heading texts in document order.
	 * @return string[]
	 */
	private function make_all( array $texts ): array {
		$maker = new IdMaker();
		$used  = array();
		$ids   = array();
		foreach ( $texts as $text ) {
			$id     = $maker->make( $text, $used );
			$used[] = $id;
			$ids[]  = $id;
		}
		return $ids;
	}

	public function test_repeated_heading_gets_numbered_suffix(): void {
		$this->assertSame( array( 'notes', 'notes-2' ), $this->make_all( array( 'Notes', 'Notes' ) ) );
		$this->assertSame( 'notes-3', ( new IdMaker() )->make( 'Notes', array( 'notes', 'notes-2' ) ) );
	}

	public function test_non_heading_ids_count_as_used(): void {
		$this->assertSame( 'setup', ( new IdMaker() )->make( 'Setup', array( 'notes' ) ) );
		$this->assertSame( 'notes-2', ( new IdMaker() )->make( 'Notes', array( 'notes' ) ) );
	}

	public function test_letters_are_kept_and_lower_cased(): void {
		$maker = new IdMaker();
		$this->assertSame( 'étapes', $maker->make( 'Étapes', array() ) );
		$this->assertSame( 'βήματα', $maker->make( 'Βήματα', array() ) );
		$this->assertSame( '設定', $maker->make( '設定', array() ) );
		$this->assertSame( 'hello-world', $maker->make( 'Hello, World!', array() ) );
	}

	public function test_empty_result_falls_back_to_section(): void {
		$this->assertSame( array( 'section', 'section-2', 'section-3' ), $this->make_all( array( '★★★', '🙂', '🙂' ) ) );
	}

	public function test_long_text_is_cut_to_80_characters_on_a_character_boundary(): void {
		$maker = new IdMaker();
		$long  = str_repeat( 'é', 120 );
		$id    = $maker->make( $long, array() );
		$this->assertLessThanOrEqual( 80, mb_strlen( $id ) );
		$this->assertTrue( mb_check_encoding( $id, 'UTF-8' ) );

		$suffixed = $maker->make( $long, array( $id ) );
		$this->assertLessThanOrEqual( 80, mb_strlen( $suffixed ) );
		$this->assertStringEndsWith( '-2', $suffixed );
	}

	public function test_perftoc_heading_id_filter_is_cleaned(): void {
		$cb = static fn() => 'My Id!';
		add_filter( 'perftoc_heading_id', $cb );
		$this->assertSame( 'my-id', ( new IdMaker() )->make( 'Anything', array() ) );
		remove_filter( 'perftoc_heading_id', $cb );
	}

	public function test_empty_filter_result_uses_the_made_id(): void {
		$cb = static fn() => '';
		add_filter( 'perftoc_heading_id', $cb );
		$this->assertSame( 'anything', ( new IdMaker() )->make( 'Anything', array() ) );
		remove_filter( 'perftoc_heading_id', $cb );
	}
}
