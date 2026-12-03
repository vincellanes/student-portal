# DTech Student Portal

**Learner Grade Viewing & Offline Reviewer Hub** for JHS/SHS learners. It's built to the contract in [`SPECS.md`](SPECS.md) and needs no framework.

Learners can view their **published** quarterly grades and project honors with a **What-If GWA calculator**. They can also download **PDF reviewers** to read offline and track which ones they've completed. Teachers encode grades and upload reviewers. Class advisers and the ICT administrator verify, lock and publish quarters and manage rosters.

> **No DepEd certification is claimed.** This portal does not replace the official SF9 report card. The honors projections are estimates only. Confirm the grading rules, the SHS semester mapping and the publication policy with the school before production (see [Assumptions](#assumptions-to-confirm-with-the-school)).

---

## ⚡ Quick start with XAMPP (no commands needed)

1. **Copy** the `dtech-portal` folder into `C:\xampp\htdocs\`, so you have `C:\xampp\htdocs\dtech-portal\public`.
2. In the **XAMPP Control Panel**, click **Start** for **Apache** and **MySQL**.
3. Open **<http://localhost/dtech-portal>** in your browser. You'll be taken to the **Setup** page automatically.
4. If every requirement is green, click **Install with demo data**. This creates the database, tables and sample data for you.
5. Sign in with LRN **`136500000001`** or username **`ictadmin`**. The password is **`DTechDemo2026`**.

Next time, just start Apache and MySQL and open <http://localhost/dtech-portal>. The setup page only works from your own computer, and it turns itself off once installed.

> The included `.env` uses XAMPP's defaults: MySQL user `root` with no password, and database `dtech_portal`. If your MySQL has a password, edit `DB_PASS` in `.env`.
> To **start over**, drop the `dtech_portal` database in phpMyAdmin and open the site again. The setup page will come back.

---

## Contents
1. [Features](#features)
2. [Technology stack](#technology-stack)
3. [Local setup](#local-setup)
4. [Demo accounts](#demo-accounts-development-only)
5. [Production deployment](#production-deployment)
6. [Testing](#testing)
7. [Project structure](#project-structure)
8. [API reference](#api-reference)
9. [Security & privacy](#security--privacy)
10. [Assumptions to confirm with the school](#assumptions-to-confirm-with-the-school)

---

## Features

| Area | What's implemented |
|---|---|
| **FR-01 Authentication** | Learners sign in with their LRN and staff sign in with a username, both through one login field. Accounts are provisioned by staff (there is no public registration). A password change is forced on first login. Staff can reset passwords: the admin resets any account, and an adviser resets learners in their own advisory section. Failed sign-ins are rate-limited per identifier and per IP. Failure messages are generic. Session IDs are regenerated on login, sessions time out after inactivity, and logout destroys the session. |
| **FR-02 Grade viewer** | Learner dashboard showing name, grade level, section, school year and adviser. A school-year selector and a table of Learning Area, Q1–Q4 and Final Rating. **Only locked (published) quarters are shown.** Missing or unpublished ratings show as an em dash (—), never 0. The final rating appears only when all four quarters are published. Includes loading, empty and error states. |
| **FR-03 What-If calculator** | Published ratings are read-only, and learners enter targets for missing quarters (a number per cell, plus a slider/number "fill blanks" control). Recalculates live, has a reset button, and highlights the honors tiers (90–94, 95–97, 98–100, or below 90). When any subject is incomplete it shows an incomplete state instead of a GWA. Clearly labelled as an estimate. Targets are **never** sent to the server. |
| **FR-04 Reviewer library** | Search by title, plus subject, quarter and completion filters. Each item shows its title, subject, quarter, upload date and size, with a download button and a completion checkbox. Every download is authorized against the learner's current enrollment and served as an `attachment`. |
| **FR-05 Progress tracking** | Uses `fetch()` `PUT` with an idempotent upsert on `UNIQUE(learner_id, rev_id)`. `completed_at` is set when an item is first completed and cleared when it's unchecked. The checkbox is disabled while saving and reverts on failure, with an error toast. Counts update without a page reload. Archived reviewers are excluded from totals, and their history is kept. |
| **FR-06 Grade encoding** | Teachers pick a school year, an assigned section and subject, and a quarter, then edit ratings for the roster. Ratings are validated on the client and the server (whole numbers 0–100, blank allowed in drafts). Each save is a single transaction: if any row is invalid, nothing is saved (422). Locked or submitted quarters are refused (409). Teachers submit a complete quarter for verification. |
| **FR-07 Reviewer management** | PDF upload that checks the extension, the MIME type (finfo), the `%PDF-` signature at byte 0 and the `%%EOF` trailer, with a 20 MB limit (configurable). Files get random storage names outside the web root. Uploaders can edit metadata, archive and restore. **"New version" creates a new record and archives the old one**, so learners' completion states stay accurate. |
| **FR-08 Adviser / Admin** | Manage school years (set active), sections, rosters (enroll by LRN; learners with grades can't be removed), the subject catalog, section–subject–teacher mappings, and accounts. Grade verification lets an adviser approve (lock and publish atomically), return with a reason, or reopen with a reason. A reopened quarter is hidden until it's approved again. Includes an audit log viewer. |
| **UI/UX** | Clean, minimal light theme modelled on Gizmo (spec v2.0; tokens are provisional estimates, see [`docs/UI-AUDIT.md`](docs/UI-AUDIT.md)). The original DTech logo is kept. Light 248px sidebar with a collapsible mobile drawer, soft-violet accents, tabular grade numerals. Semantic HTML, skip link, visible focus, labelled inputs, live regions, status never shown by colour alone, WCAG 2.2 AA contrast verified. Tested at 320, 375, 768, 1024 and 1440px. |

### Roles and scope (enforced on the server for every request)

| Role | Scope |
|---|---|
| `learner` | Own records only. Identity always comes from the session, and any `learner_id`/`lrn` in a request is ignored. |
| `teacher` | `section_subjects` rows where `teacher_id` = self: encode, submit, and upload reviewers for those subjects. |
| `adviser` | Sections where `sections.adviser_id` = self: rosters, mappings, verification, and learner password resets. An adviser can also teach mapped subjects. |
| `admin` (ICT administrator) | Accounts, school years, sections, subject catalog, all sections, and the audit log. **Cannot encode grades**, which matches the spec's "No by default". |

---

## Technology stack

- **PHP 7.4+** (8.2 recommended; tested on 7.4, 8.0, 8.2 and 8.3). Uses PDO with native prepared statements and server-rendered templates. Required extensions: `pdo_mysql`, `fileinfo`, `mbstring`, `json`.
- **MySQL 8.0+** (also verified on MariaDB 10.11) with InnoDB, utf8mb4, foreign keys, CHECK constraints, triggers and transactions.
- **HTML5, CSS3 and vanilla JavaScript ES modules** using the Fetch API and JSON. No frontend framework, no build step, no paid services.
- Apache (`mod_rewrite`) or Nginx with PHP-FPM. For local development, use XAMPP/Laragon or PHP's built-in server.

---

## Local setup

> These are the **manual / command-line** steps, which also suit Linux servers and PHP's built-in server. On XAMPP, the [Quick start](#-quick-start-with-xampp-no-commands-needed) above does all of this through the browser.

### 1. Get the code
```bash
git clone <your-repo-url> dtech-portal && cd dtech-portal
```

### 2. Create the database and a least-privilege user
Run this in the MySQL client or phpMyAdmin's SQL tab, replacing the password:
```sql
CREATE DATABASE dtech_portal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'dtech_app'@'localhost' IDENTIFIED BY 'choose-a-strong-password';
-- Migration-time privileges (see Production for the runtime-only grant)
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES, TRIGGER
  ON dtech_portal.* TO 'dtech_app'@'localhost';
FLUSH PRIVILEGES;
```
> If binary logging is enabled, MySQL may refuse `CREATE TRIGGER` from a non-SUPER user. In that case, either run the migrations as an admin user or set `log_bin_trust_function_creators = 1`.

### 3. Configure environment variables
```bash
cp .env.example .env     # Windows: copy .env.example .env
```
Edit `DB_HOST`, `DB_NAME`, `DB_USER` and `DB_PASS`. Keep `APP_ENV=development` for local work. Real environment variables take precedence over `.env`, and `.env` is in `.gitignore`.

### 4. Import the migrations (schema and triggers)
```bash
php bin/migrate.php            # applies database/migrations/*.sql once each
```
If you can't use the CLI, you can import `database/migrations/001_create_schema.sql` and then `002_grade_triggers.sql` with the `mysql` client or phpMyAdmin's Import tab. Both understand the `DELIMITER` lines.

### 5. Load synthetic demo data (optional, development only)
```bash
php bin/seed.php               # refuses to run when APP_ENV=production
```
To reset everything later, run `php bin/migrate.php --fresh && php bin/seed.php`. That drops every table, and it's refused in production.

### 6. Storage permissions
PDFs are stored in `storage/reviewers/` and logs in `storage/logs/`, both **outside** the web root. The web server user needs write access:
```bash
chmod -R 750 storage && chown -R www-data:www-data storage     # Linux; adjust the user to your server
```
On XAMPP or Laragon for Windows, no change is usually needed.

### 7. Point the document root at `public/`
Only `public/` may be web-accessible.

- **XAMPP htdocs (no vhost needed):** put the folder in `htdocs` and open `http://localhost/dtech-portal`. The root `.htaccess` sends requests into `public/` and blocks `app/`, `config/`, `storage/`, `.env` and the other private files. The subfolder path is detected automatically; you can override it with `APP_BASE_PATH`.
- **PHP built-in server:**
  ```bash
  php -S 127.0.0.1:8000 -t public public/index.php
  ```
  Then open <http://127.0.0.1:8000>.
- **XAMPP/Laragon (Apache):** create a virtual host whose `DocumentRoot` is `.../dtech-portal/public` and enable `mod_rewrite`. `public/.htaccess` routes requests to `index.php`. **Do not** serve the project root itself.

### 8. Create the first administrator (for a real deployment without demo data)
```bash
php bin/create-admin.php
```
It prompts for a username, a name and a password. Password input is hidden on Unix terminals, the password is hashed with Argon2id (bcrypt as a fallback), and nothing is echoed or logged. Sign in as that admin, then use **Accounts**, **Rosters** and **Subjects & Assignments** to provision everything else.

### PHP upload limits
For 20 MB reviewers, set these in `php.ini` (or keep the values from `public/.htaccess` under mod_php):
```ini
upload_max_filesize = 20M
post_max_size = 22M
```
`REVIEWER_MAX_MB` in `.env` sets the application limit.

---

## Demo accounts (development only)

Created by `php bin/seed.php`. **All of the data is synthetic.** Every account uses the password **`DTechDemo2026`**.

| Role | Sign in with | Notes |
|---|---|---|
| ICT Administrator | `ictadmin` | Accounts, audit logs, all sections |
| Class Adviser | `adviser.santos` | Adviser of Grade 10 – Rizal; also teaches Math and ESP |
| Class Adviser | `adviser.garcia` | Adviser of Grade 8 – Mabini |
| Subject Teacher | `teacher.reyes` | Filipino, English, Science |
| Subject Teacher | `teacher.cruz` | AP, TLE, MAPEH |
| Learner (G10) | `136500000001` … `136500000006` | `136500000002` must change password on first login |
| Learner (G8) | `136500000011` … `136500000014` | Q1 submitted, awaiting verification |
| Learner (unenrolled) | `136500000099` | For the "enroll by LRN" demo |

The seed has two school years. **2025-2026** has all quarters published, so finals and GWA are visible. **2026-2027** (active) has Q1 published, and Q2 is a mix of states: published, submitted, returned with a reason, and a partial draft. It also includes 13 reviewers plus one archived old version.

### Full school demo data

A larger synthetic dataset (one active school year **2026-2027**, 5 sections × 30 learners = 150 learners, 7 subjects, 35 class mappings). Load it from the setup page (**Install full school demo**) or with:
```bash
php bin/migrate.php --fresh && php bin/seed.php --school
```
It only loads into an empty database (the setup page does this on first install; the CLI refuses if users exist, so `--fresh` is what replaces existing data). Every account uses **`DTechDemo2026`**.

| Section | Adviser | | Subject | Teacher |
|---|---|---|---|---|
| Grade 7 – Rizal | `adviser.santos` | | Mathematics | `adviser.santos` |
| Grade 8 – Mabini | `adviser.garcia` | | Edukasyon sa Pagpapakatao | `adviser.garcia` |
| Grade 9 – Bonifacio | `adviser.villanueva` | | Araling Panlipunan | `adviser.villanueva` |
| Grade 10 – Luna | `adviser.mendoza` | | Science | `adviser.mendoza` |
| Grade 10 – Jacinto | `adviser.aquino` | | Filipino | `adviser.aquino` |
| | | | English | `teacher.reyes` |
| | | | MAPEH | `teacher.cruz` |

Each teacher teaches one subject in all five sections. The admin is `ictadmin`. Learner LRNs follow `1365010SSNNN` (`SS` = section 01–05 in the order above, `NNN` = 001–030), for example `136501001001` (Rizal), `136501003001` (Bonifacio) or `136501005030` (Jacinto).

Grades: Q1 is locked (published) everywhere. Q2 is locked for most classes. Grade 10 – Jacinto has all 7 subjects **submitted** (adviser review demo), two classes are **returned** with a reason (Bonifacio English, Luna AP), and two are partial **drafts** (Rizal English and Bonifacio MAPEH, 20 of 30 ratings). Q3 and Q4 are empty. There are 21 reviewers (3 per subject) plus one archived old version, with about 35% of learner progress marked complete.

---

## Production deployment

Hosting must support **PHP, MySQL, persistent private file storage and HTTPS**. Static-only hosting can't run this app.

1. Set `APP_ENV=production`, `APP_DEBUG=false` and `SESSION_SECURE_COOKIE=true`, and serve the site **over HTTPS only**.
2. Run `php bin/migrate.php`, then `php bin/create-admin.php`. **Do not run the seeder.**
3. **Least-privilege runtime account.** After migrating, the application user only needs:
   ```sql
   REVOKE ALL PRIVILEGES ON dtech_portal.* FROM 'dtech_app'@'localhost';
   GRANT SELECT, INSERT, UPDATE, DELETE ON dtech_portal.* TO 'dtech_app'@'localhost';
   ```
   Run future migrations with a separate migration account.
4. Set the document root to `public/`. For Nginx:
   ```nginx
   server {
     listen 443 ssl http2;
     server_name portal.example.edu.ph;
     root /var/www/dtech-portal/public;
     index index.php;
     client_max_body_size 22m;
     location / { try_files $uri /index.php$is_args$args; }
     location ~ \.php$ {
       include fastcgi_params;
       fastcgi_param SCRIPT_FILENAME $document_root/index.php;
       fastcgi_pass unix:/run/php/php8.3-fpm.sock;
     }
     location ~ /\. { deny all; }
   }
   ```
5. **Backups:** schedule `mysqldump --single-transaction --routines --triggers dtech_portal` and back up `storage/reviewers/` too, because the PDFs aren't in the database. Encrypt the backups, restrict who can access them, and **test a restore** on a staging server every term.
6. Install malware scanning for uploads where available (e.g. ClamAV); `ReviewerService::upload` is the hook point.
7. Before handling real learner data, confirm school authorization, retention periods and the applicable Philippine data privacy requirements (RA 10173).

---

## Testing

Run everything against a **fresh synthetic database**. The script resets the dev DB, so never point it at production:
```bash
bin/test.sh
```
That runs these, in order:

| Suite | Command | Result (last run) |
|---|---|---|
| PHP unit tests (honors math, validation, PDF checks, helpers) | `php tests/unit/run.php` | **19 / 19 passed** |
| JS unit tests (pure honors module) | `node --test tests/unit/honors.test.mjs` | **7 / 7 passed** |
| Integration & acceptance tests (real HTTP + real MySQL) | `php tests/integration/run.php` | **49 / 49 passed** |
| Browser tests (Playwright/Chromium, incl. 360/768/1280 screenshots) | `python3 tests/e2e/ui_check.py` | **8 / 8 passed** |

### SPECS §11 acceptance tests

| ID | Scenario | Where it's verified |
|---|---|---|
| T01 | Learner attempts another learner's grades | `04_learner`: `learner_id`/`lrn` params ignored; no other learner's data returned |
| T02 | Teacher edits an unassigned subject | `03_grades`: 403, DB unchanged |
| T03 | 90, 92, 94, 96 saved | `03_grades` + SQL check: stored `final_rating = 93` (client-supplied finals are overwritten by the trigger) |
| T04 | One quarter cleared | `03_grades`: `final_rating` becomes NULL |
| T05 | Draft/submitted grades exist | `04_learner`: every quarter compared against its lock status; only `locked` values are visible |
| T06 | Teacher edits a locked quarter | `03_grades`: 409, value unchanged |
| T07 | Calculator targets changed | Browser: live projection; API: grade table checksum unchanged |
| T08 | GWA 89/90/94/95/97/98/100 | PHP + JS unit tests: exact tier boundaries |
| T09 | Missing required projection | Unit + browser: "Incomplete projection", no GWA |
| T10 | Filter by subject and quarter | Integration + browser: only matching, authorized, non-archived items |
| T11 | Download PDF, then use offline | `attachment` + `application/pdf` + `nosniff`; the saved file is opened by a local PDF reader (`pdftotext`) without the portal |
| T12 | Toggle completion and reload | Persists across sessions; repeated requests keep one row and the original `completed_at` |
| T13 | Progress request fails | Browser: request forced to fail → checkbox reverts, error toast; server state unchanged |
| T14 | Executable disguised as PDF | Rejected (422); also HTML-as-PDF, wrong extension and polyglots |
| T15 | Missing CSRF / SQL injection | 403 without or with a forged token, or with a foreign `Origin`; injection payloads handled safely; stored XSS escaped |
| T16 | Mobile/keyboard navigation | Browser at 360px: keyboard login, menu toggle and Escape, skip link, no horizontal overflow |
| T17 | Concurrent lock and grade edit | A real concurrent request blocks on `SELECT … FOR UPDATE`, sees the lock, and returns 409; no edit committed |
| T18 | Reopen a published quarter | Reason required and recorded in the audit log; hidden from learners until resubmitted and re-approved |

---

## Project structure

```text
dtech-portal/
  public/                 ← the ONLY web root
    index.php             front controller
    .htaccess             Apache rewrite rules
    assets/css/           base.css, layout.css, components.css
    assets/js/            app.js (shared), grades.js, calculator.js, reviewers.js,
                          encode.js, admin.js, manage-reviewers.js
    assets/js/lib/        honors.js (pure, tested), api.js, ui.js
    assets/images/        dtech-logo.png (extracted from the source PDF)
  app/
    Core/                 App kernel, Router, Request/Response, Database, Session, View, Validator
    Middleware/           Authenticate, RequireRole, VerifyCsrf
    Controllers/          Auth, Learner, Teacher, Reviewer, Admin, AdminApi, GradeLock
    Services/             Access (authorization), Auth, Grade, LearnerGrade, Reviewer, Admin,
                          HonorsCalculator, PdfValidator, Audit
    Repositories/         School, Grade, Reviewer (PDO prepared statements)
    Views/                auth, learner, teacher, admin, partials, errors (all output escaped)
  config/config.php       reads .env / environment
  routes/web.php, api.php
  database/migrations/    001_create_schema.sql, 002_grade_triggers.sql
  database/seeds/         DevSeeder.php (synthetic)
  bin/                    migrate.php, seed.php, create-admin.php, test.sh
  storage/reviewers, logs (private)
  tests/unit, integration, e2e
```

---

## API reference

All endpoints use JSON and same-origin cookies. Every state-changing request needs the `X-CSRF-Token` header; the token is in `<meta name="csrf-token">`.
Success responses look like `{"ok":true,"data":…}`. Errors look like `{"ok":false,"error":{"code","message","fields?"}}` and use these status codes: 400 malformed, 401 unauthenticated, 403 forbidden, 404 unavailable, 405 method, 409 locked/conflict, 422 invalid, 429 throttled (login), 500 server.

| Method | Route | Role | Purpose |
|---|---|---|---|
| GET | `/api/me/grades?sy_id=` | learner | Published grades, years, summary |
| GET | `/api/reviewers?subject_id=&quarter=&q=&completion=` | learner | Authorized, filtered library + counts |
| PUT | `/api/me/reviewer-progress/{id}` | learner | `{"is_completed":true}` → `{rev_id,is_completed,completed_at,counts}` |
| GET | `/reviewers/{id}/download` | any (authorized) | PDF stream, `attachment` |
| GET / PUT | `/api/teacher/grades` | teacher, adviser | Roster for `mapping_id`+`quarter` / save `{mapping_id,quarter,grades:[{learner_id,rating}]}` |
| POST | `/api/teacher/grade-submissions` | teacher, adviser | Submit a complete quarter |
| POST / PATCH | `/api/teacher/reviewers[/{id}]` | teacher, adviser, admin | Multipart upload (`title, subject_id, quarter, file, replaces_id?`) / edit, `{"archived":bool}` |
| GET / POST | `/api/admin/grade-locks/{id}[/decision]` | adviser, admin | Detail / `{"action":"approve"\|"return"\|"reopen","reason"}` |
| POST / PATCH / DELETE | `/api/admin/{school-years\|sections\|subjects\|mappings\|enrollments\|users}[/{id}]` | scoped | Roster, mapping and account changes |
| POST | `/api/admin/users/{id}/reset-password` | admin; adviser for own learners | Returns a one-time temporary password |

---

## Security & privacy

- **Passwords** are hashed with `password_hash` (Argon2id when available, otherwise bcrypt) and checked with `password_verify`, with automatic rehashing.
- **Sessions:** a strict-mode cookie that's HttpOnly, SameSite=Lax and Secure under HTTPS. The ID is regenerated on login and after a password change. There's a 30-minute inactivity timeout (configurable), and deactivated accounts are signed out on their next request.
- **CSRF:** a token is required on every POST, PUT, PATCH and DELETE (form field or header), and a foreign `Origin` is rejected.
- **Injection and XSS:** native prepared statements everywhere, with dynamic column names whitelisted (`q1`–`q4` only). Every HTML output goes through `e()`. A strict CSP (`script-src 'self'`, no inline scripts or styles) is a second layer of defense.
- **Files:** PDFs are private, stored under random names and streamed only after an authorization check. Paths go through `realpath`. Responses send `nosniff` and `Cache-Control: no-store`. Missing and unauthorized files both return 404, so file IDs can't be enumerated.
- **Privacy:** full LRNs aren't written to the audit log (they're masked as `1365••••0001`), and passwords and tokens are never logged. Audit logs are admin-only. Private pages are never cached in shared caches, and there's no service worker.
- **Academic history:** foreign keys use `RESTRICT`, so nothing cascades. Learners with grades can't be unenrolled, and mappings with lock history can't be removed. Records are archived, never deleted.

---

## Assumptions to confirm with the school

These are the implementation choices SPECS.md marks as *proposed*. Each is isolated so it's easy to change.

1. **Grade formula:** final rating = `round((Q1+Q2+Q3+Q4)/4)`, half-up (from the source PDF). **GWA** = equal-weight mean of subject finals, rounded half-up (`HonorsCalculator.php` / `honors.js`).
2. **Rating range:** whole numbers from 0 to 100. The school may want a narrower valid range (e.g. a floor of 60).
3. **Honors tiers:** 90–94, 95–97 and 98–100, taken from the PDF. Other eligibility criteria (conduct, no rating below a threshold) are **not** applied.
4. **SHS semesters:** the MVP assumes four quarters per subject. Confirm the semester mapping before deploying to SHS.
5. **Publication = adviser approval.** Approving a quarter locks it and makes it visible to learners in one atomic step. Reopening requires a reason, which goes into the audit log.
6. **Reviewer visibility** is by subject (any learner whose current section takes the subject). Add section/year scoping if school policy requires it.
7. **The ICT administrator cannot encode grades.** An adviser can encode grades only for subjects they're assigned to teach.

**Out of scope** (per SPECS): official SF9 generation, a parent portal, a native mobile app, offline grade sync, automated honors awards, and online exams.

---

<sub>Built by **Claude** (Anthropic) · Prompter: **Cien** · Implementation of SPECS.md v1.0 for the DTech Student Portal</sub>
