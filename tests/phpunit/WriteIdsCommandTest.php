<?php
/**
 * WriteIdsCommand: wp perftoc write-ids (F13).
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents\Tests;

use Performant\TableOfContents\Block;
use Performant\TableOfContents\IdWriter;
use Performant\TableOfContents\Settings;
use Performant\TableOfContents\WriteIdsCommand;
use WP_UnitTestCase;

/**
 * Covers WriteIdsCommand::run() (SPEC §9 component 20, F13).
 */
class WriteIdsCommandTest extends WP_UnitTestCase {

	/**
	 * Saves seen, by post ID.
	 *
	 * @var array<int, int>
	 */
	private array $saves = array();

	/**
	 * Start with no type ticked, so inserts do not write ids themselves.
	 */
	public function set_up(): void {
		parent::set_up();
		Settings::reset();
		Settings::update( array( 'post_types' => array() ) );
		$this->saves = array();
	}

	/**
	 * Tick the post types.
	 *
	 * @param string[] $types Types.
	 */
	private function tick( array $types ): void {
		Settings::update( array( 'post_types' => $types ) );
	}

	/**
	 * Count saves per post.
	 */
	private function count_saves(): void {
		add_action(
			'save_post',
			function ( $id, $post ) {
				if ( 'revision' === $post->post_type ) {
					return;
				}
				$this->saves[ $id ] = ( $this->saves[ $id ] ?? 0 ) + 1;
			},
			10,
			2
		);
	}

	/**
	 * Make a post.
	 *
	 * @param string $content Content.
	 * @param string $type    Type.
	 */
	private function post( string $content, string $type = 'post' ): int {
		return self::factory()->post->create(
			array(
				'post_content' => $content,
				'post_type'    => $type,
				'post_title'   => 'T' . wp_rand(),
			)
		);
	}

	/**
	 * Dry run lists posts in ID order and saves nothing.
	 */
	public function test_dry_run(): void {
		$ids = array();
		foreach ( array( 'One', 'Two', 'Three' ) as $t ) {
			$ids[] = $this->post( "<h2>$t</h2><p>x</p>" );
		}
		$modified = get_post( $ids[0] )->post_modified;
		$this->tick( array( 'post' ) );
		$this->count_saves();
		$out = ( new WriteIdsCommand() )->run( false );
		$this->assertSame( 0, $out['exit'] );
		$this->assertSame( array(), $this->saves );
		foreach ( $ids as $i => $id ) {
			$this->assertStringStartsWith( $id . "\t", $out['lines'][ $i ] );
			$this->assertStringEndsWith( "\t1 id to write", $out['lines'][ $i ] );
			$this->assertStringNotContainsString( 'id=', get_post( $id )->post_content );
		}
		$this->assertSame( $modified, get_post( $ids[0] )->post_modified );
		$this->assertStringStartsWith( 'Dry run: 3 posts would get 3 ids.', $out['lines'][3] );
	}

	/**
	 * --yes saves each once with the ids IdWriter makes; keeps author ids; skips the rest.
	 */
	public function test_yes_writes_and_skips(): void {
		$old   = '<h2>Alpha</h2><h3 id="mine">Beta</h3>';
		$a     = $this->post( $old );
		$b     = $this->post( '<h2 id="x">Done</h2>' );
		$c     = $this->post( '<h2>Page</h2>', 'page' );
		$c_old = get_post( $c )->post_content;
		$this->tick( array( 'post' ) );
		$this->count_saves();
		$out = ( new WriteIdsCommand() )->run( true );
		$this->assertSame( 0, $out['exit'] );
		$this->assertSame( array( $a => 1 ), $this->saves );
		$this->assertSame( ( new IdWriter() )->write( $old ), get_post( $a )->post_content );
		$this->assertStringContainsString( 'id="mine"', get_post( $a )->post_content );
		$this->assertSame( $c_old, get_post( $c )->post_content );
		$this->assertSame( '<h2 id="x">Done</h2>', get_post( $b )->post_content );
		$this->assertSame( 'Wrote 1 id to 1 post.', end( $out['lines'] ) );
	}

