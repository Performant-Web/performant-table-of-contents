<?php
/**
 * Puts the automatic list marker into the content of chosen post types (SPEC §9 component 12, F2).
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents;

use WP_HTML_Tag_Processor;

/**
 * Adds one comment marker; ContentFilter turns it into the list, applies the minimum and drops it
 * when a block or shortcode list is on the page. Anything else is returned byte for byte.
 */
class AutoInsert {

	private const PROBE = ' data-perftoc-at="1"';

	/**
	 * Hook one priority below ContentFilter, so the marker is placed against the HTML the list is built from.
	 */
	public static function register(): void {
		add_filter( 'the_content', array( new self(), 'filter' ), ContentFilter::PRIORITY - 1 );
	}

	/**
	 * The filter.
	 *
	 * @param string $content Finished post content.
	 */
	public function filter( $content ): string {
		$content = (string) $content;
		if ( ! Context::automatic() ) {
			return $content;
		}
		$post = get_post();
		if ( null === $post || get_post_meta( $post->ID, PostOptOut::META, true ) ) {
			return $content;
		}

		$settings = Settings::get();
		$first    = null;
		foreach ( ( new HeadingScanner() )->scan( $content )['headings'] as $heading ) {
			if ( $heading->position >= 0 && in_array( $heading->level, (array) $settings['levels'], true ) ) {
				$first = $heading;
				break;
			}
		}
		if ( null === $first ) {
			return $content;
		}

		$marker = Shortcode::marker( 'auto', array() );
		if ( 'top' === $settings['position'] ) {
			return $marker . $content;
		}
		return $this->before_heading( $content, $first->position, $marker );
	}

	/**
	 * Insert the marker right before the nth heading tag.
	 *
	 * The Tag Processor has no public offsets, so the heading is tagged with a temporary attribute,
	 * found in the updated HTML, and the attribute taken out again.
	 *
	 * @param string $html     Content.
	 * @param int    $position Heading tag number among all heading tags, from 0.
	 * @param string $marker   The marker.
	 */
	private function before_heading( string $html, int $position, string $marker ): string {
		$p   = new WP_HTML_Tag_Processor( $html );
		$pos = 0;
		while ( $p->next_tag() ) {
			if ( $p->is_tag_closer() || ! preg_match( '/^H[1-6]$/', (string) $p->get_tag() ) ) {
				continue;
			}
			if ( $pos++ !== $position ) {
				continue;
			}
			$p->set_attribute( 'data-perftoc-at', '1' );
			$tagged = $p->get_updated_html();
			$at     = strpos( $tagged, self::PROBE );
			$start  = false === $at ? false : strrpos( substr( $tagged, 0, $at ), '<' );
			if ( false === $start ) {
				return $html;
			}
			return substr( $tagged, 0, $start ) . $marker . substr( $tagged, $start, $at - $start ) . substr( $tagged, $at + strlen( self::PROBE ) );
		}
		return $html;
	}
}
