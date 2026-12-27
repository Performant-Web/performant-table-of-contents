<?php
/**
 * Block: the dynamic block printed through the_content.
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents\Tests;

use Performant\TableOfContents\Settings;
use WP_Block_Type_Registry;
use WP_UnitTestCase;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- the_content is core's hook.

/**
 * Covers Block (SPEC §9 component 10, F1, P5).
 */
class BlockRenderTest extends WP_UnitTestCase {

	private const BODY = "<h2>Intro</h2>\n<p>a</p>\n<h2>Setup</h2>\n<h3>Install</h3>\n<h4>Deep</h4>\n<h2>Use</h2>";

	/**
	 * Render content as the single post.
	 *
	 * @param string $content Post content.
	 */
	private function render( string $content ): string {
		$id = self::factory()->post->create( array( 'post_content' => $content ) );
		$this->go_to( get_permalink( $id ) );
		setup_postdata( get_post( $id ) );
		return apply_filters( 'the_content', $content );
	}

	/**
	 * Block comment with attributes.
	 *
	 * @param array<string, mixed> $attrs Attributes.
	 */
	private function block( array $attrs = array() ): string {
		$json = array() === $attrs ? '' : wp_json_encode( $attrs ) . ' ';
		return '<!-- wp:performant-table-of-contents/toc ' . $json . "/-->\n\n";
	}

	/**
	 * Registered with five attributes and an editor script only.
	 */
	public function test_registered(): void {
		$type = WP_Block_Type_Registry::get_instance()->get_registered( 'performant-table-of-contents/toc' );
		$this->assertNotNull( $type );
		$this->assertSame( array( 'title', 'levels', 'ordered', 'collapsed', 'collapsible' ), array_slice( array_keys( $type->attributes ), 0, 5 ) );
		$this->assertNotEmpty( $type->editor_script_handles );
		$this->assertEmpty( $type->script_handles );
		$this->assertEmpty( $type->view_script_handles );
		$this->assertEmpty( $type->style_handles );
		$this->assertEmpty( $type->view_style_handles );
	}

	/**
	 * F1: one list with the headings.
	 */
	public function test_prints_the_list(): void {
		$html = $this->render( $this->block() . self::BODY );
		$this->assertSame( 1, substr_count( $html, '<nav class="perftoc"' ) );
		foreach ( array( 'intro', 'setup', 'install', 'use' ) as $id ) {
			$this->assertStringContainsString( 'href="#' . $id . '"', $html );
		}
		$this->assertStringNotContainsString( 'perftoc:', $html );
	}

	/**
	 * Attributes: levels, title, collapsed.
	 */
	public function test_attributes(): void {
		$html = $this->render( $this->block( array( 'levels' => array( 2, 3 ) ) ) . self::BODY );
		$this->assertStringNotContainsString( 'href="#deep"', $html );
		$this->assertStringContainsString( 'href="#install"', $html );

		$attrs = array(
			'title'       => '',
			'collapsible' => false,
		);
		$html  = $this->render( $this->block( $attrs ) . self::BODY );
		$this->assertStringNotContainsString( 'perftoc-title', $html );

		$html = $this->render( $this->block( array( 'collapsed' => true ) ) . self::BODY );
		$this->assertMatchesRegularExpression( '/<details(?![^>]*\bopen\b)/', $html );
	}

	/**
	 * Two blocks both print with the same hrefs.
	 */
	public function test_two_blocks(): void {
		$html = $this->render( $this->block() . $this->block() . self::BODY );
		$this->assertSame( 2, substr_count( $html, '<nav class="perftoc"' ) );
		$this->assertSame( 2, substr_count( $html, 'href="#setup"' ) );
	}

	/**
	 * Block and shortcode print the same list.
	 */
	public function test_same_as_shortcode(): void {
		$block = $this->render( $this->block() . self::BODY );
		$short = $this->render( "[perftoc]\n\n" . self::BODY );
		$nav   = static function ( string $html ): string {
			preg_match( '#<nav class="perftoc".*?</nav>#s', $html, $m );
			return $m[0] ?? '';
		};
		$this->assertNotSame( '', $nav( $block ) );
		$this->assertSame( $nav( $short ), $nav( $block ) );
	}

