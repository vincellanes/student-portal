# DTech Student Portal: UI design audit

## Summary

The portal is a competent, consistent, accessible-by-default operations UI. Tokens are centralised, focus rings and reduced-motion are handled, tables stack on phones, and copy is plain and kind. The weak spots are specific. At 375px the learner Grades and Calculator tables clip the Final Rating and Q3/Q4 columns. The closed mobile sidebar is still focusable. Hierarchy is flat on several pages: identical cards, identical purple buttons, equal-weight row actions. The visual identity is a generic indigo SaaS look that ignores the school's own logo colours.

**Overall score: 68/100 (Acceptable to Good).** Computed as the mean of three Impeccable-based measures: Nielsen heuristics 29/40 = 72.5%, audit health 13/20 = 65%, and the ten-dimension scorecard average 65%. Detector false positives were excluded.

Top 5 fixes:
1. Make the closed mobile sidebar `visibility:hidden` or `inert`, and clip its shadow (F01).
2. Fix the 375px learner Grades and Calculator tables: stack per quarter, or show a scroll hint, and surface the GWA result above the fold (F02, F03).
3. Give each page one primary action. Demote repeated Download, Review and row-action buttons, and add an overflow menu (F06, F14, F18).
4. Give the learner dashboard real content (latest grades, next step) and fill the empty space (F05).
5. Adopt a school-derived accent and a bundled typeface so the portal reads as DTech's own (F04, F07).

## Scope and method

- **Roles and pages:** learner (dashboard, grades, calculator filled and empty, reviewers, profile), teacher (dashboard, encoding, reviewer management), adviser (dashboard, encoding, rosters, subjects, verification), ICT admin (dashboard, rosters with tabs, subjects with tabs, grade verification, reviewers, accounts, audit logs). Guest: login, setup, 404, password change. Dialogs: verify, confirm with reason, edit reviewer.
- **Viewports:** I read about 25 of the 148 existing screenshots, mainly 1440 and 375. I also used the 320/768/1024 variants for spot checks. Fresh Playwright runs at 1440 and 375 captured rendered HTML, touch-target sizes, overflow, and computed table widths for all four roles.
- **Frameworks:** Impeccable audit.md (5 dimensions, 0 to 4 each), critique.md and critique-rubric.md (Nielsen 10 heuristics, cognitive load), craft-floor.md (bans and refusals). Anthropic's frontend-design skill was the second lens: aesthetic intent, typography, templated defaults.
- **Detector:** `npx -y impeccable detect --json` ran in /home/claude/audit.
  - Source CSS and Views: exit 0, `[]`, 0 hits. It does not parse PHP templates or this CSS usefully.
  - Login URL: 1 advisory, `straggler` (`p.hint`, "username." alone on the last line).
  - 52 saved logged-in HTML pages without CSS: 60 hits, `flat-type-hierarchy` 52, `em-dash-overuse` 7, `skipped-heading` 1. The 52 `flat-type-hierarchy` hits are false positives. The stylesheet was missing, so h1 measured 16px.
  - Same pages with the CSS inlined: 159 hits. `low-contrast` 101 are false positives (a 1px divider gradient on `.shell` and a mislabelled `:hover` state). `cramped-padding` 50 are false positives (the `.table-wrap` edge-to-edge design is intentional). Valid: `em-dash-overuse` 7, `skipped-heading` 1.
- **Limitations:** Seed data only (all uploads about 1KB, all timestamps the same minute). I did not test real keyboard sequences, screen readers, a physical phone, or the editable draft state of grade encoding. Dark mode is not offered. JS loading and error states were not triggered.

## Anti-pattern check

