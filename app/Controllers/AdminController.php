<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Repositories\SchoolRepository;
use App\Services\AccessService;

/** Adviser / ICT administrator pages. Scope is enforced in every query. */
final class AdminController extends Controller
{
    private function repo(): SchoolRepository
    {
        return new SchoolRepository($this->app->db, $this->access);
    }

    public function dashboard(Request $req): void
    {
        $u = $this->user();
        $sy = $this->access->activeSchoolYear();
        [$where, $params] = $this->access->sectionScopeSql($u, 's');
        $syId = (int) ($sy['sy_id'] ?? 0);
        $sections = $this->repo()->sectionsInScope($u, $syId);
        $counts = $this->app->db->one(
            "SELECT SUM(gl.status = 'submitted') AS submitted, SUM(gl.status = 'returned') AS returned,
                    SUM(gl.status = 'locked') AS locked
               FROM grade_locks gl JOIN section_subjects ss ON ss.mapping_id = gl.mapping_id
               JOIN sections s ON s.section_id = ss.section_id
              WHERE s.sy_id = ? AND $where",
            [$syId, ...$params]
        ) ?? [];
        $pending = $this->app->db->all(
            "SELECT gl.lock_id, gl.quarter, gl.submitted_at, s.grade_level, s.name AS section_name, sub.subject_name,
                    CONCAT(t.first_name, ' ', t.last_name) AS teacher_name
               FROM grade_locks gl JOIN section_subjects ss ON ss.mapping_id = gl.mapping_id
               JOIN sections s ON s.section_id = ss.section_id
               JOIN subjects sub ON sub.subject_id = ss.subject_id
               LEFT JOIN users t ON t.user_id = ss.teacher_id
              WHERE gl.status = 'submitted' AND s.sy_id = ? AND $where
              ORDER BY gl.submitted_at LIMIT 5",
            [$syId, ...$params]
        );
        $teaching = AccessService::canTeach($u)
            ? (int) $this->app->db->value('SELECT COUNT(*) FROM section_subjects ss JOIN sections s ON s.section_id = ss.section_id WHERE ss.teacher_id = ? AND s.sy_id = ?', [$u['user_id'], $syId])
            : 0;
        $this->render('admin/dashboard', compact('sy', 'sections', 'counts', 'pending', 'teaching') + ['title' => 'Dashboard'], 'dashboard');
    }

    public function rosters(Request $req): void
    {
        $u = $this->user();
        $repo = $this->repo();
        $sy = $repo->pickSchoolYear($req->query('sy_id'));
        $sections = $sy ? $repo->sectionsInScope($u, (int) $sy['sy_id']) : [];
        $section = $this->pickSection($sections, $req->query('section_id'));
        $roster = $section ? $repo->roster((int) $section['section_id']) : [];
        $isAdmin = AccessService::isAdmin($u);
        $tab = (string) $req->query('tab', 'roster');
        if (!$isAdmin || !in_array($tab, ['roster', 'sections', 'years'], true)) {
            $tab = 'roster';
        }
        $this->render('admin/rosters', [
            'title' => 'Rosters',
            'tab' => $tab,
            'isAdmin' => AccessService::isAdmin($u),
            'years' => $repo->schoolYears(),
            'sy' => $sy,
            'sections' => $sections,
            'section' => $section,
            'roster' => $roster,
            'advisers' => $repo->staff(['adviser']),
            'scripts' => ['admin.js'],
        ], 'rosters');
    }

    public function subjects(Request $req): void
    {
        $u = $this->user();
        $repo = $this->repo();
        $sy = $repo->pickSchoolYear($req->query('sy_id'));
        $sections = $sy ? $repo->sectionsInScope($u, (int) $sy['sy_id']) : [];
        $section = $this->pickSection($sections, $req->query('section_id'));
        $mappings = $section ? $repo->mappingsForSection((int) $section['section_id']) : [];
        $mapped = array_column($mappings, 'subject_id');
        $subjects = $repo->subjects();
        $tab = $req->query('tab') === 'catalog' ? 'catalog' : 'section';
        $this->render('admin/subjects', [
            'title' => 'Subjects & Assignments',
            'tab' => $tab,
            'isAdmin' => AccessService::isAdmin($u),
            'years' => $repo->schoolYears(),
            'sy' => $sy,
            'sections' => $sections,
            'section' => $section,
            'mappings' => $mappings,
            'subjects' => $subjects,
            'unmapped' => array_values(array_filter($subjects, fn ($s) => !in_array($s['subject_id'], $mapped))),
            'teachers' => $repo->staff(['teacher', 'adviser']),
        ], 'subjects');
    }

