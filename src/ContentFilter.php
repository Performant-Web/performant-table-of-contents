<?php
/**
 * One late the_content pass: swaps list markers for lists, adds missing heading ids for this view (SPEC §9 component 13).
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents;

use WP_HTML_Tag_Processor;

/**
 * Changes nothing but heading ids that are missing and the markers (SPEC §6 rule 2). Writes nothing to the database.
 */
class ContentFilter {

	/**
	 * Runs after do_blocks (9), wptexturize/wpautop (10), do_shortcode (11) and wp_filter_content_tags (12),
	 * and after plugins that add heading ids to the finished HTML at the default priority.
	 */
	public const PRIORITY = 100;

	private const MARKER = '/<!-- perftoc:(placed|auto):([A-Za-z0-9+\/=]*) -->/';

	/**
	 * Hook the filter.
	 */
	public static function register(): void {
		add_filter( 'the_content', array( new self(), 'filter' ), self::PRIORITY );
	}

	/**
	 * The filter.
	 *
	 * @param string $content Finished post content.
	 */
	public function filter( $content ): string {
		$content = (string) $content;
		if ( false === strpos( $content, '<!-- perftoc:' ) ) {
			return $content;
		}
		// wpautop wraps a lone shortcode in <p>; a list cannot live in a <p>.
		$content = (string) preg_replace( '/<p>\s*(' . trim( self::MARKER, '/' ) . ')\s*<\/p>/', '$1', $content );
		if ( ! preg_match_all( self::MARKER, $content, $found, PREG_SET_ORDER ) ) {
			return $content;
		}

		$markers = $this->markers( $found );
		if ( array() === $markers ) {
			return $this->swap( $content, array(), array() );
		}

		$settings = Settings::get();
		$scan     = ( new HeadingScanner() )->scan( $content );
		$headings = $scan['headings'];
		$content  = $this->add_ids( $content, $headings, $scan['ids'], $this->wanted_levels( $markers, $settings ) );

		$lists = array();
		foreach ( $markers as $key => $marker ) {
			$lists[ $key ] = $this->list_for( $marker, $headings, $settings, false );
		}

		// Only the first list printed, in content order, may stick (F10 line 6).
		$first = array(
			'key'    => null,
			'html'   => '',
			'sticky' => false,
		);
		foreach ( $found as $m ) {
			if ( '' !== ( $lists[ $m[0] ] ?? '' ) ) {
				$first['key'] = $m[0];
				break;
			}
		}
		if ( null !== $first['key'] ) {
			$marker          = $markers[ $first['key'] ];
			$first['sticky'] = Appearance::to_sticky( array_merge( $settings, $marker['args'] )['sticky'] ?? false );
			$first['html']   = $first['sticky'] ? $this->list_for( $marker, $headings, $settings, true ) : $lists[ $first['key'] ];
		}
		return $this->swap( $content, $lists, $settings, $first );
	}

	/**
	 * Markers that may print, by their full text; the rest are dropped (they get '' in swap()).
	 *
	 * @param array<int, array<int, string>> $found preg_match_all results.
	 * @return array<string, array{kind: string, args: array<string, mixed>}>
	 */
	private function markers( array $found ): array {
		$has_placed = false;
		foreach ( $found as $m ) {
			$has_placed = $has_placed || 'placed' === $m[1];
		}
		$allowed = array();
		$out     = array();
		foreach ( $found as $m ) {
			$kind = $m[1];
			if ( 'auto' === $kind && $has_placed ) {
				continue; // F2: never two lists from auto and a block.
			}
			if ( ! isset( $allowed[ $kind ] ) ) {
				$allowed[ $kind ] = 'auto' === $kind ? Context::automatic() : Context::placed();
			}
			if ( $allowed[ $kind ] ) {
				$out[ $m[0] ] = array(
					'kind' => $kind,
					'args' => $this->decode( $m[2] ),
				);
			}
		}
		return $out;
	}

