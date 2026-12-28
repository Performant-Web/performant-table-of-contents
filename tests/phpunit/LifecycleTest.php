<?php
/**
 * Lifecycle: activation, migrations, uninstall.
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents\Tests;

use Performant\TableOfContents\Lifecycle;
use Performant\TableOfContents\Settings;
use WP_UnitTestCase;

/**
 * Covers Lifecycle and uninstall.php.
 */
class LifecycleTest extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		delete_option( Settings::OPTION );
		delete_option( Lifecycle::VERSION_OPTION );
		Settings::reset();
	}

	private function autoload_of( string $option ): ?string {
		global $wpdb;
		return $wpdb->get_var( $wpdb->prepare( "SELECT autoload FROM {$wpdb->options} WHERE option_name = %s", $option ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	private function run_uninstall(): array {
		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', 'performant-table-of-contents/performant-table-of-contents.php' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- The name WordPress sets.
		}
		include PERFTOC_DIR . '/uninstall.php';
		return get_defined_vars()['perftoc_stored'];
	}

	public function test_activation_writes_defaults_and_version_with_autoload_on() {
		Lifecycle::activate();
		$this->assertSame( Settings::defaults(), get_option( Settings::OPTION ) );
		$this->assertSame( PERFTOC_VERSION, get_option( Lifecycle::VERSION_OPTION ) );
		$this->assertContains( $this->autoload_of( Settings::OPTION ), array( 'yes', 'on', 'auto-on', 'auto' ) );
		$this->assertContains( $this->autoload_of( Lifecycle::VERSION_OPTION ), array( 'yes', 'on', 'auto-on', 'auto' ) );
	}

	public function test_upgrade_restores_a_missing_settings_option() {
		Lifecycle::activate();
		delete_option( Settings::OPTION );
		Lifecycle::upgrade();
		$this->assertSame( Settings::defaults(), get_option( Settings::OPTION ) );
		$this->assertContains( $this->autoload_of( Settings::OPTION ), array( 'yes', 'on', 'auto-on', 'auto' ) );
	}

	public function test_activating_again_keeps_changed_settings() {
		Lifecycle::activate();
		Settings::update( array( 'min_headings' => 5 ) );
		delete_option( Lifecycle::VERSION_OPTION );
		Lifecycle::activate();
		$this->assertSame( 5, Settings::get()['min_headings'] );
	}

	public function test_migration_runs_once_above_the_stored_version() {
		update_option( Lifecycle::VERSION_OPTION, '0.0.1', false );
		$runs       = 0;
		$migrations = array(
			'0.0.1' => function () use ( &$runs ) {
				$runs += 100;
			},
			'0.0.2' => function () use ( &$runs ) {
				++$runs;
			},
		);
		Lifecycle::upgrade( $migrations );
		$this->assertSame( 1, $runs );
		$this->assertSame( PERFTOC_VERSION, get_option( Lifecycle::VERSION_OPTION ) );
		Lifecycle::upgrade( $migrations );
		$this->assertSame( 1, $runs );
	}

	public function test_uninstall_removes_everything_but_content() {
		Lifecycle::activate();
		$post = self::factory()->post->create( array( 'post_content' => '<!-- wp:heading --><h2 id="a">A</h2><!-- /wp:heading -->' ) );
		update_post_meta( $post, '_perftoc_off', '1' );
		$before = get_post( $post )->post_content;

		$this->run_uninstall();

		$this->assertFalse( get_option( Settings::OPTION ) );
		$this->assertFalse( get_option( Lifecycle::VERSION_OPTION ) );
		$this->assertSame( '', get_post_meta( $post, '_perftoc_off', true ) );
		$this->assertSame( $before, get_post( $post )->post_content );
	}

	public function test_uninstall_keeps_data_when_asked() {
		Lifecycle::activate();
		Settings::update( array( 'keep_data' => true ) );
		$post = self::factory()->post->create();
		update_post_meta( $post, '_perftoc_off', '1' );

		$this->run_uninstall();

		$this->assertTrue( get_option( Settings::OPTION )['keep_data'] );
		$this->assertSame( PERFTOC_VERSION, get_option( Lifecycle::VERSION_OPTION ) );
		$this->assertSame( '1', get_post_meta( $post, '_perftoc_off', true ) );
	}

	public function test_uninstall_cleans_only_sites_without_keep_data() {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Multisite only; runs in the multisite PHPUnit pass.' );
		}
		$keep  = self::factory()->blog->create();
		$clean = self::factory()->blog->create();
		foreach ( array( $keep, $clean ) as $site ) {
			switch_to_blog( $site );
			Lifecycle::activate();
			restore_current_blog();
		}
		switch_to_blog( $keep );
		update_option( Settings::OPTION, array_merge( Settings::defaults(), array( 'keep_data' => true ) ) );
		restore_current_blog();

		$this->run_uninstall();

		switch_to_blog( $keep );
		$this->assertNotFalse( get_option( Settings::OPTION ) );
		restore_current_blog();
		switch_to_blog( $clean );
		$this->assertFalse( get_option( Settings::OPTION ) );
		$this->assertFalse( get_option( Lifecycle::VERSION_OPTION ) );
		restore_current_blog();
	}

	public function test_uninstall_list_equals_the_registry() {
		$this->assertSame( Lifecycle::registry(), $this->run_uninstall() );
	}
}
