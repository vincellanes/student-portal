<?php
// Phase 4 — encoding, triggers, submission, verification, locking (T02, T03, T04, T06, T17, T18)

test('Teacher pages render; roster loads for own assignment', function () {
    global $mapping;
    $t = as_user('teacher.cruz');
    eq(200, $t->get('/teacher/dashboard')['status']);
    eq(200, $t->get('/teacher/grades')['status']);
    $r = $t->get('/api/teacher/grades?mapping_id=' . $mapping('Rizal', 10, 'TLE') . '&quarter=2');
    eq(200, $r['status']);
    eq('draft', $r['json']['data']['status']);
    ok(count($r['json']['data']['learners']) === 6, 'roster size');
});

test('T02 Teacher edits unassigned subject → denied', function () {
    global $mapping;
    $t = as_user('teacher.cruz');
    $m = $mapping('Rizal', 10, 'ENG');   // taught by teacher.reyes
    eq(403, $t->get("/api/teacher/grades?mapping_id=$m&quarter=3")['status']);
    $r = $t->put('/api/teacher/grades', ['mapping_id' => $m, 'quarter' => 3, 'grades' => [['learner_id' => $GLOBALS['learnerA'], 'rating' => 90]]]);
    eq(403, $r['status']);
    eq(null, $GLOBALS['db']->value('SELECT q3 FROM quarterly_grades WHERE learner_id = ? AND subject_id = ? AND sy_id = ?', [$GLOBALS['learnerA'], $GLOBALS['sub']('ENG'), $GLOBALS['syCur']]));
});

test('Validation: out-of-range / non-integer / foreign learner rejected atomically (422)', function () {
    global $mapping;
    $t = as_user('teacher.cruz');
    $m = $mapping('Rizal', 10, 'TLE');
    $before = $GLOBALS['db']->all('SELECT learner_id, q2 FROM quarterly_grades WHERE subject_id = ? AND sy_id = ? ORDER BY learner_id', [$GLOBALS['sub']('TLE'), $GLOBALS['syCur']]);
    foreach ([101, -1, '9a', 92.5] as $bad) {
        $r = $t->put('/api/teacher/grades', ['mapping_id' => $m, 'quarter' => 2, 'grades' => [
            ['learner_id' => $GLOBALS['learnerA'], 'rating' => 88],
            ['learner_id' => $GLOBALS['learnerB'], 'rating' => $bad],
        ]]);
        eq(422, $r['status'], 'bad=' . json_encode($bad));
    }
    $mabiniLearner = (int) $GLOBALS['db']->value('SELECT learner_id FROM learners WHERE lrn = "136500000011"');
    eq(422, $t->put('/api/teacher/grades', ['mapping_id' => $m, 'quarter' => 2, 'grades' => [['learner_id' => $mabiniLearner, 'rating' => 90]]])['status']);
    eq(422, $t->put('/api/teacher/grades', ['mapping_id' => $m, 'quarter' => 5, 'grades' => []])['status']);
    $after = $GLOBALS['db']->all('SELECT learner_id, q2 FROM quarterly_grades WHERE subject_id = ? AND sy_id = ? ORDER BY learner_id', [$GLOBALS['sub']('TLE'), $GLOBALS['syCur']]);
    eq($before, $after, 'nothing saved');
});

