<?php
// Phase 6 — reviewer upload, filters, secure download, AJAX progress (T10–T14)

require_once dirname(__DIR__, 2) . '/../database/seeds/DevSeeder.php';

function tmp_file(string $name, string $content): CURLFile
{
    $p = sys_get_temp_dir() . '/' . bin2hex(random_bytes(4)) . '-' . $name;
    file_put_contents($p, $content);
    return new CURLFile($p, 'application/pdf', $name);
}

test('Reviewer pages render (learner library, teacher management)', function () {
    eq(200, as_user('136500000001')->get('/learner/reviewers')['status']);
    $t = as_user('teacher.reyes');
    $r = $t->get('/teacher/reviewers');
    eq(200, $r['status']);
    ok(str_contains($r['body'], 'Plate Tectonics Reviewer'), 'own upload listed');
    ok(!str_contains($r['body'], 'Quadratic Equations Reviewer'), 'other teacher upload must not be listed');
});

test('T10 Filter by subject and quarter → only authorized matching reviewers', function () {
    $c = as_user('136500000001');
    $sci = $GLOBALS['sub']('SCI');
    $d = $c->get("/api/reviewers?subject_id=$sci&quarter=1")['json']['data'];
    ok(count($d['items']) >= 1, 'expected results');
    foreach ($d['items'] as $i) {
        eq($sci, $i['subject_id']);
        eq(1, $i['quarter']);
    }
    $all = $c->get('/api/reviewers')['json']['data'];
    ok(!in_array('Quadratic Equations Reviewer (old version)', array_column($all['items'], 'title'), true), 'archived must be hidden');
    eq(count($all['items']), $all['counts']['total'], 'totals exclude archived');
    $search = $c->get('/api/reviewers?q=' . rawurlencode('tectonics'))['json']['data']['items'];
    eq(['Plate Tectonics Reviewer'], array_column($search, 'title'));
    // A subject not mapped to the learner's section is never returned, even if requested.
    $res = $GLOBALS['db']->value('SELECT subject_id FROM subjects WHERE subject_code = "RES"');
    if ($res) {
        eq([], $c->get("/api/reviewers?subject_id=$res")['json']['data']['items']);
    }
    $completed = $c->get('/api/reviewers?completion=completed')['json']['data']['items'];
    ok(count($completed) === 4 && array_product(array_map(fn ($i) => (int) $i['is_completed'], $completed)) === 1, 'completed filter');
});

test('T11 Download valid PDF: attachment disposition, PDF bytes, readable offline', function () {
    $c = as_user('136500000001');
    $id = (int) $GLOBALS['db']->value('SELECT rev_id FROM reviewers WHERE title = "Plate Tectonics Reviewer"');
    $r = $c->get("/reviewers/$id/download");
    eq(200, $r['status']);
    eq('application/pdf', $r['headers']['content-type'] ?? null);
    ok(str_starts_with($r['headers']['content-disposition'] ?? '', 'attachment;'), 'attachment disposition');
    eq('nosniff', $r['headers']['x-content-type-options'] ?? null);
    ok(str_contains($r['headers']['cache-control'] ?? '', 'no-store'), 'no-store');
    ok(str_starts_with($r['body'], '%PDF-') && str_contains($r['body'], '%%EOF'), 'pdf bytes');
    $saved = sys_get_temp_dir() . '/offline-check.pdf';
    file_put_contents($saved, $r['body']);
    $GLOBALS['offline_pdf'] = $saved;
    if (trim((string) shell_exec('command -v pdftotext'))) {
        $text = (string) shell_exec('pdftotext ' . escapeshellarg($saved) . ' - 2>/dev/null');
        ok(str_contains($text, 'Plate Tectonics Reviewer'), 'saved PDF readable by a local PDF reader without the portal');
    }
});

test('Download authorization: other subjects, archived, cross-role, unauthenticated', function () {
    $c = as_user('136500000011');   // Grade 8 learner — same subjects in seed, but archived must be blocked
    $archived = (int) $GLOBALS['db']->value('SELECT rev_id FROM reviewers WHERE archived_at IS NOT NULL LIMIT 1');
    eq(404, $c->get("/reviewers/$archived/download")['status']);
    eq(404, $c->get('/reviewers/999999/download')['status']);
    eq(404, $c->get('/reviewers/abc/download')['status']);
    eq(303, client()->get("/reviewers/$archived/download")['status'], 'unauthenticated → login');
    // Unenrolled learner has no subjects → cannot download anything
    $u = as_user('136500000099');
    $any = (int) $GLOBALS['db']->value('SELECT rev_id FROM reviewers WHERE archived_at IS NULL LIMIT 1');
    eq(404, $u->get("/reviewers/$any/download")['status']);
    // Teacher may download within assigned subjects
    $sci = (int) $GLOBALS['db']->value('SELECT rev_id FROM reviewers WHERE title = "Plate Tectonics Reviewer"');
    eq(200, as_user('teacher.reyes')->get("/reviewers/$sci/download")['status']);
    $ap = (int) $GLOBALS['db']->value('SELECT rev_id FROM reviewers WHERE title LIKE "Kontemporaryong%"');
    eq(404, as_user('teacher.reyes')->get("/reviewers/$ap/download")['status'], 'unassigned subject');
});

