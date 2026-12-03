<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Services\AccessService;

/** Read queries for school years, sections, subjects, mappings and rosters. */
final class SchoolRepository
{
    private Database $db;
    private AccessService $access;

    public function __construct(Database $db, AccessService $access)
    {
        $this->db = $db;
        $this->access = $access;
    }

    public function schoolYears(): array
    {
        return $this->db->all('SELECT * FROM school_years ORDER BY starts_on DESC');
    }

    public function schoolYear(int $id): ?array
    {
        return $this->db->one('SELECT * FROM school_years WHERE sy_id = ?', [$id]);
    }

    /** Sections within the user's managed scope for a school year. */
    public function sectionsInScope(array $u, int $syId): array
    {
        [$where, $params] = $this->access->sectionScopeSql($u, 's');
        return $this->db->all(
            "SELECT s.*, CONCAT(a.first_name, ' ', a.last_name) AS adviser_name,
                    (SELECT COUNT(*) FROM enrollments e WHERE e.section_id = s.section_id) AS learner_count,
                    (SELECT COUNT(*) FROM section_subjects ss WHERE ss.section_id = s.section_id) AS subject_count
               FROM sections s LEFT JOIN users a ON a.user_id = s.adviser_id
              WHERE s.sy_id = ? AND $where
              ORDER BY s.grade_level, s.name",
            [$syId, ...$params]
        );
    }

    public function roster(int $sectionId): array
    {
        return $this->db->all(
            'SELECT e.enrollment_id, l.learner_id, l.lrn, l.first_name, l.last_name, u.is_active, u.user_id,
                    (SELECT COUNT(*) FROM quarterly_grades g WHERE g.learner_id = l.learner_id AND g.sy_id = e.sy_id) AS grade_rows
               FROM enrollments e
               JOIN learners l ON l.learner_id = e.learner_id
               JOIN users u ON u.user_id = l.user_id
              WHERE e.section_id = ?
              ORDER BY l.last_name, l.first_name',
            [$sectionId]
        );
    }

    public function subjects(): array
    {
        return $this->db->all('SELECT * FROM subjects ORDER BY subject_name');
    }

    public function mappingsForSection(int $sectionId): array
    {
        return $this->db->all(
            "SELECT ss.mapping_id, ss.subject_id, ss.teacher_id, sub.subject_code, sub.subject_name,
                    CONCAT(t.first_name, ' ', t.last_name) AS teacher_name,
                    (SELECT COUNT(*) FROM grade_locks gl WHERE gl.mapping_id = ss.mapping_id) AS lock_rows
               FROM section_subjects ss
               JOIN subjects sub ON sub.subject_id = ss.subject_id
               LEFT JOIN users t ON t.user_id = ss.teacher_id
              WHERE ss.section_id = ?
              ORDER BY sub.subject_name",
            [$sectionId]
        );
    }

    /** Active staff who can be assigned as teachers or advisers. */
    public function staff(array $roles): array
    {
        $in = implode(',', array_fill(0, count($roles), '?'));
        return $this->db->all(
            "SELECT user_id, username, role, first_name, last_name FROM users
              WHERE is_active = 1 AND role IN ($in) ORDER BY last_name, first_name",
            $roles
        );
    }

    /** Resolve the selected school year (query param, else active, else latest). */
    public function pickSchoolYear(?string $requested): ?array
    {
        if ($requested !== null && ctype_digit($requested)) {
            $sy = $this->schoolYear((int) $requested);
            if ($sy) {
                return $sy;
            }
        }
        return $this->access->activeSchoolYear() ?? ($this->schoolYears()[0] ?? null);
    }
}
