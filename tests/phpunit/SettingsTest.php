<?php
/**
 * Settings: defaults, sanitising, storage.
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents\Tests;

use Performant\TableOfContents\Settings;
use WP_UnitTestCase;

/**
 * Covers Settings.
 */
class SettingsTest extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		delete_option( Settings::OPTION );
		Settings::reset();
	}

	public function test_defaults_when_nothing_stored() {
		$this->assertSame( Settings::defaults(), Settings::get() );
		$this->assertSame( 3, Settings::get()['min_headings'] );
		$this->assertNull( Settings::get()['title'] );
	}

	public function test_corrupt_option_gives_defaults() {
		update_option( Settings::OPTION, 'junk' );
		Settings::reset();
		$this->assertSame( Settings::defaults(), Settings::get() );
		$corrupt = array(
			'min_headings' => 'abc',
			'levels'       => 'x',
			'extra'        => 1,
		);
		update_option( Settings::OPTION, $corrupt );
		Settings::reset();
		$this->assertSame( Settings::defaults(), Settings::get() );
	}

	public function test_numbers_are_clamped_and_reported() {
		$cases = array(
			array( 'min_headings', 0, 1, true ),
			array( 'min_headings', 101, 100, true ),
			array( 'min_headings', 'abc', 3, true ),
			array( 'min_headings', 5, 5, false ),
			array( 'offset', -5, 0, true ),
			array( 'offset', 501, 500, true ),
			array( 'offset', 'abc', 0, true ),
			array( 'offset', 40, 40, false ),
		);
		foreach ( $cases as $case ) {
			$result = Settings::sanitize( array( $case[0] => $case[1] ) );
			$this->assertSame( $case[2], $result['settings'][ $case[0] ] );
			$this->assertSame( $case[3] ? array( $case[0] ) : array(), $result['corrected'] );
		}
	}

	public function test_levels() {
		$this->assertSame( array( 3, 4 ), Settings::sanitize( array( 'levels' => array( 1, 4, 4, 7, 3 ) ) )['settings']['levels'] );
		$this->assertSame( array( 2, 3, 4 ), Settings::sanitize( array( 'levels' => array() ) )['settings']['levels'] );
		$this->assertSame( array(), Settings::sanitize( array( 'levels' => array( 2, 3 ) ) )['corrected'] );
	}

	public function test_post_types() {
		register_post_type( 'perftoc_private', array( 'public' => false ) );
		$types = Settings::sanitize( array( 'post_types' => array( 'post', 'page', 'nope', 'perftoc_private', 'attachment' ) ) )['settings']['post_types'];
		$this->assertSame( array( 'post', 'page' ), $types );
		unregister_post_type( 'perftoc_private' );
	}

	public function test_title() {
		$this->assertNull( Settings::sanitize( array( 'title' => null ) )['settings']['title'] );
		$this->assertSame( '', Settings::sanitize( array( 'title' => '' ) )['settings']['title'] );
		$this->assertSame( 'Hi', Settings::sanitize( array( 'title' => '<b>Hi</b>' ) )['settings']['title'] );
	}

	public function test_empty_title_saves_empty_string() {
		Settings::update( array( 'title' => '' ) );
		$this->assertSame( '', Settings::get()['title'] );
	}

	public function test_no_levels_ticked_stores_default_and_reports_levels() {
		$corrected = Settings::update( array( 'levels' => array() ) );
		$this->assertSame( array( 2, 3, 4 ), Settings::get()['levels'] );
		$this->assertContains( 'levels', $corrected );
	}

	public function test_update_stores_without_autoload() {
		Settings::update( array( 'min_headings' => 4 ) );
		$this->assertSame( 4, get_option( Settings::OPTION )['min_headings'] );
		$this->assertArrayNotHasKey( Settings::OPTION, wp_load_alloptions( true ) );
		Settings::update( array( 'min_headings' => 5 ) );
		$this->assertArrayNotHasKey( Settings::OPTION, wp_load_alloptions( true ) );
	}

	public function test_get_reads_at_most_once() {
		global $wpdb;
		Settings::get();
		$before = $wpdb->num_queries;
		Settings::get();
		$this->assertSame( $before, $wpdb->num_queries );
	}

	public function test_list_args() {
		$this->assertSame( array(), Settings::sanitize_list_args( array() ) );
		$this->assertSame( array( 2, 3 ), Settings::sanitize_list_args( array( 'levels' => '2,3' ) )['levels'] );
		$this->assertSame( array( 2, 3 ), Settings::sanitize_list_args( array( 'levels' => array( 2, 3 ) ) )['levels'] );
		$out = Settings::sanitize_list_args(
			array(
				'ordered'     => 'yes',
				'collapsed'   => 0,
				'collapsible' => 'no',
				'other'       => 1,
			)
		);
		$this->assertSame(
			array(
				'ordered'     => true,
				'collapsed'   => false,
				'collapsible' => false,
			),
			$out
		);
	}
}
