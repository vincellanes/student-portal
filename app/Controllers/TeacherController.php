<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Repositories\SchoolRepository;
use App\Services\GradeService;

/** Subject teacher workspace: dashboard and quarterly grade encoding (FR-06). */
final class TeacherController extends Controller
{
    /** Assignments for the teacher in a school year, with Q1–Q4 status. */
    private function assignments(array $u, int $syId): array
    {
        $rows = $this->app->db->all(
            "SELECT ss.mapping_id, s.grade_level, s.name AS section_name, sub.subject_name,
                    (SELECT COUNT(*) FROM enrollments e WHERE e.section_id = s.section_id) AS learner_count,
                    GROUP_CONCAT(CONCAT(gl.quarter, ':', gl.status) ORDER BY gl.quarter) AS statuses
               FROM section_subjects ss
               JOIN sections s ON s.section_id = ss.section_id
               JOIN subjects sub ON sub.subject_id = ss.subject_id
               LEFT JOIN grade_locks gl ON gl.mapping_id = ss.mapping_id
              WHERE ss.teacher_id = ? AND s.sy_id = ?
              GROUP BY ss.mapping_id, s.grade_level, s.name, sub.subject_name, s.section_id
              ORDER BY s.grade_level, s.name, sub.subject_name",
            [$u['user_id'], $syId]
        );
        foreach ($rows as &$r) {
            $st = [1 => 'draft', 2 => 'draft', 3 => 'draft', 4 => 'draft'];
            foreach (array_filter(explode(',', (string) $r['statuses'])) as $pair) {
                [$q, $s] = explode(':', $pair);
                $st[(int) $q] = $s;
            }
            $r['quarters'] = $st;
        }
        return $rows;
    }

    public function dashboard(Request $req): void
    {
        $u = $this->user();
        $sy = $this->access->activeSchoolYear();
        $assignments = $sy ? $this->assignments($u, (int) $sy['sy_id']) : [];
        $reviewerCount = (int) $this->app->db->value('SELECT COUNT(*) FROM reviewers WHERE uploaded_by = ? AND archived_at IS NULL', [$u['user_id']]);
        $this->render('teacher/dashboard', compact('sy', 'assignments', 'reviewerCount') + ['title' => 'Dashboard'], 'dashboard');
    }

    public function grades(Request $req): void
    {
        $u = $this->user();
        $repo = new SchoolRepository($this->app->db, $this->access);
        $sy = $repo->pickSchoolYear($req->query('sy_id'));
        $assignments = $sy ? $this->assignments($u, (int) $sy['sy_id']) : [];
        $mappingId = (int) $req->query('mapping_id', '0');
        $selected = null;
        foreach ($assignments as $a) {
            if ((int) $a['mapping_id'] === $mappingId) {
                $selected = $a;
            }
        }
        $selected ??= $assignments[0] ?? null;
        $quarter = Validator::toInt($req->query('quarter'));
        if ($quarter === null || $quarter < 1 || $quarter > 4) {
            // default: first quarter that is not yet published
            $quarter = 1;
            if ($selected) {
                foreach ($selected['quarters'] as $q => $st) {
                    if ($st !== 'locked') { $quarter = $q; break; }
                }
            }
        }
        $this->render('teacher/grades', [
            'title' => 'Grade Encoding',
            'years' => $repo->schoolYears(),
            'sy' => $sy,
            'assignments' => $assignments,
            'selected' => $selected,
            'quarter' => $quarter,
            'scripts' => ['encode.js'],
        ], 'encode');
    }

    public function apiRoster(Request $req): void
    {
        $mappingId = Validator::toInt($req->query('mapping_id')) ?? 0;
        Response::ok((new GradeService($this->app))->teacherRoster($this->user(), $mappingId, $req->query('quarter')));
    }

    public function apiSave(Request $req): void
    {
        Response::ok((new GradeService($this->app))->save($this->user(), $req->json()));
    }

    public function apiSubmit(Request $req): void
    {
        Response::ok((new GradeService($this->app))->submit($this->user(), $req->json()));
    }
}
