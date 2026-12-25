<?php
/**
 * Uninstall: removes what the plugin stores, on every site of a network, unless that site chose "keep data".
 * Post content is never edited: heading ids and block comments stay (SPEC §14).
 *
 * @package Performant\TableOfContents
 */

// This file must parse on old PHP, as the bootstrap does: no PHP 8 syntax here.

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Same as Lifecycle::registry(); a test keeps them equal.
$perftoc_stored = array(
	'options'   => array( 'perftoc_settings', 'perftoc_db_version' ),
	'post_meta' => array( '_perftoc_off' ),
);

$perftoc_sites = is_multisite() ? get_sites(
	array(
		'fields' => 'ids',
		'number' => 0,
	)
) : array( get_current_blog_id() );

foreach ( $perftoc_sites as $perftoc_site ) {
	if ( is_multisite() ) {
		switch_to_blog( $perftoc_site );
	}

	$perftoc_settings = get_option( 'perftoc_settings' );
	if ( ! is_array( $perftoc_settings ) || empty( $perftoc_settings['keep_data'] ) ) {
		foreach ( $perftoc_stored['options'] as $perftoc_option ) {
			delete_option( $perftoc_option );
		}
		foreach ( $perftoc_stored['post_meta'] as $perftoc_meta_key ) {
			delete_post_meta_by_key( $perftoc_meta_key );
		}
	}

	if ( is_multisite() ) {
		restore_current_blog();
	}
}
