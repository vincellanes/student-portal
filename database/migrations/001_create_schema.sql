-- DTech Student Portal — core schema
-- MySQL 8.0+ (also tested on MariaDB 10.11). InnoDB, utf8mb4, UTC timestamps.
-- Source tables (quarterly_grades, reviewers, reviewer_progress) keep the PDF's
-- original names and fields; other tables are proposed supporting tables.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS users (
  user_id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  username             VARCHAR(64)  NOT NULL,
  password_hash        VARCHAR(255) NOT NULL,
  role                 ENUM('learner','teacher','adviser','admin') NOT NULL,
  first_name           VARCHAR(80)  NOT NULL,
  last_name            VARCHAR(80)  NOT NULL,
  is_active            BOOLEAN NOT NULL DEFAULT TRUE,
  must_change_password BOOLEAN NOT NULL DEFAULT TRUE,
  last_login_at        DATETIME NULL,
  created_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id),
  UNIQUE KEY uq_users_username (username),
  KEY ix_users_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS learners (
  learner_id  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id     BIGINT UNSIGNED NOT NULL,
  lrn         CHAR(12) NOT NULL,
  first_name  VARCHAR(80) NOT NULL,
  last_name   VARCHAR(80) NOT NULL,
  PRIMARY KEY (learner_id),
  UNIQUE KEY uq_learners_user (user_id),
  UNIQUE KEY uq_learners_lrn (lrn),
  CONSTRAINT ck_learners_lrn CHECK (lrn REGEXP '^[0-9]{12}$'),
  CONSTRAINT fk_learners_user FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS school_years (
  sy_id      BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  label      VARCHAR(20) NOT NULL,
  starts_on  DATE NOT NULL,
  ends_on    DATE NOT NULL,
  is_active  BOOLEAN NOT NULL DEFAULT FALSE,
  PRIMARY KEY (sy_id),
  UNIQUE KEY uq_sy_label (label),
  CONSTRAINT ck_sy_dates CHECK (ends_on > starts_on)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sections (
  section_id   BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  sy_id        BIGINT UNSIGNED NOT NULL,
  grade_level  TINYINT UNSIGNED NOT NULL,
  name         VARCHAR(80) NOT NULL,
  adviser_id   BIGINT UNSIGNED NULL,
  PRIMARY KEY (section_id),
  UNIQUE KEY uq_sections (sy_id, grade_level, name),
  UNIQUE KEY uq_sections_id_sy (section_id, sy_id),
  KEY ix_sections_adviser (adviser_id),
  CONSTRAINT ck_sections_grade CHECK (grade_level BETWEEN 7 AND 12),
  CONSTRAINT fk_sections_sy FOREIGN KEY (sy_id) REFERENCES school_years (sy_id) ON DELETE RESTRICT,
  CONSTRAINT fk_sections_adviser FOREIGN KEY (adviser_id) REFERENCES users (user_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS subjects (
  subject_id    BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  subject_code  VARCHAR(20) NOT NULL,
  subject_name  VARCHAR(120) NOT NULL,
  PRIMARY KEY (subject_id),
  UNIQUE KEY uq_subjects_code (subject_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS enrollments (
  enrollment_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  learner_id    BIGINT UNSIGNED NOT NULL,
  section_id    BIGINT UNSIGNED NOT NULL,
  sy_id         BIGINT UNSIGNED NOT NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (enrollment_id),
  UNIQUE KEY uq_enrollment_year (learner_id, sy_id),
  KEY ix_enrollments_section (section_id),
  KEY ix_enrollments_sy (sy_id),
  -- composite FK guarantees the section belongs to the same school year
  CONSTRAINT fk_enrollments_section_sy FOREIGN KEY (section_id, sy_id) REFERENCES sections (section_id, sy_id) ON DELETE RESTRICT,
  CONSTRAINT fk_enrollments_learner FOREIGN KEY (learner_id) REFERENCES learners (learner_id) ON DELETE RESTRICT,
  CONSTRAINT fk_enrollments_sy FOREIGN KEY (sy_id) REFERENCES school_years (sy_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS section_subjects (
  mapping_id  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  section_id  BIGINT UNSIGNED NOT NULL,
  subject_id  BIGINT UNSIGNED NOT NULL,
  teacher_id  BIGINT UNSIGNED NULL,
  PRIMARY KEY (mapping_id),
  UNIQUE KEY uq_section_subject (section_id, subject_id),
  KEY ix_ss_subject (subject_id),
  KEY ix_ss_teacher (teacher_id),
  CONSTRAINT fk_ss_section FOREIGN KEY (section_id) REFERENCES sections (section_id) ON DELETE RESTRICT,
  CONSTRAINT fk_ss_subject FOREIGN KEY (subject_id) REFERENCES subjects (subject_id) ON DELETE RESTRICT,
  CONSTRAINT fk_ss_teacher FOREIGN KEY (teacher_id) REFERENCES users (user_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Source table: quarterly_grades. Nullable quarters represent missing data.
CREATE TABLE IF NOT EXISTS quarterly_grades (
  grade_id      BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  learner_id    BIGINT UNSIGNED NOT NULL,
  subject_id    BIGINT UNSIGNED NOT NULL,
  sy_id         BIGINT UNSIGNED NOT NULL,
  q1            TINYINT UNSIGNED NULL,
  q2            TINYINT UNSIGNED NULL,
  q3            TINYINT UNSIGNED NULL,
  q4            TINYINT UNSIGNED NULL,
  final_rating  TINYINT UNSIGNED NULL,
  updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (grade_id),
  UNIQUE KEY uq_grades (learner_id, subject_id, sy_id),
  KEY ix_grades_subject (subject_id),
  KEY ix_grades_sy (sy_id),
  CONSTRAINT ck_grades_q1 CHECK (q1 IS NULL OR q1 BETWEEN 0 AND 100),
  CONSTRAINT ck_grades_q2 CHECK (q2 IS NULL OR q2 BETWEEN 0 AND 100),
  CONSTRAINT ck_grades_q3 CHECK (q3 IS NULL OR q3 BETWEEN 0 AND 100),
  CONSTRAINT ck_grades_q4 CHECK (q4 IS NULL OR q4 BETWEEN 0 AND 100),
  CONSTRAINT ck_grades_final CHECK (final_rating IS NULL OR final_rating BETWEEN 0 AND 100),
  CONSTRAINT fk_grades_learner FOREIGN KEY (learner_id) REFERENCES learners (learner_id) ON DELETE RESTRICT,
  CONSTRAINT fk_grades_subject FOREIGN KEY (subject_id) REFERENCES subjects (subject_id) ON DELETE RESTRICT,
  CONSTRAINT fk_grades_sy FOREIGN KEY (sy_id) REFERENCES school_years (sy_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS grade_locks (
  lock_id       BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  mapping_id    BIGINT UNSIGNED NOT NULL,
  quarter       TINYINT UNSIGNED NOT NULL,
  status        ENUM('draft','submitted','returned','locked') NOT NULL DEFAULT 'draft',
  submitted_at  DATETIME NULL,
  submitted_by  BIGINT UNSIGNED NULL,
  locked_at     DATETIME NULL,
  locked_by     BIGINT UNSIGNED NULL,
  reason        VARCHAR(500) NULL,
  updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (lock_id),
  UNIQUE KEY uq_grade_locks (mapping_id, quarter),
  KEY ix_grade_locks_status (status),
  CONSTRAINT ck_grade_locks_quarter CHECK (quarter BETWEEN 1 AND 4),
  CONSTRAINT fk_gl_mapping FOREIGN KEY (mapping_id) REFERENCES section_subjects (mapping_id) ON DELETE RESTRICT,
  CONSTRAINT fk_gl_locked_by FOREIGN KEY (locked_by) REFERENCES users (user_id) ON DELETE RESTRICT,
  CONSTRAINT fk_gl_submitted_by FOREIGN KEY (submitted_by) REFERENCES users (user_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Source table: reviewers (+ proposed file_size, original_filename, archived_at, replaces_rev_id)
CREATE TABLE IF NOT EXISTS reviewers (
  rev_id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  subject_id         BIGINT UNSIGNED NOT NULL,
  quarter            TINYINT UNSIGNED NOT NULL,
  title              VARCHAR(200) NOT NULL,
  file_path          VARCHAR(500) NOT NULL,
  uploaded_by        BIGINT UNSIGNED NOT NULL,
  created_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  file_size          INT UNSIGNED NOT NULL DEFAULT 0,
  original_filename  VARCHAR(255) NULL,
  archived_at        DATETIME NULL,
  replaces_rev_id    BIGINT UNSIGNED NULL,
  PRIMARY KEY (rev_id),
  KEY ix_reviewers_lookup (subject_id, quarter, archived_at),
  KEY ix_reviewers_uploader (uploaded_by),
  KEY ix_reviewers_replaces (replaces_rev_id),
  CONSTRAINT ck_reviewers_quarter CHECK (quarter BETWEEN 1 AND 4),
  CONSTRAINT fk_reviewers_subject FOREIGN KEY (subject_id) REFERENCES subjects (subject_id) ON DELETE RESTRICT,
  CONSTRAINT fk_reviewers_uploader FOREIGN KEY (uploaded_by) REFERENCES users (user_id) ON DELETE RESTRICT,
  CONSTRAINT fk_reviewers_replaces FOREIGN KEY (replaces_rev_id) REFERENCES reviewers (rev_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Source table: reviewer_progress
CREATE TABLE IF NOT EXISTS reviewer_progress (
  prog_id       BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  learner_id    BIGINT UNSIGNED NOT NULL,
  rev_id        BIGINT UNSIGNED NOT NULL,
  is_completed  BOOLEAN NOT NULL DEFAULT FALSE,
  completed_at  DATETIME NULL,
  PRIMARY KEY (prog_id),
  UNIQUE KEY uq_progress (learner_id, rev_id),
  KEY ix_progress_rev (rev_id),
  CONSTRAINT fk_progress_learner FOREIGN KEY (learner_id) REFERENCES learners (learner_id) ON DELETE RESTRICT,
  CONSTRAINT fk_progress_reviewer FOREIGN KEY (rev_id) REFERENCES reviewers (rev_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_logs (
  audit_id     BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  actor_id     BIGINT UNSIGNED NULL,
  action       VARCHAR(60) NOT NULL,
  entity_type  VARCHAR(40) NOT NULL,
  entity_id    BIGINT UNSIGNED NULL,
  before_json  JSON NULL,
  after_json   JSON NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (audit_id),
  KEY ix_audit_entity (entity_type, entity_id),
  KEY ix_audit_actor (actor_id),
  KEY ix_audit_created (created_at),
  CONSTRAINT fk_audit_actor FOREIGN KEY (actor_id) REFERENCES users (user_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Supports login rate limiting (FR-01 / §9)
CREATE TABLE IF NOT EXISTS login_attempts (
  attempt_id    BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  identifier    VARCHAR(64) NOT NULL,
  ip_address    VARCHAR(45) NOT NULL,
  attempted_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (attempt_id),
  KEY ix_attempts_identifier (identifier, attempted_at),
  KEY ix_attempts_ip (ip_address, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
