<?php /** @var array $years @var ?array $sy @var string $status @var array $locks */
$tabs = ['submitted' => 'Awaiting verification', 'returned' => 'Returned', 'locked' => 'Published', 'draft' => 'Drafts', 'all' => 'All'];
?>
<section class="page-head">
  <div>
    <h1>Grade Verification</h1>
    <p class="lead">Approve submitted quarters to lock and publish them to learners, or return them with a reason.</p>
  </div>
  <form method="get" class="btn-row">
    <label for="gl-sy" class="label">School year</label>
    <select id="gl-sy" name="sy_id" data-nav-select="sy_id">
      <?php foreach ($years as $y): ?><option value="<?= e($y['sy_id']) ?>"<?= $sy && $y['sy_id'] == $sy['sy_id'] ? ' selected' : '' ?>><?= e($y['label']) ?></option><?php endforeach; ?>
    </select>
  </form>
</section>

<nav class="tabs" aria-label="Filter by status">
  <?php foreach ($tabs as $k => $label): ?>
    <a href="?status=<?= e($k) ?>&amp;sy_id=<?= e($sy['sy_id'] ?? '') ?>"<?= $status === $k ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
  <?php endforeach; ?>
</nav>

<section class="card card-flush">
  <?php if (!$locks): ?>
    <div class="state"><strong>Nothing here</strong>No quarters with this status in your authorized sections.</div>
  <?php else: ?>
  <div class="table-wrap"><table class="table table-stack">
    <thead><tr><th scope="col">Section</th><th scope="col">Learning area</th><th scope="col">Teacher</th><th scope="col" class="num">Qtr</th><th scope="col">Status</th><th scope="col">Updated</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
    <tbody>
    <?php foreach ($locks as $l): ?>
      <tr>
        <td class="nowrap" data-label="Section">Grade <?= e($l['grade_level']) ?> – <?= e($l['section_name']) ?></td>
        <td data-label="Learning area"><?= e($l['subject_name']) ?></td>
        <td data-label="Teacher"><?= e($l['teacher_name'] ?? '—') ?></td>
        <td class="num" data-label="Quarter">Q<?= e($l['quarter']) ?></td>
        <td data-label="Status"><?= status_badge($l['status']) ?><?php if ($l['reason']): ?><span class="cell-sub"><?= e($l['reason']) ?></span><?php endif; ?></td>
        <td class="nowrap" data-label="Updated"><?= e(local_dt($l['status'] === 'locked' ? $l['locked_at'] : ($l['submitted_at'] ?? $l['updated_at']))) ?><?php if ($l['status'] === 'locked' && $l['locked_by_name']): ?><span class="cell-sub">by <?= e($l['locked_by_name']) ?></span><?php endif; ?></td>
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
