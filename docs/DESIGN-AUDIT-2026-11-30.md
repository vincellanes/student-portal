# DTech Student Portal: design re-audit (2026-11-30)

Re-audit of `docs/UI-DESIGN-AUDIT.md` (prior score 68/100) after the revision recorded in `docs/UI-REVISION-NOTES.md`. Lenses: Impeccable `audit.md` (technical), `critique.md` and `critique-rubric.md` (UX heuristics), and `frontend-design` (aesthetic). Mode: Operate (app UI) for every surface except the guest login, which is a small Operate/Persuade hybrid. No app code, CSS, view or config file was edited.

## 1. Summary and score

The revision delivered what it claimed on almost every prior finding. 23 of 26 are fixed, 2 are partly fixed, 1 is open by decision (F04, palette). The learner side is now solid: the dashboard has content, the Grades and Calculator tables become cards on phones, the drawer is hidden when closed, and the 404 is clean. Two revision-note claims were wrong in the helpful direction: Grade Verification already defaults to "Awaiting verification" (`AdminController.php:108`), so F14 is done.

The new problems cluster in two places that the first audit and the revision did not reach.

1. **Staff-side tables on phones.** Subjects & Assignments, the teacher dashboard and Audit Logs are plain horizontal-scroll tables with no scroll cue. At 375px the Save button, quarters Q2 to Q4 and two audit columns are cut off (fresh screenshots, section 7). A stacked-table width bug (`.table .num { width: 84px }` beating `.table-stack td { width: auto }`) also breaks the label/value rows on Reviewer Management and Grade Verification.
2. **A few CSS and operations gaps.** The Accounts search box and Filter button overlap at 1280. The static assets have no compression or cache headers, and a 311 KB logo is shown at 40 to 112 px.

The aesthetic gap is unchanged by decision: the portal is a competent, calm, accessible, *generic* indigo UI with Public Sans. It does not look like DTech.

**New overall score: 70/100 (Good), up 2 from 68.** Method as before: the mean of three measures.

| Measure | Prior | Now |
|---|---|---|
| Nielsen heuristics /40 | 29 (72.5%) | **30 (75%)** |
| Audit health /20 | 13 (65%) | **13 (65%)** |
| Ten-dimension scorecard (mean) | 65% | **70%** |
| **Overall** | **68** | **70 (+2)** |

Audit health stayed at 13 because the fixes were offset by defects that existed before but were first found now (N10, N11, N12, N34, N35). On the Nielsen scale, system status and error prevention improved (dirty-save, readable audit labels, confirm dialogs, `beforeunload`). Flexibility stays at 2: no sort, search or date range on the long admin tables, and no keyboard-efficient grade entry.

### Nielsen /40

| # | Heuristic | /4 | Note |
|---|---|---|---|
| 1 | Visibility of system status | 3 | Saved note, progress counts, dirty state. Error toasts vanish after 4.5 s (N02). |
| 2 | Match with the real world | 3 | Plain copy. Audit record still shows `#id` (N32). |
| 3 | User control and freedom | 3 | Confirm dialogs, Reset targets, Escape closes the drawer and menus. |
| 4 | Consistency and standards | 3 | Phone table patterns differ by page (N10 to N13). |
| 5 | Error prevention | 4 | Disabled-until-dirty Save, reason-required returns, unsaved-changes guard. |
| 6 | Recognition over recall | 3 | |
| 7 | Flexibility and efficiency | 2 | No sort, no date range (N29); filters only. |
| 8 | Aesthetic and minimalist design | 3 | Calm; the metric-card template repeats (N19). |
| 9 | Error recovery | 3 | Retry buttons, field errors tied by `aria-describedby`. |
| 10 | Help and documentation | 3 | Footnotes and "How is this calculated?". |
| | **Total** | **30** | |

### Audit health /20

| # | Dimension | /4 | Key finding |
|---|---|---|---|
| 1 | Accessibility | 3 | Good focus, skip link, labels. Gaps: background not inert when the drawer is open, error toasts auto-dismiss (N01, N02). |
| 2 | Performance | 2 | No gzip or cache headers, 311 KB logo, unbundled module waterfall (N34 to N36). |
| 3 | Theming | 3 | Strong token set. About 12 hard-coded colours, dead CSS, no dark mode (N24, N25). |
| 4 | Responsive | 2 | Learner views fixed. Three staff views still clip controls and data at 375 (N10 to N13). |
| 5 | Implementation integrity | 3 | Coherent system, some dead selectors and `!important`. |
| | **Total** | **13** | |

### Ten-dimension scorecard (/10)

| Dimension | Score | Dimension | Score |
|---|---|---|---|
| Accessibility | 7.5 | Components | 7.5 |
| Responsive | 6.5 | Interaction states | 7.5 |
| Visual hierarchy | 7.0 | Copy / UX writing | 8.0 |
| Typography | 7.5 | Performance | 6.0 |
| Colour and identity | 5.5 | Layout and spacing | 7.0 |
| **Mean** | **70.0%** | | |

## 2. Top 5 priority fixes

1. **Make the staff tables usable at 375px (N10, N11, N12, N16).** Add `table-stack` with `data-label` to the Subjects, teacher dashboard and Audit Logs tables (and check Rosters, same pattern). Otherwise Save, Q2 to Q4 and the audit "Record" and "Changes" columns are invisible. This is the only P1 pair.
2. **Fix the two CSS defects (N13, N17).** Scope `.table .num { width: 84px }` to non-stacked tables, so label and value share a line on phones. Remove `min-width: 240px` from the card-head search input so Filter no longer overlaps it at 1280. Both are one-line fixes.
3. **Close the a11y gaps in the shell (N01, N02).** Set `inert` on `.main-col` while the drawer is open. Stop auto-dismissing error toasts and give them a close button.
4. **Cut the weight of the first load (N34, N35).** Resize the logo (512 px, 311 KB, to about 224 px, under 30 KB). Add `mod_deflate` plus long-lived `Cache-Control: immutable` for `/assets/` (URLs are already content-hashed by `asset()`).
5. **Put the learner's outcome first (N18) and decide the identity question (F04).** Add a General average and honors strip above the Grades table. Then, when the palette decision is revisited, use the logo-derived direction in section 5.

## 3. Prior findings status

Evidence is the current code unless marked. "Screenshot" means a fresh render from this audit.

