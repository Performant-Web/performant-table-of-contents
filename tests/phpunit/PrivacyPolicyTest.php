<?php
/**
 * PrivacyPolicy: the suggested privacy-policy text.
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents\Tests;

use Performant\TableOfContents\PrivacyPolicy;
use WP_Privacy_Policy_Content;
use WP_UnitTestCase;

/**
 * Covers PrivacyPolicy (SPEC §9 component 17, §13).
 */
class PrivacyPolicyTest extends WP_UnitTestCase {

	/**
	 * Load the class that holds the suggested texts.
	 */
	public static function set_up_before_class(): void {
		parent::set_up_before_class();
		require_once ABSPATH . 'wp-admin/includes/class-wp-privacy-policy-content.php';
	}

	/**
	 * Run admin_init in the admin with only our callback, so core's update checks don't run.
	 */
	private function run_admin_init(): void {
		set_current_screen( 'dashboard' );
		remove_all_actions( 'admin_init' );
		PrivacyPolicy::register();
		do_action( 'admin_init' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core's hook.
	}

	/**
	 * Leave the admin.
	 */
	public function tear_down(): void {
		set_current_screen( 'front' );
		parent::tear_down();
	}

	/**
	 * After admin_init, the Policy Guide has our entry with the agreed text.
	 */
	public function test_suggested_text_is_registered_on_admin_init(): void {
		$this->run_admin_init();

		$ours = array_values(
			array_filter(
				WP_Privacy_Policy_Content::get_suggested_policy_text(),
				static fn( $entry ) => 'Performant Table of Contents' === $entry['plugin_name']
			)
		);

		$this->assertNotEmpty( $ours );
		$this->assertStringContainsString(
			'Performant Table of Contents stores no data about visitors, sets no cookies and makes no outside requests. It has nothing to export or erase.',
			$ours[0]['policy_text']
		);
	}

	/**
	 * Nothing is stored, so no exporter or eraser is registered.
	 */
	public function test_no_exporter_or_eraser_is_registered(): void {
		$this->run_admin_init();

		foreach ( array( 'wp_privacy_personal_data_exporters', 'wp_privacy_personal_data_erasers' ) as $filter ) {
			$keys = array_keys( (array) apply_filters( $filter, array() ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- core's filters.
			$ours = preg_grep( '/perftoc|performant-table-of-contents/i', $keys );
			$this->assertSame( array(), $ours, $filter );
		}
	}
}
