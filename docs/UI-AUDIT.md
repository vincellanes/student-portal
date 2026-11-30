# DTech Portal — Gizmo Visual UI Adoption: UI Audit

Implements *DTech Portal — Gizmo Visual UI Adoption, Version 2.0 (UI-only)*. Audit date: **29 Nov 2026**.

**Result:** the DTech Portal now uses a clean, minimal, light visual language modelled on the Gizmo reference. **Only the three stylesheets changed.** No PHP, template, JavaScript, database, route or config file was modified, and the automated inventory shows **0 differences in controls, fields, actions, links, headings or JS hooks** across all 25 role-specific views.

---

## 1. Visual reference audit (§3)

| Source | Accessed | Viewport | What could be observed |
|---|---|---|---|
| gizmo.ai (official site) | 29 Nov 2026, via page fetch | n/a (text extraction) | No app-UI screenshots, no hex colours, no CSS variables or font names in the retrievable content. Marketing imagery is playful and gamified (mascot, game-asset icons). |
| App Store listing (`apps.apple.com/ph/app/gizmo-ai-tutor/id1610516671`) | 29 Nov 2026 | n/a | Screenshots weren't retrievable (only a placeholder social image). The listing text describes a **"simple and minimalistic aesthetic."** |
| ScreensDesign showcase (third-party UX recording) | 29 Nov 2026 | n/a (text only; video and screenshots are paywalled) | Described as a **"clean and focused interface"**; decks shown as **"simple lists of cards"**; axolotl mascot; no measured values. |
| Public image search | 29 Nov 2026 | unknown | Results were shown to the user but couldn't be measured by the implementer. |

**Limitation (as required by §3):** I couldn't measure any Gizmo colour, font, size, radius or spacing value from an authorized reference. Every token below is therefore **an estimate**: the spec's *provisional fallback tokens*, plus derived shades. Only the *qualitative* direction (light, minimal, card-based, rounded, generous whitespace) is based on reference evidence. **This audit does not claim exact visual fidelity to Gizmo.** If authorized Gizmo screenshots become available, update the tokens in `public/assets/css/base.css`. Everything else is driven by those variables.

No Gizmo logo, mascot, illustration, icon or copy was used. The DTech logo, name, institutional text and disclaimers are unchanged.

---

## 2. Baseline and functional inventory (§3, §8 step 1)

`tests/e2e/capture.py` logged in as each role (learner, subject teacher, class adviser, ICT administrator, guest) on fresh **synthetic** seed data. It captured **25 views** at 320, 375, 768, 1024 and 1440 px, plus opened states: the verification dialog, the reason dialog, the mobile navigation, the filled calculator and the reviewer-edit dialog. The setup page was captured separately with an empty database.

For each view it records an inventory of **1,649 items**:

| Item type | Count | What is recorded |
|---|---|---|
| Forms | 131 | `action`, `method`, `data-api`, `data-method`, confirm/reload flags |
| Fields | 190 | tag, `name`, `type`, `id`, data attributes (CSRF fields included) |
| Select options | 60 | every option value and label |
| Buttons | 210 | type, visible text, data attributes (`data-decide`, `data-reset-password`…) |
| Links | 259 | destination and text (navigation per role) |
| JS hooks | 458 | every `data-*` attribute present in the DOM |
| Table headers / headings | 247 | `th`, `h1`–`h3` text |
| Accessibility attributes | 94 | `aria-label`, `aria-live`, `role` |

**Before vs after:** `python3 tests/e2e/capture.py --diff before after` → **inventory differences: 0.**

---

## 3. Visual token reference (§4)

Defined once in `public/assets/css/base.css`. *Provisional* = from the spec's fallback list. *Derived* = chosen here to complete the scale.

