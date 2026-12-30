<?php
/**
 * Writes stable heading ids into a post when it is saved (SPEC §9 component 7, F3).
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents;

use WP_HTML_Tag_Processor;

/**
 * Runs on wp_insert_post_data, so the ids go into the one save query and add none. Only adds an `id`
 * to a heading that has none; never replaces one (SPEC §6 rules 2 and 4).
 */
class IdWriter {

	/**
	 * Hook the filter.
	 */
	public static function register(): void {
		add_filter( 'wp_insert_post_data', array( new self(), 'filter' ), 10, 1 );
	}

	/**
	 * The filter.
	 *
	 * @param mixed $data Slashed post row about to be saved.
	 * @return mixed
	 */
	public function filter( $data ) {
		if ( ! is_array( $data ) || ! $this->qualifies( $data ) ) {
			return $data;
		}
		$content = wp_unslash( (string) $data['post_content'] );
		$written = $this->write( $content );
		if ( $written !== $content ) {
			$data['post_content'] = wp_slash( $written );
		}
		return $data;
	}

	/**
	 * Add ids to the headings of some HTML that have none.
	 *
	 * @param string $content Unslashed post content.
	 * @return string The content, byte for byte unless an id was added.
	 */
	public function write( string $content ): string {
		$scan  = ( new HeadingScanner() )->scan( $content );
		$used  = $scan['ids'];
		$maker = new IdMaker();
		$added = array(); // Heading tag position => id.
		foreach ( $scan['headings'] as $heading ) {
			if ( null !== $heading->id || $heading->position < 0 || $heading->level < 2 ) {
				continue;
			}
			$id                          = $maker->make( $heading->text, $used );
			$used[]                      = $id;
			$added[ $heading->position ] = $id;
		}
		if ( array() === $added ) {
			return $content;
		}
		return $this->apply( $content, $added );
	}

	/**
	 * How many ids write() would add to this content (the same rules, so the count never disagrees).
	 *
	 * @param string $content Unslashed post content.
	 */
	public function count_missing( string $content ): int {
		$written = $this->write( $content );
		if ( $written === $content ) {
			return 0;
		}
		$scanner = new HeadingScanner();
		$with    = count( $scanner->scan( $written )['ids'] );
		return max( 0, $with - count( $scanner->scan( $content )['ids'] ) );
	}

	/**
	 * Should this row be written to?
	 *
	 * @param array<string, mixed> $data Post row.
	 */
	private function qualifies( array $data ): bool {
		$type = (string) ( $data['post_type'] ?? '' );
		if ( 'revision' === $type || 'auto-draft' === ( $data['post_status'] ?? '' ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) {
			return false;
		}
		$content = wp_unslash( (string) ( $data['post_content'] ?? '' ) );
		if ( false === strpos( $content, '<h' ) ) {
			return false;
		}
		return has_block( Block::NAME, $content ) || in_array( $type, Settings::get()['post_types'], true );
	}

	/**
	 * Set the ids, only on headings with no id and, in block content, only inside a Heading block.
	 *
	 * @param string             $html Content.
	 * @param array<int, string> $added  Heading tag position => id.
	 */
	private function apply( string $html, array $added ): string {
		$has_blocks = has_blocks( $html );
		$stack      = array(); // Names of the blocks open at this point.
		$p          = new WP_HTML_Tag_Processor( $html );
		$pos        = 0;
		while ( $p->next_token() ) {
			$type = $p->get_token_type();
			if ( '#comment' === $type ) {
				$this->track_block( $p->get_modifiable_text(), $stack );
				continue;
			}
			if ( '#tag' !== $type || $p->is_tag_closer() || ! preg_match( '/^H[1-6]$/', (string) $p->get_tag() ) ) {
				continue;
			}
			$here = $pos++;
			if ( ! isset( $added[ $here ] ) || null !== $p->get_attribute( 'id' ) ) {
				continue;
			}
			// Another block's saved HTML must not change, or the editor flags it invalid.
			if ( $has_blocks && ! in_array( end( $stack ), array( 'core/heading', 'heading' ), true ) ) {
				continue;
			}
			$p->set_attribute( 'id', $added[ $here ] );
		}
		return $p->get_updated_html();
	}

	/**
	 * Keep the stack of open blocks from a comment's text.
	 *
	 * @param string   $comment Comment text, without the markers.
	 * @param string[] $stack   Open block names, changed here.
	 */
	private function track_block( string $comment, array &$stack ): void {
		$comment = trim( $comment );
		if ( preg_match( '/^\/wp:([a-z0-9_-]+(?:\/[a-z0-9_-]+)?)\s*$/', $comment, $m ) ) {
			array_pop( $stack );
		} elseif ( preg_match( '/^wp:([a-z0-9_-]+(?:\/[a-z0-9_-]+)?)(\s.*?)?(\/)?$/s', $comment, $m ) && empty( $m[3] ) ) {
			$stack[] = $m[1];
		}
	}
}