	/**
	 * Payload to clean arguments; anything invalid is {}.
	 *
	 * @param string $payload Base64 JSON.
	 * @return array<string, mixed>
	 */
	private function decode( string $payload ): array {
		$json = base64_decode( $payload, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- marker payload.
		$data = false === $json ? null : json_decode( $json, true );
		return is_array( $data ) ? Settings::sanitize_list_args( $data ) : array();
	}

	/**
	 * Levels that any marker will list; used to decide which headings need an id.
	 *
	 * @param array<string, array<string, mixed>> $markers  Markers.
	 * @param array<string, mixed>                $settings Site settings.
	 * @return int[]
	 */
	private function wanted_levels( array $markers, array $settings ): array {
		$levels = array();
		foreach ( $markers as $marker ) {
			$levels = array_merge( $levels, (array) ( $marker['args']['levels'] ?? $settings['levels'] ) );
		}
		return array_map( 'intval', $levels );
	}

	/**
	 * Give an id to every returned heading without one: this view only, never replacing an id.
	 *
	 * @param string    $html     Content.
	 * @param Heading[] $headings Scanned headings (their ids are filled in).
	 * @param string[]  $used     Ids on the page.
	 * @param int[]     $levels   Levels some list wants.
	 */
	private function add_ids( string $html, array $headings, array $used, array $levels ): string {
		$maker = new IdMaker();
		$new   = array(); // Heading tag position => id.
		foreach ( $headings as $heading ) {
			if ( null !== $heading->id || $heading->position < 0 ) {
				continue;
			}
			if ( ! ( $heading->level >= 2 || in_array( 1, $levels, true ) ) ) {
				continue;
			}
			$id          = $maker->make( $heading->text, $used );
			$used[]      = $id;
			$heading->id = $id;

			$new[ $heading->position ] = $id;
		}
		if ( array() === $new ) {
			return $html;
		}

		$p   = new WP_HTML_Tag_Processor( $html );
		$pos = 0;
		while ( $p->next_tag() ) {
			if ( $p->is_tag_closer() || ! preg_match( '/^H[1-6]$/', (string) $p->get_tag() ) ) {
				continue;
			}
			if ( isset( $new[ $pos ] ) && null === $p->get_attribute( 'id' ) ) {
				$p->set_attribute( 'id', $new[ $pos ] );
			}
			++$pos;
		}
		return $p->get_updated_html();
	}

	/**
	 * Print one marker's list, or ''.
	 *
	 * @param array{kind: string, args: array<string, mixed>} $marker   The marker.
	 * @param Heading[]                                       $headings Headings with ids.
	 * @param array<string, mixed>                            $settings Site settings.
	 * @param bool                                            $sticky   Whether this list is the sticky one.
	 */
	private function list_for( array $marker, array $headings, array $settings, bool $sticky ): string {
		$args  = array_merge( $settings, $marker['args'] );
		$built = ( new ListBuilder() )->build( $headings, (array) $args['levels'] );
		// min_headings applies to automatic lists only; a hand-placed list prints with one heading.
		if ( 0 === $built['listed'] || ( 'auto' === $marker['kind'] && $built['listed'] < (int) $settings['min_headings'] ) ) {
			return '';
		}
		$args['sticky'] = $sticky;
		return ( new ListRenderer() )->render( $built['tree'], $args );
	}

	/**
	 * Replace every marker: its list, or nothing. The inline style goes once, before the first list printed.
	 *
	 * @param string                                          $content  Content.
	 * @param array<string,string>                            $lists    Marker text => list HTML.
	 * @param array<string, mixed>                            $settings Site settings.
	 * @param array{key: ?string, html: string, sticky: bool} $first    The first printed list.
	 */
	private function swap( string $content, array $lists, array $settings, array $first = array(
		'key'    => null,
		'html'   => '',
		'sticky' => false,
	) ): string {
		$styled = false;
		return (string) preg_replace_callback(
			self::MARKER,
			function ( array $m ) use ( $lists, $settings, $first, &$styled ) {
				$html = $lists[ $m[0] ] ?? '';
				if ( '' === $html ) {
					return '';
				}
				if ( $styled ) {
					return $html;
				}
				$styled = true;
				$args   = array_merge( $settings, array( 'sticky' => $first['sticky'] ) );
				return ( new ListRenderer() )->style( $args ) . $first['html'];
			},
			$content
		);
	}
}
