<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\App;
use App\Core\HttpException;

/**
 * Server-side authorization scopes (SPECS §3). Deny by default.
 *  - admin   (ICT administrator): accounts, global configuration, all sections.
 *  - adviser : sections where sections.adviser_id = user (may also teach mapped subjects).
 *  - teacher : section_subjects rows where teacher_id = user.
 *  - learner : own records only, identity taken from the session.
 */
final class AccessService
{
    private App $app;

    public function __construct(App $app)
    {
        $this->app = $app;
    }

    public static function isAdmin(array $u): bool
    {
        return $u['role'] === 'admin';
    }

    public static function canTeach(array $u): bool
    {
        return in_array($u['role'], ['teacher', 'adviser'], true);
    }

    public static function canAdminister(array $u): bool
    {
        return in_array($u['role'], ['adviser', 'admin'], true);
    }

    public function activeSchoolYear(): ?array
    {
        return $this->app->db->one('SELECT * FROM school_years WHERE is_active = 1 ORDER BY starts_on DESC LIMIT 1');
    }

    /** SQL fragment + params limiting sections (alias s) to the user's managed scope. */
    public function sectionScopeSql(array $u, string $alias = 's'): array
    {
        if (self::isAdmin($u)) {
            return ['1=1', []];
        }
        if ($u['role'] === 'adviser') {
            return ["$alias.adviser_id = ?", [(int) $u['user_id']]];
        }
        return ['1=0', []];
    }

    public function manageableSection(array $u, int $sectionId): array
    {
        $s = $this->app->db->one('SELECT * FROM sections WHERE section_id = ?', [$sectionId]);
        if (!$s) {
            throw HttpException::notFound('Section not found.');
        }
        if (!self::isAdmin($u) && !($u['role'] === 'adviser' && (int) $s['adviser_id'] === (int) $u['user_id'])) {
            throw HttpException::forbidden('This section is outside your authorized scope.');
        }
        return $s;
    }

    /** Mapping (section+subject) the user teaches. Used for encoding. */
    public function teachingMapping(array $u, int $mappingId): array
    {
        $m = $this->mapping($mappingId);
        if (!self::canTeach($u) || (int) $m['teacher_id'] !== (int) $u['user_id']) {
            throw HttpException::forbidden('You are not assigned to this subject and section.');
        }
        return $m;
    }

    /** Mapping the user may verify (adviser of the section, or admin). */
    public function verifiableMapping(array $u, int $mappingId): array
    {
        $m = $this->mapping($mappingId);
        if (!self::isAdmin($u) && !($u['role'] === 'adviser' && (int) $m['adviser_id'] === (int) $u['user_id'])) {
            throw HttpException::forbidden('This section is outside your authorized scope.');
        }
        return $m;
    }

    public function mapping(int $mappingId): array
    {
        $m = $this->app->db->one(
            'SELECT ss.*, s.sy_id, s.grade_level, s.name AS section_name, s.adviser_id,
                    sub.subject_code, sub.subject_name, sy.label AS sy_label
               FROM section_subjects ss
               JOIN sections s ON s.section_id = ss.section_id
               JOIN subjects sub ON sub.subject_id = ss.subject_id
               JOIN school_years sy ON sy.sy_id = s.sy_id
              WHERE ss.mapping_id = ?',
            [$mappingId]
        );
        if (!$m) {
            throw HttpException::notFound('Assignment not found.');
        }
        return $m;
    }

    /** Subject IDs available to a learner via current (active-year) enrollment. */
    public function learnerSubjectIds(int $learnerId): array
    {
        $rows = $this->app->db->all(
            'SELECT DISTINCT ss.subject_id
               FROM enrollments e
               JOIN school_years sy ON sy.sy_id = e.sy_id AND sy.is_active = 1
               JOIN section_subjects ss ON ss.section_id = e.section_id
              WHERE e.learner_id = ?',
            [$learnerId]
        );
        return array_map(static fn ($r) => (int) $r['subject_id'], $rows);
    }

    /** Subjects a teacher/adviser is assigned to (any school year) — for reviewer access. */
    public function staffSubjectIds(array $u, bool $activeYearOnly = false): array
    {
        if (self::isAdmin($u)) {
            return array_map('intval', array_column($this->app->db->all('SELECT subject_id FROM subjects'), 'subject_id'));
        }
        $sql = 'SELECT DISTINCT ss.subject_id FROM section_subjects ss JOIN sections s ON s.section_id = ss.section_id
                JOIN school_years sy ON sy.sy_id = s.sy_id
                WHERE (ss.teacher_id = ? OR s.adviser_id = ?)' . ($activeYearOnly ? ' AND sy.is_active = 1' : '');
        $rows = $this->app->db->all($sql, [(int) $u['user_id'], (int) $u['user_id']]);
        return array_map(static fn ($r) => (int) $r['subject_id'], $rows);
    }

    /** Whether the user may download the given reviewer row. */
    public function canDownloadReviewer(array $u, array $rev): bool
    {
        if (self::isAdmin($u)) {
            return true;
        }
        if ($u['role'] === 'learner') {
            return $rev['archived_at'] === null
                && $u['learner_id'] !== null
                && in_array((int) $rev['subject_id'], $this->learnerSubjectIds((int) $u['learner_id']), true);
        }
        if (self::canTeach($u)) {
            return (int) $rev['uploaded_by'] === (int) $u['user_id']
                || in_array((int) $rev['subject_id'], $this->staffSubjectIds($u), true);
        }
        return false;
    }

    /** Whether the user may edit/archive the reviewer. */
    public function canManageReviewer(array $u, array $rev): bool
    {
        return self::isAdmin($u) || (self::canTeach($u) && (int) $rev['uploaded_by'] === (int) $u['user_id']);
    }
}
