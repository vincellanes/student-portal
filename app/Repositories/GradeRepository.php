<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class GradeRepository
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /** School years in which the learner is enrolled, newest first, with section info. */
    public function enrollments(int $learnerId): array
    {
        return $this->db->all(
            'SELECT e.sy_id, sy.label, sy.is_active, s.section_id, s.grade_level, s.name AS section_name,
                    CONCAT(a.first_name, " ", a.last_name) AS adviser_name
               FROM enrollments e
               JOIN school_years sy ON sy.sy_id = e.sy_id
               JOIN sections s ON s.section_id = e.section_id
               LEFT JOIN users a ON a.user_id = s.adviser_id
              WHERE e.learner_id = ?
              ORDER BY sy.starts_on DESC',
            [$learnerId]
        );
    }

    /**
     * Raw rows for every learning area mapped to the learner's section in a school year,
     * plus the set of PUBLISHED (locked) quarters per mapping.
     */
    public function sectionSubjectGrades(int $learnerId, int $sectionId, int $syId): array
    {
        $rows = $this->db->all(
            'SELECT ss.mapping_id, sub.subject_id, sub.subject_code, sub.subject_name,
                    g.q1, g.q2, g.q3, g.q4, g.final_rating
               FROM section_subjects ss
               JOIN subjects sub ON sub.subject_id = ss.subject_id
               LEFT JOIN quarterly_grades g ON g.learner_id = ? AND g.subject_id = ss.subject_id AND g.sy_id = ?
              WHERE ss.section_id = ?
              ORDER BY sub.subject_name',
            [$learnerId, $syId, $sectionId]
        );
        $locked = [];
        if ($rows) {
            $ids = array_column($rows, 'mapping_id');
            $in = implode(',', array_fill(0, count($ids), '?'));
            foreach ($this->db->all("SELECT mapping_id, quarter FROM grade_locks WHERE status = 'locked' AND mapping_id IN ($in)", $ids) as $l) {
                $locked[(int) $l['mapping_id']][(int) $l['quarter']] = true;
            }
        }
        return [$rows, $locked];
    }
}