| Impeccable anti-pattern / tell | Found? | Where | Note |
|---|---|---|---|
| Identical card grids (icon, heading, text) | Yes | Learner dashboard, reviewer library, admin tiles | Same radius, border and shadow on every card (F05, F06) |
| Hero-metric template (big number, small label) | Partly | Learner dashboard `.action-value`, admin `.tile` | Numbers are real data, but the format is the template |
| Nested cards | Partly | Calculator: `.gwa-box` and `.tier` inside `.card` | See F17 |
| Eyebrow above heading | No | Nav group labels only | Uppercase labels are structural, not heading kickers |
| Numbered section markers | No | n/a | Table `#` column is a real sequence |
| Gradient text | No | n/a | |
| Decorative gradient washes | Partly | `.tile-attention`, `.gwa-box`, `.rev-card.is-done`, guest radial | Subtle; F20 |
| Glass / blur decoration | Partly | Topbar `backdrop-filter`, modal backdrop | F20 |
| Side-stripe borders | No | n/a | |
| Hard offset shadows | No | n/a | Shadows are soft with offsets |
| Ghost card (border plus soft shadow) | Partly | `.card`, `.tile`, `.rev-card` | A 1px border plus a 1px/2px shadow; barely visible |
| Over-round / one radius everywhere | No | Radii 8/10/12/16/20 step by role | Good |
| System display face as voice | Yes | `system-ui` for everything | F04, F27 |
| Monospace as costume | No | LRN, usernames, audit action codes | Legitimate data use |
| Glyph characters as icons | Partly | `›`, `★`, `▶`, setup `✔`/`✘` | Nav icons are real SVG; F22 |
| Em-dash overuse (detector) | Yes (advisory) | Grades, calculator, subjects, accounts, audit logs | Mostly empty-cell dashes; F25 |
| Skipped heading (detector) | Yes | Reviewer Library h1 to h3 | F23 |
| Flat type hierarchy (detector) | No | n/a | False positive; real scale 28/18/16/15 |
| Low contrast (detector) | No | n/a | False positives; manual: muted text on white is 4.97:1, on canvas 4.68:1 |
| Cramped padding (detector) | No | n/a | False positive, intentional edge-to-edge tables |
| Straggler (detector, login) | Yes (advisory) | `p.hint` on login | Add `text-wrap: pretty` |
| Light/dark chosen by habit | Partly | Light only | Reasonable for a classroom portal; no dark option |
| Generic SaaS palette (indigo on grey) | Yes | `#6254D9` on `#F7F8FA` | Provisional Gizmo palette; F04 |

## Findings

