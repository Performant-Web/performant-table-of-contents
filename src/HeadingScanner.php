<?php
/**
 * Reads headings and existing ids from an HTML string (SPEC §6 rule 2, F1, F6).
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents;

use WP_HTML_Tag_Processor;

/**
 * Read-only, one pass. The Tag Processor builds no tree, so containers that hide their headings are
 * tracked by counting open and close tags of the same name; an unclosed one hides the rest, never a fatal.
 */
class HeadingScanner {

	private const SKIP_TAGS    = array( 'NAV', 'ASIDE', 'HEADER' );
	private const SKIP_CLASSES = array( 'wp-block-query', 'wp-block-post-template' );
	private const HEADINGS     = array( 'H1', 'H2', 'H3', 'H4', 'H5', 'H6' );

	/**
	 * Scan HTML.
	 *
	 * @param string $html Post content as it reaches the_content.
	 * @return array{headings: Heading[], ids: string[]}
	 */
	public function scan( string $html ): array {
		$headings = array();
		$ids      = array();
		if ( '' === $html ) {
			return array(
				'headings' => $headings,
				'ids'      => $ids,
			);
		}

		$p         = new WP_HTML_Tag_Processor( $html );
		$skip_name = null; // Tag name of the excluded container we are inside.
		$skip_open = 0;    // Open tags of that name not yet closed.
		$current   = null; // Heading being read: level, id, text, tag.
		$position  = 0;    // Heading tags seen so far, listed or not, so a second pass can find this one again.

		while ( $p->next_token() ) {
			$type = $p->get_token_type();

			if ( '#text' === $type ) {
				if ( null !== $current ) {
					$current['text'] .= $p->get_modifiable_text();
				}
				continue;
			}
			if ( '#tag' !== $type ) {
				continue;
			}

			$tag = (string) $p->get_tag();

			if ( $p->is_tag_closer() ) {
				if ( null !== $current && $current['tag'] === $tag ) {
					$this->finish( $current, $headings );
					$current = null;
				} elseif ( null !== $skip_name && $skip_name === $tag && 0 === --$skip_open ) {
					$skip_name = null;
				}
				continue;
			}

			$id = $p->get_attribute( 'id' );
			if ( is_string( $id ) && '' !== $id ) {
				$ids[ $id ] = true;
			}

			$here = in_array( $tag, self::HEADINGS, true ) ? $position++ : -1;

			if ( null !== $skip_name ) {
				if ( $skip_name === $tag ) {
					++$skip_open;
				}
				continue;
			}
			if ( null !== $current ) {
				continue;
			}
			if ( $this->is_skipping_container( $p, $tag ) ) {
				$skip_name = $tag;
				$skip_open = 1;
			} elseif ( in_array( $tag, self::HEADINGS, true ) && ! $p->has_class( 'perftoc-skip' ) ) {
				$current = array(
					'tag'   => $tag,
					'level' => (int) substr( $tag, 1 ),
					'id'    => is_string( $id ) && '' !== $id ? $id : null,
					'text'  => '',
					'pos'   => $here,
				);
			}
		}
		if ( null !== $current ) {
			$this->finish( $current, $headings );
		}

		return array(
			'headings' => $headings,
			'ids'      => array_map( 'strval', array_keys( $ids ) ),
		);
	}

	/**
	 * Is this opening tag a container whose headings are not this page's?
	 *
	 * @param WP_HTML_Tag_Processor $p   Processor on the tag.
	 * @param string                $tag Upper-case tag name.
	 */
	private function is_skipping_container( WP_HTML_Tag_Processor $p, string $tag ): bool {
		if ( in_array( $tag, self::SKIP_TAGS, true ) ) {
			return true;
		}
		foreach ( self::SKIP_CLASSES as $class_name ) {
			if ( $p->has_class( $class_name ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Clean the text, ask the filter, and keep the heading.
	 *
	 * @param array<string, mixed> $current  The heading read.
	 * @param Heading[]            $headings Result list, added to.
	 */
	private function finish( array $current, array &$headings ): void {
		$raw     = is_string( $current['text'] ) ? $current['text'] : '';
		$text    = str_replace( "\u{A0}", ' ', $raw );
		$text    = trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
		$heading = new Heading( (int) $current['level'], $text, is_string( $current['id'] ) ? $current['id'] : null, count( $headings ), (int) ( $current['pos'] ?? -1 ) );

		/**
		 * Return true to leave a heading out of the list.
		 *
		 * @param bool    $skip    Whether to skip it.
		 * @param Heading $heading The heading.
		 */
		if ( ! apply_filters( 'perftoc_skip_heading', false, $heading ) ) {
			$headings[] = $heading;
		}
	}
}