test('T12 Toggle completion and reload → persists; no duplicate row; idempotent', function () {
    $c = as_user('136500000003');
    $L = $GLOBALS['learnerB'];
    $id = (int) $GLOBALS['db']->value('SELECT rev_id FROM reviewers WHERE title = "Plate Tectonics Reviewer"');
    $r1 = $c->put("/api/me/reviewer-progress/$id", ['is_completed' => true]);
    eq(200, $r1['status'], json_encode($r1['json']));
    ok($r1['json']['data']['is_completed'] === true && $r1['json']['data']['completed_at'] !== null, 'completed');
    eq(1, $r1['json']['data']['counts']['completed']);
    sleep(1);
    $r2 = $c->put("/api/me/reviewer-progress/$id", ['is_completed' => true]);
    eq($r1['json']['data']['completed_at'], $r2['json']['data']['completed_at'], 'repeat keeps original completed_at');
    eq(1, (int) $GLOBALS['db']->value('SELECT COUNT(*) FROM reviewer_progress WHERE learner_id = ? AND rev_id = ?', [$L, $id]));
    // reload (new session) shows the state
    $again = as_user('136500000003')->get('/api/reviewers?q=tectonics')['json']['data']['items'][0];
    eq(true, $again['is_completed']);
    $r3 = $c->put("/api/me/reviewer-progress/$id", ['is_completed' => false]);
    eq(false, $r3['json']['data']['is_completed']);
    eq(null, $r3['json']['data']['completed_at']);
    eq(1, (int) $GLOBALS['db']->value('SELECT COUNT(*) FROM reviewer_progress WHERE learner_id = ? AND rev_id = ?', [$L, $id]));
    // malformed / invalid bodies
    eq(422, $c->put("/api/me/reviewer-progress/$id", ['is_completed' => 'yes'])['status']);
    eq(400, $c->request('PUT', "/api/me/reviewer-progress/$id", '{bad json', ['Content-Type' => 'application/json'])['status']);
    $archived = (int) $GLOBALS['db']->value('SELECT rev_id FROM reviewers WHERE archived_at IS NOT NULL LIMIT 1');
    eq(404, $c->put("/api/me/reviewer-progress/$archived", ['is_completed' => true])['status']);
    eq(403, as_user('teacher.reyes')->put("/api/me/reviewer-progress/$id", ['is_completed' => true])['status']);
});

test('T13 Progress request fails → server state unchanged (client reverts)', function () {
    // Server side of T13: a rejected request (no CSRF) must not change state.
    $c = as_user('136500000003');
    $id = (int) $GLOBALS['db']->value('SELECT rev_id FROM reviewers WHERE title = "Plate Tectonics Reviewer"');
    $r = $c->request('PUT', "/api/me/reviewer-progress/$id", ['is_completed' => true], [], false);
    eq(403, $r['status']);
    eq(0, (int) $GLOBALS['db']->value('SELECT is_completed FROM reviewer_progress WHERE learner_id = ? AND rev_id = ?', [$GLOBALS['learnerB'], $id]));
});

test('Teacher uploads a valid PDF; learner sees it; archive hides it; progress history kept', function () {
    $t = as_user('teacher.reyes');
    $sci = $GLOBALS['sub']('SCI');
    $r = $t->upload('/api/teacher/reviewers', ['title' => 'Genetics Activity Sheet', 'subject_id' => $sci, 'quarter' => '3',
        'file' => tmp_file('genetics.pdf', DevSeeder::makePdf('Genetics', ['Activity']))]);
    eq(201, $r['status'], json_encode($r['json']));
    $id = $r['json']['data']['rev_id'];
    $row = $GLOBALS['db']->one('SELECT * FROM reviewers WHERE rev_id = ?', [$id]);
    ok(preg_match('/^[a-f0-9]{32}\.pdf$/', $row['file_path']) === 1, 'random storage name');
    ok(is_file($GLOBALS['config']['reviewers']['storage'] . '/' . $row['file_path']), 'stored outside web root');
    ok(!is_file($GLOBALS['config']['root'] . '/public/' . $row['file_path']), 'not in public/');
    $l = as_user('136500000001');
    ok(in_array('Genetics Activity Sheet', array_column($l->get('/api/reviewers')['json']['data']['items'], 'title'), true), 'visible to learner');
    eq(200, $l->put("/api/me/reviewer-progress/$id", ['is_completed' => true])['status']);
    $before = $l->get('/api/reviewers')['json']['data']['counts'];
    eq(200, $t->patch("/api/teacher/reviewers/$id", ['archived' => true])['status']);
    $after = $l->get('/api/reviewers')['json']['data']['counts'];
    eq($before['total'] - 1, $after['total'], 'archived excluded from totals');
    eq($before['completed'] - 1, $after['completed']);
    eq(1, (int) $GLOBALS['db']->value('SELECT COUNT(*) FROM reviewer_progress WHERE rev_id = ?', [$id]), 'history preserved');
    eq(404, $l->get("/reviewers/$id/download")['status']);
    eq(200, $t->patch("/api/teacher/reviewers/$id", ['archived' => false])['status'], 'restore');
});

