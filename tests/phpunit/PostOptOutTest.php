<?php
/**
 * PostOptOut: the per-post checkbox and its meta.
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents\Tests;

use Performant\TableOfContents\PostOptOut;
use Performant\TableOfContents\Settings;
use WP_UnitTestCase;

// phpcs:disable WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput -- tests fake a request.

/**
 * Covers PostOptOut (SPEC §9 component 14, §13).
 */
class PostOptOutTest extends WP_UnitTestCase {

	/**
	 * Clean up the faked request and settings.
	 */
	public function tear_down(): void {
		$_POST = array();
		Settings::reset();
		parent::tear_down();
	}

	/**
	 * Save a post as a user of a role.
	 *
	 * @param string $role   Role of the saving user.
	 * @param array  $fields Request fields.
	 * @param bool   $own    Whether the post is the user's own.
	 * @return int Post ID.
	 */
	private function save_as( string $role, array $fields, bool $own = true ): int {
		$user = self::factory()->user->create( array( 'role' => $role ) );
		wp_set_current_user( $user );
		$id    = self::factory()->post->create( array( 'post_author' => $own ? $user : 1 ) );
		$_POST = $fields;
		if ( isset( $fields['perftoc_off_nonce'] ) ) {
			// The nonce belongs to the user saving, so make it now that they are the current user.
			$_POST['perftoc_off_nonce'] = wp_create_nonce( 'perftoc_off' );
		}
		( new PostOptOut() )->save( $id );
		return $id;
	}

	/**
	 * A valid, ticked request.
	 */
	private function ticked(): array {
		return array(
			'perftoc_off'       => '1',
			'perftoc_off_nonce' => 'set by save_as()',
		);
	}

	/**
	 * Box only on ticked types.
	 */
	public function test_box_only_on_ticked_post_types(): void {
		Settings::update( array( 'post_types' => array( 'post' ) ) );
		global $wp_meta_boxes;
		$wp_meta_boxes = array(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- start from no boxes.
		( new PostOptOut() )->add_box( 'post' );
		( new PostOptOut() )->add_box( 'page' );
		$this->assertArrayHasKey( 'perftoc_off', $wp_meta_boxes['post']['side']['default'] );
		$this->assertArrayNotHasKey( 'page', $wp_meta_boxes );
	}

	/**
	 * Tick stores, untick deletes.
	 */
	public function test_tick_stores_and_untick_deletes(): void {
		$id = $this->save_as( 'author', $this->ticked() );
		$this->assertSame( '1', get_post_meta( $id, PostOptOut::META, true ) );

		$_POST = array( 'perftoc_off_nonce' => wp_create_nonce( 'perftoc_off' ) );
		( new PostOptOut() )->save( $id );
		$this->assertFalse( metadata_exists( 'post', $id, PostOptOut::META ) );
	}

	/**
	 * No nonce, no change.
	 */
	public function test_no_nonce_changes_nothing(): void {
		$id = $this->save_as( 'author', array( 'perftoc_off' => '1' ) );
		$this->assertFalse( metadata_exists( 'post', $id, PostOptOut::META ) );
	}

	/**
	 * A contributor cannot edit someone else's post.
	 */
	public function test_contributor_on_others_post_changes_nothing(): void {
		$id = $this->save_as( 'contributor', $this->ticked(), false );
		$this->assertFalse( metadata_exists( 'post', $id, PostOptOut::META ) );
	}

	/**
	 * Autosaves change nothing. The constant can't be undone, so this runs alone.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_autosave_changes_nothing(): void {
		define( 'DOING_AUTOSAVE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- core's constant.
		$id = $this->save_as( 'author', $this->ticked() );
		$this->assertFalse( metadata_exists( 'post', $id, PostOptOut::META ) );
	}
}