| ID | Title | Status | Evidence |
|---|---|---|---|
| F01 | Closed sidebar focusable, shadow leaks | **Fixed** | `layout.css:70-86`: closed `visibility:hidden; box-shadow:none`, flips after the slide-out. Residual: no `inert` on the page behind when open (N01). |
| F02 | Grades table clipped at 375 | **Fixed** (code) | `grades.js:174-183` emits `table-cards`; `components.css:453-469` makes one card per learning area. Not browser-rendered: the page is JS-driven and needs an authenticated API. |
| F03 | Calculator clipped, GWA below fold | **Fixed** (code) | `components.css:436-444` sticky result bar at <=1100px, `:453-469` cards. See N28 for toast overlap. |
| F04 | Generic indigo identity | **Open** | `base.css:20` `--primary:#6254D9`; logo navy/teal/orange still absent. Declined by decision (`UI-REVISION-NOTES.md:32`). |
| F05 | Empty learner dashboard | **Fixed** | `learner/dashboard.php:225-243`, `components.css:420-430`. Screenshot 1280 and 375. |
| F06 | 13 primary Download buttons | **Fixed** | `reviewers.js` card template uses `btn btn-accent btn-sm`. |
| F07 | Seven near-equal font sizes | **Fixed** | `base.css:51-61` tokens 12/14/16/20/28/56; no raw `px` font sizes remain (grep: only `.9em`, `.95em` on `code`/`.mono`). |
| F08 | Uppercase tracked labels | **Fixed** | No `text-transform` in any stylesheet. `layout.css:98` sentence-case nav groups. |
| F09 | Card-head filter misaligned | **Partly fixed** | Label is "Search"; `components.css:20` aligns to end. But `:366-367` gives the field `flex:0 1 200px` and the input `min-width:240px`, so the input overflows into the Filter button (N17, screenshot). |
| F11 | Accounts 4100px on phones | **Fixed** | `accounts.php:51-60` role under name (`phone-only`), Status hidden when plain Active (`phone-hide`), single Actions menu. |
| F12 | Status text, red Deactivate x15 | **Fixed** | `accounts.php:54` badges; `:69` `btn-quiet-danger` inside menu; `components.css:404-405`. |
| F13 | No save feedback on Subjects | **Fixed** | `subjects.php:27,83` `data-dirty-save`; `app.js` dirty/saved logic (`.saved-note`, `components.css:408`). Residual N26. |
| F14 | 23-row verify table, 8 purple Review | **Fixed** | Default tab is `submitted` (`AdminController.php:108`, screenshot); Review is `btn-accent` (`grade_locks.php:126`). Revision notes were wrong here; the code is better than claimed. The "All" tab is still unbounded (N29). |
| F15 | Raw audit codes | **Partly fixed** | `audit_logs.php:168` readable label plus muted code; `:156` sign-ins hidden by default. Open: no date range, Record shows `#id` only (`:169`), Record-type select still lists raw codes (`:154`). See N32. |
| F16 | 404 duplicated, "S.Y. not set" | **Fixed** | `errors/error.php:4-7`; screenshot 1280 shows one headline, centred card, real S.Y. chip. |
| F17 | Nested containers in calculator | **Fixed** | `components.css:185-195` flat divided list, tint on current row, result card carries the tint. |
| F18 | Four equal row buttons | **Fixed** | `teacher/reviewers.php:80-93` PDF and Edit visible, New version and Archive in `details.row-menu`. Residual N27. |
| F19 | Info notice used selection lavender | **Fixed** | `components.css:155` `.alert-info` uses `--info`. |
| F20 | Decorative gradients and blur | **Fixed** | No `backdrop-filter`; the only gradient is the functional sidebar divider at `layout.css:94`. |
| F21 | Ratings far from names | **Fixed** | `teacher/grades.php:237` and `grade_locks.php:138` use `table-narrow` (`components.css:391`). |
| F22 | Glyph characters as icons | **Fixed** | Grep for `›★▶✔✘✓→` in views, helpers and JS: none. SVG `icon()` and `iconSvg()` used. |
| F23 | Skipped heading | **Fixed** | `learner/reviewers.php:50` `<h2 class="sr-only">Reviewers</h2>` before the h3 cards (`reviewers.js` template). |
| F24 | Tap targets under 44px | **Fixed** | `components.css:471-480`, `layout.css:80`: `btn-sm` 40, inputs 44, checkbox 22 plus 44 label, nav-link 44, icon-btn 44. All pass WCAG 2.5.8. |
| F25 | Dashes, long General Average label | **Fixed** | `grades.js:181` "General average"; footnote `learner/grades.php:68`. Missing values stay em dash with an sr-only "Not yet published" (`grades.js:172`), a defensible choice. |
| F26 | No show-password, straggler | **Fixed** | `password-toggle.js`; screenshot of login shows "Show". `base.css:61` `p { text-wrap: pretty }`. See N03 for an ARIA nit. |
| F27 | system-ui differs by OS | **Fixed** | `base.css:1-14` bundled Public Sans Variable, `font-display: swap`; fallback stack kept. |

**Counts: Fixed 23, Partly fixed 2 (F09, F15), Open 1 (F04).** F10 does not exist in the prior audit.

## 4. New findings

Severity: P0 blocker, P1 major, P2 minor, P3 polish. **Totals: P0 0, P1 2, P2 9, P3 25 (36).**

### Accessibility

**N01. P2. Shell: background is not inert while the drawer is open.**
- `app.js:7-17`, `layout.css:70-86`.
- With the drawer open on a phone, Tab leaves the drawer and walks through the page behind the backdrop. Focus is not contained and screen readers can still read the covered page.
- Fix: in `setNav(open)` add `document.querySelector('.main-col').inert = open;` (and set it back on close). Optionally make the drawer `role="dialog" aria-modal="true"` while open.

**N02. P2. Toasts: error messages disappear on a timer.**
- `ui.js:11` (4.5 s for every type, including `error`), `app.js:21` (server flash, 6 s).
- A teacher who gets "Fix the highlighted ratings before saving" may not have finished reading, and screen-reader or low-vision users have too little time (WCAG 2.2.1).
- Fix: do not auto-remove `toast-error`; add a 44px `button.toast-close` with `aria-label="Dismiss"`. Keep success and info at 6 s or more.

**N03. P3. Password toggle sets both `aria-pressed` and a changing `aria-label`.**
- `password-toggle.js:14-21`.
- Screen readers announce "Hide password, toggle button, pressed", which is a double negative.
- Fix: keep a fixed label "Show password" and toggle `aria-pressed`; or keep the changing label and drop `aria-pressed`.

**N04. P3. Nav group headings are `aria-hidden`.**
- `layout.php:32`. Screen-reader users get one flat list (Teaching, School, System, Account are lost).
- Fix: render each group as `<li><span class="nav-group" id="g-x">School</span><ul aria-labelledby="g-x">…</ul></li>`, or remove `aria-hidden` and use `role="presentation"` on the `li` only.

**N05. P3. Teacher/admin reviewer rows: five identical "PDF" links.**
- `teacher/reviewers.php:80`. Out of context (links list) the name is just "PDF".
- Fix: `PDF<span class="sr-only"> for <?= e($r['title']) ?></span>`, as the learner library already does.

