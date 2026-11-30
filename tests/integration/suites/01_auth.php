<?php
// Phase 2 — authentication, sessions, RBAC, CSRF

test('Login page renders with DTech branding and CSRF token', function () {
    $c = client();
    $r = $c->get('/login');
    eq(200, $r['status']);
    ok(str_contains($r['body'], 'dtech-logo.png') && str_contains($r['body'], 'name="_csrf"'), 'logo/csrf missing');
    ok(($r['headers']['x-content-type-options'] ?? '') === 'nosniff', 'nosniff header missing');
    ok(str_contains($r['headers']['content-security-policy'] ?? '', "default-src 'self'"), 'CSP missing');
});

test('Wrong password shows generic message (no account enumeration)', function () {
    $a = client()->login('ictadmin', 'nope-wrong-1');
    $b = client()->login('no.such.user', 'nope-wrong-1');
    eq(401, $a['status']);
    eq(401, $b['status']);
    ok(str_contains($a['body'], 'LRN/username or password is incorrect') && str_contains($b['body'], 'LRN/username or password is incorrect'), 'messages differ');
});

test('Learner logs in with LRN; staff username cannot be used as learner LRN', function () {
    $r = client()->login('136500000001', PW);
    eq(303, $r['status']);
    ok(str_ends_with($r['headers']['location'], '/learner/dashboard'), 'wrong redirect ' . $r['headers']['location']);
    $r2 = client()->login('teacher.reyes', PW);
    ok(str_ends_with($r2['headers']['location'], '/teacher/dashboard'), 'teacher redirect');
});

test('First login forces password change; dashboard blocked until changed', function () {
    $c = client();
    $r = $c->login('136500000002', PW);
    ok(str_ends_with($r['headers']['location'], '/password'), 'not redirected to /password');
    $d = $c->get('/learner/dashboard');
    eq(303, $d['status']);
    $api = $c->get('/api/me/grades');
    eq(403, $api['status']);
    eq('password_change_required', $api['json']['error']['code'] ?? null);
    // weak password rejected
    $c->refreshCsrf('/password');
    $bad = $c->request('POST', '/password', http_build_query(['_csrf' => $c->csrf, 'current_password' => PW, 'new_password' => 'short', 'confirm_password' => 'short']),
        ['Content-Type' => 'application/x-www-form-urlencoded'], false);
    eq(422, $bad['status']);
    $good = $c->request('POST', '/password', http_build_query(['_csrf' => $c->csrf, 'current_password' => PW, 'new_password' => 'NewSecret2026', 'confirm_password' => 'NewSecret2026']),
        ['Content-Type' => 'application/x-www-form-urlencoded'], false);
    eq(303, $good['status']);
    eq(200, $c->get('/learner/dashboard')['status']);
    // restore for later tests
    $GLOBALS['db']->exec('UPDATE users SET password_hash = ?, must_change_password = 0 WHERE username = "136500000002"', [App\Services\AuthService::hash(PW)]);
});

test('Unauthenticated API returns 401 JSON; pages redirect to login', function () {
    $c = client();
    $r = $c->get('/api/me/grades');
    eq(401, $r['status']);
    eq('unauthenticated', $r['json']['error']['code'] ?? null);
    $p = $c->get('/learner/grades');
    eq(303, $p['status']);
});

test('Role middleware: learner cannot reach teacher/admin areas (403)', function () {
    $c = as_user('136500000001');
    eq(403, $c->get('/teacher/grades')['status']);
    eq(403, $c->get('/admin/rosters')['status']);
    eq(403, $c->get('/api/teacher/grades?mapping_id=1&quarter=1')['status']);
    $t = as_user('teacher.reyes');
    eq(403, $t->get('/admin/accounts')['status']);
    eq(403, $t->get('/learner/grades')['status']);
    $adv = as_user('adviser.santos');
    eq(403, $adv->get('/admin/accounts')['status'], 'adviser must not manage accounts');
    eq(403, $adv->get('/admin/audit-logs')['status'], 'audit logs restricted');
});

test('Logout invalidates the session', function () {
    $c = as_user('teacher.cruz');
    eq(200, $c->get('/teacher/dashboard')['status']);
    $r = $c->request('POST', '/logout', http_build_query(['_csrf' => $c->csrf]), ['Content-Type' => 'application/x-www-form-urlencoded'], false);
    eq(303, $r['status']);
    eq(303, $c->get('/teacher/dashboard')['status']);
});

test('Login rate limiting after repeated failures', function () {
    $c = client();
    for ($i = 0; $i < 5; $i++) {
        $c->login('teacher.cruz', 'wrong-pass-' . $i);
    }
    $r = $c->login('teacher.cruz', PW);   // correct password, but throttled
    eq(429, $r['status']);
    ok(str_contains($r['body'], 'Too many sign-in attempts'), 'throttle message');
    $GLOBALS['db']->exec('DELETE FROM login_attempts');
});

test('Deactivated account cannot sign in and existing session ends', function () {
    $c = as_user('teacher.cruz');
    $GLOBALS['db']->exec('UPDATE users SET is_active = 0 WHERE username = "teacher.cruz"');
    eq(303, $c->get('/teacher/dashboard')['status']);
    eq(401, client()->login('teacher.cruz', PW)['status']);
    $GLOBALS['db']->exec('UPDATE users SET is_active = 1 WHERE username = "teacher.cruz"');
    $GLOBALS['db']->exec('DELETE FROM login_attempts');
});
