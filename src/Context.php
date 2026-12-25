<?php
/**
 * Decides whether a list may print on this request (SPEC §6 rule 1, F2).
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents;

/**
 * Two questions: may an automatic list print here, and may a list placed by hand (block or shortcode) print here.
 * Only reads what it needs; the automatic question reads Settings, which is cached per request.
 */
class Context {

	/**
	 * May an automatic list print in the current content?
	 *
	 * Single posts of a ticked type, in the main query, on the queried post itself. Never on the home page,
	 * archives, search, feeds, REST, excerpts or admin, and never behind a password.
	 */
	public static function automatic(): bool {
		$post    = get_post();
		$allowed = null !== $post
			&& is_singular()
			&& ! is_front_page()
			&& ! is_home()
			&& self::is_main_item( $post )
			&& in_array( $post->post_type, Settings::get()['post_types'], true )
			&& self::is_front_end_content()
			&& ! post_password_required( $post );
		return self::filtered( $allowed, 'auto', $post );
	}

	/**
	 * May a list placed by hand print in the current content?
	 *
	 * Wherever that content is shown, except feeds (a feed reader cannot follow the jump links), excerpts,
	 * admin and a password-protected post whose content is hidden. REST content keeps it: the author put it there.
	 */
	public static function placed(): bool {
		$post    = get_post();
		$allowed = ! is_feed()
			&& ! is_admin()
			&& ! doing_filter( 'get_the_excerpt' )
			&& ! ( null !== $post && post_password_required( $post ) );
		return self::filtered( $allowed, 'placed', $post );
	}

	/**
	 * The post being rendered is the one WordPress asked for, in the main loop.
	 *
	 * @param \WP_Post $post The post being rendered.
	 */
	private static function is_main_item( \WP_Post $post ): bool {
		return in_the_loop() && is_main_query() && get_queried_object_id() === (int) get_the_ID() && get_queried_object_id() === (int) $post->ID;
	}

	/**
	 * Not a feed, REST response, admin screen or excerpt being made.
	 */
	private static function is_front_end_content(): bool {
		return ! is_feed() && ! is_admin() && ! wp_is_serving_rest_request() && ! doing_filter( 'get_the_excerpt' );
	}

	/**
	 * Lets developers force either answer (SPEC §9 hooks).
	 *
	 * @param bool          $allowed What the rules say.
	 * @param string        $kind    'auto' or 'placed'.
	 * @param \WP_Post|null $post    The post being rendered, if any.
	 */
	private static function filtered( bool $allowed, string $kind, ?\WP_Post $post ): bool {
		return (bool) apply_filters( 'perftoc_should_print', $allowed, $kind, $post );
	}
}
