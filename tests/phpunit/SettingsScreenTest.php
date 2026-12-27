<?php
/**
 * SettingsScreen: the admin form and its saving.
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents\Tests;

// phpcs:disable WordPress.Security.NonceVerification.Missing -- the test sets up its own nonce.

use Performant\TableOfContents\Settings;
use Performant\TableOfContents\SettingsScreen;
use WP_UnitTestCase;

/**
 * Covers SettingsScreen (SPEC §9 component 3, §12 F7).
 */
class SettingsScreenTest extends WP_UnitTestCase {

	/**
	 * Clean globals and cached settings.
	 */
	public function tear_down(): void {
		$_POST                     = array();
		$_REQUEST                  = array();
		$_SERVER['REQUEST_METHOD'] = 'GET';
		Settings::reset();
		parent::tear_down();
	}

	/**
	 * Log in as a role.
	 *
	 * @param string $role Role name.
	 */
	private function login( string $role ): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => $role ) ) );
	}

	/**
	 * Render, as a POST when values are given.
	 *
	 * @param array|null $values Posted perftoc values, or null for a plain view.
	 * @param bool       $nonce  Whether to send a valid nonce.
	 */
	private function render( ?array $values = null, bool $nonce = true ): string {
		if ( null !== $values ) {
			$_SERVER['REQUEST_METHOD'] = 'POST';
			$_POST                     = array( 'perftoc' => $values );
			if ( $nonce ) {
				$_POST['_wpnonce'] = wp_create_nonce( SettingsScreen::NONCE );
			}
			$_REQUEST = $_POST;
		}
		$level = ob_get_level();
		ob_start();
		try {
			SettingsScreen::render();
			return (string) ob_get_contents();
		} finally {
			while ( ob_get_level() > $level ) {
				ob_end_clean();
			}
		}
	}

	/**
	 * Every field is there with its default.
	 */
	public function test_admin_sees_every_field_with_defaults(): void {
		$this->login( 'administrator' );
		$html = $this->render();
		foreach ( array( 'post_types', 'position', 'min_headings', 'levels', 'ordered', 'title', 'collapsed', 'offset', 'smooth', 'keep_data' ) as $key ) {
			$this->assertStringContainsString( 'perftoc[' . $key . ']', $html, $key );
		}
		$this->assertStringContainsString( 'value="3"', $html );
		$this->assertMatchesRegularExpression( '/value="before_first_heading" checked/', $html );
		$this->assertMatchesRegularExpression( '/value="2" checked/', $html );
		$this->assertDoesNotMatchRegularExpression( '/value="5" checked/', $html );
		$this->assertStringNotContainsString( 'name="perftoc[post_types][]" value="attachment"', $html );
		foreach ( array( 'sub_headings', 'sticky', 'text_color', 'link_color', 'background_color', 'border_color', 'max_width', 'font_size' ) as $key ) {
			$this->assertStringContainsString( 'perftoc[' . $key . ']', $html, $key );
		}
		$this->assertMatchesRegularExpression( '/value="off" checked/', $html );
		$this->assertDoesNotMatchRegularExpression( '/id="perftoc-sticky"[^>]* checked/', $html );
		$this->assertMatchesRegularExpression( '/id="perftoc-link_color" name="perftoc\[link_color\]" value=""/', $html );
		$this->assertStringContainsString( 'Stays in view only while its parent container is on screen; some themes stop this.', $html );
	}

	/**
	 * Bad design values are cleared and named.
	 */
	public function test_bad_design_values_are_named(): void {
		$this->login( 'administrator' );
		$html = $this->render(
			array(
				'levels'     => array( '2' ),
				'link_color' => 'red',
				'max_width'  => '-5',
			)
		);
		$this->assertStringContainsString( 'Link colour', $html );
		$this->assertStringContainsString( 'Maximum width', $html );
		$this->assertSame( '', get_option( Settings::OPTION )['link_color'] );
		$this->assertSame( '', get_option( Settings::OPTION )['max_width'] );
	}

	/**
	 * Low contrast is kept but warned about; good contrast is silent.
	 */
	public function test_low_contrast_warns(): void {
		$this->login( 'administrator' );
		$html = $this->render(
			array(
				'levels'           => array( '2' ),
				'text_color'       => '#777777',
				'background_color' => '#ffffff',
			)
		);
		$this->assertStringContainsString( 'under 4.5:1', $html );
		$this->assertSame( '#777777', get_option( Settings::OPTION )['text_color'] );
		$html = $this->render(
			array(
				'levels'           => array( '2' ),
				'text_color'       => '#000000',
				'background_color' => '#ffffff',
			)
		);
		$this->assertStringNotContainsString( 'under 4.5:1', $html );
	}

	/**
	 * An editor cannot save a colour.
	 */
	public function test_editor_cannot_save_colour(): void {
		$this->login( 'editor' );
		$this->expectException( \WPDieException::class );
		try {
			$this->render( array( 'link_color' => '#0a5ca8' ) );
		} finally {
			$this->assertFalse( get_option( Settings::OPTION ) );
		}
	}

	/**
	 * Rendering stays inside the query budget.
	 */
	public function test_render_makes_at_most_three_queries(): void {
		global $wpdb;
		$this->login( 'administrator' );
		Settings::reset();
		// A real admin request has these warm already (Lifecycle::upgrade reads the version, core loads the theme).
		get_option( \Performant\TableOfContents\Lifecycle::VERSION_OPTION );
		wp_get_theme();
		$before = $wpdb->num_queries;
		$this->render();
		$this->assertLessThanOrEqual( 3, $wpdb->num_queries - $before );
	}

	/**
	 * A valid save keeps the values and says so.
	 */
	public function test_admin_saves(): void {
		$this->login( 'administrator' );
		$values = array(
			'post_types'   => array( 'post' ),
			'levels'       => array( '2', '3' ),
			'min_headings' => '2',
			'offset'       => '10',
		);
		$html   = $this->render( $values );
		$this->assertStringContainsString( 'Settings saved.', $html );
		$this->assertSame( array( 'post' ), get_option( Settings::OPTION )['post_types'] );
		$this->assertSame( 2, get_option( Settings::OPTION )['min_headings'] );
	}

	/**
	 * Bad numbers are corrected and named.
	 */
	public function test_corrected_values_are_named(): void {
		$this->login( 'administrator' );
		$values = array(
			'levels'       => array( '2' ),
			'min_headings' => '0',
			'offset'       => '-5',
		);
		$html   = $this->render( $values );
		$this->assertStringContainsString( 'Minimum headings', $html );
		$this->assertStringContainsString( 'Offset', $html );
		$this->assertSame( 1, get_option( Settings::OPTION )['min_headings'] );
		$this->assertSame( 0, get_option( Settings::OPTION )['offset'] );

		$values = array(
			'levels' => array( '2' ),
			'offset' => 'abc',
		);
		$html   = $this->render( $values );
		$this->assertStringContainsString( 'Offset', $html );
		$this->assertSame( 0, get_option( Settings::OPTION )['offset'] );
	}

	/**
	 * Roles without manage_options are refused and nothing is saved.
	 *
	 * @dataProvider provide_roles
	 *
	 * @param string $role Role name.
	 */
	public function test_other_roles_are_refused( string $role ): void {
		$this->login( $role );
		$this->expectException( \WPDieException::class );
		try {
			$this->render( array( 'min_headings' => '7' ) );
		} finally {
			$this->assertFalse( get_option( Settings::OPTION ) );
		}
	}

	/**
	 * Roles to refuse.
	 *
	 * @return array<string,array<int,string>>
	 */
	public function provide_roles(): array {
		return array(
			'subscriber' => array( 'subscriber' ),
			'editor'     => array( 'editor' ),
		);
	}

	/**
	 * No nonce, no save.
	 */
	public function test_missing_nonce_saves_nothing(): void {
		$this->login( 'administrator' );
		$this->expectException( \WPDieException::class );
		try {
			$this->render( array( 'min_headings' => '7' ), false );
		} finally {
			$this->assertFalse( get_option( Settings::OPTION ) );
		}
	}
}