**N06. P3. Logo alt text repeats the brand text next to it.**
- `layout.php:26` `alt="DTech logo"` beside the visible "DTech / Student Portal".
- Fix: `alt=""` in the sidebar (decorative). Keep a real alt on the login page.

**N07. P3. Progress track is nearly invisible.**
- `components.css:170-173`: track `--primary-soft` on white is 1.15:1, so a 0% bar has no visible boundary (WCAG 1.4.11 is not met for the track).
- Fix: track `var(--border-strong)` (about 4.2:1 against the `--primary` fill), or add `box-shadow: inset 0 0 0 1px var(--input-border)`.

**N08. P3. Whole grades table sits in an `aria-live` region.**
- `learner/grades.php:15,61`. Every reload makes a screen reader read the full table.
- Fix: remove `aria-live` from `[data-grades-body]` and `[data-grades-meta]`. Announce load completion through one small `sr-only` live `<p>`, the way `learner/reviewers.php:49` does.

**N09. P3. Muted text on tinted background is 4.32:1.**
- `components.css:129-130`: the `.missing` dash inside `.final` on row hover (`--muted` on `--primary-soft`). It is aria-hidden, so impact is low.
- Fix: `.table .final.missing { color: var(--text-2); }`.

### Responsive

**N10. P1. Subjects & Assignments: Save button is off-screen at 375.**
- `admin/subjects.php:20,27`, `components.css:320` (`.nowrap-row select { min-width:180px }`).
- The table is not `table-stack`. The select spills past the table edge and the Save button is out of sight with no scroll cue (fresh screenshot `admin_admin_subjects/375x800.png`). A user can pick a teacher and never see how to save.
- Fix: add `table-stack` and `data-label` to the cells (`Learning area`, `Subject teacher`, Remove). Inside the stack, `.nowrap-row { flex-wrap: wrap; }` and `select { flex: 1 1 100%; }`. Same for the catalog tab (`subjects.php:75-87`).

**N11. P1. Teacher dashboard: only Q1 is visible at 375.**
- `teacher/dashboard.php:18,192-201`, `components.css:116`.
- The card says "Click a quarter to encode or review it", but Q2 to Q4 are off-screen. "Grade 8 – Mabini" wraps to three lines (fresh screenshot).
- Fix: `table-stack` with `data-label="Q1"…"Q4"` on the quarter cells, a `.phone-only` section line under the learning area, and `white-space: nowrap` on the section cell otherwise.

**N12. P2. Audit Logs: Record and Changes columns are cut off at 375.**
- `admin/audit_logs.php:19`. Five columns, three visible, no cue.
- Fix: `table-stack`. On phones put "Who" and the action label first, and show Record and Changes as labelled rows.

**N13. P2. Stacked rows break for `.num` cells.**
- `components.css:127` (`.table .num { width:84px }`, specificity 0,2,0) beats `components.css:377` (`.table-stack td { width:auto }`, 0,1,1).
- On Reviewer Management (375 screenshot) "Quarter Q3" hugs the label while "Completed by" drops its value to the next line, and `.cell-sub` is forced right-aligned at `:386`, so "968 B" floats on its own line. Grade Verification's "Qtr" cell has the same problem.
- Fix: inside the `@media (max-width:640px)` block use `.table-stack td.num { width:auto; text-align:left !important; }` and drop the `flex-wrap` rule at `:384`.

**N14. P3. Horizontal-scroll tables give no scroll cue.**
- `components.css:116`. Wherever a table still scrolls (Rosters, the Subject list, wide desktop tables in narrow windows) the cut-off edge is the only hint.
- Fix: add scroll shadows: `background: linear-gradient(to right, var(--surface) 30%, transparent) 0 0 / 24px 100% no-repeat local, linear-gradient(to left, var(--surface) 30%, transparent) 100% 0 / 24px 100% no-repeat local, linear-gradient(to right, rgba(16,24,40,.12), transparent) 0 0 / 12px 100% no-repeat scroll, linear-gradient(to left, rgba(16,24,40,.12), transparent) 100% 0 / 12px 100% no-repeat scroll;`.

**N15. P2. Sidebar uses `100vh`, which clips on mobile browsers.**
- `layout.css:21` (`height:100vh`) and the fixed drawer at `:70-74`. On iOS and Android the address bar covers the bottom of the drawer; Change Password and Logout are the last items.
- Fix: `height: 100dvh` (keep `100vh` as the fallback line before it) and `overscroll-behavior: contain`.

**N16. P3. Rosters has two unstacked tables (not rendered here).**
- `admin/rosters.php:77,125`. Same pattern as N10 to N12. The learners table (`:36`) is already stacked.
- Fix: verify at 375 and apply `table-stack` if columns clip.

### Visual hierarchy and layout

**N17. P2. Accounts: Search input overlaps the Filter button at 1280.**
- `components.css:366-367`; `admin/accounts.php:35-43`. Screenshot `admin_admin_accounts/1280x800.png`: the input is 240px inside a 200px field, so its right edge runs under Filter.
- This is the unfinished half of F09. Fix: `.card-head > .inline-form .field { flex: 1 1 200px; min-width: 150px; }`, and replace the input rule with `.card-head > .inline-form .field:has(input[type=search]) { flex-basis: 260px; }`. Do not set a `min-width` on the control that is wider than its field.

**N18. P2. Learner Grades buries the result.**
- `grades.js:181`, `learner/grades.php:59-69`. The general average is the last table row. Dashboard, grades and calculator all feature the number, but the page where it matters most does not.
- Fix: a summary strip above the table: "General average 94", the honors tier (from `view.summary.tier`) and "13 of 32 ratings published". Reuse `.latest-item` or `.action-value`.

**N19. P3. The dashboard repeats one card template 11 times.**
- `learner/dashboard.php:192-243`, `components.css:296,337,426`. Three action cards plus a grid of eight 28px score cards, all same radius, border and weight. It is the "big number, small label" default.
- Fix: render "Latest published grades" as one compact table (area, latest quarter, rating, change versus the previous quarter) inside one card. Keep the three action cards, but let the lead card carry the general average as its large number rather than "13 / 32".

**N20. P3. Card-flush tables without a card-head start with a stray 16px gap, and teacher names wrap.**
- `components.css:117-118` applies `margin-top: var(--s2)` to every `.table-wrap` in a flush card (Grade Verification screenshot 1280). In the same screenshot the Teacher column wraps "Ramon / Garcia" onto two lines.
- Fix: `.card-flush > .table-wrap:first-child { margin-top: 0; border-top: 0; }` and `td[data-label="Teacher"] { white-space: nowrap; }`.

### Typography