test('T03 Four grades 90,92,94,96 saved → stored final_rating = 93', function () {
    global $mapping;
    $t = as_user('teacher.cruz');
    $m = $mapping('Rizal', 10, 'TLE');
    $L = $GLOBALS['learnerB'];
    // TLE: Q1 locked, Q2 draft. Use a fresh learner row in Q3/Q4 via direct DB for Q1/Q2 seed values, then API for Q3/Q4.
    $GLOBALS['db']->exec('UPDATE quarterly_grades SET q1 = 90, q2 = 92 WHERE learner_id = ? AND subject_id = ? AND sy_id = ?', [$L, $GLOBALS['sub']('TLE'), $GLOBALS['syCur']]);
    eq(200, $t->put('/api/teacher/grades', ['mapping_id' => $m, 'quarter' => 3, 'grades' => [['learner_id' => $L, 'rating' => 94]]])['status']);
    eq(null, $GLOBALS['db']->value('SELECT final_rating FROM quarterly_grades WHERE learner_id = ? AND subject_id = ? AND sy_id = ?', [$L, $GLOBALS['sub']('TLE'), $GLOBALS['syCur']]), 'final must be NULL with Q4 missing');
    $r = $t->put('/api/teacher/grades', ['mapping_id' => $m, 'quarter' => 4, 'grades' => [['learner_id' => $L, 'rating' => '96']]]);
    eq(200, $r['status']);
    eq(93, (int) $GLOBALS['db']->value('SELECT final_rating FROM quarterly_grades WHERE learner_id = ? AND subject_id = ? AND sy_id = ?', [$L, $GLOBALS['sub']('TLE'), $GLOBALS['syCur']]));
});

test('T04 One quarter cleared → final_rating becomes NULL', function () {
    global $mapping;
    $t = as_user('teacher.cruz');
    $L = $GLOBALS['learnerB'];
    $r = $t->put('/api/teacher/grades', ['mapping_id' => $mapping('Rizal', 10, 'TLE'), 'quarter' => 4, 'grades' => [['learner_id' => $L, 'rating' => null]]]);
    eq(200, $r['status']);
    eq(null, $GLOBALS['db']->value('SELECT final_rating FROM quarterly_grades WHERE learner_id = ? AND subject_id = ? AND sy_id = ?', [$L, $GLOBALS['sub']('TLE'), $GLOBALS['syCur']]));
    // tidy: clear Q3 too
    $t->put('/api/teacher/grades', ['mapping_id' => $mapping('Rizal', 10, 'TLE'), 'quarter' => 3, 'grades' => [['learner_id' => $L, 'rating' => null]]]);
});

test('T06 Teacher edits locked quarter → 409; no change', function () {
    global $mapping;
    $t = as_user('teacher.cruz');
    $m = $mapping('Rizal', 10, 'TLE');
    $before = $GLOBALS['db']->value('SELECT q1 FROM quarterly_grades WHERE learner_id = ? AND subject_id = ? AND sy_id = ?', [$GLOBALS['learnerA'], $GLOBALS['sub']('TLE'), $GLOBALS['syCur']]);
    $r = $t->put('/api/teacher/grades', ['mapping_id' => $m, 'quarter' => 1, 'grades' => [['learner_id' => $GLOBALS['learnerA'], 'rating' => 60]]]);
    eq(409, $r['status']);
    eq($before, $GLOBALS['db']->value('SELECT q1 FROM quarterly_grades WHERE learner_id = ? AND subject_id = ? AND sy_id = ?', [$GLOBALS['learnerA'], $GLOBALS['sub']('TLE'), $GLOBALS['syCur']]));
});

test('Submit incomplete quarter rejected; complete quarter submitted then read-only', function () {
    global $mapping;
    $t = as_user('teacher.cruz');
    $m = $mapping('Rizal', 10, 'TLE');
    eq(422, $t->post('/api/teacher/grade-submissions', ['mapping_id' => $m, 'quarter' => 2])['status'], 'two learners lack Q2');
    $roster = $t->get("/api/teacher/grades?mapping_id=$m&quarter=2")['json']['data']['learners'];
    $grades = array_map(fn ($l) => ['learner_id' => $l['learner_id'], 'rating' => $l['rating'] ?? 87], $roster);
    eq(200, $t->put('/api/teacher/grades', ['mapping_id' => $m, 'quarter' => 2, 'grades' => $grades])['status']);
    $s = $t->post('/api/teacher/grade-submissions', ['mapping_id' => $m, 'quarter' => 2]);
    eq(200, $s['status'], json_encode($s['json']));
    eq(409, $t->put('/api/teacher/grades', ['mapping_id' => $m, 'quarter' => 2, 'grades' => [['learner_id' => $GLOBALS['learnerA'], 'rating' => 70]]])['status']);
    eq(409, $t->post('/api/teacher/grade-submissions', ['mapping_id' => $m, 'quarter' => 2])['status']);
});

