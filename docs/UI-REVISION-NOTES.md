# DTech Student Portal: UI revision notes

Palette kept (purple #6254D9, F04 not done by decision). Font: Public Sans Variable (latin + latin-ext woff2, SIL OFL) in public/assets/fonts/ with OFL-PublicSans.txt.

| F-id | Status | What changed | Files |
|---|---|---|---|
| F01 | Done | Closed drawer is visibility:hidden with no shadow; visibility flips after the slide-out, immediately on open | layout.css |
| F02 | Done | Grades at <=640px: one card per learning area (Q1-Q4 labelled, final row, general average footer) | grades.js, components.css |
| F03 | Done | Calculator at <=640px stacked cards; result card sticky at bottom at <=1100px | calculator.js, components.css |
| F05 | Done | Latest published grades strip (published values from $view['subjects']), progress on lead card, 2:1:1 grid | learner/dashboard.php, components.css |
| F06 | Done | Download is btn-accent | reviewers.js |
| F07 | Done | Tokens 12/14/16/20/28 + display 56; 13/13.5/14.5/15/17/19/26/34 removed | base.css, layout.css, components.css |
| F08 | Done | Sentence-case table, nav-group and stacked-row labels | components.css, layout.css, grades.js, calculator.js |
| F09 | Done | Card heads with filters align to bottom; label "Search" plus placeholder; wider search | accounts.php, components.css |
| F11 | Done | Phones: role under name, Status hidden when plain Active, one Actions menu | accounts.php, components.css |
| F12 | Done | Active/Inactive badges; Deactivate is a quiet-red ghost item inside the menu | accounts.php, components.css |
| F13 | Done | data-dirty-save: Save disabled until changed, "Saved" note 2.5s (generic, in app.js) | app.js, subjects.php, components.css |
| F14 | Done | Review is btn-accent; dialog Approve & publish remains primary | grade_locks.php |
| F15 | Done | Readable action labels + raw code muted; "Show sign-ins" checkbox (default hidden, server filter, kept in pager) | helpers.php, audit_logs.php, AdminController.php |
| F16 | Done | One headline, 404 numeral aria-hidden, friendly copy, card centred, real S.Y. chip (hidden if unreadable) | App.php, error.php, layout.php, components.css |
| F17 | Done | Flat divided tier list; result card carries tint, no inner box | components.css, calculator.js |
| F18 | Done | PDF + Edit visible; New version + Archive in no-JS details "More" menu; Archive form and data-* unchanged | teacher/reviewers.php, app.js |
| F19 | Done | .alert-info uses info blue | components.css |
| F20 | Done | Gradients, topbar blur and modal blur removed; solid fills | components.css, layout.css |
| F21 | Done | table-narrow (max 720px) on encoding and verify-dialog tables | teacher/grades.php, grade_locks.php, components.css |
| F22 | Done | Glyphs replaced by SVG (chevron, star, check, x) | helpers.php, ui.js, dashboards, setup.php, calculator.js |
| F23 | Done | Visually hidden h2 "Reviewers" before the list | learner/reviewers.php |
| F24 | Done | Phones: btn-sm 40, inputs/number inputs 44, checkbox 22 + 44 label, nav-link 44, icon-btn 44, tabs 40 | components.css, layout.css |
| F25 | Done | Label "General average"; explanation moved to footnote; missing values stay em dash | grades.js, learner/grades.php |
| F26 | Done | Show/hide password (JS-added, login, setup, change password); text-wrap: pretty | password-toggle.js, login/setup/password.php, guest.php, app.js |
| F27 | Done | Bundled font (see above); fallback system stack kept | base.css, fonts/ |
| F04 | Not done | Out of scope by user decision | |

Also: copy edits in the calculator note (no em dash), the grades footnote, and table head labels.

## Verification
- php -l on all app/public PHP: no failures.
- bin/test.sh: PHP unit 19/19, JS unit 7/7, integration 49/49, browser 8/8. No test edits were needed.
- Apache after deploy and reseed: integration 49/49; ui_check.py 8/8.
- capture.py: 148 screenshots, overflowing views none, console errors 0.
- Extra Playwright check: woff2 served 200 and document.fonts.check true (no CSP error); Subjects Save disabled -> enabled -> Saved -> disabled; audit "Show sign-ins" shows "Signed in" rows; row menu opens and closes on Escape; closed sidebar visibility hidden, open visible.
- coverage.py ui-v4 vs ui-v5: 28 missing, all intentional. 24 are Subjects forms (16 admin, 8 adviser) whose inventory line now includes the new data-dirty-save attribute. 4 are password fields (login, change-password x3) now carrying data-toggle-visibility. No button, link, route, id, name or data hook was removed.
- Screenshots viewed at 1440 and 375: learner dashboard, grades, calculator, reviewers; teacher reviewers; admin accounts, audit logs, grade verification; login; 404; nav-open. Issues found and fixed: grades card widths, caption, role label inline.

## Known limitations
- F04 (logo palette) skipped by decision.
- Audit log: no date range filter and no names in the Record column (needs joins, out of scope). Hiding sign-ins also hides them when filtering record type "user" until the toggle is ticked.
- Row menus open in the flow (grow the row) rather than as floating popovers, to avoid clipping by the scrolling table wrapper.
- Calculator sticky result uses display:contents on the aside at <=1100px; the aside landmark label may be dropped by some screen readers.
- Learner reviewer Download uses accent weight; Grade Verification still defaults to the "All" tab (default tab change not requested in the brief).
- Setup page was not re-rendered in a browser.
- bin/test.sh rewrote the tracked tests/e2e/screenshots/*.png (30 files).

## Changed files (diff -rq vs pre-revision-snapshot, excluding storage and tests/e2e/screenshots)
- app/Controllers/AdminController.php
- app/Core/App.php
- app/Views/admin/accounts.php
- app/Views/admin/audit_logs.php
- app/Views/admin/dashboard.php
- app/Views/admin/grade_locks.php
- app/Views/admin/subjects.php
- app/Views/auth/login.php
- app/Views/auth/password.php
- app/Views/auth/setup.php
- app/Views/errors/error.php
- app/Views/learner/calculator.php
- app/Views/learner/dashboard.php
- app/Views/learner/grades.php
- app/Views/learner/reviewers.php
- app/Views/partials/guest.php
- app/Views/partials/layout.php
- app/Views/teacher/grades.php
- app/Views/teacher/reviewers.php
- app/helpers.php
- public/assets/css/base.css
- public/assets/css/components.css
- public/assets/css/layout.css
- NEW public/assets/fonts
- public/assets/js/app.js
- public/assets/js/calculator.js
- public/assets/js/grades.js
- public/assets/js/lib/ui.js
- NEW public/assets/js/password-toggle.js
- public/assets/js/reviewers.js
- tests/e2e/screenshots/*.png (regenerated by bin/test.sh)


---

<sub>Revision by **Claude** (Opus planner, Sonnet executor) · Prompter: **Cien**</sub>
