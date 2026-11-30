# DTech Student Portal --- SPECS.md

Version: 1.0 \| Status: Proposed implementation specification

## 1. Purpose and source

Build the Student Portal (Learner Grade Viewing & Offline Reviewer Hub) described in the supplied three-page PDF. Reduce dependence on printed SF9 report cards and limited printed self-learning modules (SLMs). Provide quarterly grade viewing, projected honors calculations, downloadable PDF reviewers and completion tracking for JHS/SHS learners.

**Source requirements:** branding (page 1), roles and grade schema (page 2), reviewer schema, trigger, AJAX and honors tiers (page 3). All additional architecture, validation, workflow and testing decisions below are proposed implementation choices, not verified school or DepEd policy. Confirm grading rules and publication procedures with the school before production.

## 2. Technology stack

-   PHP 8.2+ (prefer a currently supported release), PDO, server-rendered templates.
-   MySQL 8.0+ with InnoDB, utf8mb4, foreign keys and transactions.
-   HTML5, CSS3, vanilla JavaScript ES modules, Fetch API and JSON.
-   Apache or Nginx with PHP-FPM; local Apache/PHP/MySQL development environment.
-   No mandatory frontend framework or paid service. Git for version control.
-   Store uploaded PDFs outside the public web root. Use environment configuration for credentials.

## 3. Roles and permissions

  -------------------------------------------------------------------------------------------------------------------------------
  Action                        Learner             Subject Teacher                                 Class Adviser/Admin
  ----------------------------- ------------------- ----------------------------------------------- -----------------------------
  View published grades         Own only            Assigned classes                                Authorized sections

  Simulate honors               Own only            No                                              No

  Encode grades                 No                  Assigned subjects/sections, unlocked quarters   No by default

  Submit grades for review      No                  Assigned classes                                No

  Verify, lock and publish      No                  No                                              Authorized sections

  Upload reviewers              No                  Assigned subjects                               Manage authorized resources

  Download reviewers            Enrolled subjects   Authorized subjects                             Authorized resources

  Mark reviewer completed       Own only            No                                              No

  Manage rosters and mappings   No                  No                                              Authorized scope
  -------------------------------------------------------------------------------------------------------------------------------

Proposed: separate adviser and ICT administrator permission scopes internally even if the UI groups them. An ICT administrator manages accounts and global configuration; an adviser manages assigned sections. Deny all unlisted permissions. Enforce permissions on the server for every request.

## 4. Functional requirements

### FR-01 Authentication and LRN-locked access

-   Provide login/logout and role-specific dashboards. Learners sign in with their assigned LRN and password; staff use assigned usernames and passwords. LRN is an identifier, not a secret or sole authentication factor.
-   Provision accounts through authorized staff. No public registration. Require password change on initial login; provide staff-assisted reset.
-   Derive learner identity from the authenticated session, never from a client-supplied LRN or learner ID. Prevent access to another learner's grades and progress.

### FR-02 Learner dashboard and grade viewer

-   Display learner name, section, grade level, school year and summary of published grades.
-   Provide school-year selector and a table: Learning Area \| Q1 \| Q2 \| Q3 \| Q4 \| Final Rating.
-   Show missing or unpublished ratings as an em dash, never zero. Show final rating only when all four official quarters are published.
-   Provide empty, loading and error states. Do not claim the viewer replaces the official SF9.

### FR-03 What-If Honors Calculator

