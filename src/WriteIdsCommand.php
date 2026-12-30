<?php
/**
 * `wp perftoc write-ids`: write heading ids into published posts (SPEC §9 component 20, F13).
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents;

use WP_Query;

/**
 * A dry run unless --yes. The logic is in run() and calls no WP_CLI method, so PHPUnit can test it.
 */
class WriteIdsCommand {

	private const BATCH = 100; // Posts read at a time.

	/**
	 * Write heading ids into published posts of the ticked post types.
	 *
	 * ## OPTIONS
	 *
	 * [--yes]
	 * : Write the ids. Without it, only list what would be written.
	 *
	 * @param string[]             $args       Positional arguments (none).
	 * @param array<string, mixed> $assoc_args Flags.
	 */
	public function __invoke( $args, $assoc_args ): void {
		unset( $args );
		$result = $this->run( (bool) \WP_CLI\Utils\get_flag_value( $assoc_args, 'yes', false ) );
		foreach ( $result['lines'] as $line ) {
			\WP_CLI::log( $line );
		}
		if ( 0 !== $result['exit'] ) {
			\WP_CLI::halt( $result['exit'] );
		}
	}

	/**
	 * Do the work.
	 *
	 * @param bool $yes Write, rather than list.
	 * @return array{lines: string[], exit: int}
	 */
	public function run( bool $yes ): array {
		$types = Settings::get()['post_types'];
		if ( array() === $types ) {
			return array(
				'lines' => array( 'No post type is ticked in Settings → Table of Contents. Nothing was written.' ),
				'exit'  => 0,
			);
		}

		$kses = false !== has_filter( 'content_save_pre', 'wp_filter_post_kses' );
		if ( $yes ) {
			// No current user under WP-CLI, so kses would strip markup (SPEC §6 rule 2).
			kses_remove_filters();
		}
		try {
			$out = $this->process( $types, $yes );
		} finally {
			if ( $yes && $kses ) {
				kses_init_filters();
			}
		}
		return $out;
	}

	/**
	 * Walk the posts in batches of 100, lowest ID first.
	 *
	 * @param string[] $types Post types.
	 * @param bool     $yes   Write.
	 * @return array{lines: string[], exit: int}
	 */
	private function process( array $types, bool $yes ): array {
		$writer = new IdWriter();
		$lines  = array();
		$posts  = 0;
		$ids    = 0;
		$failed = 0;
		$last   = 0;
		$full   = false;
		$filter = static function ( string $where ) use ( &$last ): string {
			global $wpdb;
			return $where . $wpdb->prepare( " AND {$wpdb->posts}.ID > %d", $last );
		};
		add_filter( 'posts_where', $filter );
		try {
			do {
				$query = new WP_Query(
					array(
						'post_type'        => $types,
						'post_status'      => 'publish',
						'posts_per_page'   => self::BATCH,
						'fields'           => 'ids',
						'no_found_rows'    => true,
						'orderby'          => 'ID',
						'order'            => 'ASC',
						'suppress_filters' => false,
					)
				);
				$batch = array_map( static fn( $p ) => $p instanceof \WP_Post ? $p->ID : (int) $p, (array) $query->posts );
				$full  = count( $batch ) === self::BATCH;
				foreach ( $batch as $id ) {
					$last = max( $last, $id );
					$post = get_post( $id );
					if ( ! $post ) {
						continue;
					}
					$n = $writer->count_missing( $post->post_content );
					if ( 0 === $n ) {
						continue;
					}
					$title = trim( wp_strip_all_tags( get_the_title( $post ) ) );
					$title = '' === $title ? '(no title)' : $title;
					if ( ! $yes ) {
						$lines[] = "$id\t$title\t" . $this->noun( $n, 'id', 'ids' ) . ' to write';
						++$posts;
						$ids += $n;
						continue;
					}
					$saved = $this->save( $id, $post->post_content );
					if ( is_wp_error( $saved ) || ! $saved ) {
						++$failed;
						$msg     = is_wp_error( $saved ) ? $saved->get_error_message() : 'unknown error';
						$lines[] = "Post $id could not be saved: $msg";
						continue;
					}
					$lines[] = "$id\t$title\t" . $this->noun( $n, 'id', 'ids' ) . ' written';
					++$posts;
					$ids += $n;
				}
			} while ( $full );
		} finally {
			remove_filter( 'posts_where', $filter );
		}
		return $this->summary( $lines, $yes, $posts, $ids, $failed );
	}

	/**
	 * One save per post, so IdWriter's own filter writes the ids (never built here).
	 *
	 * @param int    $id      Post ID.
	 * @param string $content Stored content.
	 * @return int|\WP_Error 0 or a WP_Error when the save failed.
	 */
	private function save( int $id, string $content ) {
		return wp_update_post(
			array(
				'ID'           => $id,
				'post_content' => wp_slash( $content ),
			),
			true
		);
	}

	/**
	 * Add the closing line.
	 *
	 * @param string[] $lines  Lines so far.
	 * @param bool     $yes    Write mode.
	 * @param int      $posts  Posts listed or written.
	 * @param int      $ids    Ids listed or written.
	 * @param int      $failed Failed saves.
	 * @return array{lines: string[], exit: int}
	 */
	private function summary( array $lines, bool $yes, int $posts, int $ids, int $failed ): array {
		if ( 0 === $posts && 0 === $failed ) {
			$lines[] = 'No published post needs heading ids. Nothing was written.';
		} elseif ( $yes ) {
			$lines[] = sprintf( 'Wrote %s to %s.', $this->noun( $ids, 'id', 'ids' ), $this->noun( $posts, 'post', 'posts' ) )
				. ( $failed ? ' ' . $this->noun( $failed, 'post', 'posts' ) . ' could not be saved.' : '' );
		} else {
			$lines[] = sprintf(
				'Dry run: %s would get %s. Nothing was saved. Run again with --yes to write them.',
				$this->noun( $posts, 'post', 'posts' ),
				$this->noun( $ids, 'id', 'ids' )
			);
		}
		return array(
			'lines' => $lines,
			'exit'  => $failed ? 1 : 0,
		);
	}

	/**
	 * A count with its noun in the right number: "1 id", "2 ids".
	 *
	 * @param int    $n        Count.
	 * @param string $singular Noun for 1.
	 * @param string $plural   Noun for any other count.
	 */
	private function noun( int $n, string $singular, string $plural ): string {
		return $n . ' ' . ( 1 === $n ? $singular : $plural );
	}
}
