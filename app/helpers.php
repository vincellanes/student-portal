<?php
declare(strict_types=1);

use App\Core\Session;

/**
 * HTML-escape any value for output.
 * @param mixed $v
 */
function e($v): string
{
    return htmlspecialchars((string) ($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(Session::csrfToken()) . '">';
}

/** URL prefix of the app ('' at a domain root, e.g. '/dtech-portal' inside htdocs). */
function base_path(): string
{
    return defined('BASE_PATH') ? BASE_PATH : '';
}

/** Application URL for an absolute app path such as '/learner/grades'. */
function url(string $path = '/'): string
{
    return base_path() . ($path === '' ? '/' : $path);
}

/** Cache-busted asset URL. */
function asset(string $path): string
{
    $file = dirname(__DIR__) . '/public/assets/' . ltrim($path, '/');
    $v = is_file($file) ? substr(md5((string) filemtime($file)), 0, 8) : '0';
    return base_path() . '/assets/' . ltrim($path, '/') . '?v=' . $v;
}

/** Convert a UTC DATETIME string to the display timezone (Asia/Manila by default). */
function local_dt(?string $utc, string $format = 'M j, Y g:i A'): string
{
    if ($utc === null || $utc === '') {
        return '—';
    }
    $tz = $GLOBALS['dtech_config']['timezone'] ?? 'Asia/Manila';
    $d = new DateTimeImmutable($utc, new DateTimeZone('UTC'));
    return $d->setTimezone(new DateTimeZone($tz))->format($format);
}

/** UTC DATETIME string to ISO 8601 with Z for JSON. */
function iso_utc(?string $utc): ?string
{
    if ($utc === null || $utc === '') {
        return null;
    }
    return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->format('Y-m-d\TH:i:s\Z');
}

function human_size(int $bytes): string
{
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 1) . ' MB';
    }
    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 0) . ' KB';
    }
    return $bytes . ' B';
}

/**
 * Rating display: null => em dash (never zero).
 * @param mixed $v
 */
function rating($v): string
{
    return $v === null ? '—' : (string) (int) $v;
}

/** Mask an LRN for display in staff lists/logs: 1234••••9012 */
function mask_lrn(string $lrn): string
{
    return strlen($lrn) === 12 ? substr($lrn, 0, 4) . '••••' . substr($lrn, -4) : '••••';
}