-   Load only the learner's published grades. Make those values read-only; allow editing target ratings for missing quarters using numeric inputs or sliders.
-   Validate integer targets from 0 to 100 as a proposed technical range; school may impose a narrower valid range.
-   For each complete subject projection, compute round((Q1 + Q2 + Q3 + Q4)/4). Compute projected GWA as the arithmetic mean of complete projected subject final ratings, rounded half-up to a whole number for tier display. Equal subject weighting and GWA rounding are proposed assumptions requiring school confirmation.
-   Do not present a full-year GWA when any required subject projection is incomplete. Show a clear incomplete state.
-   Highlight the PDF's tiers: 90--94 With Honors; 95--97 With High Honors; 98--100 With Highest Honors; below 90 no projected honors tier.
-   Recalculate immediately on input; include reset button. Never write hypothetical scores to official grade records.
-   Label all results as estimates, not official honors eligibility; other school criteria may apply.
-   Example: 90, 92, 94, 96 yields final rating 93. Subject finals 93, 95, 97 yield projected GWA 95.

### FR-04 Offline reviewer library

-   List PDF reviewers/activity sheets categorized by subject and quarter (Q1--Q4).
-   Provide title search, subject/quarter filters and completion filter. Display title, subject, quarter, upload date, file size, download action and completion checkbox.
-   Authorize each download using current enrollment and resource scope. Return PDF with attachment disposition. Learners can open saved PDFs offline using their device's PDF reader.
-   Offline scope means downloaded PDFs remain readable; portal login, grade viewing and progress synchronization require internet/network access. No PWA or offline database is required by the source.

### FR-05 Reviewer progress

-   On checkbox change, send an authenticated Fetch API request with reviewer ID and desired boolean state. Persist using an upsert on unique (learner_id, rev_id).
-   Set completed_at on transition to completed; clear it when unchecked. Repeated identical requests must be idempotent.
-   Disable checkbox while request is pending; restore prior state on failure and display retry feedback. Update completed/total counts without reload. Persist after logout and refresh.
-   Completion is self-reported, not proof of reading or assessment performance.

### FR-06 Teacher grade encoding

-   Select school year, assigned section, subject and quarter. Load roster and editable ratings for the selected quarter only.
-   Validate numeric ratings server-side; allow blank drafts. Save in transaction; report invalid rows. Never accept edits to locked quarters.
-   Submit complete quarter for adviser verification. Teacher may edit draft or returned grades, not submitted/locked grades.

### FR-07 Teacher reviewer management

-   Upload PDF with required title, subject and quarter. Proposed maximum 20 MB (configurable). Verify extension, MIME and file signature; reject malformed or non-PDF files. Generate random storage name; never trust user paths.
-   List own uploads; permit authorized metadata edits and archival. Preserve progress history for archived resources; exclude them from active totals. Replacing a PDF should create a new reviewer version/record to avoid misleading completion states.

### FR-08 Adviser/Admin

-   Manage school years, grade levels, sections, learner rosters, subjects, enrollment and teacher assignments.
-   Review submitted quarter ratings, return with reason or approve and lock/publish atomically. Proposed correction workflow: authorized reopen with reason, audit entry, then resubmit and republish; hide reopened quarter until approved.
-   Provide audit history of grade changes, locks, roster changes and reviewer management. Archive records rather than deleting academic history.

## 5. Data model

Use BIGINT UNSIGNED auto-increment primary keys unless noted. All FK types must match. Use timestamps in UTC; display in Asia/Manila. Nullable quarter grades represent missing data.

### Source tables (preserve original names and fields)

  -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------
  Table                               Fields and constraints
  ----------------------------------- -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------
  quarterly_grades                    grade_id PK; learner_id FK; subject_id FK; sy_id FK; q1,q2,q3,q4 nullable TINYINT UNSIGNED; final_rating nullable TINYINT UNSIGNED; UNIQUE(learner_id,subject_id,sy_id)

  reviewers                           rev_id PK; subject_id FK; quarter TINYINT CHECK 1--4; title VARCHAR(200); file_path VARCHAR(500); uploaded_by FK users; created_at DATETIME; proposed file_size, original_filename, archived_at

  reviewer_progress                   prog_id PK; learner_id FK; rev_id FK; is_completed BOOLEAN DEFAULT FALSE; completed_at nullable DATETIME; UNIQUE(learner_id,rev_id)
  -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------

