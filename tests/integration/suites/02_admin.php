<?php
// Phase 3 — school years, sections, rosters, subjects, mappings, accounts (scoped)

test('Admin pages render (dashboard, rosters, subjects, verification, accounts, audit)', function () {
    $c = as_user('ictadmin');
    foreach (['/admin/dashboard', '/admin/rosters', '/admin/subjects', '/admin/grade-locks', '/admin/accounts', '/admin/audit-logs'] as $p) {
        eq(200, $c->get($p)['status'], $p);
    }
});

test('Admin creates a school year, section, subject and mapping', function () {
    $c = as_user('ictadmin');
    $r = $c->post('/api/admin/school-years', ['label' => '2027-2028', 'starts_on' => '2027-06-14', 'ends_on' => '2028-04-07', 'is_active' => false]);
    eq(201, $r['status'], json_encode($r['json']));
    $bad = $c->post('/api/admin/school-years', ['label' => '2027-2029', 'starts_on' => '2027-06-14', 'ends_on' => '2027-01-01']);
    eq(422, $bad['status']);
    ok(isset($bad['json']['error']['fields']['label'], $bad['json']['error']['fields']['ends_on']), 'field errors');

    $syNew = $r['json']['data']['sy_id'];
    $adv = (int) $GLOBALS['db']->value('SELECT user_id FROM users WHERE username = "adviser.garcia"');
    $s = $c->post('/api/admin/sections', ['sy_id' => $syNew, 'grade_level' => 7, 'name' => 'Bonifacio', 'adviser_id' => $adv]);
    eq(201, $s['status'], json_encode($s['json']));
    $dup = $c->post('/api/admin/sections', ['sy_id' => $syNew, 'grade_level' => 7, 'name' => 'Bonifacio']);
    eq(422, $dup['status']);
    $g = $c->post('/api/admin/sections', ['sy_id' => $syNew, 'grade_level' => 13, 'name' => 'X']);
    eq(422, $g['status'], 'grade 13 rejected');

    $sub = $c->post('/api/admin/subjects', ['subject_code' => 'res', 'subject_name' => 'Research']);
    eq(201, $sub['status']);
    eq('RES', $sub['json']['data']['subject_code']);

    $t = (int) $GLOBALS['db']->value('SELECT user_id FROM users WHERE username = "teacher.reyes"');
    $m = $c->post('/api/admin/mappings', ['section_id' => $s['json']['data']['section_id'], 'subject_id' => $sub['json']['data']['subject_id'], 'teacher_id' => $t]);
    eq(201, $m['status']);
    // learner cannot be assigned as teacher
    $lu = (int) $GLOBALS['db']->value('SELECT user_id FROM users WHERE role = "learner" LIMIT 1');
    $bad = $c->patch('/api/admin/mappings/' . $m['json']['data']['mapping_id'], ['teacher_id' => $lu]);
    eq(422, $bad['status']);
    // removable while no grades exist
    eq(200, $c->delete('/api/admin/mappings/' . $m['json']['data']['mapping_id'])['status']);
});