| ID | Severity | Dimension | Page(s) & viewport | Issue (what the user sees) | Recommended fix |
|---|---|---|---|---|---|
| F01 | High | Accessibility | All signed-in pages, 375 | Closed off-canvas sidebar stays `visibility:visible`, has no `inert`, and its 32px shadow leaks a grey band on the left edge. Keyboard users tab through invisible links. | `.sidebar{visibility:hidden}` until `.nav-open` (transition `visibility 0s 200ms`), or set `inert`. Apply `box-shadow:none` when closed. |
| F02 | High | Responsive | Learner Grades, 375 | The table is 413px in a 307px wrap. Q4 is cut and the Final Rating column is not visible. There is no scroll cue. | Below 640px render each subject as a card or definition list (Q1 to Q4, Final). Alternatively add an edge fade and drop the `th[scope=row]` min-width. |
| F03 | High | Responsive | Learner Calculator, 375 | The table is 550px wide. Q3, Q4 and Projected Final are hidden. The GWA result sits below the table, so entering a target gives no visible feedback. | Stack each subject's quarters on narrow screens. Make `.calc-aside` a sticky bottom bar with the GWA at `<=960px`. |
| F04 | Medium | Distinctiveness | All, 1440 | Indigo `#6254D9` on pale grey with a system font is a stock SaaS look. The logo's navy, teal and orange appear nowhere. A student could not tell this from any other school app. | Derive primary from the logo navy and one warm accent. Keep semantic colours separate. Move the logo into a header lockup. |
| F05 | Medium | Visual hierarchy | Learner dashboard, 1440 | Three equal cards fill the top third; the lower 55% is empty. Nothing says what is new (latest published grade, current honors tier). | Add a "Latest published" strip or table under the cards. Make Grades the dominant card (`grid-column: span 2`). |
| F06 | Medium | Visual hierarchy | Learner Reviewer Library, 1440 | 13 cards each carry a solid purple Download button, so 13 primaries compete with the progress bar and filters. | Use `.btn-accent` or ghost for Download. Reserve solid primary for one page-level action. |
| F07 | Medium | Typography | All, 1440/375 | Seven near-identical sizes (12, 13, 13.5, 14, 14.5, 15) plus 16 and 17. Roles blur, e.g. `.btn` 14.5 and `.table` 14.5 next to a 15px body. | Reduce to a tokenised scale: 12, 14, 16, 20, 28. Replace 13.5 and 14.5 with 14 or 15. |
| F09 | Medium | Layout & spacing | Admin Accounts, Reviewer Management, 1440 | In the card header the "Search name or username/LRN" label wraps to two lines and pushes the controls out of line. The "16 accounts" title floats mid-height. | Shorten the label to "Search". Set `.card-head > .inline-form{align-items:end}` and `.card-head{align-items:flex-end}`. |
| F11 | Medium | Responsive | Admin Accounts, 375 | 16 accounts produce a 4100px page. Every row repeats ROLE, STATUS and LAST SIGN-IN labels plus two buttons. | Show role as `cell-sub` under the name. Hide the Status row when Active. Collapse the two actions into a single "Actions" menu. |
| F12 | Medium | Components | Admin Accounts, 1440 | Status is plain text "Active" while Grade Verification uses badges. "Deactivate" in red repeats on 15 rows. | Use `.badge` for status with an Inactive variant. Make Deactivate a ghost button, or move it into a row menu. |
| F13 | Medium | Interaction states | Admin Subjects and Assignments, 1440 | Every row has its own enabled Save button. There is no dirty, saved or error indicator after a row is changed. | Disable Save until the select changes. Show an inline "Saved" check for 2s. |
| F14 | Medium | Visual hierarchy | Admin and adviser Grade Verification (All tab), 1440 | 23 rows in one table. Eight identical purple Review buttons sit among ghost View buttons. Rows 1 to 8 look the same as published rows. | Default to the "Awaiting verification" tab. Use ghost for Review, primary only for the dialog's Approve & publish. Add pagination or sorting. |
| F15 | Medium | Copy & clarity | Admin Audit Logs, 1440 | Raw codes (`auth.login`, `user #1`, `seed.run`). 20 of 21 rows are logins, and the Changes column is all dashes. | Map codes to sentences ("Signed in", "Reset password for Aquino, Francis"). Default the filter to hide sign-ins. Add a date range. |
| F16 | Medium | Copy & clarity | 404 page (signed in), 1440 | "404" appears twice, then "404 — Not found" and "Page not found." The topbar chip reads "S.Y. not set", which is misleading. The card is left-aligned with centred text. | One heading: "We couldn't find that page". Hide the S.Y. chip on error pages. Centre the card or left-align its text. |
| F18 | Medium | Interaction states | Teacher/admin Reviewer Management, 1440 | Four equal-weight buttons per row (PDF, Edit, New version, Archive) with destructive Archive beside the others. | Keep PDF and Edit visible. Put New version and Archive in an overflow menu. Keep the confirm dialog on Archive. |
| F19 | Medium | Color & contrast | Teacher Grade Encoding, 375/1440 | The "Submitted… read-only" notice uses `--primary-soft`, the same lavender as active nav and selected tabs. It reads as selection, not information. | Use `--info-soft`/`--info` (already defined) for `.alert-info`. Keep lavender for selection only. |
| F23 | Medium | Accessibility | Learner Reviewer Library, 1440 | Heading levels skip from h1 to h3 (detector `skipped-heading`). Cards use `h3` with no `h2` above. | Add a visually hidden `h2` ("Reviewers") before the list, or make card titles `h2`. |
| F24 | Medium | Responsive | Admin, teacher and learner, 375 | Tap targets below 44px: `.btn-sm` 34px, number inputs 36px, `.nav-link` 40px, checkboxes 18px. They pass WCAG 2.5.8 (24px) but are tight for thumbs. | Set `.btn-sm{min-height:40px}` at `<=640px`. Make `.rev-check` a 44px-tall label. Use `min-height:44px` on grade inputs. |
| F08 | Low | Typography | Tables, nav groups, 1440 | Uppercase tracked 11 to 12px labels (`.table thead th`, `.nav-group`, `.table-stack ::before`) are hard to scan for longer names such as "LAST SIGN-IN". | Use sentence case 12px/600 muted for table heads. Keep nav-group caps only if limited to two or three words. |
| F17 | Low | Components | Learner Calculator, 1440 | Honors tiers are four bordered boxes inside a card, with the GWA box in a second card. Nested containers add chrome. | Render tiers as a flat list with row dividers and highlight the current row with a tint only. |
| F20 | Low | Distinctiveness | Guest, tiles, calculator, topbar | Gradient washes (`.tile-attention`, `.gwa-box`, `.rev-card.is-done`, guest radial) and `backdrop-filter` blur on the topbar add soft decoration without meaning. | Use flat `--primary-soft` fills. Remove the topbar blur or keep the solid white. |
| F21 | Low | Layout & spacing | Teacher encoding (read-only), 1440 | Ratings are right-aligned at the far edge of a 1100px table, 800px from the learner name. The eye must travel across empty space. | Constrain `.table` to `max-width:720px` for 3-column tables, or centre `.num` under a narrower header. |
| F22 | Low | Components | Learner, Setup, 1440 | Text glyphs (`›`, `★`, `▶`, `✔`/`✘`) beside drawn SVG icons give mismatched stroke and size. | Replace with the existing SVG icon set (chevron-right, star, check, x) at 16px. |
| F25 | Low | Copy & clarity | Learner Grades, 1440 | The Final Rating column is five lavender dashes. The General Average row label is a 60-character sentence in bold. 7 pages trip em-dash overuse. | Show "Pending" in muted text. Move the explanation to the footnote and label the row "General average". Use periods or colons in body copy. |
| F26 | Low | Interaction states | Login, 1440 | No show-password control. A hint wraps to leave "username." alone on the last line (detector `straggler`). | Add a 44px show/hide toggle. Add `p{text-wrap:pretty}`. |
| F27 | Low | Typography | All, Windows vs macOS | `system-ui` gives Segoe UI, SF or Roboto depending on device, so number widths and wrapping differ between school computers. | Bundle one variable font (for example a humanist sans with tabular figures) via `@font-face`. |