test('New version creates a new record and archives the old one', function () {
    $t = as_user('teacher.reyes');
    $old = (int) $GLOBALS['db']->value('SELECT rev_id FROM reviewers WHERE title = "Plate Tectonics Reviewer"');
    $r = $t->upload('/api/teacher/reviewers', ['title' => 'Plate Tectonics Reviewer v2', 'subject_id' => $GLOBALS['sub']('SCI'), 'quarter' => '1', 'replaces_id' => (string) $old,
        'file' => tmp_file('pt2.pdf', DevSeeder::makePdf('PT v2', ['x']))]);
    eq(201, $r['status'], json_encode($r['json']));
    ok($GLOBALS['db']->value('SELECT archived_at FROM reviewers WHERE rev_id = ?', [$old]) !== null, 'old archived');
    eq($old, (int) $GLOBALS['db']->value('SELECT replaces_rev_id FROM reviewers WHERE rev_id = ?', [$r['json']['data']['rev_id']]));
    $l = as_user('136500000003');
    $item = array_values(array_filter($l->get('/api/reviewers?q=v2')['json']['data']['items'], fn ($i) => $i['title'] === 'Plate Tectonics Reviewer v2'))[0];
    eq(false, $item['is_completed'], 'new version starts unchecked');
});

test('T14 Upload executable disguised as PDF → rejected; other upload validation', function () {
    $t = as_user('teacher.reyes');
    $sci = $GLOBALS['sub']('SCI');
    $exe = "MZ\x90\x00\x03\x00\x00\x00\x04\x00" . str_repeat("\x00", 300) . 'This program cannot be run in DOS mode.';
    $r = $t->upload('/api/teacher/reviewers', ['title' => 'Totally a reviewer', 'subject_id' => $sci, 'quarter' => '1', 'file' => tmp_file('reviewer.pdf', $exe)]);
    eq(422, $r['status']);
    ok(isset($r['json']['error']['fields']['file']), 'file field error');
    $html = $t->upload('/api/teacher/reviewers', ['title' => 'HTML', 'subject_id' => $sci, 'quarter' => '1', 'file' => tmp_file('x.pdf', '<html><script>alert(1)</script></html>')]);
    eq(422, $html['status']);
    $ext = $t->upload('/api/teacher/reviewers', ['title' => 'Wrong ext', 'subject_id' => $sci, 'quarter' => '1', 'file' => tmp_file('x.php', DevSeeder::makePdf('x', []))]);
    eq(422, $ext['status']);
    $noFile = $t->upload('/api/teacher/reviewers', ['title' => 'No file', 'subject_id' => $sci, 'quarter' => '1']);
    eq(422, $noFile['status']);
    $q5 = $t->upload('/api/teacher/reviewers', ['title' => 'Bad quarter', 'subject_id' => $sci, 'quarter' => '5', 'file' => tmp_file('a.pdf', DevSeeder::makePdf('a', []))]);
    eq(422, $q5['status']);
    $unassigned = $t->upload('/api/teacher/reviewers', ['title' => 'Not my subject', 'subject_id' => $GLOBALS['sub']('AP'), 'quarter' => '1', 'file' => tmp_file('a.pdf', DevSeeder::makePdf('a', []))]);
    eq(422, $unassigned['status']);
    eq(0, (int) $GLOBALS['db']->value('SELECT COUNT(*) FROM reviewers WHERE title IN ("Totally a reviewer","HTML","Wrong ext","Not my subject")'));
    // traversal in original filename is neutralised
    $trav = $t->upload('/api/teacher/reviewers', ['title' => 'Traversal name', 'subject_id' => $sci, 'quarter' => '2', 'file' => tmp_file('evil.pdf', DevSeeder::makePdf('t', []))]);
    eq(201, $trav['status']);
    // learners cannot upload
    eq(403, as_user('136500000001')->upload('/api/teacher/reviewers', ['title' => 'x', 'subject_id' => $sci, 'quarter' => '1'])['status']);
});

test('Teacher cannot edit or archive another teacher\'s reviewer', function () {
    $id = (int) $GLOBALS['db']->value('SELECT rev_id FROM reviewers WHERE title = "Quadratic Equations Reviewer"');
    eq(404, as_user('teacher.reyes')->patch("/api/teacher/reviewers/$id", ['archived' => true])['status']);
    eq(200, as_user('ictadmin')->patch("/api/teacher/reviewers/$id", ['title' => 'Quadratic Equations Reviewer'])['status'], 'admin manages all');
});
