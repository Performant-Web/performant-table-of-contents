<?php
/**
 * IdWriter: stable heading ids on save.
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents\Tests;

use Performant\TableOfContents\Block;
use Performant\TableOfContents\IdWriter;
use Performant\TableOfContents\Settings;
use WP_UnitTestCase;

/**
 * Covers IdWriter (SPEC §9 component 7, §12 P6, F3).
 */
class IdWriterTest extends WP_UnitTestCase {

	/**
	 * Start from default settings.
	 */
	public function set_up(): void {
		parent::set_up();
		Settings::reset();
	}

	/**
	 * A Heading block.
	 *
	 * @param string $text Text.
	 * @param string $id   Optional id.
	 * @param int    $lvl  Level.
	 */
	private function heading( string $text, string $id = '', int $lvl = 2 ): string {
		$attr = 2 === $lvl ? '' : ' {"level":' . $lvl . '}';
		$idat = '' === $id ? '' : ' id="' . $id . '"';
		return "<!-- wp:heading$attr -->\n<h$lvl class=\"wp-block-heading\"$idat>$text</h$lvl>\n<!-- /wp:heading -->\n\n";
	}

	/**
	 * The block marker.
	 */
	private function toc(): string {
		return '<!-- wp:' . Block::NAME . " /-->\n\n";
	}

	/**
	 * Save and read back.
	 *
	 * @param string $content Content.
	 * @param array  $post    Extra fields.
	 */
	private function save( string $content, array $post = array() ): int {
		return self::factory()->post->create( array_merge( array( 'post_content' => $content ), $post ) );
	}

	/**
	 * Content of a post.
	 *
	 * @param int $id Post id.
	 */
	private function content( int $id ): string {
		return get_post( $id )->post_content;
	}

	/**
	 * Ids get written, and the editor reads them as anchors.
	 */
	public function test_writes_ids_for_block_post(): void {
		$id      = $this->save( $this->toc() . $this->heading( 'Notes' ) . $this->heading( 'Notes' ) );
		$content = $this->content( $id );
		$this->assertStringContainsString( 'id="notes"', $content );
		$this->assertStringContainsString( 'id="notes-2"', $content );
		$anchors = array();
		foreach ( parse_blocks( $content ) as $block ) {
			if ( 'core/heading' === $block['blockName'] ) {
				$anchors[] = preg_match( '/id="([^"]+)"/', $block['innerHTML'], $m ) ? $m[1] : '';
			}
		}
		$this->assertSame( array( 'notes', 'notes-2' ), $anchors );
	}

	/**
	 * Editing text keeps the id.
	 */
	public function test_edit_keeps_id(): void {
		$id = $this->save( $this->toc() . $this->heading( 'Setup' ) );
		$this->assertStringContainsString( 'id="setup"', $this->content( $id ) );
		wp_update_post(
			array(
				'ID'           => $id,
				'post_content' => str_replace( '>Setup<', '>Installation<', wp_slash( $this->content( $id ) ) ),
			)
		);
		$this->assertStringContainsString( 'id="setup">Installation<', $this->content( $id ) );
	}

	/**
	 * Author ids stay; later ids stay when an earlier heading goes.
	 */
	public function test_author_id_and_deleted_heading(): void {
		$id = $this->save( $this->toc() . $this->heading( 'Hi', 'faq-start' ) . $this->heading( 'Notes' ) . $this->heading( 'Notes' ) );
		$this->assertStringContainsString( 'id="faq-start"', $this->content( $id ) );
		$content = $this->content( $id );
		$content = preg_replace( '/<!-- wp:heading -->\s*<h2 id="notes"[^>]*>Notes<\/h2>\s*<!-- \/wp:heading -->\s*/', '', $content, 1 );
		wp_update_post(
			array(
				'ID'           => $id,
				'post_content' => wp_slash( $content ),
			)
		);
		$this->assertStringContainsString( 'id="notes-2"', $this->content( $id ) );
		$this->assertStringNotContainsString( 'id="notes"', $this->content( $id ) );
	}