test('Adviser returns with reason → teacher edits → resubmits → adviser approves (publish)', function () {
    global $mapping;
    $m = $mapping('Rizal', 10, 'TLE');
    $lockId = (int) $GLOBALS['db']->value('SELECT lock_id FROM grade_locks WHERE mapping_id = ? AND quarter = 2', [$m]);
    $adv = as_user('adviser.santos');
    eq(200, $adv->get("/api/admin/grade-locks/$lockId")['status']);
    eq(422, $adv->post("/api/admin/grade-locks/$lockId/decision", ['action' => 'return'])['status'], 'reason required');
    $r = $adv->post("/api/admin/grade-locks/$lockId/decision", ['action' => 'return', 'reason' => 'Check learner 2 rating']);
    eq('returned', $r['json']['data']['status'] ?? null);
    $t = as_user('teacher.cruz');
    $roster = $t->get("/api/teacher/grades?mapping_id=$m&quarter=2")['json']['data'];
    eq('Check learner 2 rating', $roster['reason']);
    eq(200, $t->put('/api/teacher/grades', ['mapping_id' => $m, 'quarter' => 2, 'grades' => [['learner_id' => $GLOBALS['learnerB'], 'rating' => 89]]])['status']);
    eq(200, $t->post('/api/teacher/grade-submissions', ['mapping_id' => $m, 'quarter' => 2])['status']);
    // other adviser cannot decide
    eq(403, as_user('adviser.garcia')->post("/api/admin/grade-locks/$lockId/decision", ['action' => 'approve'])['status']);
    eq(403, $t->post("/api/admin/grade-locks/$lockId/decision", ['action' => 'approve'])['status'], 'teacher cannot approve');
    $ap = $adv->post("/api/admin/grade-locks/$lockId/decision", ['action' => 'approve']);
    eq('locked', $ap['json']['data']['status'] ?? null);
    eq(409, $adv->post("/api/admin/grade-locks/$lockId/decision", ['action' => 'approve'])['status'], 'double approve');
});

test('T18 Reopen published quarter → audit reason recorded; hidden until republished', function () {
    global $mapping;
    $m = $mapping('Rizal', 10, 'TLE');
    $lockId = (int) $GLOBALS['db']->value('SELECT lock_id FROM grade_locks WHERE mapping_id = ? AND quarter = 2', [$m]);
    $adv = as_user('adviser.santos');
    $learner = as_user('136500000001');
    $see = fn () => array_values(array_filter($learner->get('/api/me/grades')['json']['data']['subjects'], fn ($s) => $s['subject_code'] === 'TLE'))[0]['q2'];
    ok($see() !== null, 'Q2 TLE visible after publish');
    eq(422, $adv->post("/api/admin/grade-locks/$lockId/decision", ['action' => 'reopen', 'reason' => ''])['status']);
    $r = $adv->post("/api/admin/grade-locks/$lockId/decision", ['action' => 'reopen', 'reason' => 'Encoding error for one learner']);
    eq('returned', $r['json']['data']['status'] ?? null);
    $audit = $GLOBALS['db']->one('SELECT * FROM audit_logs WHERE action = "grades.reopen" AND entity_id = ? ORDER BY audit_id DESC LIMIT 1', [$lockId]);
    ok($audit && str_contains($audit['after_json'], 'Encoding error for one learner'), 'audit reason');
    eq(null, $see(), 'hidden after reopen');
    $t = as_user('teacher.cruz');
    eq(200, $t->post('/api/teacher/grade-submissions', ['mapping_id' => $m, 'quarter' => 2])['status']);
    eq(null, $see(), 'still hidden while submitted');
    $adv->post("/api/admin/grade-locks/$lockId/decision", ['action' => 'approve']);
    ok($see() !== null, 'visible again after republish');
});

