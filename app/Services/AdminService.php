<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\App;
use App\Core\HttpException;
use App\Core\Validator;

/**
 * Business rules for roster, school-year, section, subject, mapping and account administration.
 * Every method receives the acting user and enforces scope on the server.
 */
final class AdminService
{
    private AccessService $access;
    private AuditService $audit;

    private App $app;

    public function __construct(App $app)
    {
        $this->app = $app;
        $this->access = new AccessService($app);
        $this->audit = new AuditService($app);
    }

    private function requireAdmin(array $u): void
    {
        if (!AccessService::isAdmin($u)) {
            throw HttpException::forbidden('Only the ICT administrator can perform this action.');
        }
    }

    // ---------------------------------------------------------------- School years

    public function createSchoolYear(array $u, array $in): array
    {
        $this->requireAdmin($u);
        $v = new Validator($in);
        $label = $v->string('label', 9, 9, true, 'Label');
        if ($label !== null && !preg_match('/^(\d{4})-(\d{4})$/', $label, $m)) {
            $v->errors['label'] = 'Use the format YYYY-YYYY, e.g. 2026-2027.';
        } elseif ($label !== null && (int) $m[2] !== (int) $m[1] + 1) {
            $v->errors['label'] = 'The second year must follow the first (e.g. 2026-2027).';
        }
        $start = $v->date('starts_on', 'Start date');
        $end = $v->date('ends_on', 'End date');
        if ($start && $end && $end <= $start) {
            $v->errors['ends_on'] = 'End date must be after the start date.';
        }
        $v->throwIfInvalid();
        $active = !empty($in['is_active']);

        return $this->app->db->transaction(function ($db) use ($u, $label, $start, $end, $active) {
            if ($active) {
                $db->exec('UPDATE school_years SET is_active = 0');
            }
            $id = $db->insert('INSERT INTO school_years (label, starts_on, ends_on, is_active) VALUES (?, ?, ?, ?)', [$label, $start, $end, $active ? 1 : 0]);
            $row = $db->one('SELECT * FROM school_years WHERE sy_id = ?', [$id]);
            $this->audit->log((int) $u['user_id'], 'school_year.create', 'school_year', $id, null, $row);
            return $row;
        });
    }

    public function updateSchoolYear(array $u, int $id, array $in): array
    {
        $this->requireAdmin($u);
        return $this->app->db->transaction(function ($db) use ($u, $id, $in) {
            $before = $db->one('SELECT * FROM school_years WHERE sy_id = ? FOR UPDATE', [$id]);
            if (!$before) {
                throw HttpException::notFound('School year not found.');
            }
            $v = new Validator($in);
            $start = array_key_exists('starts_on', $in) ? $v->date('starts_on', 'Start date') : $before['starts_on'];
            $end = array_key_exists('ends_on', $in) ? $v->date('ends_on', 'End date') : $before['ends_on'];
            if ($start && $end && $end <= $start) {
                $v->errors['ends_on'] = 'End date must be after the start date.';
            }
            $v->throwIfInvalid();
            if (!empty($in['is_active'])) {
                $db->exec('UPDATE school_years SET is_active = 0 WHERE sy_id <> ?', [$id]);
                $db->exec('UPDATE school_years SET is_active = 1 WHERE sy_id = ?', [$id]);
            }
            $db->exec('UPDATE school_years SET starts_on = ?, ends_on = ? WHERE sy_id = ?', [$start, $end, $id]);
            $after = $db->one('SELECT * FROM school_years WHERE sy_id = ?', [$id]);
            $this->audit->log((int) $u['user_id'], 'school_year.update', 'school_year', $id, $before, $after);
            return $after;
        });
    }

    // ---------------------------------------------------------------- Sections

    private function validateAdviser(?int $adviserId, Validator $v): void
    {
        if ($adviserId === null) {
            return;
        }
        $ok = $this->app->db->value('SELECT 1 FROM users WHERE user_id = ? AND role = "adviser" AND is_active = 1', [$adviserId]);
        if (!$ok) {
            $v->errors['adviser_id'] = 'Choose an active class adviser account.';
        }
    }