**N21. P3. Eight font weights, two of them half-steps.**
- `components.css`: 400, 500, 600, 650, 700, 750, 800 (and 100 in `@font-face`). 57 declarations. 650 (h2, `.state strong`, `.action-title`) and 750 (`.action-value`) are visually indistinguishable from 600 and 700.
- Fix: tokenise `--fw-regular:400; --fw-medium:500; --fw-semibold:600; --fw-bold:700;` and use 800 only for the display numeral.

**N22. P3. Letter-spacing and line-height are ad hoc.**
- `base.css:56` (`-0.01em`), `components.css:301,342,428` (`-0.02em`), `:198,241` (`-0.03em`). Display, stat and heading tracking are three different values.
- Fix: two tokens, `--track-heading: -0.01em` and `--track-display: -0.03em`.

### Colour and identity

**N23. P3. Primary purple is doing 11 jobs.**
- Active nav, S.Y. chip (`layout.css:43-47`), avatar, tile icons, progress, links, primary buttons, quarter badge, table Final column, selected tab, focus ring. The S.Y. chip is a non-interactive label that looks exactly like the selected nav item, which makes it look clickable.
- Fix: make the S.Y. chip neutral (`background: var(--surface-2); border: 1px solid var(--border); color: var(--text-2)`), and reserve purple for selection, actions and progress.

**N24. P3. Hard-coded colours outside tokens.**
- `components.css:104` `#FFFBFA` (invalid field), `:128` `rgba(239,237,255,.55)` (Final column), `:140,144` `#F2F4F7 #344054 #E4E7EC #475467` (draft/archived badges), `:202,207` `#FAF9FF` (target input and swatch), `:213` `#FAFFFC` (done card), `:224` and `layout.css:83` `rgba(16,24,40,…)` (backdrops), `components.css:105` `rgba(180,35,24,.15)` (danger ring), `base.css:36` `--ring` literal RGB. `#fff` appears five times as text on filled controls.
- Fix: add `--neutral-soft:#F2F4F7; --neutral-border:#E4E7EC; --scrim:rgba(16,24,40,.45); --on-fill:#fff; --target-bg:#FAF9FF; --danger-ring:rgba(180,35,24,.15)` and use `color-mix(in srgb, var(--primary-soft) 55%, transparent)` for the Final column.

**N25. P3. Dead CSS.**
- Selectors with no use in `app/` or `public/assets/js`: `.profile-banner` (+ `dt`/`dd`), `.stat`, `.stat-icon`, `.stat-label`, `.stat-value`, `.stat-sub`, `.gold`, `.badge-done`, `.nav-logout`, `.grid-3`, `.grid-4`, `.txt`. About 25 lines. (`.alert-success` and `.toast-*` are built dynamically and are live.)
- Fix: delete them.

### Interaction and states

**N26. P3. Disabled Save buttons give no reason.**
- `app.js` dirty-save, `components.css:81` (`opacity:.5`). A disabled button is not focusable, so keyboard users never learn why. On Subjects there are around 8 to 24 of them.
- Fix: keep `aria-disabled="true"` instead of `disabled` plus a `title`/`aria-describedby="No changes to save"`, or hide the button until the row is dirty.

**N27. P3. Row menus grow the row and do not close on Tab-out.**
- `components.css:393-405`, `app.js` row-menu handlers (close on outside click and Escape only). Opening "Actions" pushes the rows below it down, and tabbing away leaves several menus open.
- Fix: add `focusout` handling (`if (!menu.contains(e.relatedTarget)) menu.open = false`). A popover would be better but needs `position:fixed` anchored to the summary, since `.table-wrap` clips overflow.

**N28. P3. Toasts overlap the sticky calculator result on phones.**
- `components.css:157` (`bottom: var(--s3)`, z-index 80) versus `:438` (`bottom: var(--s1)`, z-index 30).
- Fix: raise `.toast-region` to `bottom: calc(var(--s3) + 76px)` when the page contains `[data-calc-result]`, or place toasts at the top on phones.

**N29. P3. Long admin lists have no sort, search or paging.**
- `grade_locks.php:111` ("All" tab is unbounded), `audit_logs.php:7-17` (no date range, no actor filter).
- Fix: add `?q=` (teacher or area) and `?from=/to=` date inputs to the existing server filters; cap Grade Verification at 50 rows with the `pager` component already used on Accounts.

### Copy and UX writing

**N30. P3. Spaced em dashes and middle-dot chains in UI strings.**
- `accounts.php:23` and `subjects.php:30,62` ("— Not now —", "— Unassigned —"), `encode.js:11` ("Submitted — awaiting verification"), `learner/dashboard.php:184` and `teacher/dashboard.php:178` (a four-part `·` line), `reviewers.js` meta line.
- Fix: "Not now", "Unassigned", "Submitted, awaiting verification"; break the lead lines into a short sentence or a `dl`.

**N31. P3. Calculator placeholder "?" is cryptic.**
- `calculator.js:68`. The sr-only label is good, but sighted users see only "?" in a dashed box.
- Fix: `placeholder="Goal"` (it fits the 64px input) and keep the legend "Your target (editable)".

**N32. P3. Audit log still speaks in record ids.**
- `audit_logs.php:154` (Record-type select lists raw `entity_type`), `:169` ("Grade lock #14" style). The Action column was humanised but the filter and the record column were not.
- Fix: render the select options with `audit_entity_label($t)`. Add a join for the record name (known limitation in `UI-REVISION-NOTES.md:47`).

**N33. P3. Setup page prints the demo password and DB credentials.**
- `auth/setup.php:257,268,275`. The page vanishes after install, but until then the demo password `DTechDemo2026` and the DB host and user are on a public URL.
- Fix: show the password only after the demo install completes, on the success flash. Keep it out of the pre-install form.

### Performance

**N34. P2. 311 KB logo shown at 40 to 112 px.**
- `public/assets/images/dtech-logo.png`, 512x511, used in `layout.php:26` (44 px), `login.php:4` (112 px), `setup.php:6`, and as the favicon.
- Fix: export a 224px PNG or WebP (about 20 KB), or an SVG. Add `loading="eager" decoding="async"`. Use a 64px version for the favicon.

**N35. P2. No compression or caching headers on static assets.**
- `curl -I`: no `Content-Encoding`, no `Cache-Control` on `/assets/css/components.css` (37,582 bytes uncompressed) or the logo. `asset()` (`helpers.php:30-35`) already appends a content hash, so long-lived caching is safe.
- Fix (`public/.htaccess`): `AddOutputFilterByType DEFLATE text/css application/javascript image/svg+xml` and `ExpiresByType … "access plus 1 year"` plus `Header set Cache-Control "public, max-age=31536000, immutable"` for `/assets/` when `?v=` is present.

