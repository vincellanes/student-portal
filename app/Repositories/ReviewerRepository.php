<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class ReviewerRepository
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    public function find(int $revId): ?array
    {
        return $this->db->one(
            'SELECT r.*, s.subject_name, s.subject_code FROM reviewers r JOIN subjects s ON s.subject_id = r.subject_id WHERE r.rev_id = ?',
            [$revId]
        );
    }

    /**
     * Active reviewers in the given subjects with the learner's completion state.
     * @param int[] $subjectIds
     */
    public function forLearner(int $learnerId, array $subjectIds, array $filters): array
    {
        if (!$subjectIds) {
            return [];
        }
        $in = implode(',', array_fill(0, count($subjectIds), '?'));
        $where = ["r.archived_at IS NULL", "r.subject_id IN ($in)"];
        $args = [$learnerId, ...$subjectIds];
        if (!empty($filters['subject_id'])) {
            $where[] = 'r.subject_id = ?';
            $args[] = $filters['subject_id'];
        }
        if (!empty($filters['quarter'])) {
            $where[] = 'r.quarter = ?';
            $args[] = $filters['quarter'];
        }
        if (($filters['q'] ?? '') !== '') {
            $where[] = 'r.title LIKE ?';
            $args[] = '%' . addcslashes($filters['q'], '%_\\') . '%';
        }
        if (($filters['completion'] ?? 'all') === 'completed') {
            $where[] = 'p.is_completed = 1';
        } elseif (($filters['completion'] ?? 'all') === 'pending') {
            $where[] = '(p.is_completed IS NULL OR p.is_completed = 0)';
        }
        return $this->db->all(
            'SELECT r.rev_id, r.title, r.quarter, r.file_size, r.created_at, r.subject_id, s.subject_name, s.subject_code,
                    COALESCE(p.is_completed, 0) AS is_completed, p.completed_at
               FROM reviewers r
               JOIN subjects s ON s.subject_id = r.subject_id
               LEFT JOIN reviewer_progress p ON p.rev_id = r.rev_id AND p.learner_id = ?
              WHERE ' . implode(' AND ', $where) . '
              ORDER BY s.subject_name, r.quarter, r.title',
            $args
        );
    }

    /** Overall active totals for the learner (archived resources excluded). */
    public function learnerCounts(int $learnerId, array $subjectIds): array
    {
        if (!$subjectIds) {
            return ['completed' => 0, 'total' => 0];
        }
        $in = implode(',', array_fill(0, count($subjectIds), '?'));
        $row = $this->db->one(
            "SELECT COUNT(*) AS total, COALESCE(SUM(p.is_completed), 0) AS completed
               FROM reviewers r LEFT JOIN reviewer_progress p ON p.rev_id = r.rev_id AND p.learner_id = ?
              WHERE r.archived_at IS NULL AND r.subject_id IN ($in)",
            [$learnerId, ...$subjectIds]
        );
        return ['completed' => (int) $row['completed'], 'total' => (int) $row['total']];
    }

    /** Reviewers for the management page (own uploads, or all for admin). */
    public function forManager(?int $uploaderId, array $filters): array
    {
        $where = ['1=1'];
        $args = [];
        if ($uploaderId !== null) {
            $where[] = 'r.uploaded_by = ?';
            $args[] = $uploaderId;
        }
        if (!empty($filters['subject_id'])) {
            $where[] = 'r.subject_id = ?';
            $args[] = $filters['subject_id'];
        }
        if (!empty($filters['quarter'])) {
            $where[] = 'r.quarter = ?';
            $args[] = $filters['quarter'];
        }
        $where[] = ($filters['status'] ?? 'active') === 'archived' ? 'r.archived_at IS NOT NULL' : 'r.archived_at IS NULL';
        return $this->db->all(
            "SELECT r.*, s.subject_name, CONCAT(u.first_name, ' ', u.last_name) AS uploader_name,
                    (SELECT COUNT(*) FROM reviewer_progress p WHERE p.rev_id = r.rev_id AND p.is_completed = 1) AS completions
               FROM reviewers r
               JOIN subjects s ON s.subject_id = r.subject_id
               JOIN users u ON u.user_id = r.uploaded_by
              WHERE " . implode(' AND ', $where) . '
              ORDER BY r.created_at DESC, r.rev_id DESC',
            $args
        );
    }
}
