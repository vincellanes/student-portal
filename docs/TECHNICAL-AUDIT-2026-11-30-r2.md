# DTech Student Portal: technical audit, round 2 (2026-11-30)

Impeccable `audit` command, mode Operate. Follows `docs/DESIGN-AUDIT-2026-11-30.md` (13/20) and its section 8 fix log. Audit only: no app code, CSS, JS, view or config file was edited.

## Audit Health Score

| # | Dimension | Prior | Now | Key finding |
|---|-----------|------:|----:|-------------|
| 1 | Accessibility | 3 | 3 | Drawer `inert` and persistent error toasts verified fixed. New: clicking a select's label opens a stray native dropdown (R1); highlighted option is 1.15:1 against the popover (R3). |
| 2 | Performance | 2 | 3 | Logo now 3/15 KB, `immutable` only on `?v=` URLs (verified by curl). Open: `mod_deflate` still not loaded; every page revalidates 4 modules and 2 fonts. |
| 3 | Theming | 3 | 3 | Token use is consistent. Hard-coded `#FFFBFA`, `rgba(98,84,217,.22)` and shadow rgba in the new select CSS. No dark mode. |
| 4 | Responsive Design | 2 | 2 | Phone layouts (375) are clean, no horizontal overflow on any of 14 pages. New: Grade Verification fixed grid crushes two columns at 641 to 1100px (R2). |
| 5 | Implementation Integrity | 3 | 3 | Coherent system; the select and More menu share one popover module. CSP respected (0 inline `style` attributes, 0 CSP console errors). |
| **Total** | | **13** | **14/20** | **Good (14-17). +1 vs 13, held back by two P1 regressions.** |

Rating bands: 18-20 Excellent, 14-17 Good, 10-13 Acceptable.

## Implementation Integrity Verdict

**Pass.** The select (`js/lib/select.js`, 361 lines) and More menu (`js/app.js:96-205`) share `js/lib/popover.js` for placement, flip, scroll-follow and animated close, and share one look in `components.css:430-493`. The native `<select>` stays the source of truth (value, validation, reset, `change`). No inline styles or scripts: positioning goes through CSSOM custom properties (`--menu-x`, `--menu-y`, `--pop-max`), which `style-src 'self'` permits. Evidence: 0 `[style]` attributes on all 28 page loads, no CSP violation in the console, `Content-Security-Policy` header confirmed on `/login`.

Detector (`impeccable detect`): static scan of `public/assets/css`, `public/assets/js`, `app/Views` and `--changed` returned `[]`. A rendered scan through `--cdp` on 5 logged-in admin pages returned 2 hits, both excluded (see "False positives").

## Executive Summary

