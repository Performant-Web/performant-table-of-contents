<?php
/**
 * The plugin's section in Site Health → Info.
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents;

/**
 * Adds the diagnostics through `debug_information`; Site Health applies its own capability check.
 */
final class SiteHealthInfo {

	/**
	 * Hook the filter (admin only).
	 */
	public static function register(): void {
		add_filter( 'debug_information', array( self::class, 'add' ) );
	}

	/**
	 * Add the section.
	 *
	 * @param mixed $info Site Health info.
	 * @return mixed
	 */
	public static function add( $info ) {
		if ( ! is_array( $info ) ) {
			return $info;
		}
		$fields = array();
		foreach ( Diagnostics::pairs() as $label => $value ) {
			$fields[ $label ] = array(
				'label' => $label,
				'value' => $value,
			);
		}
		$info['performant-table-of-contents'] = array(
			'label'  => __( 'Performant Table of Contents', 'performant-table-of-contents' ),
			'fields' => $fields,
		);
		return $info;
	}
}