/** @param mixed $data */
function json_attr($data): string
{
    return e(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

function grade_level_label(int $g): string
{
    return 'Grade ' . $g . ($g >= 11 ? ' (SHS)' : ' (JHS)');
}

function role_label(string $role): string
{
    switch ($role) {
        case 'learner': return 'Learner';
        case 'teacher': return 'Subject Teacher';
        case 'adviser': return 'Class Adviser';
        case 'admin':   return 'ICT Administrator';
        default:        return ucfirst($role);
    }
}

/** Inline SVG icons (decorative; always paired with visible text). */
function icon(string $name): string
{
    $paths = [
        'home'     => '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/>',
        'grades'   => '<path d="M4 4h16v16H4z"/><path d="M4 10h16M10 4v16"/>',
        'calc'     => '<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M8 7h8M8 12h2M14 12h2M8 16h2M14 16h2"/>',
        'book'     => '<path d="M4 5a2 2 0 012-2h13v16H6a2 2 0 00-2 2z"/><path d="M4 19V5"/>',
        'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
        'logout'   => '<path d="M15 4h4v16h-4"/><path d="M10 8l-4 4 4 4M6 12h10"/>',
        'edit'     => '<path d="M4 20h4L19 9l-4-4L4 16z"/>',
        'upload'   => '<path d="M12 16V4M7 9l5-5 5 5"/><path d="M4 20h16"/>',
        'users'    => '<circle cx="9" cy="8" r="3.5"/><path d="M2 20c0-3.5 3-5 7-5s7 1.5 7 5"/><path d="M16 4.5a3.5 3.5 0 010 7M18 15c2.5.5 4 2 4 5"/>',
        'layers'   => '<path d="M12 3l9 5-9 5-9-5z"/><path d="M3 13l9 5 9-5"/>',
        'shield'   => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M9 12l2 2 4-4"/>',
        'key'      => '<circle cx="8" cy="14" r="4"/><path d="M11 11l9-9M17 5l2 2M15 7l2 2"/>',
        'list'     => '<path d="M8 6h13M8 12h13M8 18h13M3 6h1M3 12h1M3 18h1"/>',
        'menu'     => '<path d="M3 6h18M3 12h18M3 18h18"/>',
        'download' => '<path d="M12 4v12M7 11l5 5 5-5"/><path d="M4 20h16"/>',
        'lock'     => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 018 0v4"/>',
        'award'    => '<circle cx="12" cy="9" r="6"/><path d="M8.5 14L7 22l5-3 5 3-1.5-8"/>',
        'check'    => '<path d="M5 12l5 5L20 7"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'chevron'  => '<path d="M9 6l6 6-6 6"/>',
        'chevron-down' => '<path d="M6 9l6 6 6-6"/>',
        'star'     => '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/>',
        'x'        => '<path d="M6 6l12 12M18 6L6 18"/>',
        'search'   => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>',
        'archive'  => '<rect x="3" y="4" width="18" height="4" rx="1"/><path d="M5 8v11h14V8M10 12h4"/>',
        'file-plus' => '<path d="M14 3H6v18h12V7z"/><path d="M14 3v4h4M12 11v6M9 14h6"/>',
        'user-x'   => '<circle cx="9" cy="8" r="4"/><path d="M2 21c0-4 3-6 7-6s7 2 7 6M17 9l5 5M22 9l-5 5"/>',
        'user-check' => '<circle cx="9" cy="8" r="4"/><path d="M2 21c0-4 3-6 7-6s7 2 7 6M16 11l2 2 4-4"/>',
    ];
    $p = $paths[$name] ?? '';
    return '<svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $p . '</svg>';
}

/**
 * Navigation for the current role (SPECS §7), grouped under short headings so
 * staff menus are easier to scan. Each item: [key, href, label, icon, group].
 */
function nav_items(array $u): array
{
    $r = $u['role'];
    if ($r === 'learner') {
        return [
            ['dashboard', '/learner/dashboard', 'Dashboard', 'home', ''],
            ['grades', '/learner/grades', 'My Grades', 'grades', ''],
            ['calculator', '/learner/calculator', 'Honors Calculator', 'calc', ''],
            ['reviewers', '/learner/reviewers', 'Reviewer Library', 'book', ''],
            ['profile', '/learner/profile', 'Profile', 'user', 'Account'],
        ];
    }
    $items = [['dashboard', $r === 'teacher' ? '/teacher/dashboard' : '/admin/dashboard', 'Dashboard', 'home', '']];
    if (in_array($r, ['teacher', 'adviser'], true)) {
        $items[] = ['encode', '/teacher/grades', 'Grade Encoding', 'edit', 'Teaching'];
        $items[] = ['manage-reviewers', '/teacher/reviewers', 'Reviewer Management', 'upload', 'Teaching'];
    }
    if (in_array($r, ['adviser', 'admin'], true)) {
        $g = $r === 'admin' ? 'School' : 'My Advisory';
        $items[] = ['verify', '/admin/grade-locks', 'Grade Verification', 'shield', $g];
        $items[] = ['rosters', '/admin/rosters', 'Rosters', 'users', $g];
        $items[] = ['subjects', '/admin/subjects', 'Subjects & Assignments', 'layers', $g];
    }
    if ($r === 'admin') {
        $items[] = ['manage-reviewers', '/teacher/reviewers', 'Reviewer Management', 'upload', 'School'];
        $items[] = ['accounts', '/admin/accounts', 'Accounts', 'key', 'System'];
        $items[] = ['audit', '/admin/audit-logs', 'Audit Logs', 'list', 'System'];
    }
    $items[] = ['password', '/password', 'Change Password', 'lock', 'Account'];
    return $items;
}

/** Readable label for an audit-log action code (the raw code stays visible beside it). */
function audit_action_label(string $code): string
{
    static $map = [
        'auth.login' => 'Signed in',
        'grades.save' => 'Saved draft ratings',
        'grades.submit' => 'Submitted a quarter for verification',
        'grades.lock_publish' => 'Approved and published a quarter',
        'grades.return' => 'Returned a quarter to the teacher',
        'grades.reopen' => 'Reopened a published quarter',
        'mapping.create' => 'Added a subject to a section',
        'mapping.update' => 'Changed a subject teacher',
        'mapping.remove' => 'Removed a subject from a section',
        'reviewer.upload' => 'Uploaded a reviewer',
        'reviewer.update' => 'Edited reviewer details',
        'reviewer.archive' => 'Archived a reviewer',
        'reviewer.archive_replaced' => 'Archived a replaced reviewer version',
        'reviewer.restore' => 'Restored a reviewer',
        'roster.enroll' => 'Enrolled a learner',
        'roster.unenroll' => 'Removed a learner from a section',
        'school_year.create' => 'Created a school year',
        'school_year.update' => 'Updated a school year',
        'section.create' => 'Created a section',
        'section.update' => 'Updated a section',
        'subject.create' => 'Added a subject',
        'subject.update' => 'Renamed a subject',
        'user.create' => 'Created an account',
        'user.create_admin_setup' => 'Created the first administrator',
        'user.password_change' => 'Changed a password',
        'user.password_reset' => 'Reset a password',
        'user.update' => 'Updated an account',
        'seed.run' => 'Loaded demo data',
    ];
    return $map[$code] ?? ucfirst(str_replace(['.', '_'], ' ', $code));
}

/** Readable name for an audit-log record type. */
function audit_entity_label(string $type): string
{
    switch ($type) {
        case 'user': return 'Account';
        case 'grade_lock': return 'Quarter';
        case 'section_subject': return 'Section subject';
        case 'enrollment': return 'Enrollment';
        case 'school_year': return 'School year';
        case 'reviewer': return 'Reviewer';
        case 'section': return 'Section';
        case 'subject': return 'Subject';
        default: return ucfirst(str_replace('_', ' ', $type));
    }
}

function status_badge(string $status): string
{
    switch ($status) {
        case 'draft': $label = 'Draft'; break;
        case 'submitted': $label = 'Submitted'; break;
        case 'returned': $label = 'Returned'; break;
        case 'locked': $label = 'Published'; break;
        default: $label = ucfirst($status);
    }
    return '<span class="badge badge-' . e($status) . '">' . ($status === 'locked' ? icon('lock') : '') . e($label) . '</span>';
}
