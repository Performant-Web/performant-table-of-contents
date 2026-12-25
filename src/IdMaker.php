<?php
/**
 * Makes heading ids from text, unique against the ids already on the page (SPEC §9 component 6, F3).
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents;

/**
 * Pure logic: no database, no HTML. Callers make ids in document order, so the same content gives the
 * same ids at save and at render.
 */
class IdMaker {

	private const MAX_LENGTH = 80;
	private const FALLBACK   = 'section';

	/**
	 * Make an id for a heading that has none.
	 *
	 * @param string   $text Heading text.
	 * @param string[] $used Ids already on the page, compared case-sensitively.
	 * @return string
	 */
	public function make( string $text, array $used ): string {
		$id = $this->slug( $text );
		if ( '' === $id ) {
			$id = self::FALLBACK;
		}

		// The filter may rename the id; a result that cleans to nothing keeps the made id.
		$filtered = apply_filters( 'perftoc_heading_id', $id, $text );
		if ( is_string( $filtered ) ) {
			$cleaned = $this->slug( $filtered );
			if ( '' !== $cleaned ) {
				$id = $cleaned;
			}
		}

		return $this->unique( $id, $used );
	}

	/**
	 * Lower-case, keep letters, numbers and combining marks, join everything else with `-`, cut to 80.
	 *
	 * @param string $text Any text.
	 * @return string Possibly empty.
	 */
	private function slug( string $text ): string {
		$lower   = mb_strtolower( $text, 'UTF-8' );
		$joined  = preg_replace( '/[^\p{L}\p{N}\p{M}]+/u', '-', $lower ) ?? '';
		$trimmed = trim( $joined, '-' );

		return rtrim( mb_substr( $trimmed, 0, self::MAX_LENGTH, 'UTF-8' ), '-' );
	}

	/**
	 * Add `-2`, `-3`… until the id is not used. The base is shortened so the whole id stays within 80.
	 *
	 * @param string   $id   Candidate id.
	 * @param string[] $used Ids already on the page.
	 * @return string
	 */
	private function unique( string $id, array $used ): string {
		if ( ! in_array( $id, $used, true ) ) {
			return $id;
		}

		for ( $n = 2; ; ++$n ) {
			$suffix    = '-' . $n;
			$base      = mb_substr( $id, 0, self::MAX_LENGTH - mb_strlen( $suffix, 'UTF-8' ), 'UTF-8' );
			$candidate = rtrim( $base, '-' ) . $suffix;
			if ( ! in_array( $candidate, $used, true ) ) {
				return $candidate;
			}
		}
	}
}