    public function createSection(array $u, array $in): array
    {
        $this->requireAdmin($u);
        $v = new Validator($in);
        $syId = $v->id('sy_id', true, 'School year');
        $grade = $v->int('grade_level', 7, 12, true, 'Grade level');
        $name = $v->string('name', 1, 80, true, 'Section name');
        $adviser = $v->id('adviser_id', false, 'Adviser');
        if ($syId && !$this->app->db->value('SELECT 1 FROM school_years WHERE sy_id = ?', [$syId])) {
            $v->errors['sy_id'] = 'School year not found.';
        }
        $this->validateAdviser($adviser, $v);
        $v->throwIfInvalid();
        if ($this->app->db->value('SELECT 1 FROM sections WHERE sy_id = ? AND grade_level = ? AND name = ?', [$syId, $grade, $name])) {
            throw HttpException::invalid(['name' => 'This section already exists for the grade level and school year.']);
        }
        $id = $this->app->db->insert('INSERT INTO sections (sy_id, grade_level, name, adviser_id) VALUES (?, ?, ?, ?)', [$syId, $grade, $name, $adviser]);
        $row = $this->app->db->one('SELECT * FROM sections WHERE section_id = ?', [$id]);
        $this->audit->log((int) $u['user_id'], 'section.create', 'section', $id, null, $row);
        return $row;
    }

    public function updateSection(array $u, int $id, array $in): array
    {
        $this->requireAdmin($u);
        $before = $this->app->db->one('SELECT * FROM sections WHERE section_id = ?', [$id]);
        if (!$before) {
            throw HttpException::notFound('Section not found.');
        }
        $v = new Validator($in);
        $name = array_key_exists('name', $in) ? $v->string('name', 1, 80, true, 'Section name') : $before['name'];
        $adviser = array_key_exists('adviser_id', $in) ? $v->id('adviser_id', false, 'Adviser') : ($before['adviser_id'] === null ? null : (int) $before['adviser_id']);
        $this->validateAdviser($adviser, $v);
        $v->throwIfInvalid();
        $this->app->db->exec('UPDATE sections SET name = ?, adviser_id = ? WHERE section_id = ?', [$name, $adviser, $id]);
        $after = $this->app->db->one('SELECT * FROM sections WHERE section_id = ?', [$id]);
        $this->audit->log((int) $u['user_id'], 'section.update', 'section', $id, $before, $after);
        return $after;
    }

    // ---------------------------------------------------------------- Subjects

    public function createSubject(array $u, array $in): array
    {
        $this->requireAdmin($u);
        $v = new Validator($in);
        $code = $v->string('subject_code', 2, 20, true, 'Subject code');
        $name = $v->string('subject_name', 2, 120, true, 'Subject name');
        if ($code !== null) {
            $code = strtoupper($code);
            if (!preg_match('/^[A-Z0-9-]{2,20}$/', $code)) {
                $v->errors['subject_code'] = 'Use 2–20 letters, digits or dashes.';
            } elseif ($this->app->db->value('SELECT 1 FROM subjects WHERE subject_code = ?', [$code])) {
                $v->errors['subject_code'] = 'This subject code already exists.';
            }
        }
        $v->throwIfInvalid();
        $id = $this->app->db->insert('INSERT INTO subjects (subject_code, subject_name) VALUES (?, ?)', [$code, $name]);
        $row = $this->app->db->one('SELECT * FROM subjects WHERE subject_id = ?', [$id]);
        $this->audit->log((int) $u['user_id'], 'subject.create', 'subject', $id, null, $row);
        return $row;
    }

    public function updateSubject(array $u, int $id, array $in): array
    {
        $this->requireAdmin($u);
        $before = $this->app->db->one('SELECT * FROM subjects WHERE subject_id = ?', [$id]);
        if (!$before) {
            throw HttpException::notFound('Subject not found.');
        }
        $v = new Validator($in);
        $name = $v->string('subject_name', 2, 120, true, 'Subject name');
        $v->throwIfInvalid();
        $this->app->db->exec('UPDATE subjects SET subject_name = ? WHERE subject_id = ?', [$name, $id]);
        $after = $this->app->db->one('SELECT * FROM subjects WHERE subject_id = ?', [$id]);
        $this->audit->log((int) $u['user_id'], 'subject.update', 'subject', $id, $before, $after);
        return $after;
    }

    // ---------------------------------------------------------------- Mappings (section_subjects)

    private function validateTeacher(?int $teacherId, Validator $v): void
    {
        if ($teacherId === null) {
            return;
        }
        $ok = $this->app->db->value('SELECT 1 FROM users WHERE user_id = ? AND role IN ("teacher","adviser") AND is_active = 1', [$teacherId]);
        if (!$ok) {
            $v->errors['teacher_id'] = 'Choose an active teacher or adviser account.';
        }
    }

