# Org pain suite

The shared end-to-end tests every Performant plugin runs. They encode the factory's trust rules (STANDARDS.md §1) and the most common failure patterns from wordpress.org reviews. The full list, with what each test does and when it fails, is in the factory's [QUALITY.md §3](https://github.com/Performant-Web/factory/blob/main/QUALITY.md).

| Spec | Checks | Here |
| --- | --- | --- |
| `lifecycle.spec.ts` | activate → main flow → deactivate → uninstall with a clean `debug.log` and nothing left behind | present |
| `no-nags.spec.ts` | no notices from us outside our own screens | present |
| `menus.spec.ts` | only the menu entries SPEC declares (Settings → Table of Contents) | present; none until the screen exists |
| `no-outbound.spec.ts` | no outbound request from our files with default settings, and no front-end request to a host the site doesn't ask without us | present |
| `security.spec.ts` | every entry point of ours refuses anonymous users, subscribers and missing or wrong nonces | present; no entry point yet, and a new one fails the spec until it is added |
| `autoload.spec.ts` | autoloaded options grow by at most 2 KB from before a first activation to after the main flow | present |
| `frontend-zero.spec.ts` | no added front-end queries; time recorded, not gated (row 109) | present |
| `textdomain.spec.ts` | no early text-domain loading notices in a non-English locale; our screen's heading translated (a test-only German file for our domain stands in until wordpress.org language packs exist) | present |
| `a11y.spec.ts` | axe-core on each of our screens: no serious or critical violations | present: Settings → Table of Contents, default and after a corrected save |
| `admin-visual.spec.ts` | screenshots of our screens, left-to-right and right-to-left | present, in `tests/e2e/` (the `visual-baselines` workflow takes only `tests/e2e/<spec>-snapshots/`) |
| `no-email.spec.ts` | no `wp_mail()` call SPEC does not name (SPEC names none: the allowed list is empty) | present |
| `upgrade.spec.ts` | upgrading from every released version keeps data and settings | after the first release |

`a11y.spec.ts` and `admin-visual.spec.ts` were ported from the pilot, [Activity Log](https://github.com/Performant-Web/performant-activity-log/tree/main/tests/e2e). The visual baselines are made by the `visual-baselines` workflow (the label `update-baselines` on a PR), never by hand.

The test-only fixtures in `tests/e2e/fixtures/` are copied into the tests site's `mu-plugins` by the spec that needs them, and removed after it. `no-outbound.spec.ts`, `autoload.spec.ts` and `lifecycle.spec.ts` share the main flow in `tests/e2e/utils/main-flow.ts`.

Run it with the rest of the e2e suite: `bin/check --full`.