test('Adviser scope: can manage own section, not another adviser\'s', function () {
    global $mapping;
    $santos = as_user('adviser.santos');
    $rizal = (int) $GLOBALS['db']->value('SELECT section_id FROM sections WHERE name = "Rizal" AND grade_level = 10');
    $mabini = (int) $GLOBALS['db']->value('SELECT section_id FROM sections WHERE name = "Mabini"');
    // enroll unenrolled learner into own section
    $r = $santos->post('/api/admin/enrollments', ['section_id' => $rizal, 'lrn' => '136500000099']);
    eq(201, $r['status'], json_encode($r['json']));
    // already enrolled this year
    $dup = $santos->post('/api/admin/enrollments', ['section_id' => $rizal, 'lrn' => '136500000099']);
    eq(422, $dup['status']);
    // other adviser's section → 403
    $x = $santos->post('/api/admin/enrollments', ['section_id' => $mabini, 'lrn' => '136500000099']);
    eq(403, $x['status']);
    eq(403, $santos->patch('/api/admin/mappings/' . $mapping('Mabini', 8, 'ENG'), ['teacher_id' => null])['status']);
    // adviser cannot create accounts / subjects / school years
    eq(403, $santos->post('/api/admin/users', ['role' => 'teacher', 'username' => 'x.y', 'first_name' => 'X', 'last_name' => 'Y'])['status']);
    eq(403, $santos->post('/api/admin/subjects', ['subject_code' => 'ZZ', 'subject_name' => 'Zz'])['status']);
    // unenroll learner without grades OK
    eq(200, $santos->delete('/api/admin/enrollments/' . $r['json']['data']['enrollment_id'])['status']);
    // unenroll learner WITH grades → 409 (academic history preserved)
    $eid = (int) $GLOBALS['db']->value('SELECT enrollment_id FROM enrollments WHERE learner_id = ? AND sy_id = ?', [$GLOBALS['learnerA'], $GLOBALS['syCur']]);
    eq(409, $santos->delete('/api/admin/enrollments/' . $eid)['status']);
});

test('Admin provisions learner + staff accounts with one-time temporary password', function () {
    $c = as_user('ictadmin');
    $mabini = (int) $GLOBALS['db']->value('SELECT section_id FROM sections WHERE name = "Mabini"');
    $r = $c->post('/api/admin/users', ['role' => 'learner', 'lrn' => '136500000050', 'first_name' => 'Lara', 'last_name' => 'Test', 'section_id' => $mabini]);
    eq(201, $r['status'], json_encode($r['json']));
    $temp = $r['json']['data']['temporary_password'];
    ok(strlen($temp) >= 12, 'temp password length');
    $login = client()->login('136500000050', $temp);
    ok(str_ends_with($login['headers']['location'], '/password'), 'must change password');
    $badLrn = $c->post('/api/admin/users', ['role' => 'learner', 'lrn' => '12345', 'first_name' => 'A', 'last_name' => 'B']);
    eq(422, $badLrn['status']);
    $s = $c->post('/api/admin/users', ['role' => 'teacher', 'username' => 'Teacher.New', 'first_name' => 'New', 'last_name' => 'Teacher']);
    eq(201, $s['status']);
    eq('teacher.new', $s['json']['data']['user']['username']);
    // audit entry does not contain the full LRN
    $after = (string) $GLOBALS['db']->value('SELECT after_json FROM audit_logs WHERE action = "user.create" ORDER BY audit_id DESC LIMIT 1 OFFSET 1');
    ok(!str_contains($after, '136500000050'), 'full LRN logged in audit');
});

test('Password reset: admin any account; adviser only own learners', function () {
    $admin = as_user('ictadmin');
    $uid = (int) $GLOBALS['db']->value('SELECT user_id FROM users WHERE username = "136500000003"');
    $r = $admin->post("/api/admin/users/$uid/reset-password");
    eq(200, $r['status']);
    $GLOBALS['db']->exec('UPDATE users SET password_hash = ?, must_change_password = 0 WHERE user_id = ?', [App\Services\AuthService::hash(PW), $uid]);
    $garcia = as_user('adviser.garcia');
    eq(403, $garcia->post("/api/admin/users/$uid/reset-password")['status']);
    $santos = as_user('adviser.santos');
    eq(200, $santos->post("/api/admin/users/$uid/reset-password")['status']);
    $GLOBALS['db']->exec('UPDATE users SET password_hash = ?, must_change_password = 0 WHERE user_id = ?', [App\Services\AuthService::hash(PW), $uid]);
});

test('Admin cannot deactivate own account', function () {
    $c = as_user('ictadmin');
    $me = (int) $GLOBALS['db']->value('SELECT user_id FROM users WHERE username = "ictadmin"');
    eq(409, $c->patch("/api/admin/users/$me", ['is_active' => false])['status']);
});