**N36. P3. Module waterfall and unpreloaded font.**
- `layout.php:16-19`: `app.js` imports `lib/api.js`, `lib/ui.js`, `password-toggle.js` serially, and the page script adds another chain. The latin `woff2` (26 KB) is not preloaded, so text shows the fallback font briefly (`font-display: swap`).
- Fix: `<link rel="preload" as="font" type="font/woff2" crossorigin href="…public-sans-latin-wght-normal.woff2">` and `<link rel="modulepreload" href="…/lib/ui.js">`. Low impact on a LAN.

## 5. Frontend-design aesthetic assessment

**Identity: neutral, not owned.** The portal has the quiet competence of a well-made admin template, and that is appropriate for an Operate surface. But nothing on screen is DTech's. The logo is a round navy seal with teal "TECH" lettering and coral and orange marks, and it appears only as a 40px thumbnail. A student cannot tell this from any other school app. F04 stays open by decision; the points below are for when it is revisited.

**Distinctiveness against the templated defaults.** It lands in the "SaaS-card kit" cluster: one grey soft shadow, near-identical rounded cards (radius 16), indigo on pale grey (`#6254D9` on `#F7F8FA`), icon-chip plus heading plus number cards. Credit: it avoids the other tells (no gradient text, no tracked-caps eyebrows, no hard offset shadows), the radii step by role (8/10/12/16/20), and the earlier gradient washes are gone.

**Typography.** Public Sans Variable is a sound, legible choice for a school and has tabular figures, but it is also the default "civic" sans. The hierarchy is correct and restrained (28/20/16/14/12, one display size at 56). Direction that fits Operate mode:
- Keep Public Sans for UI and data. Do not add a second face for body.
- Give ratings a voice. Grades are the product. Use the display token with `font-variant-numeric: tabular-nums` for the general average and the Final column, weight 700, tracking `-0.03em`. Make the number the largest thing on the page, bigger than the heading.
- Drop the 650/750 half-steps (N21).

**Colour.** Everything is one hue, so colour carries no information (N23). Sampling the logo gives a dominant navy (about `#20409A`), near-black outlines, a teal-green and a coral-orange. A direction that stays calm:
- **Navy as the structural colour.** Sidebar active state, links, primary buttons and focus ring in a deep navy (for example `#1F3A8A`, 8.9:1 on white). It reads as school and institution, and keeps the existing contrast math.
- **Teal for "published / done".** Use the logo teal (`#0F766E` family) for locked/published badges, progress fill and completed reviewers, so green means success and teal means "your result is official".
- **One warm accent for attention only.** A coral-orange from the logo for "needs your review" (the admin attention tile, the Review action). It stays rare.
- Keep `--canvas` pale and `--surface` white. Do not tint the canvas. Keep semantic success, warning, danger and info colours separate and unchanged.
- The `--primary` token swap is a one-line change in `base.css:20-25` plus the `--ring` literal; the rest of the system follows. Re-check `--primary-ink` on the new soft tint.

**Layout and hierarchy.** The shell is clean (sidebar, 64px top bar, 1320px content). The weak spot is that every page leads with a same-weight heading and lead, then identical cards. Give each role one memorable anchor instead of decoration:
- Learner: the general average and honors tier at display size (N18, N19).
- Admin: the "to review" count as a real header band with the Review action, not a tile among three.
- Teacher: a row per class with a four-step quarter stepper (draft, submitted, published) instead of four badges in four columns. That is a real sequence, so a step indicator is earned.

**Motion.** Currently nothing but 160ms colour/shadow transitions and a 200ms drawer slide, all stopped under reduced motion. That is right for Operate. One orchestrated moment is worth adding: when a learner's grade count or GWA first loads, count the numeral up once (400ms, `ease-out`, skipped under `prefers-reduced-motion`). Motion that answers an action is already present (Saved note, dialogs, row menu chevron). Do not add entrance animations per card.

**Copy voice.** Plain, kind and specific ("never counted as zero", "Estimate only"). Keep it. Remove the "WORD — fragment" and `·` chains (N30).

**Single bold bet.** If only one change is made: logo-derived navy plus the teal-for-published rule, with the general average at display size on the learner Grades page. It gives the portal an identity and puts the most important number first without adding any decoration.

## 6. Design-system notes

### Token inventory (`public/assets/css/base.css:15-60`)

| Group | Tokens |
|---|---|
| Neutrals | `--canvas #F7F8FA`, `--surface #FFF`, `--surface-2 #F9FAFB`, `--text #202124`, `--text-2 #344054`, `--muted #667085`, `--border #E5E7EB`, `--border-strong #D0D5DD`, `--input-border #878FA0` (3.25:1 on white, 3.06:1 on canvas, meets 1.4.11) |
| Brand | `--primary #6254D9` (5.54:1 on white), `--primary-hover #4F42C2`, `--primary-soft #EFEDFF`, `--primary-soft-2 #E2DEFF`, `--primary-ink #4436B8` (7.39:1 on soft) |
| Semantic | `--success #067647`, `--warning #93370D`, `--danger #B42318`, `--info #175CD3`, `--amber #B54708`, each with `-soft` (and `-border` except amber). All pairs measured at 5.1 to 7.2:1. |
| Spacing | `--s0 4`, `--s1 8`, `--s15 12`, `--s2 16`, `--s3 24`, `--s4 32`, `--s5 40`, `--s6 48` |
| Radius | `--radius-xs 8`, `--radius-sm 10`, `--radius 12`, `--radius-lg 16` |
| Elevation | `--shadow-sm`, `--shadow`, `--shadow-lg` |
| Type | `--font` (Public Sans Variable plus system), `--mono`; `--fs-xs 12`, `-sm 14`, `-md 16`, `-lg 20`, `-xl 28`, `-display 56`; aliases `--fs-body/-small/-meta` |
| Motion | `--ease: 160ms cubic-bezier(.2,0,0,1)` |
| Focus | `--ring: 0 0 0 4px rgba(98,84,217,.22)`; global `:focus-visible` is a 2px `--primary` outline with 2px offset |

Contrast measured here: muted on white 4.97, on canvas 4.68, on surface-2 4.76, on primary-soft 4.32 (fails only in N09), white on primary 5.54, white on success 5.69, white on danger 6.57.

### Inconsistencies

