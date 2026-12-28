<?php
/**
 * Upgrade: a v0.1 site moved to v0.2.
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents\Tests;

use Performant\TableOfContents\Lifecycle;
use Performant\TableOfContents\Settings;
use WP_UnitTestCase;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- the_content is core's hook.

/**
 * Covers the 0.2.0 migration (SPEC §12 P4 and F12).
 */
class UpgradeTest extends WP_UnitTestCase {

	private const V02_KEYS = array( 'sub_headings', 'sticky', 'text_color', 'link_color', 'background_color', 'border_color', 'max_width', 'font_size' );

	/**
	 * A v0.1 site: the ten v0.1 keys, some changed, and the v0.1 version.
	 */
	public function set_up(): void {
		parent::set_up();
		delete_option( Settings::OPTION );
		delete_option( Lifecycle::VERSION_OPTION );
		add_option( Settings::OPTION, $this->v01_settings(), '', false );
		add_option( Lifecycle::VERSION_OPTION, '0.1.0', '', false );
		Settings::reset();
	}

	/**
	 * Forget the cached settings.
	 */
	public function tear_down(): void {
		Settings::reset();
		parent::tear_down();
	}

	/**
	 * The v0.1 array with non-default values.
	 *
	 * @return array<string,mixed>
	 */
	private function v01_settings(): array {
		return array(
			'post_types'   => array( 'post' ),
			'position'     => 'top',
			'min_headings' => 5,
			'levels'       => array( 2, 3 ),
			'ordered'      => true,
			'title'        => 'Guide',
			'collapsed'    => true,
			'offset'       => 80,
			'smooth'       => true,
			'keep_data'    => true,
		);
	}

	/**
	 * The raw autoload column of an option.
	 *
	 * "Off" has three spellings: WordPress 6.6+ writes `off` (or `auto-off`), older versions write `no`;
	 * callers accept all three so the assertion holds across the PHPUnit matrix in CI.
	 *
	 * @param string $option Option name.
	 */
	private function autoload_of( string $option ): ?string {
		global $wpdb;
		return $wpdb->get_var( $wpdb->prepare( "SELECT autoload FROM {$wpdb->options} WHERE option_name = %s", $option ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * The version is above the v0.1 one, or the migration would never run.
	 */
	public function test_version_is_above_v01(): void {
		$this->assertTrue( version_compare( PERFTOC_VERSION, '0.2.0', '>=' ) );
	}

	/**
	 * The ten v0.1 values stay, the eight v0.2 keys get their defaults, both options end autoloaded.
	 */
	public function test_v01_values_kept_and_v02_defaults_added(): void {
		Lifecycle::upgrade();

		$stored   = get_option( Settings::OPTION );
		$defaults = Settings::defaults();
		foreach ( $this->v01_settings() as $key => $value ) {
			$this->assertSame( $value, $stored[ $key ], $key );
		}
		foreach ( self::V02_KEYS as $key ) {
			$this->assertArrayHasKey( $key, $stored );
			$this->assertSame( $defaults[ $key ], $stored[ $key ], $key );
		}
		$this->assertCount( 18, $stored );
		$this->assertContains( $this->autoload_of( Settings::OPTION ), array( 'yes', 'on', 'auto-on', 'auto' ) );
		$this->assertContains( $this->autoload_of( Lifecycle::VERSION_OPTION ), array( 'yes', 'on', 'auto-on', 'auto' ) );
		$this->assertSame( PERFTOC_VERSION, get_option( Lifecycle::VERSION_OPTION ) );
		$this->assertSame( 80, Settings::get()['offset'] );
	}

	/**
	 * A second upgrade, or the migration run again, writes nothing.
	 */
	public function test_second_run_writes_nothing(): void {
		Lifecycle::upgrade();
		$after  = get_option( Settings::OPTION );
		$writes = 0;
		$count  = function () use ( &$writes ) {
			++$writes;
		};
		add_action( 'update_option_' . Settings::OPTION, $count );

		Lifecycle::upgrade();
		Lifecycle::add_v02_defaults();

		remove_action( 'update_option_' . Settings::OPTION, $count );
		$this->assertSame( 0, $writes );
		$this->assertSame( $after, get_option( Settings::OPTION ) );
	}

	/**
	 * A missing or broken option is left alone (activation's add_option writes the defaults).
	 */
	public function test_missing_or_broken_option_left_alone(): void {
		delete_option( Settings::OPTION );
		Lifecycle::add_v02_defaults();
		$this->assertFalse( get_option( Settings::OPTION ) );

		add_option( Settings::OPTION, 'broken', '', false );
		Lifecycle::add_v02_defaults();
		$this->assertSame( 'broken', get_option( Settings::OPTION ) );
	}

	/**
	 * The migrations are registered by version.
	 */
	public function test_migration_registered(): void {
		$this->assertSame(
			array(
				'0.2.0' => array( Lifecycle::class, 'add_v02_defaults' ),
				'0.2.1' => array( Lifecycle::class, 'autoload_options' ),
			),
			Lifecycle::migrations()
		);
	}

	/**
	 * A site already at 0.2.0 (full settings, autoload off) gets both options autoloaded; no value changes.
	 */
	public function test_v020_site_gets_autoload(): void {
		$settings           = Settings::defaults();
		$settings['offset'] = 80;
		delete_option( Settings::OPTION );
		delete_option( Lifecycle::VERSION_OPTION );
		add_option( Settings::OPTION, $settings, '', false );
		add_option( Lifecycle::VERSION_OPTION, '0.2.0', '', false );
		Settings::reset();

		Lifecycle::upgrade();

		$this->assertSame( $settings, get_option( Settings::OPTION ) );
		$this->assertContains( $this->autoload_of( Settings::OPTION ), array( 'yes', 'on', 'auto-on', 'auto' ) );
		$this->assertContains( $this->autoload_of( Lifecycle::VERSION_OPTION ), array( 'yes', 'on', 'auto-on', 'auto' ) );
		$this->assertSame( PERFTOC_VERSION, get_option( Lifecycle::VERSION_OPTION ) );
	}

	/**
	 * A post with a TOC block prints the same HTML before and after.
	 */
	public function test_front_end_unchanged(): void {
		$content = "<!-- wp:performant-table-of-contents/toc /-->\n\n<h2>Intro</h2>\n<p>a</p>\n<h2>Setup</h2>\n<h3>Install</h3>\n<h2>Use</h2>\n<h2>More</h2>\n<h2>End</h2>";
		$id      = self::factory()->post->create( array( 'post_content' => $content ) );
		$this->go_to( get_permalink( $id ) );
		setup_postdata( get_post( $id ) );

		$before = apply_filters( 'the_content', $content );
		Lifecycle::upgrade();
		Settings::reset();
		$after = apply_filters( 'the_content', $content );

		$this->assertStringContainsString( 'href="#', $before );
		$this->assertSame( $before, $after );
	}

	/**
	 * Still one option for settings, one for the version, one meta key.
	 */
	public function test_registry_unchanged(): void {
		$this->assertSame(
			array(
				'options'   => array( Settings::OPTION, Lifecycle::VERSION_OPTION ),
				'post_meta' => array( '_perftoc_off' ),
			),
			Lifecycle::registry()
		);
	}
}