	/**
	 * One id and one post read singular; more read plural, in the lines and the summary.
	 */
	public function test_plural_wording(): void {
		$this->post( '<h2>One</h2>' );
		$this->post( '<h2>Two</h2><h2>Three</h2>' );
		$this->tick( array( 'post' ) );
		$out = ( new WriteIdsCommand() )->run( false );
		$this->assertStringEndsWith( "\t1 id to write", $out['lines'][0] );
		$this->assertStringEndsWith( "\t2 ids to write", $out['lines'][1] );
		$this->assertSame(
			'Dry run: 2 posts would get 3 ids. Nothing was saved. Run again with --yes to write them.',
			end( $out['lines'] )
		);
		$out = ( new WriteIdsCommand() )->run( true );
		$this->assertSame( 'Wrote 3 ids to 2 posts.', end( $out['lines'] ) );
	}

	/**
	 * Only the id attributes change, with no current user (kses would strip).
	 */
	public function test_other_markup_untouched(): void {
		$old = "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">Head</h2>\n<!-- /wp:heading -->"
			. '<p><img src="a.png" alt="a"> <a href="https://example.org/">l</a></p>'
			. '<!-- wp:' . Block::NAME . " /-->\n"
			. '<iframe src="https://example.org/v"></iframe><p style="color:red">s</p>';
		$id  = $this->post( 'x' );
		// Stored raw, as an editor would have saved it, so kses on the write would show.
		$GLOBALS['wpdb']->update( $GLOBALS['wpdb']->posts, array( 'post_content' => $old ), array( 'ID' => $id ) );
		clean_post_cache( $id );
		$this->tick( array( 'post' ) );
		wp_set_current_user( 0 );
		( new WriteIdsCommand() )->run( true );
		$new = get_post( $id )->post_content;
		$this->assertNotSame( $old, $new );
		$this->assertSame( $old, preg_replace( '/ id="[^"]*"/', '', $new ) );
	}

	/**
	 * The two "nothing" states.
	 */
	public function test_nothing_states(): void {
		$this->post( '<h2>A</h2>' );
		$this->count_saves();
		$out = ( new WriteIdsCommand() )->run( true );
		$this->assertSame( array( 'No post type is ticked in Settings → Table of Contents. Nothing was written.' ), $out['lines'] );
		$this->assertSame( 0, $out['exit'] );
		$this->assertSame( array(), $this->saves );

		$this->tick( array( 'page' ) );
		$out = ( new WriteIdsCommand() )->run( true );
		$this->assertSame( array( 'No published post needs heading ids. Nothing was written.' ), $out['lines'] );
		$this->assertSame( 0, $out['exit'] );
	}

	/**
	 * A failed save is reported, the run goes on, exit is 1.
	 */
	public function test_failed_save(): void {
		$a = $this->post( '<h2>A</h2>' );
		$b = $this->post( '<h2>B</h2>' );
		$c = $this->post( '<h2>C</h2>' );
		$this->tick( array( 'post' ) );
		add_filter(
			'wp_insert_post_empty_content',
			static fn( $is_empty, $postarr ) => ( $postarr['ID'] ?? 0 ) === $b ? true : $is_empty,
			10,
			2
		);
		$out = ( new WriteIdsCommand() )->run( true );
		$this->assertSame( 1, $out['exit'] );
		$this->assertStringContainsString( "Post $b could not be saved: ", implode( "\n", $out['lines'] ) );
		$this->assertStringContainsString( 'id=', get_post( $a )->post_content );
		$this->assertStringContainsString( 'id=', get_post( $c )->post_content );
		$this->assertStringContainsString( '1 post could not be saved.', end( $out['lines'] ) );
	}

	/**
	 * More than one batch of 100.
	 */
	public function test_batching(): void {
		$ids = array();
		for ( $i = 0; $i < 150; $i++ ) {
			$ids[] = $this->post( '<h2>H</h2>' );
		}
		$this->tick( array( 'post' ) );
		( new WriteIdsCommand() )->run( true );
		foreach ( $ids as $id ) {
			$this->assertStringContainsString( 'id=', get_post( $id )->post_content );
		}
	}
}