- **Hard-coded values outside tokens:** about 12 colour literals (N24). Radii `20px` (`components.css:231`), `6px` (`base.css:91,93`), `4px` (`components.css:206`) are not tokens, and `999px` and `50%` are repeated 8 times with no `--radius-pill`.
- **Missing scales:** font weight (N21), letter-spacing (N22), z-index (values 20, 30, 40, 50, 80, 100 appear as literals in 6 places), breakpoints (560, 640, 768, 960, 1100, 1200, 1280 are all in use, with 1100 versus 1101 split at `components.css:182,420`).
- **Spacing:** the 4/8/12/16/24/32 tokens are used in layout, but `components.css` still has raw `gap: 4px/6px/10px/12px`, `padding: 12px 16px` (7 times), `10px 12px`, `5px 12px`, `18px 20px`, `14px 16px`. Add `--s-half 6` and `--s-10` or snap to the scale.
- **Duplicated patterns:** `.tile`, `.action-card`, `.rev-card`, `.latest-item` are four card recipes with near-identical borders, radius and hover. Extract one `.surface-card` base.
- **`!important`:** five uses, three in the calculator's `.target-input` (`components.css:202`). A more specific selector (`.table .target-input`) removes the need.
- **Layout coupling:** `layout.css:94` hard-codes `247px/248px` for the sidebar divider, duplicating `--sidebar-w` (not a token). Add `--sidebar-w: 248px` and use it in `.sidebar`, the gradient and the media query.
- **Dark mode:** none, and no `color-scheme` meta. Fine for a classroom portal. If it is added later, the 12 literals in N24 are what would break first.
- **Dead CSS:** N25.

## 7. Evidence and method

**Tools run**
- `.claude/skills/impeccable/scripts/impeccable.cmd context`: ran. Reported no `PRODUCT.md` or `DESIGN.md`, `hasVisualImplementation: true`, and allowed narrow refinement without blocking. (Offering `/impeccable init` is a follow-up.)
- `impeccable shot <url|file> --viewport … --out …`: **worked**. The guest login was captured live at 375, 768 and 1280. The signed-in pages were fetched with `curl` under each demo login (learner `136500000001`, teacher `teacher.reyes`, admin `ictadmin`, password `DTechDemo2026`), saved with a `<base href>` to the running site, and rendered at 375x800 and 1280x800. Rendered: learner dashboard and grades; teacher dashboard and reviewers; admin dashboard, accounts, subjects, grade verification, audit logs, rosters; the learner 404.
- `impeccable detect --json <login url>`: `[]` (0 hits).
- `impeccable detect --json` on the 17 saved HTML snapshots: only `flat-type-hierarchy` ("h1 16px, h2 16px"). **False positive, excluded:** the detector could not read the linked stylesheets from a local file path (it printed "could not read linked stylesheet" three times per page), so every heading measured at the browser default. The real scale is 28/20/16/14/12. The same false positive was excluded in the prior audit. No other rule fired.
- Contrast was computed by script from the token hex values. Class usage (dead CSS) was computed by script against `app/**/*.php` and `public/assets/js/**`.
- Response headers checked with `curl -I` for gzip and caching.

**What was not verified**
- Pages whose table or form is built by JavaScript from an authenticated API (learner Grades, Calculator and Reviewer Library cards, teacher Grade Encoding roster) rendered their loading state in the snapshots. Their phone layouts (F02, F03, F06) are verified from the code and from `docs/UI-REVISION-NOTES.md`, not from a fresh render.
- No real screen reader, physical phone, keyboard walkthrough or dark mode. Touch behaviour was not tested, only layout.

**Screenshots (fresh, in the scratchpad `shots` folder)**
- Login 375, 768, 1280 (`...\scratchpad\shots\375x800.png` etc.).
- `shots\learner_learner_dashboard`, `learner_learner_grades` (loading state only), `learner_nope` (404), `admin_admin_dashboard`, `admin_admin_accounts`, `admin_admin_subjects`, `admin_admin_grade-locks`, `admin_admin_audit-logs`, `admin_admin_rosters`, `teacher_teacher_dashboard`, `teacher_teacher_reviewers`, each at `375x800.png` and `1280x800.png`.

**Stale evidence (not relied on):** everything in `docs/screenshots/` (11 files, from the original Gizmo adoption, before the revision) and `docs/ui-audit/compare-*.png`. The 148-screenshot `capture.py` run cited in the revision notes was not re-run and no files from it were reviewed. Revision-note claims were checked against code and corrected where wrong (F14 default tab).

## 8. Fix log (2026-11-30)

Scope: N01 to N18, N34 to N36 (N14 included). Not touched: F04 palette, N19 to N33 (out of scope), `config/config.php`, `.env`. Nothing committed.

| ID | Status | Files | What changed |
|---|---|---|---|
| N01 | Fixed | `js/app.js` | `.main-col` is `inert` while the drawer is open and restored on close; the drawer also closes if the window grows past 960px. Escape and backdrop already closed it and returned focus to the toggle. |
| N02 | Fixed | `js/lib/ui.js`, `js/app.js`, `css/components.css` | Error toasts (client and server flash) persist with a 44px `Dismiss` button (`aria-label="Dismiss"`); success/info last 6 s. |
| N03 | Fixed | `js/password-toggle.js` | Dropped `aria-pressed`; the label still changes Show/Hide password. |
| N04 | Fixed | `partials/layout.php`, `css/layout.css` | Nav groups are real headings with `aria-labelledby` nested lists instead of `aria-hidden` rows. |
| N05 | Fixed | `teacher/reviewers.php` | PDF link carries `sr-only` "for <title>". |
| N06 | Fixed | `partials/layout.php` | Sidebar logo `alt=""`; login and setup keep `alt="DTech logo"`. |
| N07 | Fixed | `css/components.css` | Progress track uses `--border-strong`. |
| N08 | Fixed | `learner/grades.php`, `js/grades.js` | `aria-live` removed from table and meta; one `sr-only` status line announces the load. |
| N09 | Fixed | `css/components.css` | `.table .final.missing` uses `--text-2`. |
| N10 | Fixed | `admin/subjects.php`, `css/components.css` | Both tables are `table-stack` with `data-label`; select plus Save wrap to a full-width row on phones. |
| N11 | Fixed | `teacher/dashboard.php` | `table-stack`, labelled Q1 to Q4, section is the card title. |
| N12 | Fixed | `admin/audit_logs.php`, `css/components.css` | `table-stack`; Who, Action, Record and Changes are labelled rows; JSON preview constrained. |
| N13 | Fixed | `css/components.css` | `.table-stack td.num { width:auto }` in the phone block. The `flex-wrap` rule was kept: it still puts the `.cell-sub` line (for example the file size) on its own row. |
| N14 | Fixed | `css/base.css`, `css/components.css` | `--scroll-shadow` token; scroll shadows on `.table-wrap`. |
| N15 | Fixed | `css/layout.css` | Sidebar `100dvh` with `100vh` fallback, `overscroll-behavior: contain`; same for `.shell` and `.guest-main`. |
| N16 | Fixed | `admin/rosters.php` | Sections and School years tables are `table-stack` (sections clipped the adviser select). |
| N17 | Fixed | `css/components.css` | Removed `min-width:240px` on the search input; the search field gets `flex-basis:260px`. Kept `flex:0 1` so Role keeps its width. |
| N18 | Fixed | `learner/grades.php`, `js/grades.js`, `css/components.css` | Summary strip (`.latest-item`): general average, honors tier, "X of Y" published. Unpublished shows "Not yet available". The old "ratings published" clause was removed from the meta line. |
| N34 | Fixed | `public/assets/images/dtech-logo-224.png` (15 KB), `dtech-logo-64.png` (3 KB), `layout.php`, `login.php`, `setup.php`, `guest.php` | GD resize (script in scratchpad, not the repo), 255-colour palette with one transparent index. Original kept. `width`/`height` set, `decoding="async"`. Favicon uses the 64px file. Target under 30 KB met. |
| N35 | Partial | `public/.htaccess` | `mod_deflate` and immutable `Cache-Control` for css, js, woff2, png and svg, each in `<IfModule>`. Cache header works. **`mod_deflate` is not loaded in this XAMPP**, so no `Content-Encoding` yet. Not enabled (no httpd.conf edits). |
| N36 | Fixed | `partials/layout.php` | Preload of the latin `woff2`; `modulepreload` for `lib/api.js` and `lib/ui.js`. |