## Page-by-page notes

### Learner
- Works: clear three-way navigation, plain copy ("never counted as zero"), a calm calculator with an honest "Estimate only" notice and a dashed style for editable targets. `inputmode="numeric"` is set.
- Fix: the phone layouts clip the tables (F02, F03). The dashboard wastes space (F05). Reviewer cards use 13 equal primary buttons (F06) and a skipped heading (F23).
- Fix: the Final Rating column and General Average row are noisy when empty (F25).

### Teacher
- Works: encoding flow is short (year, class, quarter), the status badge and the read-only notice are explicit, and the filter row stacks cleanly on mobile.
- Fix: the read-only notice reuses selection lavender (F19). Ratings sit far from names on wide screens (F21).
- Fix: Reviewer Management crowds four buttons per row, with Archive next to New version (F18).

### Adviser & Admin
- Works: tabs, collapsible Add panels, the review dialog (a sound use of a modal), the tile dashboard, and stacked tables on phones.
- Fix: Accounts is long on mobile and its filter row misaligns (F09, F11, F12). Grade Verification mixes statuses and has 8 identical Review buttons (F14). Subjects rows lack save feedback (F13).
- Fix: Audit Logs show raw codes and are dominated by sign-ins (F15).

### Guest pages
- Works: the login card is focused, labelled, uses `autocomplete`, announces errors with `role="alert"`, and has clear recovery copy.
- Fix: the 404 repeats itself and shows "S.Y. not set" (F16). The login lacks a show-password toggle and has a one-word last line (F26).
- Note: the setup page was reviewed from /home/claude/ui-after/shots only (not re-rendered); it uses text glyphs for pass/fail (F22).

## Roadmap

Quick wins (each under 1 hour):
1. Hide the closed sidebar and drop its shadow (F01). About 15 min.
2. Switch `.alert-info` to the info colours (F19). 10 min.
3. Rewrite the 404 copy and hide the S.Y. chip on error pages (F16). 20 min.
4. Demote Download and Review buttons to accent/ghost (F06, F14 partly). 30 min.
5. Align card-head filters and shorten the Accounts label (F09). 20 min.
6. Add the hidden `h2` and `text-wrap:pretty` (F23, F26 partly). 15 min.
7. Replace glyph characters with SVG icons (F22). 30 min.
8. Raise phone tap targets (F24). 30 min.

Larger changes:
9. Stacked per-quarter layout for Grades and Calculator, plus a sticky GWA bar on phones (F02, F03). 3 to 4 hours.
10. Learner dashboard content and hierarchy (F05). 2 to 3 hours.
11. Row-action menus for Accounts and Reviewers, and status badges (F11, F12, F18). 3 hours.
12. Tokenised type scale and a bundled font (F07, F08, F27). 2 hours.
13. Audit-log sentence mapping, sign-in filter and date range (F15). 3 hours.
14. Grade Verification default tab, pagination and Subjects dirty/saved states (F13, F14). 3 hours.
15. School-derived palette and identity pass (F04, F17, F20). 1 to 2 days, including design review.


---

<sub>Audit by **Claude** (Opus planner, Sonnet executor) · Prompter: **Cien**</sub>
