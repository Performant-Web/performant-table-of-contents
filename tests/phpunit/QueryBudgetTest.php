<?php
/**
 * The query budget (SPEC §10): a page that prints a list reads `perftoc_settings` once; a page without one reads nothing.
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents\Tests;

use Performant\TableOfContents\Settings;
use Performant\TableOfContents\Shortcode;
use WP_UnitTestCase;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- the_content is core's hook.

/**
 * Records every SQL string the_content runs on a cold request, so the budget is counted, not remembered.
 */
class QueryBudgetTest extends WP_UnitTestCase {

	private const BODY = '<h2>One</h2><p>x</p><h2>Two</h2><p>x</p><h2>Three</h2><p>x</p>';

	/**
	 * Render a post's content as the front end would, with the settings cache cold, and return the SQL it ran.
	 *
	 * @param string $content Post content (already HTML).
	 * @return string[] The SQL strings, in order.
	 */
	private function queries_for( string $content ): array {
		$id = self::factory()->post->create( array( 'post_content' => $content ) );
		$this->go_to( get_permalink( $id ) );
		setup_postdata( get_post( $id ) );

		Settings::reset();
		wp_cache_delete( Settings::OPTION, 'options' );

		$seen   = array();
		$record = static function ( $sql ) use ( &$seen ) {
			$seen[] = $sql;
			return $sql;
		};
		add_filter( 'query', $record );
		apply_filters( 'the_content', $content );
		remove_filter( 'query', $record );

		return $seen;
	}

	/**
	 * A page that prints a list adds exactly one query, and it is the settings read.
	 */
	public function test_page_with_a_list_reads_the_settings_option_once(): void {
		$queries = $this->queries_for( Shortcode::marker( 'placed', array() ) . self::BODY );

		$this->assertCount( 1, $queries, "Queries run:\n" . implode( "\n", $queries ) );
		$this->assertStringContainsString( "option_name = '" . Settings::OPTION . "'", $queries[0] );
	}

	/**
	 * A page without a marker adds no query at all.
	 */
	public function test_page_without_a_list_adds_no_query(): void {
		$queries = $this->queries_for( self::BODY );

		$this->assertSame( array(), $queries, "Queries run:\n" . implode( "\n", $queries ) );
	}
}
