<?php /** @var array $user @var array $enrollments */
$cur = null;
foreach ($enrollments as $en) { if ($en['is_active']) { $cur = $en; break; } }
$cur = $cur ?? ($enrollments[0] ?? null);
?>
<header class="page-head">
  <div class="page-title">
    <h1>Profile</h1>
    <p class="lead">Your learner account details.</p>
  </div>
  <div class="page-actions">
    <a class="btn btn-primary" href="<?= e(base_path()) ?>/password"><?= icon('lock') ?>Change password</a>
  </div>
</header>
<div class="profile-grid">
  <section class="card identity" aria-labelledby="id-name">
    <h2 id="id-name"><?= e($user['first_name'] . ' ' . $user['last_name']) ?></h2>
    <dl class="identity-list">
      <div><dt>Learner Reference Number (LRN)</dt><dd class="mono"><?= e($user['lrn']) ?></dd></div>
      <div><dt>Grade &amp; section</dt><dd><?= $cur ? 'Grade ' . e($cur['grade_level']) . ' – ' . e($cur['section_name']) : 'Not enrolled yet' ?></dd></div>
      <div><dt>Adviser</dt><dd><?= e($cur['adviser_name'] ?? '—') ?></dd></div>
      <div><dt>Role</dt><dd>Learner</dd></div>
    </dl>
    <p class="hint">Name or LRN incorrect? Contact your class adviser.</p>
  </section>
  <section class="card card-flush">
    <div class="card-head"><h2>Enrollment history</h2></div>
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