### Proposed supporting tables

  -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------
  Table                               Key fields
  ----------------------------------- -------------------------------------------------------------------------------------------------------------------------------------------------------------------
  users                               user_id PK, username UNIQUE, password_hash VARCHAR(255), role, is_active, must_change_password

  learners                            learner_id PK, user_id UNIQUE FK, lrn CHAR(12) UNIQUE, first_name, last_name

  school_years                        sy_id PK, label UNIQUE, starts_on, ends_on, is_active

  sections                            section_id PK, sy_id FK, grade_level, name, adviser_id FK users; UNIQUE(sy_id,grade_level,name)

  subjects                            subject_id PK, subject_code UNIQUE, subject_name

  enrollments                         enrollment_id PK, learner_id FK, section_id FK, sy_id FK; UNIQUE(learner_id,sy_id)

  section_subjects                    mapping_id PK, section_id FK, subject_id FK, teacher_id FK users; UNIQUE(section_id,subject_id)

  grade_locks                         lock_id PK, mapping_id FK, quarter, status ENUM(draft,submitted,returned,locked), submitted_at, locked_at, locked_by FK users, reason; UNIQUE(mapping_id,quarter)

  audit_logs                          audit_id PK, actor_id FK users, action, entity_type, entity_id, before_json, after_json, created_at
  -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------

The source does not specify SHS semester-specific subjects. MVP assumes four quarters per subject; confirm SHS semester mapping before deploying to SHS. Enforce section/year consistency and teacher assignment checks in transactions. Reviewer visibility is subject-based by default; add section/year scope if school policy requires it. Use RESTRICT for academic history FKs; avoid cascading deletion of grades. Index FK columns and reviewer(subject_id,quarter,archived_at). Add CHECK constraints for all ratings 0--100 and quarters 1--4.

### MySQL grade automation

Implement both insert and update triggers (the source explicitly requires BEFORE UPDATE; INSERT is an added safeguard). Clear stale final ratings if any quarter becomes null. Never accept final_rating directly from the client.

``` sql
DELIMITER $$
CREATE TRIGGER grades_before_insert BEFORE INSERT ON quarterly_grades
FOR EACH ROW BEGIN
  SET NEW.final_rating = CASE
    WHEN NEW.q1 IS NOT NULL AND NEW.q2 IS NOT NULL
     AND NEW.q3 IS NOT NULL AND NEW.q4 IS NOT NULL
    THEN ROUND((NEW.q1 + NEW.q2 + NEW.q3 + NEW.q4)/4,0)
    ELSE NULL END;
END$$
CREATE TRIGGER grades_before_update BEFORE UPDATE ON quarterly_grades
FOR EACH ROW BEGIN
  SET NEW.final_rating = CASE
    WHEN NEW.q1 IS NOT NULL AND NEW.q2 IS NOT NULL
     AND NEW.q3 IS NOT NULL AND NEW.q4 IS NOT NULL
    THEN ROUND((NEW.q1 + NEW.q2 + NEW.q3 + NEW.q4)/4,0)
    ELSE NULL END;
END$$
DELIMITER ;
```

The trigger computes stored ratings even for drafts; the learner-facing query must independently enforce publication status. Lock and grade writes must acquire the same grade_locks row in a transaction to prevent concurrent edits after locking.