| Token | Value | Status | Use |
|---|---|---|---|
| `--canvas` | `#F7F8FA` | provisional | page background |
| `--surface` | `#FFFFFF` | provisional | sidebar, cards, dialogs, inputs |
| `--surface-2` | `#F9FAFB` | derived | table headers, hover rows |
| `--text` | `#202124` | provisional | primary text |
| `--text-2` | `#344054` | derived | nav labels, secondary text |
| `--muted` | `#667085` | provisional | metadata, hints, column headers |
| `--border` | `#E5E7EB` | provisional | card/table dividers |
| `--input-border` | `#878FA0` | derived | form-control boundary (≥3:1, WCAG 1.4.11) |
| `--primary` | `#6254D9` | provisional | primary buttons, active indicators, progress |
| `--primary-hover` | `#4F42C2` | derived | hover state |
| `--primary-soft` | `#EFEDFF` | provisional | active nav, pills, final-rating column, soft panels |
| `--primary-ink` | `#4436B8` | derived | text on primary-soft and links (7.4:1) |
| success / warning / danger / info | `#067647` / `#93370D` / `#B42318` / `#175CD3` with soft fills | derived | semantic states kept distinct from primary |

**Typography:** system sans-serif stack. Body 15px; page headings 28px (24px on mobile); card titles 18px; metadata 12–13px; table column headers 12px uppercase with letter-spacing; `font-variant-numeric: tabular-nums` on every grade table and statistic.
**Spacing:** 4 / 8 / 12 / 16 / 24 / 32 px (plus 40 / 48 for page padding).
**Geometry:** cards and dialogs 16px radius; buttons and panels 12px; inputs 10px; 1px subtle borders; shadows limited to a 1–3px soft lift, with a larger shadow only on dialogs, toasts and the mobile drawer.
**Motion:** 160ms colour and background transitions on hover/focus, plus the existing drawer slide. Everything is disabled under `prefers-reduced-motion`.

### Contrast (WCAG 2.2 AA), measured

All 25 text and non-text pairings pass; see `docs/ui-audit/contrast-check.txt`. Key results:

- Body text: 15.2:1
- Muted text: 4.68:1 on the canvas, 4.97:1 on white
- White on primary buttons: 5.54:1
- Primary-ink on primary-soft: 7.39:1
- Input borders: 3.25:1
- Focus outline: 5.22:1

---

## 4. Component mapping (existing DTech component → restyled treatment)

Only visual treatment changed. No Gizmo feature was mapped onto any DTech feature.

| Existing component | Before | After |
|---|---|---|
| Sidebar (`.sidebar`, `.nav-link`) | 240px navy rail, white text, gold active item | 248px white rail with a 1px divider; grey labels and icons; active item = soft-violet pill with violet text and icon |
| Top bar (`.topbar`, `.topbar-sy`, `.avatar`) | white bar, navy SY pill, gold avatar | translucent white bar; soft-violet SY pill and avatar |
| Cards (`.card`, `.grid`) | 12px radius, navy accents | 16px radius, subtle border, minimal shadow, larger gutters |
| Learner identity panel (`.profile-banner`) | solid navy with gold labels | soft violet gradient panel; muted uppercase labels; same four fields |
| Stat cards (`.stat*`) | navy/gold icon tiles | soft-violet / soft-amber tiles; tabular numerals |
| Buttons (`.btn-*`) | navy primary, gold accent | violet primary; soft-violet secondary (`.btn-accent`); white outlined ghost; red-outlined danger; 12px radius |
| Inputs and selects | 8px radius | 10px radius, custom select chevron, violet focus ring, AA-contrast border |
| Tables (`.table`) | navy header row, gold final column | light header with 12px uppercase muted labels; bordered container with contained scroll; soft-violet final/projected column |
| Status badges (`.badge-*`) | coloured pills | softer pills with borders; Published keeps its lock icon and text (never colour-only) |
| Tabs (`.tabs`) | underline tabs | segmented control with soft-violet active segment |
| Honors calculator (`.gwa-box`, `.tier`) | navy result box, gold active tier | soft-violet result panel with large violet GWA; active tier outlined in violet with a "★ Projected" chip |
| Reviewer cards (`.rev-card`) | white cards | 16px cards, hover lift, soft green tint when completed |
| Dialogs, toasts, alerts | navy/gold accents | 16px dialogs with blurred backdrop; semantic toasts; soft alerts |
| Login, setup, error pages | navy diagonal background, gold top border | soft violet radial wash on the canvas; white 20px-radius card |

---

## 5. Page-by-page application (§6)

Every view in `app/Views/` gets the new look through the shared stylesheet. No view or partial needed a markup change, so all form names, IDs, `data-*` hooks, PHP expressions and escaping are byte-for-byte identical.

