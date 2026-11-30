<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Repositories\ReviewerRepository;
use App\Services\AccessService;
use App\Services\ReviewerService;

/** Offline reviewer library, secure downloads, progress tracking and teacher management. */
final class ReviewerController extends Controller
{
    /** GET /api/reviewers?subject_id=&quarter=&q=&completion= — learner's authorized, filtered library. */
    public function apiList(Request $req): void
    {
        $u = $this->user();
        $lid = (int) $u['learner_id'];
        $subjectIds = $this->access->learnerSubjectIds($lid);
        $quarter = Validator::toInt($req->query('quarter'));
        $completion = (string) $req->query('completion', 'all');
        $filters = [
            'subject_id' => Validator::toInt($req->query('subject_id')),
            'quarter' => ($quarter !== null && $quarter >= 1 && $quarter <= 4) ? $quarter : null,
            'q' => mb_substr(trim((string) $req->query('q', '')), 0, 100),
            'completion' => in_array($completion, ['all', 'completed', 'pending'], true) ? $completion : 'all',
        ];
        $repo = new ReviewerRepository($this->app->db);
        $items = array_map(fn ($r) => [
            'rev_id' => (int) $r['rev_id'],
            'title' => $r['title'],
            'subject_id' => (int) $r['subject_id'],
            'subject_name' => $r['subject_name'],
            'quarter' => (int) $r['quarter'],
            'file_size' => (int) $r['file_size'],
            'created_at' => iso_utc($r['created_at']),
            'is_completed' => (bool) $r['is_completed'],
            'completed_at' => iso_utc($r['completed_at']),
            'download_url' => '/reviewers/' . (int) $r['rev_id'] . '/download',
        ], $repo->forLearner($lid, $subjectIds, $filters));
        Response::ok(['items' => $items, 'counts' => $repo->learnerCounts($lid, $subjectIds)]);
    }

    /** PUT /api/me/reviewer-progress/{id} {"is_completed": bool} */
    public function apiProgress(Request $req): void
    {
        Response::ok((new ReviewerService($this->app))->setProgress($this->user(), $req->intParam('id'), $req->json()));
    }

    /** GET /reviewers/{id}/download — authorized PDF stream with attachment disposition. */
    public function download(Request $req): void
    {
        $u = $this->user();
        $rev = (new ReviewerRepository($this->app->db))->find($req->intParam('id'));
        // Unauthorized and missing resources look the same (404) to avoid enumeration.
        if (!$rev || !$this->access->canDownloadReviewer($u, $rev)) {
            throw HttpException::notFound('This reviewer is not available to you.');
        }
        $path = (new ReviewerService($this->app))->filePath($rev);
        if ($path === null) {
            $this->app->logException(new \RuntimeException("Reviewer file missing for rev_id {$rev['rev_id']}"), $req);
            throw HttpException::notFound('The reviewer file is missing. Please inform your teacher.');
        }
        $name = preg_replace('/[^A-Za-z0-9 ._-]+/', '', $rev['title']) ?: 'reviewer';
        $name = mb_substr(trim($name), 0, 120) . '.pdf';
        header_remove('Pragma');
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $name . '"; filename*=UTF-8\'\'' . rawurlencode(mb_substr($rev['title'], 0, 120) . '.pdf'));
        header('Content-Length: ' . filesize($path));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        if ($req->method === 'HEAD') {
            return;
        }
        readfile($path);
    }

    /** GET /teacher/reviewers — management page. */
    public function manage(Request $req): void
    {
        $u = $this->user();
        $isAdmin = AccessService::isAdmin($u);
        $subjectIds = $this->access->staffSubjectIds($u, true);
        $subjects = [];
        if ($subjectIds) {
            $in = implode(',', array_fill(0, count($subjectIds), '?'));
            $subjects = $this->app->db->all("SELECT subject_id, subject_name FROM subjects WHERE subject_id IN ($in) ORDER BY subject_name", $subjectIds);
        }
        $status = $req->query('status') === 'archived' ? 'archived' : 'active';
        $filters = [
            'subject_id' => Validator::toInt($req->query('subject_id')),
            'quarter' => Validator::toInt($req->query('quarter')),
            'status' => $status,
        ];
        $items = (new ReviewerRepository($this->app->db))->forManager($isAdmin ? null : (int) $u['user_id'], $filters);
        $this->render('teacher/reviewers', [
            'title' => 'Reviewer Management',
            'isAdmin' => $isAdmin,
            'subjects' => $subjects,
            'items' => $items,
            'filters' => $filters,
            'maxMb' => round($this->app->config['reviewers']['max_bytes'] / 1048576, 1),
            'scripts' => ['manage-reviewers.js'],
        ], 'manage-reviewers');
    }

    /** POST /api/teacher/reviewers (multipart/form-data) */
    public function apiUpload(Request $req): void
    {
        $data = (new ReviewerService($this->app))->upload($this->user(), $req->post, $req->files['file'] ?? null);
        Response::ok($data, 201);
    }

    /** PATCH /api/teacher/reviewers/{id} — metadata edit, archive or restore. */
    public function apiUpdate(Request $req): void
    {
        Response::ok((new ReviewerService($this->app))->update($this->user(), $req->intParam('id'), $req->json()));
    }
}
