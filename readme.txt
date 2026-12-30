=== Performant Table of Contents ===
Contributors: performantweb
Tags: table of contents, toc, headings, anchor links, block
Requires at least: 6.8
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 0.2.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A table of contents block that lists a page's headings with jump links. No script, no layout shift, and nothing on pages that don't use it.

== Description ==

Performant Table of Contents adds a table of contents to a page. It lists the page's headings with jump links, nested by level, so readers can move straight to the part they want.

Use the Table of Contents block, or type the `[perftoc]` shortcode in classic content. You can also have the list added automatically before the first heading of the post types you choose, with a minimum number of headings before it appears.

What it promises:

* No JavaScript on the front end. The list is part of the page's HTML, so it works with scripts turned off.
* No layout shift. The list is printed in the content before the page is shown, and collapsing uses the browser's own `<details>` element.
* Nothing on pages you did not choose. The list appears only on single posts, pages or other single items of the types you selected, or where you placed the block or shortcode by hand.
* Heading ids are made once and kept. An id that is already there, typed by you or added by your theme or another plugin, is never changed.
* An empty list is never printed. With too few headings, the page shows nothing.
* No data leaves your site and no visitor data is stored.

To make ids permanent in posts you published earlier, run `wp perftoc write-ids` (a dry run), then `wp perftoc write-ids --yes`.

Settings are under Settings → Table of Contents: post types, position, minimum headings, which heading levels to list (H2 to H6, default H2 to H4), ordered or bulleted list, title, start collapsed, offset for a sticky header, and smooth scrolling for visitors who have not asked for less motion.

You can also collapse the sub-headings under each heading, keep the list in view while the reader scrolls, and set the text, link, background and border colours, the maximum width and the font size of the list. Leave any of these empty to keep your theme's look. None of them needs JavaScript on the front end.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/`, or install it from the Plugins screen.
2. Activate it through the Plugins screen.
3. Then choose how the list appears:
   * Add the Table of Contents block to a post or page.
   * Or type `[perftoc]` in classic content.
   * Or tick the post types you want under Settings → Table of Contents, and the list is added automatically.

Until you do one of these, nothing is printed on your site.

== Frequently Asked Questions ==

= What happens when I deactivate the plugin? =

Nothing is deleted. While it is off, a table of contents block prints nothing and the `[perftoc]` shortcode shows as plain text.

= What happens when I delete the plugin? =

Its settings and the per-post "no table of contents" choices are removed, on every site of a network. Your posts are never edited: the heading ids and block comments stay in your content. To keep the settings and the per-post choices, turn on "keep data" before deleting. For how to go back to an older version, see docs/ROLLBACK.md in the plugin's folder.

= Do heading links keep working after I edit a heading? =

Yes. When you save a post that has the block, or whose type is ticked in the settings, the plugin adds an id to each heading from H2 to H6 that has none, and never changes one that exists. Headings inside other blocks (such as Custom HTML) get an id only when the page is shown. Page builders that keep their content outside the normal post content are not written to; their lists use ids made when the page is shown.

= How do I write ids into posts I published before installing? =

Run `wp perftoc write-ids` to see which published posts of the ticked post types would get ids. It saves nothing. Then run `wp perftoc write-ids --yes` to write them. Ids already there are kept, and a post that needs none is not saved. On a network, add `--url=<site>` for each site.

= My sticky header covers the heading I jumped to. What do I do? =

Set the offset under Settings → Table of Contents to the height of your header in pixels. The linked headings then stop that far below the top of the window. If the header changes height when you scroll, set the offset to its tallest height.

= The editor says "No headings found in this content. Headings added by a page builder's own widgets may not appear". Why? =

The plugin reads the headings in the content that WordPress passes to the page. Some page builders draw their own widgets, such as headings in a builder's text or heading widget, after that step, so their headings are not in the content and the list cannot see them. Headings in the normal content, reusable blocks, synced patterns, shortcodes, Custom HTML blocks and classic content are found.

= How do I leave one heading out of the list? =

In the block editor, select the heading, open Advanced, and add `perftoc-skip` to the Additional CSS class(es) field. The heading stays on the page; only the list leaves it out.

= Does it add JavaScript to my site? =

No. The front end has no JavaScript. Collapsing the list uses the `<details>` element that browsers provide. The editor uses a small script, but only while you edit.

= For developers: which filters can I use? =

* `perftoc_levels`: change the heading levels that are listed.
* `perftoc_max_headings`: change the maximum number of headings listed (default 100).
* `perftoc_heading_id`: change the id made for a heading, given the id and the heading's text.
* `perftoc_skip_heading`: return true to leave a heading out of the list.
* `perftoc_should_print`: change whether the list is printed in the current context.
* `perftoc_list_html`: change the HTML of the finished list.
* `perftoc_inline_style`: change the text of the list's inline style (it is cleaned again afterwards).

== Changelog ==

= 0.2.1 =
* Pages without a list, and other admin screens, add no database query: the plugin's two small options now load with WordPress's other autoloaded options. Settings are unchanged.

= 0.2.0 =
* Sub-headings can be collapsed under their parent heading, and the list can stay in view while the reader scrolls. Both work without JavaScript on the front end.
* New design options for the list: text, link, background and border colours, maximum width and font size. Leave them empty to keep your theme's look.
* Settings → Table of Contents has the new options, and Copy diagnostics lists them.
* A site upgraded from 0.1.0 keeps every setting as it was. The new options start at their defaults.
* The block has sidebar controls for sub-headings and the sticky list. The shortcode takes `subheadings="off"`, `"open"` or `"closed"`, and `sticky="on"` or `"off"`, for one list. A value that is not valid keeps your site's sub-heading setting and turns the sticky list off.

= 0.1.0 =
* Heading ids are written when a post is saved, so links stay the same after a heading is edited.
* Settings → Privacy → Policy Guide states that the plugin stores no visitor data.
* The Table of Contents block shows a live preview of the headings in the editor, with its settings in the sidebar.
* Settings → Table of Contents: screen readers name the Offset field and each group of checkboxes and radio buttons.