- Audit Health Score: **14/20 (Good)**, +1.
- Issues: **P0 0, P1 2, P2 4, P3 8** (14 total; 9 are regressions from today's work, listed separately).
- Top issues:
  1. [P1, regression] Clicking a form label of an enhanced select opens the hidden native dropdown, floating in the wrong place (R1).
  2. [P1, regression] Grade Verification `.table-fixed` crushes Learning area and Teacher to 13 to 71px between 641 and 1100px, one letter per line (R2).
  3. [P2, regression] Highlighted option and menu item: 1.15:1 against the popover (R3).
  4. [P2] Unhashed modules and fonts revalidate on every navigation; no compression (F1).
  5. [P2] Standalone text links 19 to 22px high on phones, below the 24px AA minimum (F2).
- Next steps: fix R1 and R2 first (each is a few lines), then R3, then `/impeccable harden` on the select edge cases.

## Must-test results (the items the last round left unverified)

| Test | Result | Evidence |
|---|---|---|
| `sy_section_picker` auto-submit via the new select | **Pass** | `/admin/rosters` and `/admin/subjects`: Section picker ArrowDown, Enter gives `?section_id=2`; School year picker gives `?sy_id=1` with `section_id` dropped (`data-nav-reset`). Teacher `/teacher/grades` quarter gives `?quarter=2`, trigger text "Quarter 2". |
| Learner `/reviewers` selects | **Pass** | Quarter set to "Quarter 1": trigger text and `select.value` agree, list filters to Q1 cards only (`shots-audit2/b-learner-reviewers-filter-1280.png`). Subject set to "Araling Panlipunan": value 5. No console error. |
| `form.reset()` after a changed value | **Pass** | Picked Quarter 4 (value 4, text "Quarter 4"), `form.reset()` gives value 1, text "Quarter 1". Programmatic `value = '2'` gives "Quarter 2"; `selectedIndex = 3` gives "Quarter 4". |
| Native required validation on empty required select | **Pass, with caveats** | No real form has an empty required option (every required select has a real default), so a placeholder option was injected. `reportValidity()` returned false, `invalid` fired once, `validationMessage` "Please select an item in the list.", focus moved to the **trigger**, trigger got `aria-invalid="true"`, cleared after picking. Caveats: R4 (bubble anchor) and the bubble itself is not rendered in headless screenshots. |
| Reduced motion: select and More menu close | **Pass** | With `prefers-reduced-motion: reduce` (`Emulation.setEmulatedMedia`): `.sel-pop` is gone immediately after Escape; `.row-menu[open]` is false immediately, focus on `SUMMARY`. Control run without reduce: `.sel-pop.closing` present right after Escape, removed within 300 ms. |
| More menu flip-up | **Pass** | Last row, viewport 1280x430: `placement=top`, list 280-392 above summary 396-430. At 375x640: list 460-595, summary 600-640, items 44px high. After a 12px scroll the gap stays 4px (follows). Menu closes only when the summary leaves the viewport (confirmed by an earlier 60px scroll that closed it). Screenshot `shots-audit2/b-menu-flip-375.png`. |
| Phone stacked Grade Verification at 375 | **Pass at 375, fail at 641-1100** | 375: stacked label/value rows, no overflow (`ictadmin_admin_grade_locks_status_all_375.png`). See R2 for the 641 to 1100px failure. |

Other select checks (teacher `/teacher/reviewers`, 1280):
- ARIA: `role=combobox`, `aria-expanded`, `aria-activedescendant` (e.g. `sel-opt-1-3`), `aria-labelledby` = label id + value id, accessible name "Quarter * Quarter 1", `aria-required=true`. Popover has `role=listbox` and `role=option` with `aria-selected`.
- Keys: ArrowDown opens, End highlights last (Science), Home first (English), Escape closes and keeps focus on the trigger, Tab while open closes and moves focus on, typeahead `q` on a closed trigger commits Quarter 1.
- Dialog stacking: popover is appended inside the `<dialog>`, hit-test at its center lands on the popover (`hit:true`); first Escape closes only the popover, second closes the dialog (`dialog-select-1280.png`).
- Touch: at 375, trigger 44px high, options 44px, popover x=33..342 inside the 375 viewport (`b-select-open-375.png`).

## Console and network

28 crawl page loads (14 pages at 1280 and at 375) plus all interaction runs: **0 `Runtime.exceptionThrown`, 0 console errors, 0 HTTP >= 400.** Only 2 `Log` entries ("An invalid form control ... is not focusable") appeared in an earlier run, when my script called `reportValidity()` while the Upload `<details>` was closed. That is native browser behaviour and not an app bug; it did not recur once the panel was open.

## Regressions from today's changes

### [P1] R1. Clicking a select's label opens a stray native dropdown
- **Location**: `public/assets/js/lib/select.js:84-85`, `public/assets/css/components.css:467`.
- **Category**: Accessibility / Implementation Integrity.
- **Evidence**: real mouse press on `label[for=up-quarter]` at 1280 and 375. Trigger gets focus as designed, but Chrome also opens the native `<select>` list at the hidden select's position: `shots-audit2/label-click-1280.png` (blue native list "Quarter 1..4" beside the Quarter field) and `label-click-375.png` (the list covers the field). It stays until the next click.
- **Impact**: every labelled field in the app (29 selects) shows a duplicate, unstyled, mispositioned native menu when a mouse or touch user taps the label, which is a common way to reach a field on a phone. Picking from it changes the select but bypasses the custom UI.
- **WCAG/Standard**: 3.2.2 predictable behaviour; visible breakage of the shadcn pattern.
- **Recommendation**: stop the label's synthetic click from reaching the hidden select. In `enhanceSelects()` add one delegated capture listener: `document.addEventListener('click', e => { const l = e.target.closest('label'); const s = l?.control; const inst = s && instances.get(s); if (inst) { e.preventDefault(); inst.trigger.focus(); } }, true)`. Keep `select.addEventListener('focus', ...)` for validation focus.
- **Suggested command**: `/impeccable harden`

### [P1] R2. Grade Verification fixed grid collapses columns between 641 and 1100px
- **Location**: `public/assets/css/components.css:125-130` (`.table-fixed`, `.col-section` 150px, `.col-qtr` 64px, `.col-status` 17%, `.col-date` 156px, `.col-actions` 112px, plus `overflow-wrap: anywhere` on `td`), markup `app/Views/admin/grade_locks.php:27-28`.
- **Category**: Responsive.
- **Evidence** (`/admin/grade-locks?status=all`, measured header cell widths, Learning area / Teacher):

  | viewport | wrapper | Learning area / Teacher | first row height |
  |---|---|---|---|
  | 660 | 611 | 13 / 13 px | 394 px |
  | 800 | 751 | 71 / 71 px | 133 px |
  | 960 | 911 | 137 / 137 px | 84 px |
  | 1024 | 695 | 47 / 47 px | 285 px |
  | 1100 | 771 | 79 / 79 px | 112 px |
  | 1280 | 985 | fine | 84 px |

  Screenshot `shots-audit2/gl-1024.png`: "Aralin g Panlipunan" broken one letter per line, headers overlap ("LearningTeacher"). The sidebar is 248px wide above 960px, so 1024 to 1100px laptops and split-screen windows are the common case, not an edge.
- **Impact**: the main review queue is unreadable on a 1024px laptop and on tablets; rows grow to 285 to 394px.
- **Recommendation**: only fix the layout when there is room. Either gate on content width (`@container`, or `@media (min-width: 1280px)` for `.table-fixed`), or give the two text columns real minimums, for example `.col-subject, .col-teacher { width: 20%; min-width: 120px }` and let `.table-wrap` scroll horizontally below that. Remove `overflow-wrap: anywhere` in favour of `overflow-wrap: break-word` so short words never split mid-word.
- **Suggested command**: `/impeccable adapt`

### [P2] R3. Highlighted option has 1.15:1 contrast against the popover
- **Location**: `components.css:489` (`.sel-opt[data-highlighted]`), `:460` (`.rm-js .row-menu-list .btn[data-highlighted]`), both `--primary-soft`.
- **Category**: Accessibility.
- **Evidence** (computed): `#EFEDFF` against `#FFFFFF` = 1.15:1. Text on the highlight is fine (`#202124` on `#EFEDFF` = 13.97:1, check icon the same). For a combobox the highlight is the only focus indicator inside the list (real focus stays on the trigger). Danger item highlight `#FEF3F2` against white is similarly faint.
- **Impact**: keyboard and low-vision users cannot tell which option Enter will choose. WCAG 2.4.7 requires a visible indicator; 1.4.11 asks 3:1 for the indicator.
- **WCAG/Standard**: 1.4.11, 2.4.7.
- **Recommendation**: add a non-colour cue, for example `box-shadow: inset 2px 0 0 var(--primary)` (primary against white is 5.54:1) or `outline: 2px solid var(--primary); outline-offset: -2px` on `[data-highlighted]`. Keep the tint.
- **Suggested command**: `/impeccable polish`

### [P3] R4. Native required bubble anchors to the hidden select, 28px above the trigger
- **Location**: `components.css:467` (`select.sel-native`), `select.js:85`.
- **Evidence**: with the injected empty option, hidden select rect `y=284.7, 1x1` against trigger `y=313.4, h=42.8` (28px above, 1px left). Chrome positions the validation bubble from the select's rect, so it will point at the label row. Bubble not visible in headless capture, so the exact look is **unverified**.
- **Recommendation**: position the native select over the trigger instead of at its static position: `.field { position: relative }` plus `select.sel-native { top: 0; left: 0; width: 100%; height: 100% }` with `opacity: 0; pointer-events: none` kept. Verify in headed Chrome.
- **Suggested command**: `/impeccable harden`

### [P3] R5. Select keyboard gaps versus native
- **Location**: `select.js:299-315`.
- **Evidence**: closed trigger handles Arrow/Enter/Space and typeahead only. Home, End, PageUp, PageDown do nothing when closed (native selects jump to first/last). `aria-controls="sel-list-N"` (`select.js:39`) points to an id that does not exist while the popover is closed (`exists=false` measured).
- **Recommendation**: map closed-state Home/End to `commit` of the first/last enabled option; set `aria-controls` only while open.
- **Suggested command**: `/impeccable harden`

### [P3] R6. "All" and "None" values styled as placeholders
- **Location**: `select.js:102` (`data-placeholder` when `opt.value === ''`), `components.css:481`.
- **Evidence**: filters "All subjects", "All", "— None —", "— Unassigned —" render in `--muted` (`#667085`, 4.97:1 on white, passes) like an unfilled field, although they are valid selected values. At 1280 the "All / All" filter row on Reviewer Management looks disabled (`b-sel-open-1280.png`).
- **Recommendation**: add an explicit `data-placeholder` attribute on the real placeholder option and test that instead of an empty value.
- **Suggested command**: `/impeccable polish`

### [P3] R7. Hard-coded colours in the new select CSS
- **Location**: `components.css:476` (`#FFFBFA`), `:477` (via `color-mix`, fine), `base.css:67` (`--ring` `rgba(98,84,217,.22)`), shadows `components.css:436` (`rgba(16,24,40,.1)`).
- **Recommendation**: use `--danger-soft` for the invalid background and derive the ring from `--primary`. Matters once a dark theme exists.
- **Suggested command**: `/impeccable colorize`

### [P3] R8. Phone stacked Grade Verification rows are uneven
- **Location**: `app/Views/admin/grade_locks.php:38` and the `.table-stack` phone rules.
- **Evidence**: `ictadmin_admin_grade_locks_status_all_375.png`: the "Updated" time line ("8:44 PM · by Lorna Villanueva") sits on its own left-aligned row, away from the right-aligned date; the View button is left-aligned beneath. Status tabs wrap to two rows.
- **Recommendation**: right-align `.cell-sub` inside stacked value cells and make the action cell full-width.
- **Suggested command**: `/impeccable layout`

### [P3] R9. Always-on observers and per-frame layout reads
- **Location**: `select.js:335-350` (MutationObserver over `documentElement`, subtree, characterData and attributes), `popover.js:373-402` (two forced layouts per placement).
- **Evidence**: by reading; no jank observed in headless. The observer runs a `closest('select')` per mutation record on every page, including grade-encoding re-renders.
- **Recommendation**: only act on records whose target is within a select or a `fieldset`; skip `characterData` outside `option`. Low priority.
- **Suggested command**: `/impeccable optimize`

## Detailed findings (not regressions)

### [P2] F1. Unhashed modules and fonts revalidate on every navigation; still no compression
- **Location**: `public/.htaccess:20-34`, `public/assets/js/app.js:2-6`.
- **Evidence** (curl): `assets/css/components.css` gives `Cache-Control: no-cache`; `?v=abc` gives `public, max-age=31536000, immutable`; same split for `lib/select.js` and `public-sans-latin-wght-normal.woff2`. A conditional request returns 304. Every page therefore makes 304 round trips for `lib/api.js`, `lib/ui.js`, `lib/select.js`, `lib/popover.js` and both fonts. No `Content-Encoding` even with `Accept-Encoding: gzip` (`mod_deflate` not loaded); `components.css` is 46 KB and `select.js` 15 KB uncompressed. The `<If>`/`<Else>` rule itself behaves as intended (verified).
- **Impact**: 6 extra requests per cold navigation on a school LAN or mobile data; fonts are not cacheable at all.
- **Recommendation**: for unhashed assets use `Cache-Control: public, max-age=300, stale-while-revalidate=86400` (fonts: `max-age=2592000`, they never change in place). Enable `deflate_module` in `httpd.conf` (one line) or serve pre-compressed files.
- **Suggested command**: `/impeccable optimize`

### [P2] F2. Standalone links under 24px on phones
- **Location**: learner dashboard "See all quarters" 105x22, admin dashboard "View all" 52x22, "Manage rosters" 103x22, "Grade 8 – Mabini" 127x19, audit logs `summary` "View" 47x22, calculator "How is this calculated" 166x22 (`shots-audit2/*_375.png`, measured with `getBoundingClientRect`).
- **Impact**: below the 24px floor of SC 2.5.8 and the 44px target; not inline-in-sentence, so the exception does not apply.
- **Recommendation**: give these links `display:inline-flex; min-height:44px; align-items:center` under the phone breakpoint.
- **Suggested command**: `/impeccable adapt`

### [P2] F3. Phone controls at 40px instead of 44px
- **Location**: `components.css` phone block (`.btn-sm { min-height: 40px }`, `.tabs a { min-height: 40px }`); measured 40px: Upload, Edit, More, Filter, Save, Create account, Encode grades, all Grade Verification tabs and View/Review.
- **Impact**: passes AA 2.5.8 (24px) but not the 44px the project already applies to inputs and selects; the new select trigger and options are 44px, so rows mix 40 and 44.
- **Recommendation**: raise `.btn-sm` and `.tabs a` to 44px at max-width 640px.
- **Suggested command**: `/impeccable adapt`

### [P3] F4. Detector `nested-cards` on `div.table-wrap` inside `.card` (Rosters, Subjects)
- Carried over from the previous audit; see false positives. No action.

### [P3] F5. Em-dash option labels
- Option text such as "— Unassigned —" and "— None —" is repeated per row. Not a content problem (see false positives) but screen readers read "em dash unassigned em dash". Prefer "Unassigned" and "None".
- **Suggested command**: `/impeccable clarify`

## Patterns and Systemic Issues

- The popover code is shared, so a fix to `popover.js` or the `.sel-pop` CSS fixes the More menu too (R3 applies to both).
- The two P1s have the same cause: a desktop-only enhancement (hidden native select, fixed table grid) was verified at 1280 and 375 but never at the in-between widths or via a real label click.
- Phone touch targets are 44px on inputs and 40px on buttons; the standalone-link class is the remaining gap (F2, F3).

## Positive Findings

- Select popover opens inside the `<dialog>`, takes the first Escape and releases the second; focus returns to the trigger.
- Reduced motion: select and More menu close instantly while keeping state changes; normal motion shows a 100ms close.
- The `.htaccess` caching rule distinguishes hashed from unhashed URLs correctly and 304s work.
- Trigger border `#878FA0` is 3.25:1 on white and 3.06:1 on the canvas (passes 1.4.11); placeholder/muted text 4.97:1; focus border primary 5.54:1; danger text on danger-soft 6.05:1.
- Zero console errors and zero horizontal overflow on 14 pages at 375 and 1280; all 29+ triggers have an accessible name (`noLabelTrig = 0` on every page); each page has one `h1`.
- Scrollbar gutter and the card-flush gap rule work: no gap above a flush table (`ictadmin_admin_grade_locks_status_all_1280.png`), no 15px shift between short and long tabs.

## Detector false positives excluded

| Rule | Where | Why excluded |
|---|---|---|
| `em-dash-overuse` | `/admin/subjects` (rendered scan) | Counted the "— Unassigned —" option labels repeated in each row's `<select>`, which are form syntax, not body copy. Kept as F5 only as a screen-reader wording point. |
| `nested-cards` | `div.table-wrap` in `.card` on `/admin/rosters` (and Subjects) | A bordered scroll container for a table, not a card. Carried over from the previous audit. |
| `flat-type-hierarchy` | not raised this round | The earlier false positive came from file-path snapshots not loading stylesheets; this round the scan ran on live pages. |

## Method

Ran: `impeccable.cmd context` once (no PRODUCT.md or DESIGN.md, so scoped to the existing implementation; "not signed in" to Impeccable); `impeccable.cmd detect --json --changed` and a static `detect` of css, js and views (both `[]`); a URL detect of `/login` (`[]`); `detect --cdp` on 5 authenticated admin pages. Headless Chrome through CDP, logging in as `ictadmin`, `teacher.reyes` and learner `136500000001`: 14 pages at 1280 and 375 (login was covered by the URL detect and earlier checks; setup page not reached). Per page: screenshot, horizontal overflow, interactive elements under 44px, trigger label check, inline `[style]` count, `Runtime.exceptionThrown`, console errors, `Network` status >= 400. Keyboard and pointer tests used `Input.dispatchKeyEvent` and `dispatchMouseEvent`. Contrast computed from the tokens in `base.css`. `curl -I` for the cache rules. Scripts and screenshots are in the session scratchpad (`audit2.mjs`, `audit2b.mjs`, `lbl.mjs`, `gl2.mjs`, `det.mjs`; `shots-audit2/`).

Failed or not done:
- `impeccable.cmd shot` was not used (it cannot log in); screenshots came from CDP.
- The first interaction run produced misleading results because the Upload `<details>` was closed and some keys went to an unfocusable trigger; it was re-run (`audit2b.mjs`) with panels opened, and the numbers above are from the re-run. A bash heredoc with a Python helper hung once and was stopped; replaced by a Node script.
- Not verified: the native validation bubble position (not captured by headless screenshots); real touch gestures and a physical phone (mouse events in an emulated 375 viewport only); screen reader announcements (NVDA/VoiceOver); Firefox and Safari; dark mode (none exists); the PHP integration and Playwright suites (they reseed the demo database). Nothing destructive was submitted: no archive, approve or return; the only dialog opened was the edit dialog, which was closed.

## Recommended Actions

1. **[P1] `/impeccable harden`**: block the label click reaching the hidden select (R1); add closed-state Home/End and `aria-controls` only while open (R5); re-anchor the validation bubble (R4).
2. **[P1] `/impeccable adapt`**: give `.table-fixed` real minimums or gate it above 1280px (R2); raise standalone links and `.btn-sm` to 44px on phones (F2, F3).
3. **[P2] `/impeccable polish`**: highlighted option and menu item need a 3:1 cue (R3); real placeholder attribute instead of `value === ''` (R6).
4. **[P2] `/impeccable optimize`**: short `max-age` and `stale-while-revalidate` for unhashed modules, long cache for fonts, enable `mod_deflate` (F1); narrow the MutationObserver (R9).
5. **[P3] `/impeccable colorize`**: tokenise `#FFFBFA`, ring and shadow rgba (R7).
6. **[P3] `/impeccable layout`**: uneven stacked row on phones (R8).
7. **[P3] `/impeccable clarify`**: replace em-dash option labels (F5).
8. **[P3] `/impeccable polish`**: final pass.

You can ask me to run these one at a time, all at once, or in any order you prefer.

Re-run `/impeccable audit` after fixes to see your score improve.
