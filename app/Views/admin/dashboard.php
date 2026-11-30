<?php /** @var array $user @var ?array $sy @var array $sections @var array $counts @var array $pending @var int $teaching */
$submitted = (int) ($counts['submitted'] ?? 0);
$returned = (int) ($counts['returned'] ?? 0);
$learners = array_sum(array_column($sections, 'learner_count'));
?>
<section class="page-head">
  <div>
    <h1>Welcome, <?= e($user['first_name']) ?></h1>
    <p class="lead"><?= e(role_label($user['role'])) ?> · <?= $sy ? 'School year ' . e($sy['label']) : 'No active school year — set one under Rosters.' ?></p>
  </div>
  <?php if ($teaching): ?>
  <div class="page-head-actions"><a class="btn btn-ghost" href="<?= e(base_path()) ?>/teacher/grades"><?= icon('edit') ?>Encode my grades</a></div>
  <?php endif; ?>
</section>

<div class="tile-row">
  <a class="tile<?= $submitted ? ' tile-attention' : '' ?>" href="<?= e(base_path()) ?>/admin/grade-locks">
    <span class="tile-icon"><?= icon('shield') ?></span>
    <span class="tile-body"><strong><?= e($submitted) ?></strong><span>Quarter submission<?= $submitted === 1 ? '' : 's' ?> to review</span></span>
    <span class="tile-go" aria-hidden="true"><?= icon('chevron') ?></span>
  </a>
  <a class="tile" href="<?= e(base_path()) ?>/admin/grade-locks?status=returned">
    <span class="tile-icon"><?= icon('edit') ?></span>
    <span class="tile-body"><strong><?= e($returned) ?></strong><span>Returned to teachers</span></span>
    <span class="tile-go" aria-hidden="true"><?= icon('chevron') ?></span>
  </a>
  <a class="tile" href="<?= e(base_path()) ?>/admin/rosters">
    <span class="tile-icon"><?= icon('users') ?></span>
    <span class="tile-body"><strong><?= e($learners) ?></strong><span>Learners in <?= count($sections) ?> section<?= count($sections) === 1 ? '' : 's' ?></span></span>
    <span class="tile-go" aria-hidden="true"><?= icon('chevron') ?></span>
  </a>
</div>

<div class="grid grid-2">
  <section class="card">
    <div class="card-head"><h2>Waiting for your review</h2><?php if ($pending): ?><a href="<?= e(base_path()) ?>/admin/grade-locks">View all</a><?php endif; ?></div>
    <?php if (!$pending): ?>
      <div class="state"><strong>All caught up</strong>No quarter submissions are waiting for review.</div>
    <?php else: ?>
      <ul class="simple-list">
        <?php foreach ($pending as $p): ?>
          <li>
            <span><strong><?= e($p['subject_name']) ?> · Q<?= e($p['quarter']) ?></strong>
              <span class="cell-sub">Grade <?= e($p['grade_level']) ?> – <?= e($p['section_name']) ?> · <?= e($p['teacher_name'] ?? 'No teacher') ?></span></span>
            <?= status_badge('submitted') ?>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <section class="card">
    <div class="card-head"><h2>Your sections</h2><a href="<?= e(base_path()) ?>/admin/rosters">Manage rosters</a></div>
    <?php if (!$sections): ?>
      <div class="state"><strong>No sections</strong><?= $user['role'] === 'admin' ? 'Create a section under Rosters.' : 'You are not assigned as adviser of any section this year.' ?></div>
    <?php else: ?>
      <ul class="simple-list">
        <?php foreach ($sections as $s): ?>
          <li>
            <span><a href="<?= e(base_path()) ?>/admin/rosters?section_id=<?= e($s['section_id']) ?>"><strong>Grade <?= e($s['grade_level']) ?> – <?= e($s['name']) ?></strong></a>
              <span class="cell-sub">Adviser: <?= e($s['adviser_name'] ?? '—') ?></span></span>
            <span class="muted nowrap"><?= e($s['learner_count']) ?> learners</span>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
</div>
