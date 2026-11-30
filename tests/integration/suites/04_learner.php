<?php
// Phase 5 — learner grade viewer and calculator (T01, T05, T07 server side, T09 data)

test('Learner pages render (dashboard, grades, calculator, profile)', function () {
    $c = as_user('136500000001');
    foreach (['/learner/dashboard', '/learner/grades', '/learner/calculator', '/learner/profile'] as $p) {
        $r = $c->get($p);
        eq(200, $r['status'], $p);
    }
    $d = $c->get('/learner/dashboard')['body'];
    ok(str_contains($d, 'Andrea Dela Cruz') && str_contains($d, 'Rizal') && str_contains($d, '2026-2027'), 'dashboard identity');
    ok(str_contains($c->get('/learner/calculator')['body'], 'Estimate only'), 'estimate label');
});

test('T01 Learner cannot read another learner\'s grades (client IDs ignored)', function () {
    $c = as_user('136500000001');
    $mine = $c->get('/api/me/grades')['json']['data'];
    $other = $GLOBALS['learnerB'];
    $otherLrn = '136500000003';
    $minePrev = $c->get('/api/me/grades?sy_id=1')['json']['data'];
    foreach (["?learner_id=$other" => $mine, "?lrn=$otherLrn" => $mine, "?learner_id=$other&sy_id=1" => $minePrev] as $q => $expected) {
        $r = $c->get('/api/me/grades' . $q);
        eq(200, $r['status']);
        eq($expected['enrollment'], $r['json']['data']['enrollment'], $q);
        eq($expected['subjects'], $r['json']['data']['subjects'], "data changed for $q");
    }
    ok(!str_contains(json_encode($c->get('/api/me/grades?lrn=' . $otherLrn)['json']), 'Bautista'), 'other learner name leaked');
    // No learner route accepts another learner's ID in the path
    eq(404, $c->get("/api/learners/$other/grades")['status']);
});

test('T05 Learner sees only locked/published quarters (draft/submitted/returned hidden)', function () {
    global $mapping;
    $c = as_user('136500000001');
    $subjects = [];
    foreach ($c->get('/api/me/grades')['json']['data']['subjects'] as $s) {
        $subjects[$s['subject_code']] = $s;
    }
    $L = $GLOBALS['learnerA'];
    $db = $GLOBALS['db'];
    foreach ($subjects as $code => $s) {
        $m = $mapping('Rizal', 10, $code);
        for ($q = 1; $q <= 4; $q++) {
            $status = $db->value('SELECT status FROM grade_locks WHERE mapping_id = ? AND quarter = ?', [$m, $q]) ?? 'draft';
            $raw = $db->value("SELECT q$q FROM quarterly_grades WHERE learner_id = ? AND subject_id = ? AND sy_id = ?", [$L, $s['subject_id'], $GLOBALS['syCur']]);
            if ($status === 'locked') {
                eq($raw === null ? null : (int) $raw, $s["q$q"], "$code Q$q published");
            } else {
                eq(null, $s["q$q"], "$code Q$q ($status) must be hidden");
            }
        }
        eq(null, $s['final_rating'], "$code final hidden (not all quarters published)");
    }
    // A submitted quarter with a stored value exists in the DB (SCI Q2) but is hidden:
    ok($db->value('SELECT q2 FROM quarterly_grades WHERE learner_id = ? AND subject_id = ? AND sy_id = ?', [$L, $GLOBALS['sub']('SCI'), $GLOBALS['syCur']]) !== null, 'precondition');
    eq(null, $subjects['SCI']['q2']);
});

test('Previous school year: all quarters published → final ratings and GWA shown', function () {
    $c = as_user('136500000001');
    $prev = (int) $GLOBALS['db']->value('SELECT sy_id FROM school_years WHERE label = "2025-2026"');
    $d = $c->get("/api/me/grades?sy_id=$prev")['json']['data'];
    eq('2025-2026', $d['school_year']['label']);
    eq(9, $d['enrollment']['grade_level']);
    foreach ($d['subjects'] as $s) {
        ok(is_int($s['final_rating']), 'final missing for ' . $s['subject_code']);
        eq((int) floor(($s['q1'] + $s['q2'] + $s['q3'] + $s['q4']) / 4 + 0.5), $s['final_rating'], 'final formula');
    }
    ok(is_int($d['summary']['gwa']) && is_array($d['summary']['tier']), 'gwa + tier');
});

test('T07 Calculator is read-only: no endpoint writes hypothetical scores', function () {
    $c = as_user('136500000001');
    $before = $GLOBALS['db']->value('SELECT MD5(GROUP_CONCAT(CONCAT_WS(",", grade_id, q1, q2, q3, q4, final_rating) ORDER BY grade_id)) FROM quarterly_grades');
    // a learner attempting to write grades through any route is refused
    eq(403, $c->put('/api/teacher/grades', ['mapping_id' => 1, 'quarter' => 3, 'grades' => [['learner_id' => $GLOBALS['learnerA'], 'rating' => 100]]])['status']);
    eq(405, $c->post('/api/me/grades', ['q3' => 100])['status']);
    $c->get('/learner/calculator');
    $c->get('/api/me/grades');
    eq($before, $GLOBALS['db']->value('SELECT MD5(GROUP_CONCAT(CONCAT_WS(",", grade_id, q1, q2, q3, q4, final_rating) ORDER BY grade_id)) FROM quarterly_grades'));
});

test('Learner with no enrollment gets an empty state, not an error', function () {
    $c = as_user('136500000099');
    $r = $c->get('/api/me/grades');
    eq(200, $r['status']);
    eq(null, $r['json']['data']['school_year']);
    eq(200, $c->get('/learner/dashboard')['status']);
});
