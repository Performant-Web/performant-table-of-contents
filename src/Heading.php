<?php
/**
 * One heading found in the content.
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents;

/**
 * A plain value: what HeadingScanner read, nothing more. The text is raw (escape it when printing).
 */
final class Heading {

	/**
	 * Heading level, 1 to 6.
	 *
	 * @var int
	 */
	public $level;

	/**
	 * Plain text, entities decoded, whitespace collapsed.
	 *
	 * @var string
	 */
	public $text;

	/**
	 * The id already on the heading, or null.
	 *
	 * @var string|null
	 */
	public $id;

	/**
	 * Position among the returned headings, from 0.
	 *
	 * @var int
	 */
	public $index;

	/**
	 * Position among all heading tags in the HTML, listed or not; -1 when unknown.
	 *
	 * @var int
	 */
	public $position;

	/**
	 * Build a heading.
	 *
	 * @param int         $level Heading level, 1 to 6.
	 * @param string      $text  Plain text.
	 * @param string|null $id    Existing id or null.
	 * @param int         $index Position among the returned headings.
	 * @param int         $position Position among all heading tags in the HTML.
	 */
	public function __construct( int $level, string $text, ?string $id, int $index, int $position = -1 ) {
		$this->level    = $level;
		$this->text     = $text;
		$this->id       = $id;
		$this->index    = $index;
		$this->position = $position;
	}
}
