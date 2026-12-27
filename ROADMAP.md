# Roadmap

**v0.1** (the free scope in SPEC §7, and every **v0.1** row of the parity table in SPEC §4). The planner fills this repo's queue with `ready` issues from SPEC.md; the developer takes the highest-priority, then oldest, pickable one (factory DECISIONS rows 90, 94 and 108).

**Build order (v0.1):** Milestone 1: `Lifecycle` and the lab (§12). Then the components of §9 in their listed order, each with the tests for the features it serves (§8): the logic before the screen that shows it. The admin screen, REST and WP-CLI follow the components they call. Copy diagnostics, the privacy tools, uninstall and the multisite suite come last. Anything in §6 Must never is tested in the same PR as the component it constrains.

**Then v0.2** (SPEC §7 "v0.2 scope", F9 to F12): collapsible sub-headings, a sticky list in CSS, and design options. v0.2 issues do not wait for a v0.1 release.

**Build order (v0.2),** after the v0.1 milestones:
1. `Appearance` (§9 row 18) with `AppearanceTest`: validation of colours, sizes and the sticky choice, byte-identical style when nothing is set (F10, F11).
2. `SubListRenderer` (row 19) with `SubListRendererTest`, and `ListRenderer` calling both (F9).
3. Block attributes `subHeadings` and `sticky`, the shortcode attributes, and the editor preview (`Block`, `Shortcode`, `EditorScript`).
4. Settings and `SettingsScreen` fields, Copy diagnostics, and the v0.1 → v0.2 migration in `Lifecycle` with `UpgradeTest` (F12).
5. Playwright: `sub-collapse.spec`, `sticky.spec`, `appearance.spec`, and `no-layout-shift.spec` with the v0.2 options on. Then the §10 budget lines.

**Next:** feedback from the first users, then the **later** lines left in SPEC §7 (each waits for the owner's decision), then the Pro candidates in SPEC §7 (in the Pro repo, once v0.1 ships).
