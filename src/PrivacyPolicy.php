<?php
/**
 * The privacy-policy suggestion text (SPEC §9 component 17, §13).
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents;

/**
 * Tells Settings → Privacy → Policy Guide that the plugin stores no visitor data.
 * No exporter or eraser is registered: there is nothing to export or erase (SPEC §13).
 */
final class PrivacyPolicy {

	/**
	 * Admin only: core accepts the text on admin_init.
	 */
	public static function register(): void {
		add_action( 'admin_init', array( self::class, 'add_text' ) );
	}

	/**
	 * Register the suggested text.
	 */
	public static function add_text(): void {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		wp_add_privacy_policy_content(
			'Performant Table of Contents',
			wp_kses_post( wpautop( __( 'Performant Table of Contents stores no data about visitors, sets no cookies and makes no outside requests. It has nothing to export or erase.', 'performant-table-of-contents' ), false ) )
		);
	}
}