    public function gradeLocks(Request $req): void
    {
        $u = $this->user();
        $repo = $this->repo();
        $sy = $repo->pickSchoolYear($req->query('sy_id'));
        $status = (string) $req->query('status', 'submitted');
        if (!in_array($status, ['submitted', 'returned', 'locked', 'draft', 'all'], true)) {
            $status = 'submitted';
        }
        [$where, $params] = $this->access->sectionScopeSql($u, 's');
        $sql = "SELECT gl.*, s.section_id, s.grade_level, s.name AS section_name, sub.subject_name, sub.subject_code,
                       CONCAT(t.first_name, ' ', t.last_name) AS teacher_name,
                       CONCAT(lb.first_name, ' ', lb.last_name) AS locked_by_name
                  FROM grade_locks gl
                  JOIN section_subjects ss ON ss.mapping_id = gl.mapping_id
                  JOIN sections s ON s.section_id = ss.section_id
                  JOIN subjects sub ON sub.subject_id = ss.subject_id
                  LEFT JOIN users t ON t.user_id = ss.teacher_id
                  LEFT JOIN users lb ON lb.user_id = gl.locked_by
                 WHERE s.sy_id = ? AND $where" . ($status !== 'all' ? ' AND gl.status = ?' : '') . '
                 ORDER BY s.grade_level, s.name, gl.quarter, sub.subject_name';
        $args = [(int) ($sy['sy_id'] ?? 0), ...$params];
        if ($status !== 'all') {
            $args[] = $status;
        }
        $this->render('admin/grade_locks', [
            'title' => 'Grade Verification',
            'years' => $repo->schoolYears(),
            'sy' => $sy,
            'status' => $status,
            'locks' => $this->app->db->all($sql, $args),
            'scripts' => ['admin.js'],
        ], 'verify');
    }

    public function accounts(Request $req): void
    {
        $role = (string) $req->query('role', '');
        $q = trim((string) $req->query('q', ''));
        $page = max(1, (int) $req->query('page', '1'));
        $per = 25;
        $where = ['1=1'];
        $args = [];
        if (in_array($role, ['learner', 'teacher', 'adviser', 'admin'], true)) {
            $where[] = 'u.role = ?';
            $args[] = $role;
        }
        if ($q !== '') {
            $where[] = '(u.username LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ?)';
            $like = '%' . addcslashes(mb_substr($q, 0, 64), '%_\\') . '%';
            array_push($args, $like, $like, $like);
        }
        $w = implode(' AND ', $where);
        $total = (int) $this->app->db->value("SELECT COUNT(*) FROM users u WHERE $w", $args);
        $users = $this->app->db->all(
            "SELECT u.user_id, u.username, u.role, u.first_name, u.last_name, u.is_active, u.must_change_password, u.last_login_at,
                    l.lrn
               FROM users u LEFT JOIN learners l ON l.user_id = u.user_id
              WHERE $w ORDER BY u.role, u.last_name, u.first_name LIMIT $per OFFSET " . (($page - 1) * $per),
            $args
        );
        $sy = $this->access->activeSchoolYear();
        $sections = $sy ? $this->repo()->sectionsInScope($this->user(), (int) $sy['sy_id']) : [];
        $this->render('admin/accounts', [
            'title' => 'Accounts',
            'users' => $users, 'role' => $role, 'q' => $q, 'page' => $page,
            'pages' => max(1, (int) ceil($total / $per)), 'total' => $total,
            'sections' => $sections, 'sy' => $sy,
            'scripts' => ['admin.js'],
        ], 'accounts');
    }

    public function auditLogs(Request $req): void
    {
        $type = (string) $req->query('entity_type', '');
        $showSignins = (string) $req->query('show_signins', '') === '1';
        $page = max(1, (int) $req->query('page', '1'));
        $per = 40;
        // Sign-ins dominate the log, so they are hidden unless asked for.
        $where = $showSignins ? '1=1' : "a.action <> 'auth.login'";
        $args = [];
        $types = array_column($this->app->db->all('SELECT DISTINCT entity_type FROM audit_logs ORDER BY entity_type'), 'entity_type');
        if ($type !== '' && in_array($type, $types, true)) {
            $where .= ' AND a.entity_type = ?';
            $args[] = $type;
        }
        $total = (int) $this->app->db->value("SELECT COUNT(*) FROM audit_logs a WHERE $where", $args);
        $logs = $this->app->db->all(
            "SELECT a.*, CONCAT(u.first_name, ' ', u.last_name) AS actor_name, u.username AS actor_username, u.role AS actor_role
               FROM audit_logs a LEFT JOIN users u ON u.user_id = a.actor_id
              WHERE $where ORDER BY a.audit_id DESC LIMIT $per OFFSET " . (($page - 1) * $per),
            $args
        );
        $this->render('admin/audit_logs', [
            'title' => 'Audit Logs', 'logs' => $logs, 'types' => $types, 'type' => $type,
            'page' => $page, 'pages' => max(1, (int) ceil($total / $per)), 'total' => $total,
            'showSignins' => $showSignins,
        ], 'audit');
    }

    private function pickSection(array $sections, ?string $requested): ?array
    {
        foreach ($sections as $s) {
            if ((string) $s['section_id'] === (string) $requested) {
                return $s;
            }
        }
        return $sections[0] ?? null;
    }
}