Also: `.estimate-note { max-width: 75ch }` (the detector flagged a 143-character footnote line).

### Verification

- `php -l`: no errors on every changed PHP file (layout, login, setup, guest, subjects, audit_logs, rosters, teacher dashboard, teacher reviewers, learner grades). `node --check` passes for app, ui, grades and password-toggle.
- Tests before and after: PHP unit 19 / 19, JS unit 7 / 7, both unchanged. **Not run:** `tests/integration` and the Playwright suite. `bin/test.sh` runs `migrate --fresh` and reseeds, which would wipe the demo database, and Playwright is not set up. The integration tests do not touch the changed markup beyond the nav, but this is unverified.
- Headers: `/dtech-portal/` returns 303 to login, no 500. `assets/css/components.css`: 200, `Cache-Control: public, max-age=31536000, immutable`, no `Content-Encoding` (`httpd -M` lists `headers_module` only; `deflate_module` is absent). Logo PNG has the same cache header.
- Screenshots (375 and 1280) in the scratchpad `shots-after` folder: `admin_subjects`, `admin_audit`, `admin_accounts`, `admin_sections` (rosters), `teacher_dashboard`, `learner_grades_partial` (gwa null: "Not yet available"), `learner_grades_full` (stubbed API data: 95, High Honors, 32 of 32). Method: pages fetched by curl after login, served temporarily from `htdocs/_shots` (removed afterwards); the grades API response was stubbed, not live.
- `impeccable detect` on the changed views and CSS (regex only): no hits. On the rendered pages: `nested-cards` on `div.table-wrap` inside `.card` (Subjects, Sections). This pattern existed before and was left alone. `line-length` on the grades footnote was fixed. Not verified in a browser: the drawer `inert` and focus return, and toast dismiss (checked by reading and syntax check only).

**Follow-up from review (lead):**
- N35: the year-long `immutable` header now applies only to `?v=` URLs (an Apache `<If>` on the query string). Module imports such as `./lib/ui.js` and the CSS font `url()`s have no hash, so they get `no-cache` (revalidate). Without this, browsers would keep a stale `ui.js` after an update and the new `app.js` imports would fail.
- N36: removed the two `modulepreload` links, because their `?v=` URLs didn't match the hash-free URLs the modules actually import, so each file downloaded twice. The font preload now uses the same hash-free URL as `base.css`.

**Row menu overlay:** `.row-menu-list` is now a `position: fixed` overlay (z-index 60, above topbar 20 and mobile drawer 50, below toasts 80) instead of opening in the flow. `app.js` adds `html.rm-js`, and on `toggle` (capture) closes other menus, right-aligns the list 4px under the summary, flips above (`data-placement="top"`) when it would overflow the viewport bottom, clamps to 8px margins and sets `--menu-x/--menu-y`; any scroll or resize closes the menu. Without JS the native in-flow list still works. 160ms fade and 4px slide-scale entrance from the nearest corner; the global reduced-motion rule removes the animation (instant open). No closing animation. No ancestor has transform, filter, contain or will-change. Verified in headless Chrome (CDP) on /teacher/reviewers at 1280 and 375: row height unchanged on open, list overlays the next rows, last row flips up in a short viewport, scroll closes the menu.

**Row menu as combobox popover (shadcn/ui Base UI look):** the overlay now has an 8px radius, a 1px ring at 10% text colour instead of a border, shadow-md, `min-width` = trigger width + 28px (floor 200px), 100ms fade + zoom 95% + 8px slide from the trigger side, and a 100ms fade/zoom-out `closing` state (completes on `animationend`, 150ms timeout fallback, immediate under `prefers-reduced-motion`; scroll/resize close skips it). `app.js` builds the parts lazily on first open: search input ("Search actions…", icon, tinted fill), "Actions" label, separator before danger items, "No actions found." empty state, `role=combobox/listbox/option` with ids, `aria-activedescendant`, `tabindex=-1` on the real buttons. Opening clears the search, focuses the input and highlights the first item; typing filters by substring and hides orphaned label/separator; ArrowUp/Down (wrap), Home, End move a single highlight (hover and keyboard share it); Enter calls `.click()` on the real button so `data-confirm`/`data-api`/`data-new-version` flows are unchanged; Escape returns focus to the summary; Tab closes. Highlight uses `--primary-soft` (danger items `--danger-soft`). Items got leading icons (new `search`, `archive`, `file-plus`, `user-x`, `user-check` in `icon()` and `ICON_PATHS`); 44px min-height kept on phones. No-JS fallback unchanged (plain button list, no search). Verified in headless Chrome at 1280 and 375 on /teacher/reviewers and on /admin/accounts: input focused with first item highlighted, "arch" leaves Archive, "zzz" shows the empty state, ArrowDown + Enter on Archive opens the confirm dialog (cancelled, nothing archived), Escape returns focus to the summary.

