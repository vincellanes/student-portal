<?php /** @var array $years @var ?array $sy @var string $status @var array $locks */
$tabs = ['submitted' => 'Awaiting verification', 'returned' => 'Returned', 'locked' => 'Published', 'draft' => 'Drafts', 'all' => 'All'];
?>
<header class="page-head">
  <div class="page-title">
    <h1>Grade Verification</h1>
    <p class="lead">Approve submitted quarters to lock and publish them to learners, or return them with a reason.</p>
  </div>
</header>

<div class="toolbar toolbar-tabbed">
  <nav class="tabs" aria-label="Filter by status">
    <?php foreach ($tabs as $k => $label): ?>
      <a href="?status=<?= e($k) ?>&amp;sy_id=<?= e($sy['sy_id'] ?? '') ?>"<?= $status === $k ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="toolbar-filters">
    <div class="field">
      <label for="gl-sy">School year</label>
      <select id="gl-sy" name="sy_id" data-nav-select="sy_id">
        <?php foreach ($years as $y): ?><option value="<?= e($y['sy_id']) ?>"<?= $sy && $y['sy_id'] == $sy['sy_id'] ? ' selected' : '' ?>><?= e($y['label']) ?></option><?php endforeach; ?>
      </select>
    </div>
  </div>
</div>

<section class="card card-flush">
  <?php if (!$locks): ?>
    <div class="state"><strong>Nothing here</strong>No quarters with this status in your authorized sections.</div>
  <?php else: ?>
  <div class="table-wrap"><table class="table table-stack table-fixed">
    <colgroup><col class="col-section"><col><col><col class="col-qtr"><col class="col-status"><col class="col-date"><col class="col-actions"></colgroup>
    <thead><tr><th scope="col">Section</th><th scope="col">Learning area</th><th scope="col">Teacher</th><th scope="col" class="num">Qtr</th><th scope="col">Status</th><th scope="col">Updated</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
    <tbody>
    <?php foreach ($locks as $l): ?>
      <tr>
        <td class="nowrap" data-primary>Grade <?= e($l['grade_level']) ?> – <?= e($l['section_name']) ?></td>
        <td data-label="Learning area"><?= e($l['subject_name']) ?></td>
        <td data-label="Teacher"><?= e($l['teacher_name'] ?? '—') ?></td>
        <td class="num" data-label="Quarter">Q<?= e($l['quarter']) ?></td>
        <td data-status><?= status_badge($l['status']) ?><?php if ($l['reason']): ?><span class="cell-sub"><?= e($l['reason']) ?></span><?php endif; ?></td>
        <?php $when = $l['status'] === 'locked' ? $l['locked_at'] : ($l['submitted_at'] ?? $l['updated_at']); ?>
        <td data-label="Updated"><span class="nowrap"><?= e(local_dt($when, 'M j, Y')) ?></span><span class="cell-sub"><?= e(local_dt($when, 'g:i A')) ?><?php if ($l['status'] === 'locked' && $l['locked_by_name']): ?> · by <?= e($l['locked_by_name']) ?><?php endif; ?></span></td>
        <td class="table-actions"><button type="button" class="btn btn-<?= $l['status'] === 'submitted' ? 'accent' : 'ghost' ?> btn-sm" data-review-lock="<?= e($l['lock_id']) ?>"><?= $l['status'] === 'submitted' ? 'Review' : 'View' ?></button></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>

<dialog class="modal wide" data-review-dialog aria-labelledby="review-title">
  <div class="modal-body">
    <h2 id="review-title" data-review-title>Review submission</h2>
    <div data-review-meta></div>
    <div class="table-wrap table-narrow" data-review-body></div>
    <div class="modal-actions" data-review-actions></div>
  </div>
</dialog>