	/**
	 * Invalid attribute falls back to the site's levels.
	 */
	public function test_invalid_attribute_falls_back(): void {
		$html = $this->render( $this->block( array( 'levels' => array( 'x' ) ) ) . self::BODY );
		$this->assertStringContainsString( 'href="#install"', $html );
	}

	/**
	 * The editor gets the defaults and the cap inline.
	 */
	public function test_editor_defaults_inline(): void {
		$cap = static fn() => 7;
		add_filter( 'perftoc_max_headings', $cap );
		do_action( 'enqueue_block_editor_assets' );
		remove_filter( 'perftoc_max_headings', $cap );

		$data = wp_scripts()->get_data( 'performant-table-of-contents-toc-editor-script', 'before' );
		$this->assertIsArray( $data );
		$js = implode( '', $data );
		$this->assertStringContainsString( 'perftocEditor', $js );
		$this->assertStringContainsString( '"max":7', $js );
		$this->assertStringContainsString( '"levels":[2,3,4]', $js );
		$this->assertStringContainsString( '"subHeadings":"off"', $js );
		$this->assertStringContainsString( '"sticky":false', $js );
	}

	/**
	 * The site's sub-headings and sticky settings reach the editor.
	 */
	public function test_editor_defaults_carry_site_subheadings_and_sticky(): void {
		update_option(
			'perftoc_settings',
			array_merge(
				(array) get_option( 'perftoc_settings', array() ),
				array(
					'sub_headings' => 'closed',
					'sticky'       => true,
				)
			)
		);
		Settings::reset();
		wp_scripts()->add_data( 'performant-table-of-contents-toc-editor-script', 'before', array() );
		do_action( 'enqueue_block_editor_assets' );
		$js = implode( '', wp_scripts()->get_data( 'performant-table-of-contents-toc-editor-script', 'before' ) );
		$this->assertStringContainsString( '"subHeadings":"closed"', $js );
		$this->assertStringContainsString( '"sticky":true', $js );
		delete_option( Settings::OPTION );
		Settings::reset();
	}

	/**
	 * F9 and F10: an editor (no manage_options) may set the list's sub-headings and sticky; the site settings stay put.
	 */
	public function test_subheadings_and_sticky_from_an_editor(): void {
		$editor = self::factory()->user->create( array( 'role' => 'editor' ) );
		wp_set_current_user( $editor );
		$content = $this->block(
			array(
				'subHeadings' => 'closed',
				'sticky'      => true,
			)
		) . self::BODY;
		$id      = self::factory()->post->create(
			array(
				'post_author'  => $editor,
				'post_content' => $content,
			)
		);
		$this->go_to( get_permalink( $id ) );
		setup_postdata( get_post( $id ) );
		$html = apply_filters( 'the_content', $content );

		$this->assertMatchesRegularExpression( '/<details class="perftoc-sub"(?![^>]*\bopen\b)/', $html );
		$this->assertStringContainsString( 'Sections under Setup', $html );
		$this->assertStringContainsString( 'perftoc-sticky', $html );
		$this->assertSame( $content, get_post( $id )->post_content );
		$this->assertFalse( Settings::get()['sticky'] );
		$this->assertSame( 'off', Settings::get()['sub_headings'] );
	}

	/**
	 * F9: an unknown sub-headings value falls back to the site's setting; an unknown sticky value is off.
	 */
	public function test_unknown_subheadings_and_sticky_fall_back(): void {
		update_option(
			Settings::OPTION,
			array_merge(
				Settings::defaults(),
				array(
					'sub_headings' => 'open',
					'sticky'       => true,
				)
			)
		);
		Settings::reset();

		$attrs = array(
			'subHeadings' => 'sideways',
			'sticky'      => 'sideways',
		);
		$html  = $this->render( $this->block( $attrs ) . self::BODY );
		$this->assertMatchesRegularExpression( '/<details class="perftoc-sub" open>/', $html );
		$this->assertStringNotContainsString( 'perftoc-sticky', $html );
	}

	/**
	 * The front end loads no script of ours.
	 */
	public function test_front_end_enqueues_nothing(): void {
		$this->render( $this->block() . self::BODY );
		do_action( 'wp_enqueue_scripts' );
		$this->assertSame( array(), array_values( array_filter( wp_scripts()->queue, fn( $h ) => str_contains( $h, 'performant-table-of-contents' ) ) ) );
	}
}
