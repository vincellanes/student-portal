<?php /** @var bool $isAdmin @var array $subjects @var array $items @var array $filters @var float $maxMb */ ?>
<header class="page-head">
  <div class="page-title">
    <h1>Reviewer Management</h1>
    <p class="lead"><?= $isAdmin ? 'All uploaded reviewers and activity sheets.' : 'Upload PDF reviewers and activity sheets for your assigned subjects.' ?></p>
  </div>
<?php if ($subjects): ?>
  <div class="page-actions">
<details class="add-panel head-panel" data-upload-panel>
  <summary class="btn btn-primary"><?= icon('upload') ?>Upload reviewer</summary>
  <form class="form-grid" data-upload-form enctype="multipart/form-data" novalidate>
    <div class="field">
      <label for="up-title">Title <span class="req" aria-hidden="true">*</span></label>
      <input id="up-title" name="title" required minlength="3" maxlength="200">
    </div>
    <div class="field">
      <label for="up-subject">Subject <span class="req" aria-hidden="true">*</span></label>
      <select id="up-subject" name="subject_id" required>
        <?php foreach ($subjects as $s): ?><option value="<?= e($s['subject_id']) ?>"><?= e($s['subject_name']) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="up-quarter">Quarter <span class="req" aria-hidden="true">*</span></label>
      <select id="up-quarter" name="quarter" required><?php for ($q = 1; $q <= 4; $q++): ?><option value="<?= $q ?>">Quarter <?= $q ?></option><?php endfor; ?></select>
    </div>
    <div class="field">
      <label for="up-file">PDF file <span class="req" aria-hidden="true">*</span></label>
      <input id="up-file" name="file" type="file" accept="application/pdf,.pdf" required data-max-bytes="<?= e((int) ($maxMb * 1048576)) ?>">
      <p class="hint">PDF only, up to <?= e($maxMb) ?> MB.</p>
    </div>
    <input type="hidden" name="replaces_id" value="" data-replaces>
    <div class="btn-row">
      <button type="submit" class="btn btn-primary" data-upload-btn><?= icon('upload') ?><span data-upload-label>Upload</span></button>
      <button type="button" class="btn btn-ghost" data-cancel-replace hidden>Cancel new version</button>
    </div>
    <p class="alert alert-info mb-0" data-replace-note hidden></p>
  </form>
</details>
  </div>
<?php endif; ?>
</header>

<?php if (!$subjects): ?>
<section class="card">
  <div class="state"><strong>No assigned subjects</strong>You can upload once a subject is assigned to you for the active school year.</div>
</section>
<?php endif; ?>


