<?php
/**
 * The per-post "No table of contents on this post" checkbox (SPEC §9 component 14, F2).
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents;

use WP_Post;

/**
 * A side meta box with one checkbox, stored as `_perftoc_off` (absent means the default).
 */
class PostOptOut {

	public const META         = '_perftoc_off';
	private const NONCE       = 'perftoc_off';
	private const NONCE_FIELD = 'perftoc_off_nonce';
	private const FIELD       = 'perftoc_off';

	/**
	 * Admin only: hook the box and the save.
	 */
	public static function register(): void {
		$self = new self();
		add_action( 'init', array( $self, 'register_meta' ) );
		add_action( 'add_meta_boxes', array( $self, 'add_box' ) );
		add_action( 'save_post', array( $self, 'save' ) );
	}

	/**
	 * Register the meta key; it is never exposed in REST (SPEC §9).
	 */
	public function register_meta(): void {
		register_post_meta(
			'',
			self::META,
			array(
				'single'        => true,
				'type'          => 'boolean',
				'show_in_rest'  => false,
				'auth_callback' => static fn( $allowed, $meta_key, $post_id ) => current_user_can( 'edit_post', $post_id ),
			)
		);
	}

	/**
	 * Add the box on the post types ticked in Settings.
	 *
	 * @param string $post_type Post type.
	 */
	public function add_box( $post_type ): void {
		if ( ! in_array( $post_type, (array) Settings::get()['post_types'], true ) ) {
			return;
		}
		add_meta_box( 'perftoc_off', __( 'Table of Contents', 'performant-table-of-contents' ), array( $this, 'render' ), $post_type, 'side' );
	}

	/**
	 * The box.
	 *
	 * @param WP_Post $post Post being edited.
	 */
	public function render( $post ): void {
		wp_nonce_field( self::NONCE, self::NONCE_FIELD );
		printf(
			'<label><input type="checkbox" name="%1$s" value="1" %2$s /> %3$s</label>',
			esc_attr( self::FIELD ),
			checked( (bool) get_post_meta( $post->ID, self::META, true ), true, false ),
			esc_html__( 'No table of contents on this post', 'performant-table-of-contents' )
		);
	}

	/**
	 * Save the checkbox, for a user who may edit this post, with a valid nonce.
	 *
	 * @param int $post_id Post ID.
	 */
	public function save( $post_id ): void {
		$post_id = (int) $post_id;
		if ( $post_id < 1 ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$nonce = isset( $_POST[ self::NONCE_FIELD ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::NONCE_FIELD ] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, self::NONCE ) ) {
			return;
		}
		if ( ! empty( $_POST[ self::FIELD ] ) ) {
			update_post_meta( $post_id, self::META, '1' );
		} else {
			delete_post_meta( $post_id, self::META );
		}
	}
}