| View | Treatment |
|---|---|
| learner/dashboard | identity panel, three stat cards and the grade summary restyled; same information and two actions |
| learner/grades | light table header, tabular grades, em-dash placeholders kept, soft final column |
| learner/calculator | two-column layout kept; dashed target inputs; result panel and tier list restyled; formulas and estimate notices unchanged |
| learner/reviewers | progress card, filter grid and reviewer cards restyled; completion checkbox and download unchanged |
| learner/profile | cards and enrollment table restyled; no new fields |
| teacher/dashboard, teacher/grades, teacher/reviewers | stat cards, status badges, encoding table, upload form and edit dialog restyled |
| admin/dashboard, accounts, subjects, rosters, grade_locks, audit_logs | tables, forms, segmented status tabs, verification dialog and pagination restyled; all lock actions and states preserved |
| auth/login, auth/setup, auth/password, errors/error | new guest surface and card; workflows unchanged |

Before/after comparisons are in `docs/ui-audit/compare-*.png`. They cover the login, learner dashboard, grades, calculator and reviewers, teacher encoding and reviewer management, rosters, accounts, verification and its dialog, audit logs, setup, error page, and mobile views at 375 and 320 px.

---

## 6. Responsive composition (§5)

| Width | Behaviour |
|---|---|
| ≥ 1201px | sidebar + canvas; two-column card layouts side by side; calculator results sticky beside the table |
| 961–1200px | two-column card layouts stack (keeps admin row actions visible); calculator stacks under 1100px |
| ≤ 960px | the existing off-canvas sidebar opens from the existing menu button (same behaviour, restyled); single-column cards |
| ≤ 560px | tighter card padding; profile name hidden from the top bar (avatar stays), as before |

**Page-level horizontal overflow: none** at any of the five widths on any view. Wide academic tables (accounts, audit log, verification list, grades at phone width) scroll inside their own bordered container, as §5 allows.

---

## 7. Deviations and reasons

1. **Palette and type are estimates, not measured Gizmo values.** No measurable reference was available (see §1).
2. **The input border is darker than the provisional `--border`.** `#E5E7EB` / `#D0D5DD` input borders are below the 3:1 non-text contrast WCAG 1.4.11 requires, so controls use `#878FA0`. Card and table dividers keep the lighter tone.
3. **Two-column layouts stack at ≤ 1200px** (previously ≤ 768px). This keeps "Set active", "Save" and other row actions visible instead of hiding them in a scroll area beside the 248px sidebar.
4. **Three layout defects from before the redesign were fixed in CSS only:**
   - The setup page overflowed by 35px at 320px and 8px at 375px, because full-width buttons couldn't wrap.
   - The adviser encoding view overflowed by 4px at 320px.
   - The light sidebar background stopped short on long pages.
5. **The secondary accent changed from gold to soft violet.** The spec asks for Gizmo's palette rather than DTech's navy/gold. DTech's colours remain inside the logo.
6. **No new footer text** was added to the portal (§10).

---

## 8. Changed files

| File | Change |
|---|---|
| `public/assets/css/base.css` | rewritten: tokens, typography, focus, reduced motion |
| `public/assets/css/layout.css` | rewritten: light sidebar shell, top bar, canvas, guest background, breakpoints |
| `public/assets/css/components.css` | rewritten: every component restyled; class names unchanged |
| `tests/e2e/capture.py` | **new** test tool for screenshots, inventory and overflow, plus the before/after diff |
| `docs/UI-AUDIT.md`, `docs/ui-audit/*` | **new** documentation (this file, comparisons, contrast results) |

Verified unchanged by a directory diff against the baseline: `app/` (Controllers, Middleware, Services, Repositories, Core, **Views**), `public/assets/js/`, `public/index.php`, `database/`, `config/`, `routes/`, `bin/`, `.env`, `.htaccess`.

---

## 9. Regression results (actually executed, 29 Nov 2026)

| Check | Apache subfolder (`/dtech-portal`, XAMPP-style) | PHP built-in server |
|---|---|---|
| PHP unit tests | — | **19 / 19 passed** |
| JS unit tests (honors math) | — | **7 / 7 passed** |
| Integration & acceptance (T01–T18, real HTTP + MariaDB) | **49 / 49 passed** | **49 / 49 passed** |
| Browser checks: calculator, library toggle and revert, encoding, verification, 360px keyboard/mobile, responsive, console | **8 / 8 passed** | **8 / 8 passed** |
| Functional inventory diff (25 views, 1,649 items) | **0 differences** | — |
| Page-level overflow (25 views × 5 widths, plus setup) | **none** | — |
| JavaScript console errors during capture | **0** | 0 |
| PHP lint (all files) | pass | pass |