    public function createMapping(array $u, array $in): array
    {
        $v = new Validator($in);
        $sectionId = $v->id('section_id', true, 'Section');
        $subjectId = $v->id('subject_id', true, 'Subject');
        $teacherId = $v->id('teacher_id', false, 'Teacher');
        $v->throwIfInvalid();
        $this->access->manageableSection($u, $sectionId);
        if (!$this->app->db->value('SELECT 1 FROM subjects WHERE subject_id = ?', [$subjectId])) {
            $v->errors['subject_id'] = 'Subject not found.';
        }
        $this->validateTeacher($teacherId, $v);
        $v->throwIfInvalid();
        if ($this->app->db->value('SELECT 1 FROM section_subjects WHERE section_id = ? AND subject_id = ?', [$sectionId, $subjectId])) {
            throw HttpException::invalid(['subject_id' => 'This subject is already mapped to the section.']);
        }
        $id = $this->app->db->insert('INSERT INTO section_subjects (section_id, subject_id, teacher_id) VALUES (?, ?, ?)', [$sectionId, $subjectId, $teacherId]);
        $row = $this->app->db->one('SELECT * FROM section_subjects WHERE mapping_id = ?', [$id]);
        $this->audit->log((int) $u['user_id'], 'mapping.create', 'section_subject', $id, null, $row);
        return $row;
    }

    public function updateMapping(array $u, int $id, array $in): array
    {
        $m = $this->access->mapping($id);
        $this->access->manageableSection($u, (int) $m['section_id']);
        $v = new Validator($in);
        $teacherId = $v->id('teacher_id', false, 'Teacher');
        $this->validateTeacher($teacherId, $v);
        $v->throwIfInvalid();
        $before = $this->app->db->one('SELECT * FROM section_subjects WHERE mapping_id = ?', [$id]);
        $this->app->db->exec('UPDATE section_subjects SET teacher_id = ? WHERE mapping_id = ?', [$teacherId, $id]);
        $after = $this->app->db->one('SELECT * FROM section_subjects WHERE mapping_id = ?', [$id]);
        $this->audit->log((int) $u['user_id'], 'mapping.update', 'section_subject', $id, $before, $after);
        return $after;
    }

    public function removeMapping(array $u, int $id): void
    {
        $m = $this->access->mapping($id);
        $this->access->manageableSection($u, (int) $m['section_id']);
        $this->app->db->transaction(function ($db) use ($u, $id, $m) {
            if ($db->value('SELECT 1 FROM grade_locks WHERE mapping_id = ? LIMIT 1', [$id])) {
                throw HttpException::conflict('This subject already has grade records for the section. Reassign the teacher instead of removing it.');
            }
            $hasGrades = $db->value(
                'SELECT 1 FROM quarterly_grades g JOIN enrollments e ON e.learner_id = g.learner_id AND e.sy_id = g.sy_id
                  WHERE e.section_id = ? AND g.subject_id = ? LIMIT 1',
                [$m['section_id'], $m['subject_id']]
            );
            if ($hasGrades) {
                throw HttpException::conflict('Learners in this section already have ratings for this subject. It cannot be removed.');
            }
            $before = $db->one('SELECT * FROM section_subjects WHERE mapping_id = ?', [$id]);
            $db->exec('DELETE FROM section_subjects WHERE mapping_id = ?', [$id]);
            $this->audit->log((int) $u['user_id'], 'mapping.remove', 'section_subject', $id, $before, null);
        });
    }

    // ---------------------------------------------------------------- Enrollments (rosters)