## 6. Routes and API contracts

  -------------------------------------------------------------------------------------------------------------------------
  Method                  Route                                                 Purpose
  ----------------------- ----------------------------------------------------- -------------------------------------------
  POST                    /login, /logout                                       Session authentication

  GET                     /learner/dashboard, /learner/grades                   Own published grades

  GET                     /learner/calculator, /learner/reviewers               Learner modules

  GET                     /api/me/grades?sy_id=...                              Published grades JSON

  GET                     /api/reviewers?subject_id=...&quarter=...             Authorized filtered library

  GET                     /reviewers/{id}/download                              Authorized PDF stream

  PUT                     /api/me/reviewer-progress/{id}                        Set own completion

  GET                     /teacher/grades, /teacher/reviewers                   Teacher workspace

  PUT                     /api/teacher/grades                                   Save assigned quarter ratings

  POST                    /api/teacher/grade-submissions                        Submit quarter

  POST                    /api/teacher/reviewers                                Multipart PDF upload

  PATCH                   /api/teacher/reviewers/{id}                           Edit/archive resource

  GET                     /admin/rosters, /admin/subjects, /admin/grade-locks   Admin workspace

  POST/PATCH              /api/admin/{resource}                                 Authorized roster/mapping/account changes

  POST                    /api/admin/grade-locks/{id}/decision                  Approve, return or reopen
  -------------------------------------------------------------------------------------------------------------------------

Progress request: `{"is_completed":true}`. Success: `{"ok":true,"data":{"rev_id":12,"is_completed":true,"completed_at":"2026-01-01T00:00:00Z"}}` (illustrative timestamp). Use 400 malformed, 401 unauthenticated, 403 forbidden, 404 unavailable resource, 409 locked/conflict, 422 invalid input, 500 generic server error. Return consistent JSON errors with code/message and optional field errors. Require CSRF token for all state-changing requests; use same-origin credentials.

## 7. UI/UX specification

-   Use original DTech logo from PDF page 1, preserving aspect ratio; obtain clean authorized logo asset for production. Do not redraw or stretch it.
-   Primary navy #000098, accent gold #FFD700. Proposed neutrals: #F5F7FB background, #FFFFFF surfaces, #172033 text, #DCE2EA borders. Use navy text on gold, white on navy; avoid gold text on white.
-   Proposed font: system sans-serif; 16px body, 24--28px page headings, 8px spacing scale, 12px card radius. Clear hierarchy, restrained shadows, no excessive animation.
-   Desktop: 240px sidebar, top bar with school year/profile, main content cards and tables. Mobile: collapsible navigation, single-column cards, scrollable grade tables. Test at 360, 768, 1280px.
-   Learner navigation: Dashboard, My Grades, Honors Calculator, Reviewer Library, Profile, Logout. Teacher: Dashboard, Grade Encoding, Reviewer Management, Logout. Admin: Dashboard, Rosters, Subjects & Assignments, Grade Verification, Accounts, Audit Logs, Logout.
-   Use semantic HTML, keyboard-accessible controls, visible focus, labels, status text and sufficient contrast. Do not rely on color alone for honors or lock status. Target WCAG 2.2 AA.
-   Show confirmations for publishing, reopening and archiving. Include empty states and inline validation. No fabricated grades or progress in production.

## 8. Proposed folder structure

``` text
dtech-portal/
  public/
    index.php
    assets/css/{base,layout,components}.css
    assets/js/{calculator,reviewers,grades}.js
    assets/images/dtech-logo.png
  app/
    Controllers/
    Services/
    Repositories/
    Middleware/
    Views/{auth,learner,teacher,admin,partials}/
  config/
  routes/{web,api}.php
  database/{migrations,seeds}/
  storage/{reviewers,logs}/
  tests/{unit,integration}/
  .env.example
  .gitignore
  README.md
  SPECS.md
```

Only public/ is the web root. Controllers handle HTTP, services enforce business rules, repositories use PDO prepared statements, views escape output. Keep calculator logic separate and testable.

## 9. Security and privacy

