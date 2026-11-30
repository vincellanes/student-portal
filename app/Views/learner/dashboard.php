<?php /** @var array $user @var array $view @var array $progress */
$enr = $view['enrollment'];
$sum = $view['summary'];
$total = (int) ($progress['total'] ?? 0);
$done = (int) ($progress['done'] ?? 0);
$published = (int) ($sum['published_quarters'] ?? 0);
$slots = (int) ($sum['total_quarters'] ?? 0);
// Latest published rating per learning area (the service already returns published values only).
$latest = [];
foreach ($view['subjects'] ?? [] as $sub) {
    for ($q = 4; $q >= 1; $q--) {
        if (($sub['q' . $q] ?? null) !== null) {
            $latest[] = ['name' => $sub['subject_name'], 'quarter' => $q, 'rating' => (int) $sub['q' . $q]];
            break;
        }
    }
}
?>
<section class="page-head">
  <div>
    <h1>Welcome back, <?= e($user['first_name']) ?></h1>
    <p class="lead">
      <?php if ($enr): ?>
        Grade <?= e($enr['grade_level']) ?> – <?= e($enr['section']) ?> · S.Y. <?= e($view['school_year']['label']) ?><?= $enr['adviser'] ? ' · Adviser: ' . e($enr['adviser']) : '' ?>
      <?php else: ?>
        You are not enrolled in a section yet. Please contact your class adviser.
      <?php endif; ?>
    </p>
  </div>
</section>

<div class="action-grid">
  <a class="action-card action-card-lead" href="<?= e(base_path()) ?>/learner/grades">
    <span class="action-icon"><?= icon('grades') ?></span>
    <span class="action-title">My Grades</span>
    <span class="action-value"><?= e($published) ?><small> / <?= e($slots) ?></small></span>
    <span class="action-sub">quarterly ratings published<?php if (($sum['gwa'] ?? null) !== null): ?> · General average <strong><?= e($sum['gwa']) ?></strong><?php endif; ?></span>
    <progress max="<?= e(max(1, $slots)) ?>" value="<?= e($published) ?>" aria-label="Quarterly ratings published"><?= e($published) ?> of <?= e($slots) ?></progress>
    <span class="action-link">View my grades<?= icon('chevron') ?></span>
  </a>

  <a class="action-card" href="<?= e(base_path()) ?>/learner/reviewers">
    <span class="action-icon"><?= icon('book') ?></span>
    <span class="action-title">Reviewer Library</span>
    <span class="action-value"><?= e($done) ?><small> / <?= e($total) ?></small></span>
    <span class="action-sub">reviewers completed</span>
    <progress max="<?= e(max(1, $total)) ?>" value="<?= e($done) ?>" aria-label="Reviewers completed"><?= e($done) ?> of <?= e($total) ?></progress>
    <span class="action-link">Open the library<?= icon('chevron') ?></span>
  </a>

  <a class="action-card" href="<?= e(base_path()) ?>/learner/calculator">
    <span class="action-icon"><?= icon('calc') ?></span>
    <span class="action-title">Honors Calculator</span>
    <?php if (($sum['gwa'] ?? null) !== null): ?>
      <span class="action-value"><?= e($sum['gwa']) ?></span>
      <span class="action-sub"><?= e($sum['tier']['label']) ?></span>
    <?php else: ?>
      <span class="action-value action-value-text">What-if?</span>
      <span class="action-sub">Try target scores for coming quarters and see your projected honors.</span>
    <?php endif; ?>
    <span class="action-link">Open the calculator<?= icon('chevron') ?></span>
  </a>
</div>

<section class="latest" aria-labelledby="latest-title">
  <div class="latest-head">
    <h2 id="latest-title">Latest published grades</h2>
    <?php if ($latest): ?><a href="<?= e(base_path()) ?>/learner/grades">See all quarters</a><?php endif; ?>
  </div>
  <?php if (!$latest): ?>
    <div class="state"><strong>No grades published yet</strong>Ratings appear here after your class adviser verifies and publishes them.</div>
  <?php else: ?>
  <ul class="latest-grid">
    <?php foreach ($latest as $row): ?>
    <li class="latest-item">
      <span class="latest-name"><?= e($row['name']) ?></span>
      <span class="latest-score"><?= e($row['rating']) ?></span>
      <span class="latest-meta">Quarter <?= e($row['quarter']) ?></span>
    </li>
    <?php endforeach; ?>
  </ul>
  <?php endif; ?>
</section>
