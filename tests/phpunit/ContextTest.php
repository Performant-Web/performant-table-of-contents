<?php
/**
 * Context: where a list may print.
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents\Tests;

use Performant\TableOfContents\Context;
use Performant\TableOfContents\Settings;
use WP_Post;
use WP_Query;
use WP_UnitTestCase;

/**
 * Covers Context (SPEC §6 rule 1, F2).
 */
class ContextTest extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		delete_option( Settings::OPTION );
		Settings::reset();
	}

	/**
	 * Run $check inside the main loop of $url and return what it returned.
	 *
	 * @param string   $url   Page to load.
	 * @param callable $check Returns the value to test.
	 * @return mixed
	 */
	private function in_main_loop( string $url, callable $check ) {
		$this->go_to( $url );
		if ( have_posts() ) {
			the_post();
		}
		return $check();
	}

	/**
	 * Auto-insert on for posts.
	 */
	private function enable_posts() {
		Settings::update( array( 'post_types' => array( 'post' ) ) );
	}

	public function test_automatic_is_off_on_fresh_install() {
		$id = self::factory()->post->create();
		$this->assertFalse( $this->in_main_loop( get_permalink( $id ), fn() => Context::automatic() ) );
	}

	public function test_automatic_on_single_post_when_type_ticked() {
		$this->enable_posts();
		$id = self::factory()->post->create();
		$this->assertTrue( $this->in_main_loop( get_permalink( $id ), fn() => Context::automatic() ) );
	}

	public function test_automatic_is_off_when_type_not_ticked() {
		Settings::update( array( 'post_types' => array( 'page' ) ) );
		$id = self::factory()->post->create();
		$this->assertFalse( $this->in_main_loop( get_permalink( $id ), fn() => Context::automatic() ) );
	}

	public function test_automatic_is_off_outside_single_posts() {
		$this->enable_posts();
		$id       = self::factory()->post->create( array( 'post_title' => 'Searchable needle' ) );
		$category = self::factory()->category->create();
		self::factory()->post->create( array( 'post_category' => array( $category ) ) );
		$checks = array(
			'blog index'       => home_url( '/' ),
			'category archive' => get_category_link( $category ),
			'search'           => home_url( '/?s=needle' ),
			'post feed'        => home_url( '/?p=' . $id . '&feed=rss2' ),
		);
		foreach ( $checks as $label => $url ) {
			$this->assertFalse( $this->in_main_loop( $url, fn() => Context::automatic() ), $label );
		}
	}

	public function test_automatic_is_off_on_static_front_page_even_when_page_ticked() {
		Settings::update( array( 'post_types' => array( 'page' ) ) );
		$page = self::factory()->post->create( array( 'post_type' => 'page' ) );
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $page );
		$this->assertFalse( $this->in_main_loop( home_url( '/' ), fn() => Context::automatic() ) );
	}

	public function test_automatic_is_off_during_excerpt() {
		$this->enable_posts();
		$id     = self::factory()->post->create();
		$seen   = null;
		$probe  = function ( $excerpt ) use ( &$seen ) {
			$seen = Context::automatic();
			return $excerpt;
		};
		$result = $this->in_main_loop(
			get_permalink( $id ),
			function () use ( $probe ) {
				add_filter( 'get_the_excerpt', $probe );
				get_the_excerpt();
				remove_filter( 'get_the_excerpt', $probe );
				return true;
			}
		);
		$this->assertTrue( $result );
		$this->assertFalse( $seen );
	}

	public function test_automatic_is_off_when_post_is_not_the_queried_object() {
		$this->enable_posts();
		$queried = self::factory()->post->create();
		$other   = self::factory()->post->create();
		$this->go_to( get_permalink( $queried ) );
		$secondary = new WP_Query( array( 'p' => $other ) );
		$found     = null;
		while ( $secondary->have_posts() ) {
			$secondary->the_post();
			$found = Context::automatic();
		}
		wp_reset_postdata();
		$this->assertFalse( $found );
	}

	public function test_automatic_is_off_for_password_protected_post() {
		$this->enable_posts();
		$id = self::factory()->post->create( array( 'post_password' => 'secret' ) );
		$this->assertFalse( $this->in_main_loop( get_permalink( $id ), fn() => Context::automatic() ) );
	}

	/**
	 * REST sets a constant that cannot be unset, so this runs in its own process.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_automatic_is_off_for_rest_request() {
		$this->enable_posts();
		$id = self::factory()->post->create();
		define( 'REST_REQUEST', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- WordPress's own constant, set to simulate REST.
		$this->assertFalse( $this->in_main_loop( get_permalink( $id ), fn() => Context::automatic() ) );
	}

	public function test_placed_list_prints_on_single_post_and_blog_index() {
		$id = self::factory()->post->create();
		$this->assertTrue( $this->in_main_loop( get_permalink( $id ), fn() => Context::placed() ) );
		$this->assertTrue( $this->in_main_loop( home_url( '/' ), fn() => Context::placed() ) );
	}

	/**
	 * A list placed by hand keeps printing in REST content (SPEC §6 rule 1, #8 Decisions). Runs in its own process
	 * because REST_REQUEST cannot be unset once defined.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_placed_list_prints_on_rest_request() {
		$id = self::factory()->post->create();
		define( 'REST_REQUEST', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- WordPress's own constant, set to simulate REST.
		$this->assertTrue( $this->in_main_loop( get_permalink( $id ), fn() => Context::placed() ) );
	}

	public function test_placed_list_is_off_in_feed_excerpt_and_behind_password() {
		$id   = self::factory()->post->create();
		$feed = $this->in_main_loop( home_url( '/?p=' . $id . '&feed=rss2' ), fn() => Context::placed() );
		$this->assertFalse( $feed );

		$locked = self::factory()->post->create( array( 'post_password' => 'secret' ) );
		$this->assertFalse( $this->in_main_loop( get_permalink( $locked ), fn() => Context::placed() ) );

		$seen  = null;
		$probe = function ( $excerpt ) use ( &$seen ) {
			$seen = Context::placed();
			return $excerpt;
		};
		$this->in_main_loop(
			get_permalink( $id ),
			function () use ( $probe ) {
				add_filter( 'get_the_excerpt', $probe );
				get_the_excerpt();
				remove_filter( 'get_the_excerpt', $probe );
				return true;
			}
		);
		$this->assertFalse( $seen );
	}

	public function test_filter_can_forbid_and_allow_both_kinds() {
		$this->enable_posts();
		$id    = self::factory()->post->create();
		$deny  = fn() => false;
		$allow = fn() => true;

		add_filter( 'perftoc_should_print', $deny, 10, 2 );
		$this->assertFalse( $this->in_main_loop( get_permalink( $id ), fn() => Context::automatic() ) );
		$this->assertFalse( $this->in_main_loop( get_permalink( $id ), fn() => Context::placed() ) );
		remove_filter( 'perftoc_should_print', $deny, 10 );

		add_filter( 'perftoc_should_print', $allow, 10, 2 );
		$this->assertTrue( $this->in_main_loop( home_url( '/?s=nothing-matches-this' ), fn() => Context::placed() ) );
		$this->assertTrue( $this->in_main_loop( home_url( '/' ), fn() => Context::automatic() ) );
		remove_filter( 'perftoc_should_print', $allow, 10 );
	}

	public function test_filter_receives_kind_and_post() {
		$this->enable_posts();
		$id    = self::factory()->post->create();
		$kinds = array();
		$probe = function ( $allowed, $kind, $post ) use ( &$kinds, $id ) {
			$kinds[] = array( $kind, $post instanceof WP_Post ? $post->ID : null );
			return $allowed;
		};
		add_filter( 'perftoc_should_print', $probe, 10, 3 );
		$this->in_main_loop( get_permalink( $id ), fn() => Context::automatic() && Context::placed() );
		remove_filter( 'perftoc_should_print', $probe, 10 );
		$this->assertSame( array( array( 'auto', $id ), array( 'placed', $id ) ), $kinds );
	}

	public function test_automatic_check_makes_no_query_once_settings_are_read() {
		global $wpdb;
		$this->enable_posts();
		$id = self::factory()->post->create();
		$this->in_main_loop(
			get_permalink( $id ),
			function () use ( $wpdb ) {
				Settings::get();
				$before = $wpdb->num_queries;
				Context::automatic();
				$this->assertSame( $before, $wpdb->num_queries );
				return true;
			}
		);
	}
}
