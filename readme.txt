=== Performant Table of Contents ===
Tags: table of contents, toc, headings, anchor links, block
Requires at least: 6.8
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A table of contents block that lists a page's headings with jump links. No script, no layout shift, and nothing on pages that don't use it.

== Description ==

Performant Table of Contents is in development and not yet released.

== Frequently Asked Questions ==

= What happens when I deactivate the plugin? =

Nothing is deleted. While it is off, a table of contents block prints nothing and the `[perftoc]` shortcode shows as plain text.

= What happens when I delete the plugin? =

Its settings and the per-post "no table of contents" choices are removed, on every site of a network. Your posts are never edited: the heading ids and block comments stay in your content. To keep the settings, turn on "keep data" before deleting.

= Do heading links keep working after I edit a heading? =

Yes. When you save a post that has the block, or whose type is ticked in the settings, the plugin adds an id to each heading that has none, and never changes one that exists. Headings inside other blocks (such as Custom HTML) get an id only when the page is shown. Page builders that keep their content outside the normal post content are not written to; their lists use ids made when the page is shown.

== Changelog ==

= 0.1.0 =
* In development.
* Heading ids are written when a post is saved, so links stay the same after a heading is edited.
* Settings → Privacy → Policy Guide states that the plugin stores no visitor data.
* The Table of Contents block shows a live preview of the headings in the editor, with its settings in the sidebar.
