<?php /** @var array $user @var array $enrollments */ ?>
<section class="page-head"><div><h1>Profile</h1><p class="lead">Your learner account details.</p></div></section>
<div class="grid grid-2">
  <section class="card">
    <h2>Learner information</h2>
    <dl class="stack">
      <div><dt class="label">Name</dt><dd class="mt-0"><?= e($user['first_name'] . ' ' . $user['last_name']) ?></dd></div>
      <div><dt class="label">Learner Reference Number (LRN)</dt><dd class="mono"><?= e($user['lrn']) ?></dd></div>
      <div><dt class="label">Role</dt><dd>Learner</dd></div>
    </dl>
    <p class="hint">Name or LRN incorrect? Contact your class adviser.</p>
    <a class="btn btn-primary" href="<?= e(base_path()) ?>/password"><?= icon('lock') ?>Change password</a>
  </section>
  <section class="card">
    <h2>Enrollment history</h2>
    <?php if (!$enrollments): ?>
      <div class="state"><strong>No enrollment records</strong></div>
    <?php else: ?>
    <div class="table-wrap"><table class="table">
      <thead><tr><th scope="col">School year</th><th scope="col">Grade &amp; section</th><th scope="col">Adviser</th></tr></thead>
      <tbody>
      <?php foreach ($enrollments as $en): ?>
        <tr><td><?= e($en['label']) ?><?= $en['is_active'] ? ' <span class="badge badge-q">Current</span>' : '' ?></td><td>Grade <?= e($en['grade_level']) ?> – <?= e($en['section_name']) ?></td><td><?= e($en['adviser_name'] ?? '—') ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endif; ?>
  </section>
</div>