    public function enroll(array $u, array $in): array
    {
        $v = new Validator($in);
        $sectionId = $v->id('section_id', true, 'Section');
        $lrn = $v->string('lrn', 12, 12, true, 'LRN');
        if ($lrn !== null && !ctype_digit($lrn)) {
            $v->errors['lrn'] = 'LRN must be exactly 12 digits.';
        }
        $v->throwIfInvalid();
        $section = $this->access->manageableSection($u, $sectionId);

        return $this->app->db->transaction(function ($db) use ($u, $section, $lrn) {
            $learner = $db->one('SELECT l.learner_id, u.is_active FROM learners l JOIN users u ON u.user_id = l.user_id WHERE l.lrn = ?', [$lrn]);
            if (!$learner) {
                throw HttpException::invalid(['lrn' => 'No learner account has this LRN. Ask the ICT administrator to create it.']);
            }
            $existing = $db->one(
                'SELECT e.enrollment_id, s.grade_level, s.name FROM enrollments e JOIN sections s ON s.section_id = e.section_id
                  WHERE e.learner_id = ? AND e.sy_id = ? FOR UPDATE',
                [$learner['learner_id'], $section['sy_id']]
            );
            if ($existing) {
                throw HttpException::invalid(['lrn' => sprintf('This learner is already enrolled in Grade %d – %s for this school year.', $existing['grade_level'], $existing['name'])]);
            }
            $id = $db->insert('INSERT INTO enrollments (learner_id, section_id, sy_id) VALUES (?, ?, ?)', [$learner['learner_id'], $section['section_id'], $section['sy_id']]);
            $row = $db->one('SELECT * FROM enrollments WHERE enrollment_id = ?', [$id]);
            $this->audit->log((int) $u['user_id'], 'roster.enroll', 'enrollment', $id, null, $row);
            return $row;
        });
    }

    public function unenroll(array $u, int $enrollmentId): void
    {
        $e = $this->app->db->one('SELECT * FROM enrollments WHERE enrollment_id = ?', [$enrollmentId]);
        if (!$e) {
            throw HttpException::notFound('Enrollment not found.');
        }
        $this->access->manageableSection($u, (int) $e['section_id']);
        $this->app->db->transaction(function ($db) use ($u, $e) {
            if ($db->value('SELECT 1 FROM quarterly_grades WHERE learner_id = ? AND sy_id = ? LIMIT 1', [$e['learner_id'], $e['sy_id']])) {
                throw HttpException::conflict('This learner already has grade records for the school year; academic history cannot be removed.');
            }
            $db->exec('DELETE FROM enrollments WHERE enrollment_id = ?', [$e['enrollment_id']]);
            $this->audit->log((int) $u['user_id'], 'roster.unenroll', 'enrollment', (int) $e['enrollment_id'], $e, null);
        });
    }

    // ---------------------------------------------------------------- Accounts

    /** @return array{user:array,temporary_password:string} */
    public function createUser(array $u, array $in): array
    {
        $this->requireAdmin($u);
        $v = new Validator($in);
        $role = $v->in('role', ['learner', 'teacher', 'adviser', 'admin'], 'Role');
        $first = $v->string('first_name', 1, 80, true, 'First name');
        $last = $v->string('last_name', 1, 80, true, 'Last name');
        $username = null;
        $lrn = null;
        if ($role === 'learner') {
            $lrn = $v->string('lrn', 12, 12, true, 'LRN');
            if ($lrn !== null && !ctype_digit($lrn)) {
                $v->errors['lrn'] = 'LRN must be exactly 12 digits.';
            } elseif ($lrn !== null && $this->app->db->value('SELECT 1 FROM learners WHERE lrn = ?', [$lrn])) {
                $v->errors['lrn'] = 'A learner with this LRN already exists.';
            }
            $username = $lrn;
        } elseif ($role !== null) {
            $username = $v->string('username', 3, 64, true, 'Username');
            if ($username !== null) {
                $username = strtolower($username);
                if (!preg_match('/^[a-z][a-z0-9._-]{2,63}$/', $username)) {
                    $v->errors['username'] = 'Use 3–64 letters, digits, dots, dashes or underscores, starting with a letter.';
                } elseif ($this->app->db->value('SELECT 1 FROM users WHERE username = ?', [$username])) {
                    $v->errors['username'] = 'This username is already taken.';
                }
            }
        }
        $sectionId = $role === 'learner' ? $v->id('section_id', false, 'Section') : null;
        $v->throwIfInvalid();

        $temp = AuthService::temporaryPassword();
        return $this->app->db->transaction(function ($db) use ($u, $role, $first, $last, $username, $lrn, $sectionId, $temp) {
            $uid = $db->insert(
                'INSERT INTO users (username, password_hash, role, first_name, last_name, is_active, must_change_password) VALUES (?, ?, ?, ?, ?, 1, 1)',
                [$username, AuthService::hash($temp), $role, $first, $last]
            );
            $after = ['user_id' => $uid, 'username' => $role === 'learner' ? mask_lrn((string) $lrn) : $username, 'role' => $role, 'first_name' => $first, 'last_name' => $last];
            if ($role === 'learner') {
                $lid = $db->insert('INSERT INTO learners (user_id, lrn, first_name, last_name) VALUES (?, ?, ?, ?)', [$uid, $lrn, $first, $last]);
                $after['learner_id'] = $lid;
                if ($sectionId) {
                    $section = $this->access->manageableSection($u, $sectionId);
                    $db->insert('INSERT INTO enrollments (learner_id, section_id, sy_id) VALUES (?, ?, ?)', [$lid, $sectionId, $section['sy_id']]);
                    $after['section_id'] = $sectionId;
                }
            }
            $this->audit->log((int) $u['user_id'], 'user.create', 'user', $uid, null, $after);
            return ['user' => $after, 'temporary_password' => $temp];
        });
    }

