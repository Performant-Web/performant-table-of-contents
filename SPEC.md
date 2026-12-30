# SPEC: Performant Table of Contents

<!-- This file moves to a public repo. Facts about other plugins only: nothing about the companies behind them, and nothing about our plans. -->

| Field | Value |
| --- | --- |
| Slug | `performant-table-of-contents` (free on WordPress.org: yes, checked 2026-12-25: the plugin URL redirects to search; recheck before the repo is created) |
| Status | approved 2026-12-25 |
| Category | search-growth |
| Last updated | 2026-12-30 (issue #122: the four later lines decided; F13 added for v0.3); 2026-12-28 (release docs: readme, docs/ROLLBACK.md, and the v0.1 table's v0.2 rows; v0.2 added 2026-12-26) |
| Minimum versions | WordPress 6.8, PHP 8.0 (factory `research/PRODUCTION_PROFILE.md`) |
| Research | factory `research/performant-table-of-contents.md` (figures of 2026-12-25) |
| Taste and defaults | factory [`design-guidance.md`](https://github.com/Performant-Web/factory/blob/main/design-guidance.md) |
| Prefix | `perftoc_` (options, hooks, meta); namespace `Performant\TableOfContents` |

## 1. One-liner

A table of contents block that lists a page's headings with jump links. No script, no layout shift, and nothing on pages that don't use it.

(138 characters.)

## 2. The problem and who has it

Owners of sites with long posts and guides want readers to jump to a section. The popular plugins do it, but their reviews report slower home pages, links added to images, layout shift and updates that break the list. The free version of the most-installed one lists the block as a paid feature.

| User | Job they hire it for | How they'll judge it |
| --- | --- | --- |
| Blogger or content-site owner | Put a contents list on long posts, once, for every post | Is it on the posts I chose and nowhere else? Did my site get slower? |
| Editor writing one page | Add a contents list to this page and see it while writing | Can I add it as a block and see what it will show? |
| Developer or agency | Ship it on client sites and not get called after an update | Does it leave the theme, images and other pages alone? Are links to a section stable? |

## 3. Evidence: the pains we fix

Review titles are as shown on each plugin's reviews list on 2026-12-25 (read through the WordPress.org API; the review pages themselves were not opened one by one).

| # | Pain (their words) | Source links | Our answer |
| --- | --- | --- | --- |
| P1 | "Adds links to images" | [reviews](https://wordpress.org/support/plugin/easy-table-of-contents/reviews/) | We change only the `id` of a heading and write only our own list. No other element is touched (§6 rule 2) |
| P2 | "Too invasive and slows down homepage significantly" | [reviews](https://wordpress.org/support/plugin/easy-table-of-contents/reviews/) | Runs only on a single post or page that shows a list; never on the home page, archives, feeds or excerpts unless the owner asks (§6 rule 1, §10) |
| P3 | "Causing CLS Issue" | [reviews](https://wordpress.org/support/plugin/table-of-contents-plus/reviews/) | The list is part of the page's HTML on the server, its style is inline in the page, and there is no script to move it later (§6 rule 3) |
| P4 | "No longer working with recent update. Roll back"; "the last update broke my site" | the same two reviews lists | Anchors, settings and the block's saved markup keep working across releases (§14); ids are kept once written |
| P5 | "Not compatible with Gutenberg" (a list that is not a block); the block listed as a paid feature | [reviews](https://wordpress.org/support/plugin/table-of-contents-plus/reviews/) | A free block, plus automatic insertion (F1, F2) |
| P6 | Shared links to a section stop working after a heading is edited (our own reasoning about how ids are made; not a quoted review) | — | An id, once written into the content, does not change when the text does (F3) |

## 4. Competitors and our angle

Public facts only, from the WordPress.org API and each plugin's short description on 2026-12-25.

| Plugin | Active installs | Last updated | Rating | Does well | Falls short |
| --- | --- | --- | --- | --- | --- |
| [Easy Table of Contents](https://wordpress.org/plugins/easy-table-of-contents/) | 600,000+ | 2026-11-24 | 88 (221 ratings) | The best-known list; many options | Its description lists the block, sticky list, collapsible sub-headings and heading highlight as paid. 13% of ratings are 1 or 2 stars |
| [Table of Contents Plus](https://wordpress.org/plugins/table-of-contents-plus/) | 200,000+ | 2026-09-17 | 90 (196) | Long-standing, familiar | Reviews: "stopped working", "Causing CLS Issue"; no block. 10% of ratings are 1 or 2 stars |
| [LuckyWP Table of Contents](https://wordpress.org/plugins/luckywp-table-of-contents/) | 90,000+ | 2026-12-24 | 98 (885) | Well liked; 2% of ratings are 1 or 2 stars | Not read further |
| [Rich Table of Content](https://wordpress.org/plugins/rich-table-of-content/) | 20,000+ | 2026-11-23 | 82 (17) | Not read | Not read |
| [SimpleTOC](https://wordpress.org/plugins/simpletoc/) | 10,000+ | 2026-12-12 | 98 (77) | Not read | Not read |
| [Table of Contents Block](https://wordpress.org/plugins/table-of-contents-block/) | 9,000+ | 2026-12-22 | 86 (7) | Not read | Not read |

**Our angle in one sentence:** a free block and automatic insertion that print no script and shift nothing, change nothing but heading ids, and keep a link to a section working after the heading is edited.

**Parity with the closest competitor's free version.** Read from the research file's summary of the closest competitor's description (2026-12-25); its page and free code were not opened again, so the planner treats a row as scope, not as a measured claim.

| Their free version | Ours (v0.1 / later / not doing) | Where (§ or F-number) |
| --- | --- | --- |
| A list of headings with jump links, added automatically to chosen content | v0.1 | F2, F3 |
| Gutenberg block (listed as paid in their description) | v0.1, free | F1 |
| Collapsible list | v0.1, with `<details>`, no script | F4 |
| Collapsible sub-headings (listed as paid) | later | needs script or a heavier markup; §7 |
| Fixed / sticky list (listed as paid) | not doing (script route); CSS route in v0.2 (F10) | needs script (§6 rule 3); §7 |
| Highlight of the current heading while scrolling (listed as paid) | later, not now (decided 2026-12-30; revisit after first-user feedback) | needs script; §7 |
| Elementor widget, ACF support, AMP (listed as paid) | not doing in v0.1 | §7 |
| Design options (listed as paid) | later; v0.1 has no colour or font options, the list takes the theme's | §7 |
| Reading time (listed as paid) | not doing | not about the contents list |
| Shortcode (not confirmed from their description) | v0.1 (`[perftoc]`), so classic content can place the list | F1 |
| Collapsible sub-headings (listed as paid): the markup route | **v0.2**, with nested `<details>`, no script | F9 |
| Fixed / sticky list (listed as paid): the style route | **v0.2**, with CSS `position: sticky`, no script; a list that stays on screen outside the content is not part of v0.2 | F10 |
| Design options (listed as paid): colours, width, font size | **v0.2**, a few validated settings printed as CSS variables in the one inline style; none set means the theme's look | F11 |

## 5. Search keywords

| Field | Value |
| --- | --- |
| Head keyword phrase (in the name) | table of contents |
| Tags (up to 5) | table of contents, toc, headings, anchor links, block |
| Other phrases for the readme | jump links, contents list, page headings, in-page navigation, no layout shift |

How these were chosen: the three most-installed plugins' names all contain "table of contents" (research file, competitors table). "toc" is the short form people type. Tags name no competitor (`WPORG.md`). Not measured: search volumes.

## 6. Must never

1. **Print on a page the owner didn't choose.** The list appears only on a single post, page or other single item of a type the owner selected, in the main content of that page; or where a TOC block or shortcode was placed by hand. Never on the home page, archives, search results, feeds, REST responses, excerpts or the blog index, unless a TOC block was placed by hand in content shown there.
2. **Touch anything but heading ids and its own list.** It adds no link, wrapper or attribute to images, paragraphs, buttons or anything else, and changes no heading outside the post's content (no site title, widget or footer headings). The only change to a heading is adding an `id` where there is none.
3. **Add script or shift the layout.** No JavaScript on the front end in v0.1. The list is in the server's HTML, in the content, before the page is shown. Its style is a small inline block printed once on pages that show a list; nothing on other pages.
4. **Change an id once it has been written, or replace an id the author set.** Existing ids (typed in the heading's "HTML anchor" field, or put there by another plugin or the theme) are used as they are.
5. **Print an empty or broken list.** With too few headings, the front end prints nothing: no title, no empty box.
6. **Call outside, collect data or use AI.** No outside request; no stored visitor data (§13).
7. **Leave the original content changed when removed.** Deactivating the plugin leaves every post as it is. The ids written into headings stay: they are ordinary ids. (§14)

## 7. Scope

What v0.1 does, all of it free: the free tier does the basic job completely (STANDARDS.md §2). No trialware in the WordPress.org build.

| Capability | In v0.1 |
| --- | --- |
| Table of Contents block: a list of the page's headings with jump links, nested by level | yes (F1) |
| Shortcode `[perftoc]` with the same options, for classic content | yes (F1) |
| Automatic insertion on chosen post types, before the first heading or at the top, with a minimum number of headings | yes (F2) |
| Stable, de-duplicated heading ids; existing ids respected | yes (F3) |
| Collapsing with `<details>`, no script; choice of open or closed to start | yes (F4) |
| Which heading levels to list (H2–H6; default H2–H4); ordered or unordered list; a title (default "Contents", can be empty) | yes (F1) |
| Skip one heading (add the CSS class `perftoc-skip`); stop the list at a block or level | yes (F1) |
| Offset for a sticky site header (`scroll-margin-top` on the linked headings) | yes (F5) |
| Smooth scrolling, only if the visitor has not asked for less motion | yes (F5) |
| Headings from: the post's own content, reusable blocks and synced patterns inside it, shortcodes and the Custom HTML block, classic content; anything that reaches `the_content` as HTML | yes (F6) |
| Settings page: post types, position, minimum headings, levels, start collapsed, offset | yes (F7) |
| Copy diagnostics (CORE C8) | yes (F7) |
| WP-CLI command to write ids into posts already published | **v0.3** (F13): a dry run by default, `--yes` to write |
| Highlight of the heading being read | later, not now (needs script; revisit after first-user feedback) |
| Sticky list and collapsing of sub-headings | v0.2 (F9, F10); see the v0.2 table below |
| Design options (colours, maximum width, font size) | v0.2 (F11) |
| Elementor and other builders' own widgets | later; not scheduled (§15 question 7) |

**v0.2 scope** (**v0.2**, all of it free, drafted 2026-12-26 from the "later" lines above; it needs the owner's approval before it is built). It keeps every §6 rule, so it adds no script, no outside request and no new personal data. v0.2 issues do not wait for a v0.1 release.

| Capability | In v0.2 |
| --- | --- |
| Collapsing of sub-headings with nested `<details>`, no script; open or closed to start | **v0.2** (F9) |
| Sticky list with CSS `position: sticky`, no script, kept below the sticky-header offset | **v0.2** (F10) |
| Design options: text, link, background and border colours, maximum width, font size; all optional, none set = the theme's | **v0.2** (F11) |
| Settings screen and Copy diagnostics carry the v0.2 settings | **v0.2** (F12) |

**v0.3 scope** (**v0.3**, decided 2026-12-30 on issue #122 by the owner, from the "later" lines above; free; built after v0.2 as banked work). It keeps every §6 rule: it writes only heading ids, through `IdWriter`, and makes no outside request.

| Capability | In v0.3 |
| --- | --- |
| WP-CLI command `wp perftoc write-ids`: writes ids into already-published posts of the ticked post types, a dry run unless `--yes` | **v0.3** (F13) |

**Later lines that stay later, and why** (§6 rule 3 or a dependency; decided 2026-12-30 on issue #122, not scheduled):
- **Highlight of the heading being read.** Not now. CSS alone cannot know which heading is on screen; it needs script (§6 rule 3). Revisit after first-user feedback (ROADMAP "Next"). If built later, a SPEC change narrows §6 rule 3 to "a small script only on pages that show a list", and only on those pages.
- **Elementor and other builders' own widgets.** Not scheduled. Each needs that builder's own interface, which this file does not describe (§15 question 7). A user request naming one builder leads to a SPEC change for that builder only.

**Not doing (v1), and why:**
- **A list that stays on screen outside the content, and sub-heading collapse that follows scrolling.** Both need script (§6 rule 3). The CSS sticky list (F10, v0.2) covers the common case.
- **Headings drawn by a page builder after `the_content`** (the builder prints them itself, from its own data, without passing them through `the_content`). The list cannot see them; the block says so in the editor (F6).
- **AMP.** Out of scope (research file).
- **A list in a widget area or the sidebar.** Needs the page's headings from outside the content; not v0.1.
- **Counting, tracking or reporting clicks.** No data (§13).
- **Reading time, schema markup, per-template defaults.** Not the basic job.

## 8. User flows and acceptance criteria

v1 is done when every box is checked. Test files are in §12.

1. **F1: Place a list with the block (or shortcode).** In the editor, insert "Table of Contents" → the block shows the headings it finds now, updated as the editor changes → publish → the page shows the same list with jump links.
   - [ ] Given a post with H2 "Intro", H2 "Setup", H3 "Install", H2 "Use", when the TOC block is on it and the page is viewed, then the page's HTML has one list with links `#intro`, `#setup`, `#install` (nested under Setup) and `#use`, each pointing at an existing id.
   - [ ] Given the levels setting H2–H3, when the page has an H4, then the H4 is not listed.
   - [ ] Given a heading with the class `perftoc-skip`, when listed, then it is left out.
   - [ ] Given a heading that skips a level (H2 then H4), when listed, then the H4 is nested one step under the H2, with no empty list items.
   - [ ] Given the block with the title left empty, when viewed, then no title is printed.
   - [ ] Given a classic-editor post with `[perftoc]` in it, when viewed, then it prints the same list as the block.
   - [ ] Given two TOC blocks on one page, when viewed, then both print and both use the same ids.
   - [ ] Given a heading with a link or an image inside it, when listed, then the list text is the plain text of the heading, with no image and no nested link.
   - [ ] Given a very long page with more than 100 headings, when listed, then the first 100 are listed (the cap is a filter) and the editor notes that more exist.

2. **F2: Add it automatically to chosen post types.** Settings → Table of Contents → tick "Posts" → every single post with enough headings shows the list before the first heading.
   - [ ] Given a fresh install, when no post type is ticked, then no page anywhere gets a list.
   - [ ] Given "Posts" ticked and a minimum of 3 headings, when a post has 3, then the list prints before the first heading; when it has 2, nothing prints.
   - [ ] Given "Posts" ticked, when the blog index, a category archive, a search page, a feed and the REST response for a post are loaded, then none contains a list.
   - [ ] Given "Posts" ticked and a post that also has a TOC block, when viewed, then only the block's list prints (never two).
   - [ ] Given a single post with the option "No table of contents on this post" (a checkbox in the editor's sidebar), when viewed, then no list prints for it.
   - [ ] Given the position "top of the content", when viewed, then the list is the first thing in the content.

3. **F3: Heading ids.** The id is made from the heading's text the first time it is needed, and kept after that.
   - [ ] Given two headings "Notes" on one page, when the post is saved, then their ids are `notes` and `notes-2`, and the list links to each.
   - [ ] Given a heading "Setup" saved with id `setup`, when its text is edited to "Installation" and the post is saved, then the id is still `setup`, and the list link still goes to it.
   - [ ] Given a heading with an id the author typed (`faq-start`), when saved or viewed, then that id is used and not replaced.
   - [ ] Given a heading with an id from another plugin or the theme, when viewed, then that id is used.
   - [ ] Given the first "Notes" is deleted, when saved, then the second keeps `notes-2`.
   - [ ] Given a new heading whose text would make an id already used by another element on the page (any `id` in the content), when saved, then the new id gets a suffix (`-2`, `-3`) and the other element is untouched.
   - [ ] Given headings in Greek, Japanese and with accents ("Étapes"), when saved, then the ids keep the letters and numbers of the language (`étapes`), spaces become `-`, and a heading with no letters or numbers (only symbols) gets `section`, `section-2`.
   - [ ] Given an id longer than 80 characters would result, when made, then it is cut at 80 characters on a character boundary.
   - [ ] Given a post saved as an autosave or a revision, when saved, then nothing is written.
   - [ ] Given a post that has no TOC block, whose type is not ticked in settings, when saved, then its content is not changed at all.
   - [ ] Given a post written before the plugin was active, when viewed (not yet re-saved), then the list works using ids made at that moment, and nothing is written to the database on a page view.

4. **F4: Collapse with no script.** The list is a `<details>` element with the title in its `<summary>`.
   - [ ] Given "Start collapsed" off (the default), when viewed, then `<details open>` and the list is visible.
   - [ ] Given "Start collapsed" on, when viewed, then the list is closed until the visitor opens it, with the keyboard or a click, and no script is on the page.
   - [ ] Given the title is empty and collapsing is on, when viewed, then the summary reads "Contents" for screen readers (hidden label), so the control still has a name.
   - [ ] Given collapsing off in the block's settings, when viewed, then the list is a plain `<nav>` with no `<details>`.

5. **F5: Offset and motion.** Jump links land under a sticky header and respect the visitor's motion setting.
   - [ ] Given an offset of 80 px in settings, when a page has a list, then the listed headings have `scroll-margin-top: 80px` in the page's inline style.
   - [ ] Given offset 0 (the default), when viewed, then no `scroll-margin-top` rule is printed.
   - [ ] Given smooth scrolling is on, when the visitor's browser says `prefers-reduced-motion: reduce`, then the page jumps without animation.
   - [ ] Given a page with no list, when viewed, then none of this style is printed.

6. **F6: Where headings come from; no headings.** The list covers what reaches `the_content` as HTML.
   - [ ] Given headings in a reusable block (synced pattern) inside the post, when viewed, then they are listed.
   - [ ] Given headings printed by a shortcode or in a Custom HTML block, when viewed, then they are listed; when they have no id, the list uses the render-time id for that view.
   - [ ] Given headings inside the post's own Query Loop or Post Template block (other posts' titles), when viewed, then they are not listed.
   - [ ] Given headings inside a `<nav>`, `<aside>` or `<header>` element in the content, when viewed, then they are not listed.
   - [ ] Given a page where a builder prints headings outside `the_content`, when the block is in the editor, then it says "No headings found in this content. Headings added by a page builder's own widgets may not appear" and the front end prints nothing.
   - [ ] Given a post with no headings, when viewed, then nothing is printed for the block or auto-insert, and no error or notice appears; in the editor the block shows "Add a heading to see the list".
   - [ ] Given a post with one heading and a minimum of 2, when viewed, then nothing is printed.

7. **F7: Settings and diagnostics.** Settings → Table of Contents (one submenu, native components).
   - [ ] Given an administrator, when opening the screen, then it shows: post types, position, minimum headings (default 3), levels (default H2–H4), list type, title, start collapsed (default off), offset (default 0), smooth scrolling (default off), and a Copy diagnostics button.
   - [ ] Given a user without `manage_options`, when posting to the settings, then it is refused and nothing is saved.
   - [ ] Given an invalid value (minimum 0, offset -5 or "abc"), when saved, then it is corrected to the nearest allowed value and the screen says so.
   - [ ] Given the Copy diagnostics button, when pressed, then the block contains the plugin and WordPress versions, the settings, and no post content or user data.
   - [ ] Given the plugin is active, when the admin pages other than ours load, then no notice, banner or menu item from the plugin appears.

8. **F8: Deactivate and remove.** (§14)
   - [ ] Given the plugin is deactivated, when pages are viewed, then no list prints, and the heading ids stay as they are.
   - [ ] Given the plugin is deleted and "keep data" is not ticked, when the leftover scan runs, then no `perftoc_` option or post meta remains.

**v0.2 flows** (**v0.2**; they continue the numbering and add no script, outside request or personal data).

9. **F9 (v0.2): Collapse sub-headings with no script.** In the list, an item that has children can be opened and closed. Setting and block attribute "Sub-headings": off (default), open, or closed to start. Component: `SubListRenderer`.
   - [ ] Given "Sub-headings" off (the default), when viewed, then the HTML is the same as in v0.1 (no nested `<details>`).
   - [ ] Given "Sub-headings" set to closed and H2 "Setup" with H3 "Install", when viewed, then the item for "Setup" is a link followed by a `<details>` (closed) whose `<summary>` has the accessible name "Sections under Setup", and "Install" is inside it; an item with no children has no `<details>`.
   - [ ] Given "open", when viewed, then each `<details>` has `open`.
   - [ ] Given a closed sub-list, when a visitor opens the page with `#install` in the address, then the heading itself is shown and scrolled to (only the list's links are folded), and no script is on the page.
   - [ ] Given a keyboard, when Tab and Enter or Space are used on the summary, then it opens and closes, and the link inside the list item is still reachable and works.
   - [ ] Given the list has no item with children (all H2), when viewed with "Sub-headings" on, then the HTML has no `<details>` for sub-headings.
   - [ ] Given the whole list is collapsed with `<details>` (F4), when "Sub-headings" is on, then the sub-list `<details>` is nested inside the list's `<details>`, and the first is not opened by opening the second.
   - [ ] Given a user who can edit the post but not `manage_options`, when they set the block's "Sub-headings", then it is saved with the block; they cannot change the site's default.
   - [ ] Empty state: given a post with one heading and a minimum of 2, nothing prints (F6). Error state: given an unknown value for the attribute (`"sideways"`), when rendered, then the setting's default is used and no notice appears.

10. **F10 (v0.2): Sticky list with CSS only.** Setting and block attribute "Keep the list in view while reading": off (default), on. When on, the list is printed with `position: sticky`, `top` equal to the offset of F5 (0 if none), a `max-height` of 80% of the viewport and its own vertical scroll if it is longer. Component: `Appearance`.
   - [ ] Given sticky off (the default), when viewed, then no `position: sticky` rule is printed.
   - [ ] Given sticky on and an offset of 80 px, when viewed, then the list's rule has `top: 80px`, `max-height: 80vh` and `overflow-y: auto`.
   - [ ] Given sticky on, when the page is loaded, then there is no script on the page and zero layout-shift entries are added (§10).
   - [ ] Given sticky on and the list inside a collapsed `<details>` (F4), when viewed, then the sticky rule applies to the outer element only.
   - [ ] Given a page with no list, when viewed, then none of this style is printed (as F5).
   - [ ] Given two lists on one page and sticky on, when viewed, then only the first is sticky, so two lists never cover one another.
   - [ ] Permission state: sticky as a site setting needs `manage_options`; as a block attribute it is saved for a user who can edit the post. Error state: a value that is not on or off is read as off.
   - [ ] Note in the block's sidebar and the settings screen: "Stays in view only while its parent container is on screen; some themes stop this." (see §15, question 5).

11. **F11 (v0.2): Design options.** Settings: text colour, link colour, background colour, border colour, maximum width, font size. Each is optional; empty means the theme's. They are site settings only, set by an administrator, and are printed as CSS variables in the one inline style (§6 rule 3). Component: `Appearance`.
   - [ ] Given no design option set (the default), when viewed, then the inline style is the v0.1 style byte for byte: no variable, no extra rule.
   - [ ] Given a link colour `#0a5ca8`, when viewed, then the style has `--perftoc-link: #0a5ca8` and the list's links use `var(--perftoc-link, inherit)`; elements outside the list do not change.
   - [ ] Given a colour that is not a hex value (`red`, `url(x)`, `#12`), when saved, then it is corrected to empty and the screen says so; no raw text from the setting is ever printed as CSS.
   - [ ] Given a width of `640px`, `80%` or `40rem`, when saved, then it is kept; given `640` with no unit, then `px` is assumed; given a negative or non-numeric value, then it is corrected to empty. The same holds for font size, in `px`, `rem`, `em` or `%`.
   - [ ] Given a text colour and background colour whose contrast is under 4.5:1, when saved, then the value is kept and the screen shows a warning that the list may be hard to read (the owner decides).
   - [ ] Given an editor (no `manage_options`), when posting design options, then the request is refused and nothing is saved.
   - [ ] Given design options set, when a page has no list, then none of the style is printed.
   - [ ] Given a block with its own title and levels, when design options are set, then the block uses the same design (the block carries no design attribute).

12. **F12 (v0.2): Settings and diagnostics for v0.2.** Same screen as F7, same component.
   - [ ] Given an administrator, when opening Settings → Table of Contents, then the screen also shows: sub-headings (off, open, closed), keep the list in view (default off), and the six design options (default empty), with no new submenu.
   - [ ] Given invalid values, when saved, then each is corrected to the nearest allowed value and the screen says so (as F7).
   - [ ] Given the Copy diagnostics button, when pressed, then the block also contains the v0.2 settings and still no post content or user data.
   - [ ] Given a site upgraded from v0.1, when the upgrade has run, then the v0.2 settings have their defaults, every v0.1 setting is as it was, and the front end looks as before (F9 and F10 off, no design option).
   - [ ] Given the plugin is deleted and "keep data" is not ticked, when the leftover scan runs, then nothing from v0.2 remains (F8): it adds no option, so the one `perftoc_settings` option is the only one.

**v0.3 flow** (**v0.3**; continues the numbering; no script, outside request or personal data).

13. **F13 (v0.3): Write ids into published posts from the command line.** `wp perftoc write-ids` runs `IdWriter` on each published post of a post type ticked in settings, so the ids are made permanent before the owner edits again. A dry run is the default; `--yes` writes. Component: `WriteIdsCommand`.
   - [ ] Given no `--yes`, when run on a site with three ticked posts that have headings without ids, then it prints each post's ID, title and the number of ids it would write, and no post is saved (its content and modified date are unchanged).
   - [ ] Given `--yes`, when run, then each of those posts is saved once, through `IdWriter`, and its headings get the ids `IdMaker` makes (as F3).
   - [ ] Given a published post whose type is not ticked in settings, when the command runs with `--yes`, then that post is not saved and its content is not changed.
   - [ ] Given a heading with an id already (typed by the author, or set by another plugin or the theme), when the command runs with `--yes`, then that id is kept and not replaced (§6 rule 4).
   - [ ] Given a post whose headings all have ids already, when the command runs with `--yes`, then the post is not saved again.
   - [ ] Given a post with headings and other markup (images, links, a TOC block), when the command runs with `--yes`, then the only change to its content is the `id` attributes added to headings (§6 rule 2).
   - [ ] Given no post type ticked, when the command runs, then it prints that no post type is ticked, writes nothing and exits without error.
   - [ ] Error state: given a post that fails to save, when the command runs with `--yes`, then the command reports that post's ID, goes on with the next post, and exits with a non-zero status at the end.

## 9. Design

- **Components** (one job each):

| # | Component | Responsibility | Depends on |
| --- | --- | --- | --- |
| 1 | `Plugin` | Boots the plugin, checks requirements (CORE C1) | — |
| 2 | `Settings` | Typed settings with defaults and sanitising (CORE C2) | 1 |
| 3 | `SettingsScreen`, `Diagnostics`, `SiteHealthInfo` | The one submenu screen (CORE C3); `Diagnostics` builds the Copy diagnostics text (CORE C8); `SiteHealthInfo` adds it to Site Health → Info | 2 |
| 4 | `Context` | Decides if a list may print on this request: single item, main query, main content, not feed, REST, excerpt or admin | 2 |
| 5 | `HeadingScanner` | Reads the HTML with `WP_HTML_Tag_Processor` and returns headings (level, text, id), skipping `perftoc-skip`, `nav`, `aside`, `header`, Query Loop and Post Template output; also returns every id on the page. Returns `Heading` value objects (level, text, id, index), a data shape, not a component | — |
| 6 | `IdMaker` | Makes an id from text: letters and numbers, lower case, `-`, cut at 80, `section` fallback; adds a suffix for duplicates against every id on the page | — |
| 7 | `IdWriter` | On save of a post that has a block or whose type is ticked, writes ids into headings without one; never replaces; skips autosaves and revisions | 5, 6 |
| 8 | `ListBuilder` | Turns headings into a nested list: levels, skipped levels, the cap, the plain text of each heading | 5 |
| 9 | `ListRenderer` | Prints the `<nav>` or `<details>` with `esc_html` and `esc_url`; the inline style once | 8 |
| 10 | `Block` | Registers the block (server render) and its attributes | 4, 9 |
| 11 | `Shortcode` | `[perftoc]`, calls the same renderer | 4, 9 |
| 12 | `AutoInsert` | Adds the marker before the first heading or at the top, for ticked post types and not on a post that opted out | 2, 4 |
| 13 | `ContentFilter` | One `the_content` filter at a late priority: scans the final HTML once, makes missing ids, replaces the marker with the list | 4, 5, 6, 9 |
| 14 | `PostOptOut` | The editor sidebar checkbox and its post meta | 2 |
| 15 | `EditorScript` | The block's editor side: preview of the list as the editor changes, empty and no-headings messages (admin only) | 10 |
| 16 | `Lifecycle` | Activation check, versioned idempotent migrations, uninstall registry (CORE C12) | 1 |
| 17 | `PrivacyPolicy` | Registers the privacy-policy suggestion text on `admin_init` (§13); no exporter or eraser (admin only) | 1 |

**v0.2 components** (**v0.2**; continue the numbering above):

| # | Component | Responsibility | Depends on |
| --- | --- | --- | --- |
| 18 | `Appearance` (v0.2) | Reads the design options and the sticky choice, checks each (hex colour, number with `px`/`rem`/`em`/`%`), and returns the CSS variables and rules that `ListRenderer` adds to its one inline style; returns nothing when none is set | 2 |
| 19 | `SubListRenderer` (v0.2) | Prints the nested sub-lists inside `<details>` with an accessible summary name; falls back to the v0.1 markup when "Sub-headings" is off | 8, 9 |

**v0.3 component** (**v0.3**; continues the numbering above):

| # | Component | Responsibility | Depends on |
| --- | --- | --- | --- |
| 20 | `WriteIdsCommand` (v0.3) | The WP-CLI command `perftoc write-ids`, registered only when WP-CLI runs. Lists the published posts of the ticked post types; a dry run by default; with `--yes` it calls `IdWriter` once per post, each in its own save, and reports a failed save without stopping | 2, 7 |

`ListRenderer` (row 9) calls both and prints the result with the existing escaping; the block and shortcode pass the new attributes through `Block` (row 10) and `Shortcode` (row 11), and `SettingsScreen` (row 3) shows the new settings. No v0.1 row changes its job.

- **Data:** options only; no custom tables, no transients. One post meta (`_perftoc_off`) for the opt-out.

| Setting / stored data | Where stored | Default | Removed on uninstall? |
| --- | --- | --- | --- |
| Settings (one array: post types, position, minimum headings, levels, list type, title, start collapsed, offset, smooth scrolling, keep data) | option `perftoc_settings`, autoload yes (one array well under 1 KB, read on every singular view, so it costs no query) | post types none; position before first heading; minimum 3; H2–H4; ordered off (bulleted); title "Contents"; collapsed off; offset 0; smooth off | yes, unless "keep data" |
| **v0.2** settings (sub-headings, sticky, six design options), added to the same array | option `perftoc_settings` (no new option, no new meta) | sub-headings off; sticky off; design options empty | yes, unless "keep data" (with the rest of the array) |
| Schema version | option `perftoc_db_version`, autoload yes (a version string, read on every admin load, so it costs no query) | current | yes |
| Opt-out for one post | post meta `_perftoc_off` | absent | yes, unless "keep data" |
| Heading ids written into content | the post's own content (`id` attribute on the heading) | — | **no**: they are ordinary content (§14) |

- **How the list is made.** The block and the shortcode print a marker comment. `ContentFilter` runs once, late on `the_content`, scans the finished HTML once, adds ids that are missing (for this view only), builds the list and swaps the marker. Everything that passes through `the_content` is covered. The save step (`IdWriter`) makes the same ids permanent so they survive edits.
- **Block attributes** (override settings for that block): title, levels, list type, collapsed, collapsible on/off. Stored as the block's comment attributes; the block saves no HTML (dynamic).
- **Hooks for developers** (public API, STANDARDS N7): `perftoc_levels`, `perftoc_max_headings` (default 100), `perftoc_heading_id` (the made id, and the text), `perftoc_skip_heading` (return true to leave one out), `perftoc_should_print` (override the context check), `perftoc_list_html`. **REST:** none. **AJAX:** none.
- **Admin UI:** Settings → Table of Contents; native components; empty, saving and error states; no assets outside it and the block editor.
- **Component → flows map** (exploratory QA, factory#51):

| Component (path) | Flows (§8) | Roles |
| --- | --- | --- |
| `src/Context*`, `src/AutoInsert*` | F1, F2, F6 | administrator, editor, a logged-out visitor |
| `src/HeadingScanner*`, `src/ListBuilder*`, `src/ListRenderer*`, `src/ContentFilter*` | F1, F4, F5, F6 | editor, a logged-out visitor |
| `src/IdMaker*`, `src/IdWriter*` | F3 | author, editor |
| `src/Block*`, `src/Shortcode*`, `assets/editor/*` | F1, F6 | editor |
| `src/Settings*`, `src/SettingsScreen*` | F2, F5, F7 | administrator, editor (refused) |
| `src/PostOptOut*` | F2 | author, editor |
| `src/Lifecycle*`, `uninstall.php` | F8 | administrator |
| `src/PrivacyPolicy*` | — (Settings → Privacy → Policy Guide) | administrator |
| `src/Plugin*` | all | administrator |
| `src/Appearance*` (v0.2) | F10, F11, F12 | administrator, editor (refused for site settings), a logged-out visitor |
| `src/SubListRenderer*` (v0.2) | F9 | editor, a logged-out visitor |
| `src/WriteIdsCommand*` (v0.3) | F13 | site operator with WP-CLI (server access) |

**v0.2 hook** (**v0.2**; public API like the others): `perftoc_inline_style` filters the finished inline style text; it is escaped again after the filter. Block attributes added: `subHeadings` (`off`, `open`, `closed`) and `sticky` (boolean); the saved markup does not change (dynamic block).

## 10. Performance budget

| Context | Budget | How measured |
| --- | --- | --- |
| Front-end page with no list (plugin active vs inactive) | +0 queries, 0 bytes of our code, no script, no style (PR gate) | QUALITY.md §5 |
| The home page, an archive, a feed, a search page (auto-insert on) | +0 queries and the same HTML as with the plugin off (PR gate) | QUALITY.md §5, F2 test |
| A single page that shows a list | +0 queries (the `perftoc_settings` read comes from the autoloaded options, STANDARDS §5.3; post meta is already in the cache); 0 script; ≤ 1.5 KB of inline style; the list's own HTML. Time to scan a 100 KB page: recorded and judged nightly, not a PR gate | QUALITY.md §5; nightly on the large fixture |
| Admin screens other than ours | +0 queries (PR gate via the org suite `frontend-zero.spec`) | QUALITY.md §5 |
| Layout shift | 0 added: the list is in the HTML as sent (a Playwright test reads `layout-shift` entries on a page with a list, active vs inactive) | QUALITY.md §5 |
| Saving a post (IdWriter) | +0 queries beyond the save itself; one scan of the content | test on the save request |
| Work per page | at most 100 listed headings (filter); content scanned once, never in a loop over posts | F1 test |
| Our admin screen | ≤ 3 queries on the small fixture | QUALITY.md §5 |
| Background work | none | — |
| **v0.2** Page with a list, all v0.2 options on | +1 query (the same `perftoc_settings` read as v0.1); 0 script; inline style ≤ 2.5 KB with every design option set and sticky on, ≤ 1.5 KB when none is set (as v0.1); the nested `<details>` add markup only for items with children | QUALITY.md §5; F9, F10, F11 tests |
| **v0.2** Page with no list; home, archive, feed, search | unchanged from the rows above: +0 queries, 0 bytes of our code | PR gate, as v0.1 |
| **v0.2** Layout shift | 0 added with sticky on and sub-headings closed or open | Playwright `no-layout-shift.spec` run with the v0.2 options on |
| **v0.2** `Appearance` and `SubListRenderer` | run only when a list is printed; nothing in the settings read beyond the one option | `AppearanceTest` (no work when no list) |

## 11. Compatibility

- Versions: `research/PRODUCTION_PROFILE.md` floors and matrix (WordPress 6.8+, PHP 8.0+; tested on 6.8, 7.1 and trunk).
- Runs alongside: Yoast SEO (ours respects any id already on a heading), Elementor and other builders (covered where they use `the_content`; §7), Classic Editor, LiteSpeed Cache and other page caches (the output is plain HTML, and it varies only by the post), an anchor-id plugin (an id already present is kept).
- Multisite: supported. Network-activated: settings are per site; uninstall cleans every site.
- Block editor: the block. Classic editor: the shortcode and auto-insert. Widgets: not in v0.1. Block themes and classic themes: both; the list takes the theme's own link colours.
- WooCommerce: not involved (a product description is a post type the owner may tick; nothing else).
- Sticky header on the theme: use the offset (F5). Caching: nothing is stored per visitor.

## 12. Tests that prove it

| Pain # / flow # | Test (type, file) | Passes when |
| --- | --- | --- |
| P1, §6 rule 2 | PHPUnit `HeadingScannerTest`, `ContentFilterTest`; Playwright `no-other-changes.spec` | The page HTML differs from the original only by heading `id`s and the list; image links and other elements are byte-identical |
| P2, §6 rule 1, F2 | Playwright `contexts.spec` | Home, archive, search, feed, REST and excerpt have no list and the same HTML as with the plugin off |
| P3, §6 rule 3 | Playwright `no-layout-shift.spec` | No script from us; zero layout-shift entries added |
| P4, F8, §14 | PHPUnit `UpgradeTest` (every released version) | Settings and the block's saved attributes read correctly after each upgrade |
| P5, F1 | PHPUnit `BlockRenderTest`; Playwright `block.spec` | The block inserts, previews and renders; the shortcode matches |
| P6, F3 | PHPUnit `IdMakerTest`, `IdWriterTest` | Each F3 line passes, including edit-then-save |
| F2 | PHPUnit `AutoInsertTest`; Playwright `auto-insert.spec` | Each F2 line passes |
| F4 | Playwright `collapse.spec` | `<details>` opens by keyboard with scripting off |
| F5 | PHPUnit `StyleTest`; Playwright `jump.spec` | The linked heading is below a fixed header of the offset's height |
| F6 | PHPUnit `HeadingScannerTest` with reusable block, shortcode, Query Loop, nav and aside fixtures | Each F6 line passes |
| F7 | PHPUnit `SettingsTest` (capability, sanitising); Playwright `settings.spec` | Each F7 line passes; subscriber and logged-out requests are refused |
| F8 | Org suite: leftover scan after uninstall | No `perftoc_` option or meta remains; content unchanged |
| F9 (v0.2) | PHPUnit `SubListRendererTest` (off, open, closed, no children, nested in F4, bad value); Playwright `sub-collapse.spec` | Each F9 line passes; the summary opens by keyboard with scripting off |
| F10 (v0.2) | PHPUnit `AppearanceTest` (sticky rule, offset, only the first list, none when no list); Playwright `sticky.spec`, `no-layout-shift.spec` with sticky on | Each F10 line passes; the list stays in view in the block theme and one classic theme fixture; zero layout-shift entries |
| F11 (v0.2) | PHPUnit `AppearanceTest` (every accepted and refused value, byte-identical style when none is set, contrast warning); Playwright `appearance.spec` | Each F11 line passes; no raw setting text reaches the page; the editor request is refused |
| F12 (v0.2) | PHPUnit `SettingsTest` and `UpgradeTest` (v0.1 → v0.2 defaults), `DiagnosticsTest`; Playwright `settings.spec` | Each F12 line passes; the org leftover scan finds nothing |
| F13 (v0.3) | PHPUnit `WriteIdsCommandTest` (dry run writes nothing; `--yes` writes ticked types only, once per post; never replaces an id; other content byte-identical; a failed save is reported and the run goes on) | Each F13 line passes |
| STANDARDS N1, N2, N4 | Org pain suite | No notice or menu outside our screen; no outside request |
| STANDARDS N8 | PHPUnit, large fixture | A 5,000-heading page lists 100 and finishes in the nightly budget |

Edge cases to test: an empty post; headings only inside a block that renders late; an id on a heading that is also used by a non-heading; the same heading text in two languages; a heading with only an emoji; HTML entities in headings (`&amp;`, a non-breaking space); a heading containing a `<span>` or `<a>`; a `<h1>` in content (not listed unless levels allow); an unclosed tag; content in a password-protected post (the list shows only once the content is shown); a paginated post (`<!--nextpage-->`): the list covers the page being shown, and a link to a heading on another page is not made (F6); multisite.

## 13. Privacy, security and outside connections

- **External requests:** none. No feature makes one. Never telemetry. The readme has no "External services" section, because there is nothing to list; its Description says "No data leaves your site and no visitor data is stored."
- **Personal data:** none stored; no visitor data of any kind; no exporter or eraser needed (stated in the privacy-policy suggestion text).
- **Capabilities and nonces:** the settings screen requires `manage_options` and a nonce; the opt-out box is saved only for a user who can edit that post (`edit_post`) with a nonce; the Copy diagnostics button needs `manage_options`. There is no REST route or AJAX action.
- **Output:** the list's text is plain text from the heading, escaped with `esc_html`; ids are made only from letters, numbers and `-` and escaped with `esc_attr`; the links are `#` plus the id, escaped with `esc_attr`. Heading text from content is never output as HTML in the list.
- **WP-CLI (v0.3):** `write-ids` runs only where someone already has WP-CLI access to the site. It makes no request, stores nothing and adds no capability check beyond that access.
- **Writing ids:** `IdWriter` changes only the `id` attribute of a heading, inside the post's own saved content, for a user who already may save that post. It uses the HTML processor, not a pattern replace, so malformed markup is left as it is.
- **Input:** all settings pass the schema (CORE C2). The shortcode's attributes are cleaned the same way as the block's.

## 14. Install, upgrade, deactivate, uninstall

- **Install / activate:** checks PHP and WordPress versions (CORE C1); writes the default settings; prints nothing and shows no notice (DECISIONS row 112). No post type is ticked, so nothing prints until the owner chooses.
- **Upgrade:** versioned, idempotent migrations (CORE C12) tested from every released version. The block's attributes and the hooks in §9 are a public API: no change without two minor versions of deprecation (STANDARDS N7). A change in how ids are made never changes an id already written.
- **Deactivate:** stops printing lists; changes no data and no content. Heading ids stay in the posts. A TOC block left in a post prints nothing while the plugin is off (a block with no handler prints nothing), and the shortcode shows as plain text `[perftoc]`; the readme says so.
- **Uninstall:** removes the settings option, the schema version and the `_perftoc_off` meta from every site, unless "keep data" is ticked. **It does not remove the heading ids it wrote**: they are the owner's content and links to sections may be shared; the readme says so. It does not remove the block comments from posts either (that would be editing content nobody asked to change).

## 15. Open questions

1. **How reliable is it to write ids at save for classic-editor content?** Classic content is a single HTML string; `WP_HTML_Tag_Processor` handles it, but some builders store content in their own meta and may not pass through `post_content`. The developer tests this on the three themes and the Classic Editor plugin in the conflict suite and, if a builder fails, lists it under F6's note. Resolved by the developer, in the first milestone. A classic-HTML post in a ticked post type gets its ids at save (§9 row 7), simulated in `ConflictTest`; with only the shortcode, in a type that is not ticked, ids are added at view time. The Classic Editor plugin and builders are tried at the release gate.
2. **Does `scroll-margin-top` cover enough sticky headers?** It covers a fixed-height header. A header that changes height on scroll may still cover a heading. The developer checks it in a block theme and one popular classic theme; if the offset isn't enough, the readme says what to do. Resolved by the developer.
3. **Priority of `ContentFilter`.** It must run after blocks, shortcodes and `wptexturize` have produced the HTML, and after plugins that add ids. The developer picks and tests the priority against Yoast SEO, Elementor and a cache plugin and records the number. Resolved by the developer: priority 100 (`ContentFilter::PRIORITY`), after blocks (9), wptexturize/wpautop (10), shortcodes (11) and `wp_filter_content_tags` (12). Simulated in `ConflictTest` (an id-adding filter before and after priority 100, builder markup, a cache); the named plugins are tried at the release gate.
4. **A paginated post** (`<!--nextpage-->`): v0.1 lists the headings of the page being shown only (F6). The developer confirms `the_content` is called per page and that a list on page 2 does not link to a heading on page 1. Resolved by the developer: `the_content` gets only the page shown, so the list holds that page's headings (`ContentFilterTest::test_paginated_post`).

5. **(v0.2) Sticky inside the theme.** `position: sticky` works only while the list's parent is on screen and no ancestor clips overflow; some themes do. The developer tries it in a block theme and one popular classic theme; if the list does not stay, the note in F10 says so and the readme says what to do. Resolved by the developer.
6. **(v0.2) Markup of the sub-list control.** The link and the toggle are separate (a `<details>` after the link, not the link inside the `<summary>`) so that a link is never nested in the control. The developer checks the keyboard and one screen reader and records the accessible names. Resolved by the developer.
7. **(v0.2) Page-builder widgets.** This file has no facts about how any builder's widget interface works, and none are added here. Decided 2026-12-30 (issue #122): not scheduled. A user request naming one builder leads to a SPEC change for that builder, with its interface researched into this file at that point.

## 16. Sources

All checked 2026-12-25.

- Factory research: `research/performant-table-of-contents.md` (installs, last-updated dates, ratings, 1 and 2 star shares and review titles, from the WordPress.org API).
- Plugin pages: <https://wordpress.org/plugins/easy-table-of-contents/>, <https://wordpress.org/plugins/table-of-contents-plus/>, <https://wordpress.org/plugins/luckywp-table-of-contents/>, <https://wordpress.org/plugins/rich-table-of-content/>, <https://wordpress.org/plugins/simpletoc/>, <https://wordpress.org/plugins/table-of-contents-block/>.
- Reviews lists: <https://wordpress.org/support/plugin/easy-table-of-contents/reviews/>, <https://wordpress.org/support/plugin/table-of-contents-plus/reviews/>.
- WordPress: the Heading block's "HTML anchor" field and `WP_HTML_Tag_Processor` (developer.wordpress.org); the `the_content` filter.
- CSS `scroll-margin-top`, the `<details>` element and `prefers-reduced-motion` (MDN).