- Row menu: removed the combobox search box (two to four actions don't need filtering). The popover look stays. It now uses the ARIA menu pattern: `role="menu"`/`menuitem`, focus moves onto the real buttons, the arrow keys and Home/End move it, Enter/Space click natively, and focus returns to the More button when the menu closes, including after a cancelled confirm.

- Grade Verification: the table now uses a fixed column grid (`.table-fixed` with `<colgroup>` classes; inline styles are blocked by the CSP), so columns no longer jump between status tabs. `scrollbar-gutter: stable` on `html` stops the 15px shift between short and long tabs. The stray gap above a card-flush table with no card-head is removed (N20). The Updated column shows the date, with the time (and "by …") on a second line.

- **Custom selects (shadcn Select):** new `js/lib/select.js` (enhances every single `<select>` not marked `data-native`; observer picks up later ones) and `js/lib/popover.js` (placement, flip-up, follow-on-scroll, animated close, shared with the row More menu, which `app.js` now uses). Trigger is a `role=combobox` button matching input height (40px, 44px on phones); popover reuses the row-menu look and motion, renders inside the nearest `<dialog>`. The native select stays hidden (clipped, not `display:none`) and receives `input`/`change`; `value`/`selectedIndex` setters are patched per instance; a MutationObserver mirrors options, `disabled`, `hidden`, `required`, `aria-invalid`; form `reset` resyncs. Keyboard: Enter/Space/arrows open, typeahead, Home/End, Escape/Tab. CSS in `components.css` next to the row-menu rules; `.btn-row > .sel-trigger` stays inline (fixes grade-locks). Verified in headless Chrome on teacher reviewers/grades, admin accounts/grade-locks, learner grades/calculator; no console errors.

## Layout pass 1 (shared shell and primitives)

- Tokens (base.css): `--space-page` (32 / 24 at <=960 / 16 at <=640), `--space-section` 32, `--space-group` 16, `--space-tight` 12, `--space-inline` 8, `--card-pad` 24 (16 at <=640), `--card-pad-dense` 16, `--topbar-h` 64, z-index tokens (`--z-topbar` 20 ... `--z-skip` 100). The calc-aside sticky offset is `calc(var(--topbar-h) + var(--s3))`.
- Page flow: `.content` is a flex column with `gap: var(--space-section)`. Removed `.card` margin-bottom, the `.grid` margins, tile-row, profile-banner, add-panel and `.latest` margins. Head to first block is 16, head to toolbar and toolbar to object are 12 (negative margins on `.page-head` / top-level `.toolbar` and `.tabs`, because flex margins do not collapse). Closed dialogs, `[hidden]` and the fixed toast region add no gap.
- Primitives: `.page-head` > `.page-title` (+ optional `.lead`, 4px under the h1) and `.page-actions`; `.toolbar` (+ `.field-wide`, `.field-search`, `.toolbar-end`, `.card-toolbar`); `.summary-strip` (not applied yet); `.tabs` scroll sideways at <=640. All 15 views migrated to the page-head contract (password and profile included). `.page-head-actions` renamed `.page-actions`.
- Demo: admin/grade_locks has the school-year select and the status tabs in one toolbar; `data-nav-select` still navigates and keeps the status.
- Sidebar: 32px logo, DTech 16/650, Student Portal xs, role under the brand, Logout pinned at the bottom (`.sidebar-foot`, still a POST form). Drawer logic unchanged.
- School-year pill: `Controller::OWN_SY_SELECT` passes `hideSyPill` for grade_locks, rosters, subjects, teacher/grades, learner/grades, learner/calculator. The layout checks `$hideSyPill` (and the existing `$hideSyChip`).
- Footer: the SF9 disclaimer only for learners; staff see "DTech Student Portal".
- Breakpoints: 640 / 960 / 1100 only; 560 moved to 640; action-grid is `min-width: 1101px` (no overlap with the 1100 max rules). `.grid-2` now collapses at 1100, not 1200: two-up cards hold tables, so 768 would squeeze them. `.grid-3` at 960, `.grid-4` 2-up at 1100 and 1-up at 640.
- Highlight in the select popover and More menu: tint plus a 1px `--primary` inset ring (danger items: `--danger`).
- Touch: at <=640 `.btn`/`.btn-sm` are 44px; standalone links (`.card-head > a`, `.latest-head a`, `.simple-list a`, `.action-link`, table links, pager) are 44px.
- Raw px: 6, 9, 10, 14, 18, 20 spacing values were replaced with tokens. Kept: 2px micro gaps (nav gap, cell sub-lines), icon, swatch and progress sizes, radii of 6 and 20, and the 1px strip dividers.
- Verified: php -l, JS unit tests, PHP unit tests (19/19), detect `[]`; 14 pages at 1280 and 375 re-captured (shots-pass1), no horizontal scroll, no console errors, drawer, Escape and Logout work.

### Layout pass 2
- Thesis: each page leads with its one working object; filters sit in ONE toolbar directly above it; the primary action lives in `.page-actions`; support content is a strip, side column or small card.
- Learner: dashboard leads with a dense "Latest published grades" table (area, latest quarter, right-aligned semibold rating) and a slim 3-item progress strip below (icon tiles and "What-if?" dropped). Grades: year toolbar, flat `.summary-strip`, table card, hint as card footer. Calculator: year in the card head, quick-fill + legend in a card toolbar, "Estimate only" as a muted footer note. Reviewers: filters are a toolbar, progress a quiet line, list leads. Profile: identity card + enrollment history (two columns at >=1100).
- Teacher: grades has a toolbar, a full-width encoder with Save/Submit in the card head (hooks unchanged; the form wraps the card); at <=640 the actions are a sticky bottom bar with a safe-area inset. Reviewers: "Upload reviewer" is the page primary (`.head-panel`, a `<details>` popover, no-JS safe); filters are a card toolbar.
- Admin: dashboard has a summary strip, the queue leads, sections are a 1fr column at >=1100. Accounts: "New account" head panel, Role/Search card toolbar, count as card-head meta. Rosters/subjects: tabs + year/section in one toolbar, add actions are head panels (Enroll learner, Add a section, Add a school year, Add assignment, Add subject). Audit logs: toolbar + dense table.
- Mobile stacked tables: `td[data-primary]` is the title line; `td[data-status]` and the action cell share a row (grade_locks, accounts); applied to dashboard, rosters, subjects, reviewers, audit logs.
- Removed: `.card-head:has(> .inline-form)` hack, tile, action-card and latest-grid CSS, `.lib-filters`. Added `.flow`, `.card-foot`, `.head-panel`, `.progress-strip`, `.enc-*`, `.split`, `.profile-grid`.
- Verified: php -l, JS and PHP unit tests, detect `[]`, 17 pages at 1280 and 375 (shots-pass2), no horizontal scroll, no console errors.

- Layout pass 2 follow-up (lead review): a card-head with a title plus one link stays on one line on phones (the title wraps instead), and the encoder status badge sits at the head's right edge.

- Tabbed toolbars (Rosters, Subjects & Assignments, Grade Verification): the tabs now lead on the left and the filters for the current tab sit on the right (`.toolbar-tabbed` / `.toolbar-filters`). The toolbar keeps a fixed 66px height on desktop, so switching to a tab without filters (Subject list, Sections, School years) no longer moves the tabs or the table. Measured at 1280: tabs x=280, toolbar 66px and content top the same on every tab.
