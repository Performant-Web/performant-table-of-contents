<?php
/**
 * Multisite: settings, heading ids and the opt-out stay per site.
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents\Tests;

use Performant\TableOfContents\Block;
use Performant\TableOfContents\PostOptOut;
use Performant\TableOfContents\Settings;
use WP_UnitTestCase;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- the_content is core's hook.

/**
 * Covers SPEC §11 (settings are per site) for the list, the ids and the opt-out.
 *
 * @group ms-required
 */
class MultisiteTest extends WP_UnitTestCase {

	private const THREE = '<p>Hi</p><h2>One</h2><p>a</p><h2>Two</h2><p>b</p><h2>Three</h2>';

	/**
	 * Forget the settings read in this request so they don't leak into other tests.
	 */
	public function tear_down(): void {
		Settings::reset();
		parent::tear_down();
	}

	/**
	 * Two sites: the current one and a new one. Skips on single site.
	 *
	 * @return int[]
	 */
	private function two_sites(): array {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Multisite only; runs in the multisite PHPUnit pass.' );
		}
		return array( get_current_blog_id(), self::factory()->blog->create() );
	}

	/**
	 * Run a callback on another site, then come back.
	 *
	 * @param int      $site     Site id.
	 * @param callable $callback Callback.
	 * @return mixed
	 */
	private function on( int $site, callable $callback ) {
		switch_to_blog( $site );
		try {
			return $callback();
		} finally {
			restore_current_blog();
		}
	}

	/**
	 * A published post on a site.
	 *
	 * @param int    $site    Site id.
	 * @param string $content Content.
	 * @param array  $meta    Post meta.
	 */
	private function post_on( int $site, string $content, array $meta = array() ): int {
		return $this->on(
			$site,
			fn() => self::factory()->post->create(
				array(
					'post_content' => $content,
					'meta_input'   => $meta,
				)
			)
		);
	}

	/**
	 * The_content for a post, rendered on its own site as the loop does.
	 *
	 * @param int $site Site id.
	 * @param int $post Post id.
	 */
	private function render_on( int $site, int $post ): string {
		return $this->on(
			$site,
			function () use ( $post ) {
				$this->go_to( get_permalink( $post ) );
				$GLOBALS['wp_query']->in_the_loop = true;
				setup_postdata( get_post( $post ) );

				$html                             = apply_filters( 'the_content', get_post_field( 'post_content', $post ) );
				$GLOBALS['wp_query']->in_the_loop = false;
				wp_reset_postdata();
				return $html;
			}
		);
	}

	/**
	 * Ticking Posts with minimum 2 on site 1 does not change site 2.
	 */
	public function test_list_settings_are_per_site(): void {
		list( $one, $two ) = $this->two_sites();
		$this->on(
			$one,
			fn() => Settings::update(
				array(
					'post_types'   => array( 'post' ),
					'min_headings' => 2,
				)
			)
		);
		$first  = $this->post_on( $one, self::THREE );
		$second = $this->post_on( $two, self::THREE );

		$this->assertStringContainsString( 'perftoc', $this->render_on( $one, $first ) );
		$this->assertStringNotContainsString( 'perftoc', $this->render_on( $two, $second ) );
		$this->assertSame( array(), $this->on( $two, fn() => Settings::get()['post_types'] ) );
	}

	/**
	 * A site created after network activation, never opened in admin, renders with the defaults.
	 */
	public function test_site_created_later_uses_defaults(): void {
		list( , $new ) = $this->two_sites();
		$this->assertFalse( $this->on( $new, fn() => get_option( Settings::OPTION ) ) );
		$this->assertSame( Settings::defaults(), $this->on( $new, fn() => Settings::get() ) );

		$content = '<!-- wp:' . Block::NAME . ' /-->' . "\n\n" . '<!-- wp:heading --><h2 class="wp-block-heading">One</h2><!-- /wp:heading -->' . "\n\n"
			. '<!-- wp:heading --><h2 class="wp-block-heading">Two</h2><!-- /wp:heading -->' . "\n\n"
			. '<!-- wp:heading --><h2 class="wp-block-heading">Three</h2><!-- /wp:heading -->';
		$post    = $this->post_on( $new, $content );

		$this->assertStringContainsString( 'perftoc', $this->render_on( $new, $post ) );
	}

	/**
	 * Ids are written into site 2's post with a TOC block; site 1's post with the same text is untouched.
	 */
	public function test_ids_written_on_site_two_only(): void {
		list( $one, $two ) = $this->two_sites();
		$heading           = '<!-- wp:heading --><h2 class="wp-block-heading">Notes</h2><!-- /wp:heading -->';
		$plain             = $this->post_on( $one, $heading );
		$with_toc          = $this->post_on( $two, '<!-- wp:' . Block::NAME . " /-->\n\n" . $heading );

		$this->assertStringNotContainsString( 'id="', $this->on( $one, fn() => get_post_field( 'post_content', $plain ) ) );
		$this->assertStringContainsString( 'id="notes"', $this->on( $two, fn() => get_post_field( 'post_content', $with_toc ) ) );
	}

	/**
	 * The opt-out on a site 1 post does not reach site 2's post with the same id number.
	 */
	public function test_opt_out_is_per_site(): void {
		list( $one, $two ) = $this->two_sites();
		foreach ( array( $one, $two ) as $site ) {
			$this->on(
				$site,
				fn() => Settings::update( array( 'post_types' => array( 'post' ) ) )
			);
		}
		$opted_out = $this->post_on( $one, self::THREE, array( PostOptOut::META => '1' ) );

		// Same id number on site 2, without the meta; import_id asks for the id.
		$same_id = $this->on(
			$two,
			fn() => wp_insert_post(
				array(
					'import_id'    => $opted_out,
					'post_title'   => 'Same id',
					'post_content' => self::THREE,
					'post_status'  => 'publish',
				)
			)
		);
		$this->assertSame( $opted_out, $same_id );

		$this->assertStringNotContainsString( 'perftoc', $this->render_on( $one, $opted_out ) );
		$this->assertStringContainsString( 'perftoc', $this->render_on( $two, $same_id ) );
	}
}
