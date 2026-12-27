<?php
/**
 * Appearance: colour and length checks, CSS.
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents\Tests;

use Performant\TableOfContents\Appearance;
use Performant\TableOfContents\Settings;
use WP_UnitTestCase;

/**
 * Covers Appearance.
 */
class AppearanceTest extends WP_UnitTestCase {

	public function test_nothing_set_gives_nothing() {
		$this->assertSame( '', Appearance::css( Settings::defaults(), false ) );
	}

	public function test_link_color_only() {
		$css = Appearance::css( array( 'link_color' => '#0a5ca8' ), false );
		$this->assertStringContainsString( '--perftoc-link:#0a5ca8', $css );
		$this->assertStringContainsString( '.perftoc a{color:var(--perftoc-link,inherit)}', $css );
		$this->assertStringNotContainsString( '--perftoc-text', $css );
		$this->assertStringNotContainsString( '--perftoc-bg', $css );
	}

	public function test_sticky_rule() {
		$this->assertStringContainsString( '.perftoc-sticky{position:sticky;top:80px;max-height:80vh;overflow-y:auto}', Appearance::css( array( 'offset' => 80 ), true ) );
		$this->assertStringContainsString( 'top:0px', Appearance::css( array( 'offset' => 0 ), true ) );
	}

	public function test_raw_text_never_reaches_css() {
		$css = Appearance::css(
			array(
				'link_color' => 'url(x)',
				'max_width'  => '640</style>',
			),
			false
		);
		$this->assertSame( '', $css );
	}

	public function test_clean_color() {
		// Pins the core behaviour clean_color() relies on, so a core change shows up here.
		$this->assertSame( '#abc', sanitize_hex_color( '#abc' ) );
		$this->assertSame( '#aabbcc', sanitize_hex_color( '#aabbcc' ) );
		foreach ( array( 'red', 'url(x)', '#12' ) as $bad ) {
			$this->assertNull( sanitize_hex_color( $bad ), $bad );
		}

		$this->assertSame( '#0a5ca8', Appearance::clean_color( '#0a5ca8' )['value'] );
		$this->assertSame( '#abc', Appearance::clean_color( '#ABC' )['value'] );
		$this->assertFalse( Appearance::clean_color( '' )['corrected'] );
		foreach ( array( 'red', 'url(x)', '#12' ) as $bad ) {
			$this->assertSame(
				array(
					'value'     => '',
					'corrected' => true,
				),
				Appearance::clean_color( $bad )
			);
		}
	}

	public function test_clean_length() {
		foreach ( array( '640px', '80%', '40rem', '1.25em' ) as $ok ) {
			$this->assertSame( $ok, Appearance::clean_length( $ok )['value'] );
		}
		$this->assertSame(
			array(
				'value'     => '640px',
				'corrected' => false,
			),
			Appearance::clean_length( '640' )
		);
		foreach ( array( '-5', '0', 'abc', '10vw' ) as $bad ) {
			$this->assertSame( '', Appearance::clean_length( $bad )['value'] );
			$this->assertTrue( Appearance::clean_length( $bad )['corrected'] );
		}
	}

	public function test_contrast_ratio() {
		$this->assertEqualsWithDelta( 21, Appearance::contrast_ratio( '#000000', '#ffffff' ), 0.01 );
		$this->assertLessThan( 4.5, Appearance::contrast_ratio( '#777777', '#ffffff' ) );
	}

	public function test_link_color_reaches_the_printed_style() {
		Settings::update( array_merge( Settings::get(), array( 'link_color' => '#0a5ca8' ) ) );
		$id = self::factory()->post->create( array( 'post_content' => \Performant\TableOfContents\Shortcode::marker( 'placed', array( 'title' => 'Mine' ) ) . '<h2>A</h2>' ) );
		$this->go_to( get_permalink( $id ) );
		setup_postdata( get_post( $id ) );
		$html = apply_filters( 'the_content', get_post( $id )->post_content ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core hook.

		$this->assertStringContainsString( '--perftoc-link:#0a5ca8', $html );
		$this->assertStringContainsString( 'Mine', $html );
	}
}