test('T17 Concurrent lock and grade edit → no edit committed after lock', function () {
    global $mapping, $config;
    $m = $mapping('Rizal', 10, 'SCI');   // Q2 submitted in seed
    $q = 3;
    $t = as_user('teacher.reyes');
    $roster = $t->get("/api/teacher/grades?mapping_id=$m&quarter=$q")['json']['data']['learners'];
    $grades = array_map(fn ($l) => ['learner_id' => $l['learner_id'], 'rating' => 85], $roster);
    eq(200, $t->put('/api/teacher/grades', ['mapping_id' => $m, 'quarter' => $q, 'grades' => $grades])['status']);
    eq(200, $t->post('/api/teacher/grade-submissions', ['mapping_id' => $m, 'quarter' => $q])['status']);
    $lockId = (int) $GLOBALS['db']->value('SELECT lock_id FROM grade_locks WHERE mapping_id = ? AND quarter = ?', [$m, $q]);
    // Simulate: another connection holds the lock row (the adviser's approval transaction) …
    $other = new App\Core\Database($config['db']);
    $other->pdo()->beginTransaction();
    $other->one('SELECT * FROM grade_locks WHERE lock_id = ? FOR UPDATE', [$lockId]);
    // … the approval commits 'locked' while a teacher save is attempted right after.
    $other->exec('UPDATE grade_locks SET status = "locked", locked_at = UTC_TIMESTAMP() WHERE lock_id = ?', [$lockId]);
    $other->pdo()->commit();
    $r = $t->put('/api/teacher/grades', ['mapping_id' => $m, 'quarter' => $q, 'grades' => [['learner_id' => $GLOBALS['learnerA'], 'rating' => 50]]]);
    eq(409, $r['status']);
    eq(85, (int) $GLOBALS['db']->value('SELECT q3 FROM quarterly_grades WHERE learner_id = ? AND subject_id = ? AND sy_id = ?', [$GLOBALS['learnerA'], $GLOBALS['sub']('SCI'), $GLOBALS['syCur']]));

    // True concurrency: open a transaction that holds the lock row, fire a save in the background,
    // then flip to locked and commit. The save must block, then see 'locked' and return 409.
    $GLOBALS['db']->exec('UPDATE grade_locks SET status = "returned", locked_at = NULL WHERE lock_id = ?', [$lockId]);
    $other->pdo()->beginTransaction();
    $other->one('SELECT * FROM grade_locks WHERE lock_id = ? FOR UPDATE', [$lockId]);
    $cookieClient = $t;
    $mh = curl_multi_init();
    $ch = curl_init($GLOBALS['BASE'] . '/api/teacher/grades');
    $ref = new ReflectionProperty(HttpClient::class, 'jar');
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => 'PUT', CURLOPT_RETURNTRANSFER => true,
        CURLOPT_COOKIEFILE => $ref->getValue($cookieClient),
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json', 'X-CSRF-Token: ' . $cookieClient->csrf],
        CURLOPT_POSTFIELDS => json_encode(['mapping_id' => $m, 'quarter' => $q, 'grades' => [['learner_id' => $GLOBALS['learnerA'], 'rating' => 51]]]),
    ]);
    curl_multi_add_handle($mh, $ch);
    $start = microtime(true);
    do { curl_multi_exec($mh, $running); usleep(20000); } while ($running && microtime(true) - $start < 0.8);
    $other->exec('UPDATE grade_locks SET status = "locked", locked_at = UTC_TIMESTAMP() WHERE lock_id = ?', [$lockId]);
    $other->pdo()->commit();
    do { curl_multi_exec($mh, $running); usleep(20000); } while ($running);
    $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_multi_remove_handle($mh, $ch);
    curl_multi_close($mh);
    eq(409, $code, 'blocked save must observe the lock');
    eq(85, (int) $GLOBALS['db']->value('SELECT q3 FROM quarterly_grades WHERE learner_id = ? AND subject_id = ? AND sy_id = ?', [$GLOBALS['learnerA'], $GLOBALS['sub']('SCI'), $GLOBALS['syCur']]));
});

test('Grade saves and lock decisions are audited', function () {
    foreach (['grades.save', 'grades.submit', 'grades.return', 'grades.lock_publish', 'grades.reopen'] as $a) {
        ok((int) $GLOBALS['db']->value('SELECT COUNT(*) FROM audit_logs WHERE action = ?', [$a]) > 0, "missing audit $a");
    }
});
