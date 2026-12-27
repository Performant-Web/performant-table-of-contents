<?php
/**
 * Diagnostics and SiteHealthInfo.
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents\Tests;

use Performant\TableOfContents\Diagnostics;
use Performant\TableOfContents\Settings;
use Performant\TableOfContents\SettingsScreen;
use Performant\TableOfContents\SiteHealthInfo;
use WP_UnitTestCase;

/**
 * Covers the Copy diagnostics block (SPEC §12 F7).
 */
class DiagnosticsTest extends WP_UnitTestCase {

	/**
	 * Reset settings and the enqueued scripts.
	 */
	public function tear_down(): void {
		Settings::reset();
		wp_dequeue_script( 'perftoc-copy-diagnostics' );
		parent::tear_down();
	}

	/**
	 * Versions and every settings key are there.
	 */
	public function test_text_has_versions_and_every_settings_key(): void {
		$text = Diagnostics::text();
		$this->assertStringContainsString( 'Plugin version: ' . PERFTOC_VERSION, $text );
		$this->assertStringContainsString( 'WordPress version: ' . get_bloginfo( 'version' ), $text );
		foreach ( array_keys( Settings::defaults() ) as $key ) {
			$this->assertStringContainsString( 'perftoc_settings.' . $key . ':', $text );
		}
		$this->assertStringContainsString( 'ContentFilter::PRIORITY: 100', $text );
	}

	/**
	 * F12: a line for each v0.2 key, with the saved values.
	 */
	public function test_v02_keys_with_values(): void {
		Settings::update(
			array(
				'sub_headings' => 'closed',
				'sticky'       => true,
				'link_color'   => '#0a5ca8',
			)
		);
		$text = Diagnostics::text();
		$this->assertStringContainsString( "perftoc_settings.sub_headings: closed\n", $text );
		$this->assertStringContainsString( "perftoc_settings.sticky: yes\n", $text );
		$this->assertStringContainsString( "perftoc_settings.link_color: #0a5ca8\n", $text );
		foreach ( array( 'text_color', 'background_color', 'border_color', 'max_width', 'font_size' ) as $key ) {
			$this->assertMatchesRegularExpression( '/^perftoc_settings\.' . $key . ': $/m', $text );
		}
	}

	/**
	 * Free text, post content and user emails never appear.
	 */
	public function test_nothing_personal(): void {
		update_option( Settings::OPTION, array( 'title' => 'Secret title' ) );
		Settings::reset();
		self::factory()->post->create(
			array(
				'post_title'  => 'Hello private',
				'post_status' => 'publish',
			)
		);
		self::factory()->user->create( array( 'user_email' => 'jane@example.com' ) );
		$text = Diagnostics::text();
		$this->assertStringContainsString( 'perftoc_settings.title: set', $text );
		foreach ( array( 'Secret title', 'Hello private', 'jane@example.com' ) as $secret ) {
			$this->assertStringNotContainsString( $secret, $text );
		}
	}

	/**
	 * Site Health gets a section.
	 */
	public function test_debug_information_has_section(): void {
		$info = SiteHealthInfo::add( array() );
		$this->assertArrayHasKey( 'performant-table-of-contents', $info );
		$this->assertArrayHasKey( 'Plugin version', $info['performant-table-of-contents']['fields'] );
	}

	/**
	 * The copy script loads on our screen only.
	 */
	public function test_script_only_on_our_screen(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		SettingsScreen::add_menu();
		SettingsScreen::enqueue( 'edit.php' );
		$this->assertFalse( wp_script_is( 'perftoc-copy-diagnostics', 'enqueued' ) );
		SettingsScreen::enqueue( get_plugin_page_hookname( SettingsScreen::SLUG, 'options-general.php' ) );
		$this->assertTrue( wp_script_is( 'perftoc-copy-diagnostics', 'enqueued' ) );
	}
}