**Not covered by automated tests:** a pixel comparison against real Gizmo screens (none available), and screen-reader testing (focus order and accessible names are unchanged, as verified by the inventory diff).

**Reproduce:**
```bash
php bin/migrate.php --fresh && php bin/seed.php        # synthetic data only
python3 tests/e2e/capture.py http://localhost/dtech-portal ui-after
python3 tests/e2e/capture.py --diff ui-before ui-after
bin/test.sh
```

All screenshots use synthetic seed data. No real learner data or credentials appear in this audit.

---

## 10. Simplification pass (29 Nov 2026, user request)

After the redesign, the user reported that some pages, especially admin ones, showed too many cards and too much information. This second pass removed low-value displays and reorganized busy pages. **No action was removed.** A per-role coverage check (every form, field, button, link destination and JS hook from the original baseline must still exist somewhere for the same role) found every original action still present. The only differences were filters that now apply on change, section links that now include a tab, and teacher dropdowns that no longer repeat "(Subject Teacher)" after each name.

| Page | What changed |
|---|---|
| Menu (all staff) | Grouped under short headings: Teaching / School or My Advisory / System / Account |
| Admin & adviser dashboard | 4 stat cards + 2 tables + "Active accounts" card → 3 clickable to-do tiles (to review, returned, learners) + 2 short lists. Removed: published-quarter count, per-role account counts |
| Rosters | One long page → tabs: **Learners** (default) · Sections · School years. "Add" forms fold behind a button |
| Subjects & Assignments | Tabs: **Teachers per section** · Subject list. "Add" forms fold behind a button |
| Accounts | Create form behind **New account**; filters moved into the table header; username/LRN shown under the name |
| Audit logs | Before/after JSON columns → one "Changes · View" toggle |
| Reviewer management | Upload form behind **Upload a reviewer** (opens automatically for "New version"); filters apply instantly; file size shown under the date |
| Teacher dashboard | 3 stat cards removed; their counts are summarized in one line above the class table |
| Grade encoding | Roster loads as soon as a class or quarter is chosen (no "Load roster" click) |
| Learner dashboard | Info banner + 3 stat cards + duplicate grade table → greeting line + 3 shortcut cards (My Grades, Reviewer Library, Honors Calculator). The full table remains on My Grades |
| Reviewer library | Progress and filters merged into one card; explanations shortened to one line |
| Calculator | Shorter instructions and notice; one-row quick-fill bar; formula text under "How is this calculated?" |
| Phones (≤ 640px) | Tables with row actions (accounts, roster, verification, reviewers) become one card per row, so every button is visible without sideways scrolling |

**Regression results after this pass** (actually executed):

| Check | Result |
|---|---|
| PHP unit tests | 19/19 |
| JS unit tests | 7/7 |
| Integration tests on Apache at `/dtech-portal` | 49/49 |
| Integration tests on the PHP built-in server | 49/49 |
| Browser checks | 8/8 in both modes |
| Page-level overflow (29 views × 5 widths) | none |
| Console errors | 0 |

**Files changed in this pass:**

- `app/helpers.php` (menu groups)
- `app/Controllers/AdminController.php`: tab selection, plus the dashboard no longer queries per-role account counts
- Views: `partials/layout`, the new `partials/page_tabs`, `admin/dashboard`, `admin/rosters`, `admin/subjects`, `admin/accounts`, `admin/audit_logs`, `admin/grade_locks`, `learner/dashboard`, `learner/reviewers`, `learner/calculator`, `teacher/dashboard`, `teacher/grades`, `teacher/reviewers`
- `public/assets/js/calculator.js`: shorter placeholder and message text
- `public/assets/js/manage-reviewers.js`: opens the upload panel for "New version"
- the CSS files
- `tests/e2e/capture.py`: covers the new tabs

Business logic, APIs, the database and permissions were not changed.

---

<sub>Built by **Claude** (Anthropic) · Prompter: **Cien** · Implements "DTech Portal — Gizmo Visual UI Adoption" v2.0</sub>