-   Treat LRN, grades and learner identity as private educational records. Use synthetic data in demos and tests. Confirm school authorization, retention and applicable Philippine privacy requirements before real deployment.
-   Hash passwords with password_hash (Argon2id where available or PASSWORD_DEFAULT); verify with password_verify. Rate-limit login, use generic failure messages, regenerate session IDs on login, invalidate on logout, enforce inactivity timeout.
-   HTTPS in production; Secure, HttpOnly, SameSite session cookies. CSRF protection, output escaping, prepared statements, server-side validation and authorization. Never log passwords, tokens or full LRN unnecessarily.
-   Private PDF storage, safe file paths, size limits and malware scanning where available. Prevent direct URL bypass and path traversal. Use nosniff and appropriate content headers.
-   Least-privilege database account, secrets outside Git, protected backups, restore testing and restricted audit log access. Do not cache private grades in shared caches or service workers.

## 10. Implementation sequence

1.  Initialize repository, environment config, database migrations and synthetic seeds. Set up routing, PDO and error handling.
2.  Implement authentication, role middleware and shared responsive DTech layout.
3.  Build roster, school year, subject and teacher assignment administration.
4.  Build grade encoding, triggers, submission, verification and locking workflow.
5.  Build learner grade viewer and isolated JavaScript calculator.
6.  Build PDF upload, library filters, secure download and AJAX completion persistence.
7.  Add audit logs, validation, security checks, accessibility and responsive refinements.
8.  Execute tests, prepare deployment instructions, backup procedure and demo accounts (development only).

## 11. Acceptance tests

  --------------------------------------------------------------------------------------------------------------------
  ID                      Scenario                                       Expected result
  ----------------------- ---------------------------------------------- ---------------------------------------------
  T01                     Learner attempts another learner's grade URL   Denied; no private data

  T02                     Teacher edits unassigned subject               Denied

  T03                     Four grades 90,92,94,96 saved                  Stored final_rating = 93

  T04                     One quarter cleared                            final_rating becomes NULL

  T05                     Draft or submitted grades exist                Learner sees only locked/published quarters

  T06                     Teacher edits locked quarter                   409/denied; no change

  T07                     Calculator targets changed                     Live projection; database unchanged

  T08                     GWA 89,90,94,95,97,98,100                      Correct source tier boundaries

  T09                     Missing required projection                    No complete GWA claim

  T10                     Filter by subject and quarter                  Only authorized matching reviewers

  T11                     Download valid PDF and disconnect              Saved PDF opens offline

  T12                     Toggle completion and reload                   State persists; no duplicate progress row

  T13                     Progress request fails                         Checkbox reverts; error shown

  T14                     Upload executable disguised as PDF             Rejected

  T15                     Missing CSRF token / SQL injection input       Rejected or safely handled

  T16                     Mobile/keyboard navigation                     All core actions usable

  T17                     Concurrent lock and grade edit                 No edit committed after lock

  T18                     Reopen published quarter                       Audit reason recorded; republish required
  --------------------------------------------------------------------------------------------------------------------

## 12. Deployment and deliverables

Provide working PHP source, SQL migrations including triggers, synthetic seed data, original-brand asset integration, README with local setup and production configuration, and test instructions/results. README must explain creating the database, importing migrations, configuring environment variables, setting public document root, granting storage permissions and creating initial administrator securely. Production hosting must support PHP, MySQL, persistent private file storage and HTTPS; static-only hosting is insufficient.

Definition of done: all four core deliverables function end-to-end across the three roles, acceptance tests pass, no placeholder actions or hardcoded real learner data, and all setup steps are reproducible. No claim of DepEd certification. Out of scope: official SF9 generation, parent portal, native mobile app, offline grade synchronization, automated honors awards, and online examinations.

## 13. Instructions for coding assistants

Treat this file as the implementation contract. Build in the sequence above, not just a visual mockup. Do not silently replace PHP/MySQL with another stack. Maintain server-side permissions and actual database persistence. Use reusable components and migrations. Report assumptions, changed files, setup commands and tests actually executed. Ask before changing source-required functionality. Resolve school-specific grading, SHS semester rules, reviewer access scope and publication policy before production.

------------------------------------------------------------------------

Prompter: Jkl Allsen \| Generated by: ChatGPT (GPT-6.2)
