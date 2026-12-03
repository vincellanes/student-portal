<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\App;
use App\Core\HttpException;
use App\Core\Validator;

/**
 * Grade encoding → submission → verification → lock/publish workflow (FR-06, FR-08).
 * Every write acquires the grade_locks row with SELECT … FOR UPDATE so that a lock
 * and a concurrent grade edit are serialized (acceptance test T17).
 */
final class GradeService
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

    /** @param mixed $q */
    public static function quarter($q): int
    {
        $i = Validator::toInt($q);
        if ($i === null || $i < 1 || $i > 4) {
            throw HttpException::invalid(['quarter' => 'Quarter must be 1 to 4.']);
        }
        return $i;
    }

    /** Lock row for (mapping, quarter), created as draft if missing, locked FOR UPDATE. Call inside a transaction. */
    private function lockRow(int $mappingId, int $quarter): array
    {
        $db = $this->app->db;
        $db->exec(
            'INSERT INTO grade_locks (mapping_id, quarter, status) VALUES (?, ?, "draft")
             ON DUPLICATE KEY UPDATE lock_id = lock_id',
            [$mappingId, $quarter]
        );
        return $db->one('SELECT * FROM grade_locks WHERE mapping_id = ? AND quarter = ? FOR UPDATE', [$mappingId, $quarter]);
    }

    /** Roster with ratings for one quarter. */
    public function rosterRatings(array $mapping, int $quarter): array
    {
        $col = 'q' . $quarter;   // whitelisted: quarter is validated 1..4
        return $this->app->db->all(
            "SELECT l.learner_id, l.lrn, l.first_name, l.last_name, g.$col AS rating
               FROM enrollments e
               JOIN learners l ON l.learner_id = e.learner_id
               LEFT JOIN quarterly_grades g ON g.learner_id = l.learner_id AND g.subject_id = ? AND g.sy_id = e.sy_id
              WHERE e.section_id = ? AND e.sy_id = ?
              ORDER BY l.last_name, l.first_name",
            [$mapping['subject_id'], $mapping['section_id'], $mapping['sy_id']]
        );
    }

    /** @param mixed $quarterIn */
    public function teacherRoster(array $u, int $mappingId, $quarterIn): array
    {
        $m = $this->access->teachingMapping($u, $mappingId);
        $q = self::quarter($quarterIn);
        $lock = $this->app->db->one('SELECT * FROM grade_locks WHERE mapping_id = ? AND quarter = ?', [$mappingId, $q]);
        $status = $lock['status'] ?? 'draft';
        return [
            'mapping' => $this->mappingSummary($m),
            'quarter' => $q,
            'status' => $status,
            'editable' => in_array($status, ['draft', 'returned'], true),
            'reason' => $lock['reason'] ?? null,
            'submitted_at' => iso_utc($lock['submitted_at'] ?? null),
            'locked_at' => iso_utc($lock['locked_at'] ?? null),
            'learners' => array_map(fn ($r) => [
                'learner_id' => (int) $r['learner_id'],
                'name' => $r['last_name'] . ', ' . $r['first_name'],
                'rating' => $r['rating'] === null ? null : (int) $r['rating'],
            ], $this->rosterRatings($m, $q)),
        ];
    }

    /**
     * Saves draft ratings for one quarter. Blank = NULL (allowed in drafts).
     * Rejects the whole batch (422) when any row is invalid; 409 when the quarter is not editable.
     */
    public function save(array $u, array $in): array
    {
        $v = new Validator($in);
        $mappingId = $v->id('mapping_id', true, 'Assignment');
        $v->throwIfInvalid();
        $q = self::quarter($in['quarter'] ?? null);
        $m = $this->access->teachingMapping($u, $mappingId);
        $rows = $in['grades'] ?? null;
        if (!is_array($rows) || !array_is_list($rows) || count($rows) > 500) {
            throw HttpException::invalid(['grades' => 'Grades must be a list of {learner_id, rating}.']);
        }

        $col = 'q' . $q;
        return $this->app->db->transaction(function ($db) use ($u, $m, $q, $col, $rows) {
            $lock = $this->lockRow((int) $m['mapping_id'], $q);
            if (!in_array($lock['status'], ['draft', 'returned'], true)) {
                throw HttpException::conflict($lock['status'] === 'locked'
                    ? 'This quarter is locked and published. Ask the adviser to reopen it for corrections.'
                    : 'This quarter has been submitted for verification and can no longer be edited.');
            }
            $roster = [];
            foreach ($this->rosterRatings($m, $q) as $r) {
                $roster[(int) $r['learner_id']] = $r['rating'] === null ? null : (int) $r['rating'];
            }

            $errors = [];
            $clean = [];
            foreach ($rows as $i => $row) {
                $lid = is_array($row) ? Validator::toInt($row['learner_id'] ?? null) : null;
                if ($lid === null || !array_key_exists($lid, $roster)) {
                    $errors["grades.$i"] = 'Learner is not enrolled in this section.';
                    continue;
                }
                $raw = $row['rating'] ?? null;
                if ($raw === null || $raw === '') {
                    $clean[$lid] = null;
                    continue;
                }
                $val = Validator::toInt($raw);
                if ($val === null || $val < 0 || $val > 100) {
                    $errors["grades.$lid"] = 'Rating must be a whole number from 0 to 100.';
                    continue;
                }
                $clean[$lid] = $val;
            }
            if ($errors) {
                throw HttpException::invalid($errors, 'Some ratings are invalid. Nothing was saved.');
            }

            $before = [];
            $after = [];
            foreach ($clean as $lid => $val) {
                if ($roster[$lid] === $val) {
                    continue;   // unchanged
                }
                $db->exec(
                    "INSERT INTO quarterly_grades (learner_id, subject_id, sy_id, $col) VALUES (?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE $col = ?",
                    [$lid, $m['subject_id'], $m['sy_id'], $val, $val]
                );
                // Derive final_rating here too (same formula as 002_grade_triggers.sql),
                // because hosts such as InfinityFree do not allow MySQL triggers.
                $db->exec(
                    'UPDATE quarterly_grades SET final_rating = CASE
                        WHEN q1 IS NOT NULL AND q2 IS NOT NULL AND q3 IS NOT NULL AND q4 IS NOT NULL
                        THEN ROUND((q1 + q2 + q3 + q4) / 4, 0) ELSE NULL END
                     WHERE learner_id = ? AND subject_id = ? AND sy_id = ?',
                    [$lid, $m['subject_id'], $m['sy_id']]
                );
                $before[$lid] = $roster[$lid];
                $after[$lid] = $val;
            }
            if ($after) {
                $this->audit->log((int) $u['user_id'], 'grades.save', 'grade_lock', (int) $lock['lock_id'],
                    ['quarter' => $q, 'ratings' => $before], ['quarter' => $q, 'ratings' => $after]);
            }
            return ['changed' => count($after), 'status' => $lock['status']];
        });
    }

    /** Teacher submits a complete quarter for adviser verification. */
    public function submit(array $u, array $in): array
    {
        $v = new Validator($in);
        $mappingId = $v->id('mapping_id', true, 'Assignment');
        $v->throwIfInvalid();
        $q = self::quarter($in['quarter'] ?? null);
        $m = $this->access->teachingMapping($u, $mappingId);

        return $this->app->db->transaction(function ($db) use ($u, $m, $q) {
            $lock = $this->lockRow((int) $m['mapping_id'], $q);
            if (!in_array($lock['status'], ['draft', 'returned'], true)) {
                throw HttpException::conflict('This quarter has already been submitted or published.');
            }
            $ratings = $this->rosterRatings($m, $q);
            if (!$ratings) {
                throw HttpException::invalid([], 'There are no enrolled learners in this section.');
            }
            $missing = count(array_filter($ratings, fn ($r) => $r['rating'] === null));
            if ($missing > 0) {
                throw HttpException::invalid([], "$missing learner(s) still have no rating. Complete and save all ratings before submitting.");
            }
            $db->exec(
                'UPDATE grade_locks SET status = "submitted", submitted_at = UTC_TIMESTAMP(), submitted_by = ?, reason = NULL WHERE lock_id = ?',
                [$u['user_id'], $lock['lock_id']]
            );
            $after = $db->one('SELECT * FROM grade_locks WHERE lock_id = ?', [$lock['lock_id']]);
            $this->audit->log((int) $u['user_id'], 'grades.submit', 'grade_lock', (int) $lock['lock_id'], $lock, $after);
            return ['lock_id' => (int) $lock['lock_id'], 'status' => 'submitted'];
        });
    }

    public function lockDetail(array $u, int $lockId): array
    {
        $lock = $this->app->db->one('SELECT * FROM grade_locks WHERE lock_id = ?', [$lockId]);
        if (!$lock) {
            throw HttpException::notFound('Submission not found.');
        }
        $m = $this->access->verifiableMapping($u, (int) $lock['mapping_id']);
        $ratings = $this->rosterRatings($m, (int) $lock['quarter']);
        return [
            'lock_id' => (int) $lock['lock_id'],
            'status' => $lock['status'],
            'quarter' => (int) $lock['quarter'],
            'reason' => $lock['reason'],
            'submitted_at' => iso_utc($lock['submitted_at']),
            'locked_at' => iso_utc($lock['locked_at']),
            'mapping' => $this->mappingSummary($m),
            'learners' => array_map(fn ($r) => [
                'name' => $r['last_name'] . ', ' . $r['first_name'],
                'rating' => $r['rating'] === null ? null : (int) $r['rating'],
            ], $ratings),
        ];
    }

    /** Adviser/admin decision: approve (lock & publish atomically), return with reason, or reopen with reason. */
    public function decide(array $u, int $lockId, array $in): array
    {
        $v = new Validator($in);
        $action = $v->in('action', ['approve', 'return', 'reopen'], 'Action');
        $reason = in_array($action, ['return', 'reopen'], true) ? $v->string('reason', 3, 500, true, 'Reason') : null;
        $v->throwIfInvalid();

        $lockPeek = $this->app->db->one('SELECT mapping_id FROM grade_locks WHERE lock_id = ?', [$lockId]);
        if (!$lockPeek) {
            throw HttpException::notFound('Submission not found.');
        }
        $m = $this->access->verifiableMapping($u, (int) $lockPeek['mapping_id']);

        return $this->app->db->transaction(function ($db) use ($u, $lockId, $action, $reason, $m) {
            $lock = $db->one('SELECT * FROM grade_locks WHERE lock_id = ? FOR UPDATE', [$lockId]);
            $uid = (int) $u['user_id'];
            switch ($action) {
                case 'approve':
                    if ($lock['status'] !== 'submitted') {
                        throw HttpException::conflict('Only submitted quarters can be approved.');
                    }
                    $missing = count(array_filter($this->rosterRatings($m, (int) $lock['quarter']), fn ($r) => $r['rating'] === null));
                    if ($missing) {
                        throw HttpException::conflict("$missing learner(s) have no rating; return the submission to the teacher.");
                    }
                    $db->exec('UPDATE grade_locks SET status = "locked", locked_at = UTC_TIMESTAMP(), locked_by = ?, reason = NULL WHERE lock_id = ?', [$uid, $lockId]);
                    $auditAction = 'grades.lock_publish';
                    break;
                case 'return':
                    if ($lock['status'] !== 'submitted') {
                        throw HttpException::conflict('Only submitted quarters can be returned.');
                    }
                    $db->exec('UPDATE grade_locks SET status = "returned", reason = ? WHERE lock_id = ?', [$reason, $lockId]);
                    $auditAction = 'grades.return';
                    break;
                default: // reopen
                    if ($lock['status'] !== 'locked') {
                        throw HttpException::conflict('Only published quarters can be reopened.');
                    }
                    $db->exec('UPDATE grade_locks SET status = "returned", reason = ?, locked_at = NULL, locked_by = NULL WHERE lock_id = ?', ['Reopened for correction: ' . $reason, $lockId]);
                    $auditAction = 'grades.reopen';
            }
            $after = $db->one('SELECT * FROM grade_locks WHERE lock_id = ?', [$lockId]);
            $this->audit->log($uid, $auditAction, 'grade_lock', $lockId, $lock, $after + ['decision_reason' => $reason]);
            return ['lock_id' => $lockId, 'status' => $after['status'], 'reason' => $after['reason']];
        });
    }

    private function mappingSummary(array $m): array
    {
        return [
            'mapping_id' => (int) $m['mapping_id'],
            'section' => 'Grade ' . $m['grade_level'] . ' – ' . $m['section_name'],
            'subject' => $m['subject_name'],
            'school_year' => $m['sy_label'],
        ];
    }
}
