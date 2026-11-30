<?php /** @var array $user @var ?array $sy @var array $assignments @var int $reviewerCount */ ?>
<header class="page-head">
  <div class="page-title">
    <h1>Welcome, <?= e($user['first_name']) ?></h1>
    <p class="lead">Subject Teacher · <?= $sy ? 'School year ' . e($sy['label']) : 'No active school year' ?> · <?= count($assignments) ?> class<?= count($assignments) === 1 ? '' : 'es' ?> · <?= e($reviewerCount) ?> reviewer<?= $reviewerCount === 1 ? '' : 's' ?> uploaded</p>
  </div>
  <div class="page-actions">
    <a class="btn btn-primary" href="<?= e(base_path()) ?>/teacher/grades"><?= icon('edit') ?>Encode grades</a>
    <a class="btn btn-ghost" href="<?= e(base_path()) ?>/teacher/reviewers"><?= icon('upload') ?>Upload reviewer</a>
  </div>
</header>

<section class="card card-flush">
  <div class="card-head"><h2>My classes</h2><span class="muted">Click a quarter to encode or review it</span></div>
  <?php if (!$assignments): ?>
    <div class="state"><strong>No assignments yet</strong>Your adviser or ICT coordinator assigns subjects and sections.</div>
  <?php else: ?>
  <div class="table-wrap"><table class="table table-stack">
    <caption class="sr-only">Classes and quarter status</caption>
    <thead><tr><th scope="col">Section</th><th scope="col">Learning area</th><th scope="col" class="num">Learners</th>
      <?php for ($q = 1; $q <= 4; $q++): ?><th scope="col">Q<?= $q ?></th><?php endfor; ?></tr></thead>
    <tbody>
    <?php foreach ($assignments as $a): ?>
      <tr>
        <td class="nowrap" data-primary><strong>Grade <?= e($a['grade_level']) ?> – <?= e($a['section_name']) ?></strong></td>
        <td data-label="Learning area"><?= e($a['subject_name']) ?></td>
        <td class="num" data-label="Learners"><?= e($a['learner_count']) ?></td>
        <?php foreach ($a['quarters'] as $q => $st): ?>
          <td data-label="Q<?= e($q) ?>"><a href="<?= e(base_path()) ?>/teacher/grades?mapping_id=<?= e($a['mapping_id']) ?>&amp;quarter=<?= e($q) ?>" aria-label="Q<?= e($q) ?> <?= e($a['subject_name']) ?>, <?= e($st === 'locked' ? 'published' : $st) ?>"><?= status_badge($st) ?></a></td>
        <?php endforeach; ?>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