	/**
	 * A clash with another element's id.
	 */
	public function test_clash_with_div(): void {
		$div = "<!-- wp:html -->\n<div id=\"intro\">x</div>\n<!-- /wp:html -->\n\n";
		$id  = $this->save( $this->toc() . $div . $this->heading( 'Intro' ) );
		$this->assertStringContainsString( 'id="intro-2"', $this->content( $id ) );
		$this->assertStringContainsString( '<div id="intro">x</div>', $this->content( $id ) );
	}

	/**
	 * Accents and symbols.
	 */
	public function test_unicode_and_fallback(): void {
		$id = $this->save( $this->toc() . $this->heading( 'Étapes' ) . $this->heading( '???' ) );
		$this->assertStringContainsString( 'id="étapes"', $this->content( $id ) );
		$this->assertStringContainsString( 'id="section"', $this->content( $id ) );
	}

	/**
	 * Revisions and auto-drafts are untouched.
	 */
	public function test_skips_revision_and_auto_draft(): void {
		$content = $this->toc() . $this->heading( 'Notes' );
		foreach ( array( 'revision', 'auto-draft' ) as $kind ) {
			$data = array(
				'post_type'    => 'revision' === $kind ? 'revision' : 'post',
				'post_status'  => 'auto-draft' === $kind ? 'auto-draft' : 'inherit',
				'post_content' => wp_slash( $content ),
			);
			$out  = ( new IdWriter() )->filter( $data );
			$this->assertSame( $data['post_content'], $out['post_content'], $kind );
		}
	}

	/**
	 * Autosave: needs its own process, the constant cannot be undefined.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_skips_autosave(): void {
		define( 'DOING_AUTOSAVE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- core's constant.
		$data = array(
			'post_type'    => 'post',
			'post_status'  => 'draft',
			'post_content' => wp_slash( $this->toc() . $this->heading( 'Notes' ) ),
		);
		$out  = ( new IdWriter() )->filter( $data );
		$this->assertSame( $data['post_content'], $out['post_content'] );
	}

	/**
	 * Unticked type with no block: byte-identical. Ticked: classic content gets ids.
	 */
	public function test_post_types_rule(): void {
		$html = '<h2>Notes</h2><p>x</p>';
		$id   = $this->save( $html );
		$this->assertSame( $html, $this->content( $id ) );

		Settings::update( array( 'post_types' => array( 'post' ) ) );
		$id = $this->save( $html );
		$this->assertSame( '<h2 id="notes">Notes</h2><p>x</p>', $this->content( $id ) );
	}

	/**
	 * Headings inside other blocks are not written.
	 */
	public function test_other_blocks_untouched(): void {
		$html = "<!-- wp:html -->\n<h2>Raw</h2>\n<!-- /wp:html -->\n\n";
		$base = $this->toc() . $html;
		$id   = $this->save( $base . $this->heading( 'Real' ) );
		$out  = $this->content( $id );
		$this->assertStringContainsString( '<h2>Raw</h2>', $out );
		$this->assertSame( $base . $this->heading( 'Real' ), preg_replace( '/ id="real"/', '', $out ) );
	}

	/**
	 * No extra queries.
	 */
	public function test_no_extra_queries(): void {
		global $wpdb;
		Settings::get();
		$content = $this->toc() . $this->heading( 'Notes' );
		$warm    = array(
			'post_title'   => 'a',
			'post_status'  => 'publish',
			'post_content' => $content,
		);
		wp_insert_post( $warm );

		$run  = function () use ( $wpdb, $content ) {
			$before = $wpdb->num_queries;
			wp_insert_post(
				array(
					'post_title'   => 'b',
					'post_status'  => 'publish',
					'post_content' => wp_slash( $content ),
				)
			);
			return $wpdb->num_queries - $before;
		};
		$with = $run();
		remove_filter( 'wp_insert_post_data', array( new IdWriter(), 'filter' ), 10 );
		// The class instance differs; remove every callback of ours.
		global $wp_filter;
		foreach ( $wp_filter['wp_insert_post_data']->callbacks[10] as $key => $cb ) {
			if ( is_array( $cb['function'] ) && $cb['function'][0] instanceof IdWriter ) {
				unset( $wp_filter['wp_insert_post_data']->callbacks[10][ $key ] );
			}
		}
		$without = $run();
		$this->assertLessThanOrEqual( $without, $with );
	}
}
