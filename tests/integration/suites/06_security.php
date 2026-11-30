<?php
// T15 and general hardening checks

test('T15 Missing/invalid CSRF token → rejected on every state-changing API', function () {
    $c = as_user('teacher.reyes');
    $m = $GLOBALS['mapping']('Rizal', 10, 'ENG');
    eq(403, $c->request('PUT', '/api/teacher/grades', ['mapping_id' => $m, 'quarter' => 3, 'grades' => []], [], false)['status']);
    eq(403, $c->request('PUT', '/api/teacher/grades', ['mapping_id' => $m, 'quarter' => 3, 'grades' => []], ['X-CSRF-Token' => 'forged'], false)['status']);
    $a = as_user('ictadmin');
    eq(403, $a->request('POST', '/api/admin/subjects', ['subject_code' => 'CSRF', 'subject_name' => 'x'], [], false)['status']);
    eq(0, (int) $GLOBALS['db']->value('SELECT COUNT(*) FROM subjects WHERE subject_code = "CSRF"'));
    // cross-origin Origin header rejected even with a token
    eq(403, $a->request('POST', '/api/admin/subjects', ['subject_code' => 'CSRF', 'subject_name' => 'x'], ['Origin' => 'https://evil.example'])['status']);
});

test('T15 SQL injection inputs are handled safely', function () {
    $payloads = ["' OR '1'='1", "1; DROP TABLE users; --", "\" OR 1=1 #", "%' UNION SELECT password_hash FROM users -- "];
    foreach ($payloads as $p) {
        $r = client()->login($p, $p);
        eq(401, $r['status'], 'login ' . $p);
    }
    $GLOBALS['db']->exec('DELETE FROM login_attempts');
    $l = as_user('136500000001');
    foreach ($payloads as $p) {
        $r = $l->get('/api/reviewers?q=' . rawurlencode($p) . '&subject_id=' . rawurlencode($p) . '&quarter=' . rawurlencode($p));
        eq(200, $r['status']);
        eq([], $r['json']['data']['items']);
        ok(!str_contains($r['body'], '$argon2') && !str_contains($r['body'], '$2y$'), 'hash leaked');
        eq(200, $l->get('/api/me/grades?sy_id=' . rawurlencode($p))['status']);
    }
    $a = as_user('ictadmin');
    eq(200, $a->get('/admin/accounts?q=' . rawurlencode("' OR 1=1 -- ") . '&role=' . rawurlencode("admin' --"))['status']);
    eq(422, $a->post('/api/admin/enrollments', ['section_id' => 1, 'lrn' => "' OR 1=1"])['status']);
    ok((int) $GLOBALS['db']->value('SELECT COUNT(*) FROM users') > 5, 'users table intact');
});

test('Stored XSS is escaped in HTML output', function () {
    $a = as_user('ictadmin');
    $r = $a->post('/api/admin/subjects', ['subject_code' => 'XSS', 'subject_name' => '<script>alert(1)</script>']);
    eq(201, $r['status']);
    $page = $a->get('/admin/subjects')['body'];
    ok(!str_contains($page, '<script>alert(1)</script>') && str_contains($page, '&lt;script&gt;alert(1)&lt;/script&gt;'), 'not escaped');
});

test('Sensitive files are not reachable through the web root', function () {
    $c = client();
    foreach (['/.env', '/../.env', '/config/config.php', '/storage/reviewers/', '/app/bootstrap.php', '/database/migrations/001_create_schema.sql'] as $p) {
        $r = $c->get($p);
        ok(!str_contains($r['body'], 'DB_PASS') && !str_contains($r['body'], 'CREATE TABLE') && !str_contains($r['body'], '<?php'), "leak at $p");
    }
    $file = (string) $GLOBALS['db']->value('SELECT file_path FROM reviewers LIMIT 1');
    $r = $c->get('/storage/reviewers/' . $file);
    ok(!str_starts_with($r['body'], '%PDF'), 'direct PDF URL bypass');
    $r2 = $c->get('/assets/../../storage/reviewers/' . $file);
    ok(!str_starts_with($r2['body'], '%PDF'), 'traversal via assets');
});

test('Session cookie is HttpOnly and SameSite; ID regenerated on login', function () {
    $c = client();
    $r = $c->get('/login');
    $cookie = $r['headers']['set-cookie'] ?? '';
    ok(stripos($cookie, 'httponly') !== false && stripos($cookie, 'samesite=lax') !== false, 'cookie flags: ' . $cookie);
    preg_match('/dtech_session=([^;]+)/', $cookie, $m1);
    $c->refreshCsrf();
    $login = $c->request('POST', '/login', http_build_query(['_csrf' => $c->csrf, 'identifier' => 'ictadmin', 'password' => PW]),
        ['Content-Type' => 'application/x-www-form-urlencoded'], false);
    preg_match('/dtech_session=([^;]+)/', $login['headers']['set-cookie'] ?? '', $m2);
    ok(isset($m1[1], $m2[1]) && $m1[1] !== $m2[1], 'session id not regenerated');
});

test('Consistent JSON error shape (400/401/403/404/405/409/422)', function () {
    $c = as_user('teacher.reyes');
    foreach ([
        [$c->request('PUT', '/api/teacher/grades', '{not json', ['Content-Type' => 'application/json']), 400],
        [client()->get('/api/reviewers'), 401],
        [$c->get('/api/reviewers'), 403],
        [$c->get('/api/teacher/grades?mapping_id=99999&quarter=1'), 404],
        [$c->request('DELETE', '/api/teacher/grades'), 405],
        [$c->put('/api/teacher/grades', ['mapping_id' => $GLOBALS['mapping']('Rizal', 10, 'ENG'), 'quarter' => 1, 'grades' => []]), 409],
        [$c->put('/api/teacher/grades', ['mapping_id' => 'x', 'quarter' => 1]), 422],
    ] as [$r, $code]) {
        eq($code, $r['status']);
        ok(($r['json']['ok'] ?? null) === false && isset($r['json']['error']['code'], $r['json']['error']['message']), "shape for $code");
    }
});

test('No server errors were logged during the test run', function () {
    $log = $GLOBALS['config']['root'] . '/storage/logs/app.log';
    $content = is_file($log) ? (string) file_get_contents($log) : '';
    $unexpected = array_filter(explode("\n", trim($content)), fn ($l) => $l !== '' && !str_contains($l, 'Reviewer file missing'));
    eq([], array_values($unexpected));
});
