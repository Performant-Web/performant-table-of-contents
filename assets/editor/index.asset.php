<?php
/**
 * Dependencies and version of the block's editor script.
 *
 * @package Performant\TableOfContents
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'dependencies' => array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-data', 'wp-element', 'wp-i18n' ),
	'version'      => defined( 'PERFTOC_VERSION' ) ? PERFTOC_VERSION : '0',
);
