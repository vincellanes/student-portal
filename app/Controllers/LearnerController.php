<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Repositories\GradeRepository;
use App\Services\LearnerGradeService;

/** Learner pages and APIs. The learner is ALWAYS taken from the session (never from input). */
final class LearnerController extends Controller
{
    private function learnerId(): int
    {
        $u = $this->user();
        if ($u['role'] !== 'learner' || empty($u['learner_id'])) {
            throw HttpException::forbidden();
        }
        return (int) $u['learner_id'];
    }

    public function dashboard(Request $req): void
    {
        $lid = $this->learnerId();
        $view = (new LearnerGradeService($this->app))->view($lid, null);
        $subjectIds = $this->access->learnerSubjectIds($lid);
        $progress = ['total' => 0, 'done' => 0];
        if ($subjectIds) {
            $in = implode(',', array_fill(0, count($subjectIds), '?'));
            $progress = $this->app->db->one(
                "SELECT COUNT(*) AS total, COALESCE(SUM(p.is_completed), 0) AS done
                   FROM reviewers r LEFT JOIN reviewer_progress p ON p.rev_id = r.rev_id AND p.learner_id = ?
                  WHERE r.archived_at IS NULL AND r.subject_id IN ($in)",
                [$lid, ...$subjectIds]
            );
        }
        $this->render('learner/dashboard', ['title' => 'Dashboard', 'view' => $view, 'progress' => $progress], 'dashboard');
    }

    public function grades(Request $req): void
    {
        $this->learnerId();
        $this->render('learner/grades', ['title' => 'My Grades', 'scripts' => ['grades.js']], 'grades');
    }

    public function calculator(Request $req): void
    {
        $this->learnerId();
        $this->render('learner/calculator', ['title' => 'Honors Calculator', 'scripts' => ['calculator.js']], 'calculator');
    }

    public function reviewers(Request $req): void
    {
        $lid = $this->learnerId();
        $ids = $this->access->learnerSubjectIds($lid);
        $subjects = [];
        if ($ids) {
            $in = implode(',', array_fill(0, count($ids), '?'));
            $subjects = $this->app->db->all("SELECT subject_id, subject_name FROM subjects WHERE subject_id IN ($in) ORDER BY subject_name", $ids);
        }
        $this->render('learner/reviewers', ['title' => 'Reviewer Library', 'subjects' => $subjects, 'scripts' => ['reviewers.js']], 'reviewers');
    }

    public function profile(Request $req): void
    {
        $lid = $this->learnerId();
        $enrollments = (new GradeRepository($this->app->db))->enrollments($lid);
        $this->render('learner/profile', ['title' => 'Profile', 'enrollments' => $enrollments], 'profile');
    }

    /** GET /api/me/grades?sy_id= — published grades only. Any learner_id/lrn parameter is ignored. */
    public function apiGrades(Request $req): void
    {
        $sy = Validator::toInt($req->query('sy_id'));
        Response::ok((new LearnerGradeService($this->app))->view($this->learnerId(), $sy));
    }
}