    public function updateUser(array $u, int $id, array $in): array
    {
        $this->requireAdmin($u);
        $before = $this->app->db->one('SELECT user_id, username, role, first_name, last_name, is_active FROM users WHERE user_id = ?', [$id]);
        if (!$before) {
            throw HttpException::notFound('Account not found.');
        }
        $v = new Validator($in);
        $first = array_key_exists('first_name', $in) ? $v->string('first_name', 1, 80, true, 'First name') : $before['first_name'];
        $last = array_key_exists('last_name', $in) ? $v->string('last_name', 1, 80, true, 'Last name') : $before['last_name'];
        $active = array_key_exists('is_active', $in) ? (bool) filter_var($in['is_active'], FILTER_VALIDATE_BOOLEAN) : (bool) $before['is_active'];
        $v->throwIfInvalid();
        if (!$active && $id === (int) $u['user_id']) {
            throw HttpException::conflict('You cannot deactivate your own account.');
        }
        if (!$active && $before['role'] === 'admin'
            && (int) $this->app->db->value('SELECT COUNT(*) FROM users WHERE role = "admin" AND is_active = 1 AND user_id <> ?', [$id]) === 0) {
            throw HttpException::conflict('At least one active administrator is required.');
        }
        $this->app->db->transaction(function ($db) use ($id, $first, $last, $active, $before) {
            $db->exec('UPDATE users SET first_name = ?, last_name = ?, is_active = ? WHERE user_id = ?', [$first, $last, $active ? 1 : 0, $id]);
            if ($before['role'] === 'learner') {
                $db->exec('UPDATE learners SET first_name = ?, last_name = ? WHERE user_id = ?', [$first, $last, $id]);
            }
        });
        $after = $this->app->db->one('SELECT user_id, username, role, first_name, last_name, is_active FROM users WHERE user_id = ?', [$id]);
        if ($before['role'] === 'learner') {
            $before['username'] = mask_lrn($before['username']);
            $after['username'] = mask_lrn($after['username']);
        }
        $this->audit->log((int) $u['user_id'], 'user.update', 'user', $id, $before, $after);
        return $after;
    }

    /** Staff-assisted reset: admin for any account; adviser for learners in their sections. */
    public function resetPassword(array $u, int $id): string
    {
        $target = $this->app->db->one('SELECT u.user_id, u.role, l.learner_id FROM users u LEFT JOIN learners l ON l.user_id = u.user_id WHERE u.user_id = ?', [$id]);
        if (!$target) {
            throw HttpException::notFound('Account not found.');
        }
        if (!AccessService::isAdmin($u)) {
            $inScope = $target['role'] === 'learner' && $u['role'] === 'adviser' && $this->app->db->value(
                'SELECT 1 FROM enrollments e JOIN sections s ON s.section_id = e.section_id JOIN school_years sy ON sy.sy_id = e.sy_id AND sy.is_active = 1
                  WHERE e.learner_id = ? AND s.adviser_id = ?',
                [$target['learner_id'], $u['user_id']]
            );
            if (!$inScope) {
                throw HttpException::forbidden('You can only reset passwords for learners in your advisory section.');
            }
        }
        $temp = AuthService::temporaryPassword();
        $this->app->db->exec('UPDATE users SET password_hash = ?, must_change_password = 1 WHERE user_id = ?', [AuthService::hash($temp), $id]);
        $this->app->db->exec('DELETE FROM login_attempts WHERE identifier = (SELECT username FROM users WHERE user_id = ?)', [$id]);
        $this->audit->log((int) $u['user_id'], 'user.password_reset', 'user', $id, null, ['must_change_password' => true]);
        return $temp;
    }
}
