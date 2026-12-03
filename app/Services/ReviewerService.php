<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\App;
use App\Core\HttpException;
use App\Core\Validator;
use App\Repositories\ReviewerRepository;

/** Reviewer upload, metadata management, versioning/archival and learner progress (FR-04, FR-05, FR-07). */
final class ReviewerService
{
    private AccessService $access;
    private AuditService $audit;
    private ReviewerRepository $repo;

    private App $app;

    public function __construct(App $app)
    {
        $this->app = $app;
        $this->access = new AccessService($app);
        $this->audit = new AuditService($app);
        $this->repo = new ReviewerRepository($app->db);
    }

    private function storageDir(): string
    {
        $dir = $this->app->config['reviewers']['storage'];
        if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new \RuntimeException('Reviewer storage directory is not writable.');
        }
        return rtrim($dir, '/');
    }

    /** Absolute path of a stored reviewer, guarding against traversal. */
    public function filePath(array $rev): ?string
    {
        $name = basename((string) $rev['file_path']);
        if (!preg_match('/^[a-f0-9]{32}\.pdf$/', $name)) {
            return null;
        }
        $base = realpath($this->storageDir());
        $full = realpath($base . '/' . $name);
        return ($full !== false && str_starts_with($full, $base . DIRECTORY_SEPARATOR) && is_file($full)) ? $full : null;
    }

    private function assertSubjectAllowed(array $u, int $subjectId, Validator $v): void
    {
        if (!$this->app->db->value('SELECT 1 FROM subjects WHERE subject_id = ?', [$subjectId])) {
            $v->errors['subject_id'] = 'Subject not found.';
            return;
        }
        if (!AccessService::isAdmin($u) && !in_array($subjectId, $this->access->staffSubjectIds($u, true), true)) {
            $v->errors['subject_id'] = 'You can only upload reviewers for subjects you are assigned to this school year.';
        }
    }

    /** @param array $file one entry of $_FILES */
    public function upload(array $u, array $in, ?array $file): array
    {
        $v = new Validator($in);
        $title = $v->string('title', 3, 200, true, 'Title');
        $subjectId = $v->id('subject_id', true, 'Subject');
        $quarter = $v->int('quarter', 1, 4, true, 'Quarter');
        $replaces = $v->id('replaces_id', false, 'Replaced reviewer');
        if ($subjectId) {
            $this->assertSubjectAllowed($u, $subjectId, $v);
        }
        $old = null;
        if ($replaces) {
            $old = $this->repo->find($replaces);
            if (!$old || !$this->access->canManageReviewer($u, $old)) {
                $v->errors['replaces_id'] = 'You cannot replace this reviewer.';
            } elseif ($old['archived_at'] !== null) {
                $v->errors['replaces_id'] = 'Archived reviewers cannot be replaced.';
            }
        }

        $max = $this->app->config['reviewers']['max_bytes'];
        if (!$file || !isset($file['error']) || is_array($file['error'])) {
            $v->errors['file'] = 'Choose a PDF file to upload.';
        } elseif ($file['error'] !== UPLOAD_ERR_OK) {
            $errCode = $file['error'];
            if ($errCode === UPLOAD_ERR_INI_SIZE || $errCode === UPLOAD_ERR_FORM_SIZE) {
                $v->errors['file'] = 'The file exceeds the maximum upload size.';
            } elseif ($errCode === UPLOAD_ERR_NO_FILE) {
                $v->errors['file'] = 'Choose a PDF file to upload.';
            } elseif ($errCode === UPLOAD_ERR_PARTIAL) {
                $v->errors['file'] = 'The upload was interrupted. Please try again.';
            } else {
                $v->errors['file'] = 'The file could not be uploaded.';
            }
        } elseif (!is_uploaded_file($file['tmp_name'])) {
            $v->errors['file'] = 'Invalid upload.';
        } elseif ($err = PdfValidator::check($file['tmp_name'], (string) $file['name'], (int) $file['size'], $max)) {
            $v->errors['file'] = $err;
        }
        $v->throwIfInvalid();

        $stored = bin2hex(random_bytes(16)) . '.pdf';   // never trust user-supplied names/paths
        $dest = $this->storageDir() . '/' . $stored;
        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            throw new \RuntimeException('Could not store uploaded file.');
        }
        @chmod($dest, 0640);

        try {
            return $this->app->db->transaction(function ($db) use ($u, $title, $subjectId, $quarter, $stored, $file, $old) {
                $id = $db->insert(
                    'INSERT INTO reviewers (subject_id, quarter, title, file_path, uploaded_by, created_at, file_size, original_filename, replaces_rev_id)
                     VALUES (?, ?, ?, ?, ?, UTC_TIMESTAMP(), ?, ?, ?)',
                    [$subjectId, $quarter, $title, $stored, $u['user_id'], (int) $file['size'], PdfValidator::safeName((string) $file['name']), $old['rev_id'] ?? null]
                );
                if ($old) {
                    $db->exec('UPDATE reviewers SET archived_at = UTC_TIMESTAMP() WHERE rev_id = ? AND archived_at IS NULL', [$old['rev_id']]);
                    $this->audit->log((int) $u['user_id'], 'reviewer.archive_replaced', 'reviewer', (int) $old['rev_id'], ['archived_at' => null], ['replaced_by' => $id]);
                }
                $row = $this->repo->find($id);
                $this->audit->log((int) $u['user_id'], 'reviewer.upload', 'reviewer', $id, null,
                    ['title' => $title, 'subject_id' => $subjectId, 'quarter' => $quarter, 'file_size' => (int) $file['size'], 'replaces_rev_id' => $old['rev_id'] ?? null]);
                return $this->present($row);
            });
        } catch (\Throwable $e) {
            @unlink($dest);
            throw $e;
        }
    }

    public function update(array $u, int $revId, array $in): array
    {
        $rev = $this->repo->find($revId);
        if (!$rev || !$this->access->canManageReviewer($u, $rev)) {
            throw HttpException::notFound('Reviewer not found.');
        }
        $v = new Validator($in);
        $title = array_key_exists('title', $in) ? $v->string('title', 3, 200, true, 'Title') : $rev['title'];
        $subjectId = array_key_exists('subject_id', $in) ? $v->id('subject_id', true, 'Subject') : (int) $rev['subject_id'];
        $quarter = array_key_exists('quarter', $in) ? $v->int('quarter', 1, 4, true, 'Quarter') : (int) $rev['quarter'];
        if ($subjectId && $subjectId !== (int) $rev['subject_id']) {
            $this->assertSubjectAllowed($u, $subjectId, $v);
        }
        $archive = null;
        if (array_key_exists('archived', $in)) {
            $archive = $v->bool('archived', 'Archived');
        }
        $v->throwIfInvalid();

        $before = ['title' => $rev['title'], 'subject_id' => (int) $rev['subject_id'], 'quarter' => (int) $rev['quarter'], 'archived_at' => $rev['archived_at']];
        $this->app->db->exec('UPDATE reviewers SET title = ?, subject_id = ?, quarter = ? WHERE rev_id = ?', [$title, $subjectId, $quarter, $revId]);
        if ($archive === true && $rev['archived_at'] === null) {
            $this->app->db->exec('UPDATE reviewers SET archived_at = UTC_TIMESTAMP() WHERE rev_id = ?', [$revId]);
        } elseif ($archive === false && $rev['archived_at'] !== null) {
            $this->app->db->exec('UPDATE reviewers SET archived_at = NULL WHERE rev_id = ?', [$revId]);
        }
        $after = $this->repo->find($revId);
        $this->audit->log((int) $u['user_id'], $archive === true ? 'reviewer.archive' : ($archive === false ? 'reviewer.restore' : 'reviewer.update'), 'reviewer', $revId, $before,
            ['title' => $after['title'], 'subject_id' => (int) $after['subject_id'], 'quarter' => (int) $after['quarter'], 'archived_at' => $after['archived_at']]);
        return $this->present($after);
    }

    /**
     * Idempotent upsert of the learner's completion state on UNIQUE(learner_id, rev_id).
     * completed_at is set on the transition to completed (kept on repeats) and cleared when unchecked.
     */
    public function setProgress(array $u, int $revId, array $in): array
    {
        $v = new Validator($in);
        $completed = $v->bool('is_completed', 'is_completed');
        $v->throwIfInvalid();
        $rev = $this->repo->find($revId);
        if (!$rev || !$this->access->canDownloadReviewer($u, $rev)) {
            throw HttpException::notFound('Reviewer not available.');
        }
        $lid = (int) $u['learner_id'];
        $flag = $completed ? 1 : 0;
        $this->app->db->exec(
            'INSERT INTO reviewer_progress (learner_id, rev_id, is_completed, completed_at)
             VALUES (?, ?, ?, CASE WHEN ? = 1 THEN UTC_TIMESTAMP() ELSE NULL END)
             ON DUPLICATE KEY UPDATE
               completed_at = CASE WHEN ? = 1 THEN COALESCE(completed_at, UTC_TIMESTAMP()) ELSE NULL END,
               is_completed = ?',
            [$lid, $revId, $flag, $flag, $flag, $flag]
        );
        $row = $this->app->db->one('SELECT is_completed, completed_at FROM reviewer_progress WHERE learner_id = ? AND rev_id = ?', [$lid, $revId]);
        return [
            'rev_id' => $revId,
            'is_completed' => (bool) $row['is_completed'],
            'completed_at' => iso_utc($row['completed_at']),
            'counts' => $this->repo->learnerCounts($lid, $this->access->learnerSubjectIds($lid)),
        ];
    }

    public function present(array $r): array
    {
        return [
            'rev_id' => (int) $r['rev_id'],
            'title' => $r['title'],
            'subject_id' => (int) $r['subject_id'],
            'subject_name' => $r['subject_name'],
            'quarter' => (int) $r['quarter'],
            'file_size' => (int) $r['file_size'],
            'created_at' => iso_utc($r['created_at']),
            'archived_at' => iso_utc($r['archived_at']),
            'download_url' => '/reviewers/' . (int) $r['rev_id'] . '/download',
        ];
    }
}