<section class="card card-flush">
  <div class="card-head"><h2><?= count($items) ?> <?= e($filters['status']) ?> reviewer<?= count($items) === 1 ? '' : 's' ?></h2></div>
  <form method="get" class="toolbar card-toolbar">
      <div class="field"><label for="m-subject">Subject</label>
        <select id="m-subject" name="subject_id" data-nav-select="subject_id"><option value="">All</option>
          <?php foreach ($subjects as $s): ?><option value="<?= e($s['subject_id']) ?>"<?= $filters['subject_id'] == $s['subject_id'] ? ' selected' : '' ?>><?= e($s['subject_name']) ?></option><?php endforeach; ?>
        </select></div>
      <div class="field field-sm"><label for="m-quarter">Quarter</label>
        <select id="m-quarter" name="quarter" data-nav-select="quarter"><option value="">All</option>
          <?php for ($q = 1; $q <= 4; $q++): ?><option value="<?= $q ?>"<?= $filters['quarter'] === $q ? ' selected' : '' ?>>Quarter <?= $q ?></option><?php endfor; ?>
        </select></div>
      <div class="field field-sm"><label for="m-status">Show</label>
        <select id="m-status" name="status" data-nav-select="status">
          <option value="active"<?= $filters['status'] === 'active' ? ' selected' : '' ?>>Active</option>
          <option value="archived"<?= $filters['status'] === 'archived' ? ' selected' : '' ?>>Archived</option>
        </select></div>
      <noscript><button class="btn btn-ghost" type="submit">Apply</button></noscript>
  </form>
  <?php if (!$items): ?>
    <div class="state"><strong>No reviewers</strong><?= $filters['status'] === 'archived' ? 'Nothing archived.' : 'Use “Upload reviewer” above to add your first one.' ?></div>
  <?php else: ?>
  <div class="table-wrap"><table class="table table-stack">
    <thead><tr><th scope="col">Title</th><th scope="col">Subject</th><th scope="col" class="num">Qtr</th><th scope="col">Uploaded</th><th scope="col" class="num">Done by</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
    <tbody>
    <?php foreach ($items as $r): ?>
      <tr>
        <td data-primary><strong><?= e($r['title']) ?></strong><?php if ($isAdmin): ?><span class="cell-sub">by <?= e($r['uploader_name']) ?></span><?php endif; ?><?php if ($r['replaces_rev_id']): ?><span class="cell-sub">New version of #<?= e($r['replaces_rev_id']) ?></span><?php endif; ?></td>
        <td data-label="Subject"><?= e($r['subject_name']) ?></td>
        <td class="num" data-label="Quarter">Q<?= e($r['quarter']) ?></td>
        <td class="nowrap" data-label="Uploaded"><?= e(local_dt($r['created_at'], 'M j, Y')) ?><span class="cell-sub"><?= e(human_size((int) $r['file_size'])) ?></span></td>
        <td class="num" data-label="Completed by"><?= e($r['completions']) ?></td>
        <td class="table-actions">
          <a class="btn btn-ghost btn-sm" href="<?= e(base_path()) ?>/reviewers/<?= e($r['rev_id']) ?>/download"><?= icon('download') ?>PDF<span class="sr-only"> for <?= e($r['title']) ?></span></a>
          <?php if ($r['archived_at'] === null): ?>
            <button type="button" class="btn btn-ghost btn-sm" data-edit='<?= json_attr(['rev_id' => (int) $r['rev_id'], 'title' => $r['title'], 'subject_id' => (int) $r['subject_id'], 'quarter' => (int) $r['quarter']]) ?>'>Edit</button>
            <details class="row-menu">
              <summary class="btn btn-ghost btn-sm" aria-label="More actions for <?= e($r['title']) ?>">More<?= icon('chevron-down') ?></summary>
              <div class="row-menu-list">
                <button type="button" class="btn btn-ghost btn-sm" data-new-version="<?= e($r['rev_id']) ?>" data-title="<?= e($r['title']) ?>" data-subject="<?= e($r['subject_id']) ?>" data-quarter="<?= e($r['quarter']) ?>"><?= icon('file-plus') ?>New version</button>
                <form data-api="/api/teacher/reviewers/<?= e($r['rev_id']) ?>" data-method="PATCH" data-reload data-danger data-success="Reviewer archived."
                      data-confirm="Archive “<?= e($r['title']) ?>”? Learners will no longer see it. Their completion history is kept." data-confirm-label="Archive">
                  <input type="hidden" name="archived" value="1" data-bool>
                  <button class="btn btn-ghost btn-quiet-danger btn-sm" type="submit"><?= icon('archive') ?>Archive</button>
                </form>
              </div>
            </details>
          <?php else: ?>
            <form data-api="/api/teacher/reviewers/<?= e($r['rev_id']) ?>" data-method="PATCH" data-reload data-success="Reviewer restored."
                  data-confirm="Restore “<?= e($r['title']) ?>” to the learner library?" data-confirm-label="Restore">
              <input type="hidden" name="archived" value="0" data-bool>
              <button class="btn btn-ghost btn-sm" type="submit">Restore</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>

<dialog class="modal" data-edit-dialog aria-labelledby="edit-title">
  <form class="modal-body" data-edit-form novalidate>
    <h2 id="edit-title">Edit reviewer details</h2>
    <div class="field"><label for="ed-title">Title</label><input id="ed-title" name="title" required minlength="3" maxlength="200"></div>
    <div class="field"><label for="ed-subject">Subject</label>
      <select id="ed-subject" name="subject_id"><?php foreach ($subjects as $s): ?><option value="<?= e($s['subject_id']) ?>"><?= e($s['subject_name']) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="ed-quarter">Quarter</label>
      <select id="ed-quarter" name="quarter"><?php for ($q = 1; $q <= 4; $q++): ?><option value="<?= $q ?>">Quarter <?= $q ?></option><?php endfor; ?></select></div>
    <p class="hint">To replace the PDF itself, use “New version” so learners' completion states stay accurate.</p>
    <div class="modal-actions">
      <button type="button" class="btn btn-ghost" data-edit-cancel>Cancel</button>
      <button type="submit" class="btn btn-primary">Save changes</button>
    </div>
  </form>
</dialog>
