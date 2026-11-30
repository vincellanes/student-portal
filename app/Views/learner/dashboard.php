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
<header class="page-head">
  <div class="page-title">
    <h1>Welcome back, <?= e($user['first_name']) ?></h1>
    <p class="lead">
      <?php if ($enr): ?>
        Grade <?= e($enr['grade_level']) ?> – <?= e($enr['section']) ?> · S.Y. <?= e($view['school_year']['label']) ?><?= $enr['adviser'] ? ' · Adviser: ' . e($enr['adviser']) : '' ?>
      <?php else: ?>
        You are not enrolled in a section yet. Please contact your class adviser.
      <?php endif; ?>
    </p>
  </div>
</header>

<section class="card card-flush latest" aria-labelledby="latest-title">
  <div class="card-head">
    <h2 id="latest-title">Latest published grades</h2>
    <?php if ($latest): ?><a href="<?= e(base_path()) ?>/learner/grades">See all quarters</a><?php endif; ?>
  </div>
  <?php if (!$latest): ?>
    <div class="state"><strong>No grades published yet</strong>Ratings appear here after your class adviser verifies and publishes them.</div>
  <?php else: ?>
  <div class="table-wrap"><table class="table latest-table">
    <caption class="sr-only">Latest published rating for each learning area</caption>
    <thead><tr><th scope="col">Learning area</th><th scope="col">Latest quarter</th><th scope="col" class="rating-col">Rating</th></tr></thead>
    <tbody>
    <?php foreach ($latest as $row): ?>
      <tr><th scope="row"><?= e($row['name']) ?></th><td>Quarter <?= e($row['quarter']) ?></td><td class="rating-col"><?= e($row['rating']) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>

<nav class="summary-strip progress-strip" aria-label="Your portal">
  <a href="<?= e(base_path()) ?>/learner/grades">
    <span class="ps-label">My Grades</span>
    <span class="ps-value"><?= e($published) ?><small> / <?= e($slots) ?> published</small></span>
    <progress max="<?= e(max(1, $slots)) ?>" value="<?= e($published) ?>" aria-label="Quarterly ratings published"><?= e($published) ?> of <?= e($slots) ?></progress>
    <span class="ps-link">View my grades<?= icon('chevron') ?><?php if (($sum['gwa'] ?? null) !== null): ?><span class="ps-sub">General average <strong><?= e($sum['gwa']) ?></strong></span><?php endif; ?></span>
  </a>
  <a href="<?= e(base_path()) ?>/learner/reviewers">
    <span class="ps-label">Reviewer Library</span>
    <span class="ps-value"><?= e($done) ?><small> / <?= e($total) ?> completed</small></span>
    <progress max="<?= e(max(1, $total)) ?>" value="<?= e($done) ?>" aria-label="Reviewers completed"><?= e($done) ?> of <?= e($total) ?></progress>
    <span class="ps-link">Open the library<?= icon('chevron') ?></span>
  </a>
  <a href="<?= e(base_path()) ?>/learner/calculator">
    <span class="ps-label">Honors Calculator</span>
    <?php if (($sum['gwa'] ?? null) !== null): ?>
      <span class="ps-value"><?= e($sum['gwa']) ?><small> <?= e($sum['tier']['label']) ?></small></span>
    <?php else: ?>
      <span class="ps-desc">Try target scores for coming quarters and see your projected honors.</span>
    <?php endif; ?>
    <span class="ps-link">Open the calculator<?= icon('chevron') ?></span>
  </a>
</nav>
