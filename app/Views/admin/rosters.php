<?php /** @var bool $isAdmin @var string $tab @var array $years @var ?array $sy @var array $sections @var ?array $section @var array $roster @var array $advisers */ ?>
<header class="page-head">
  <div class="page-title">
    <h1>Rosters</h1>
    <p class="lead">Enroll learners in your sections<?= $isAdmin ? ', and set up sections and school years' : '' ?>.</p>
  </div>
  <?php if ($tab === 'roster' && $section): ?>
  <div class="page-actions">
    <details class="add-panel head-panel">
      <summary class="btn btn-primary"><?= icon('users') ?>Enroll learner</summary>
      <form data-api="/api/admin/enrollments" data-reload data-success="Learner enrolled." class="inline-form">
        <input type="hidden" name="section_id" value="<?= e($section['section_id']) ?>">
        <div class="field">
          <label for="enroll-lrn">Add learner by LRN</label>
          <input id="enroll-lrn" name="lrn" inputmode="numeric" pattern="\d{12}" maxlength="12" required placeholder="12-digit LRN">
        </div>
        <button class="btn btn-primary" type="submit"><?= icon('users') ?>Enroll learner</button>
      </form>
    </details>
  </div>
  <?php elseif ($tab === 'sections' && $sy): ?>
  <div class="page-actions">
    <details class="add-panel head-panel">
      <summary class="btn btn-primary"><?= icon('users') ?>Add a section</summary>
      <form data-api="/api/admin/sections" data-reload data-success="Section created." class="form-grid">
        <input type="hidden" name="sy_id" value="<?= e($sy['sy_id']) ?>">
        <div class="field"><label for="sec-grade">Grade level</label>
          <select id="sec-grade" name="grade_level" required><?php for ($g = 7; $g <= 12; $g++): ?><option value="<?= $g ?>"><?= e(grade_level_label($g)) ?></option><?php endfor; ?></select></div>
        <div class="field"><label for="sec-name">Section name</label><input id="sec-name" name="name" required maxlength="80"></div>
        <div class="field"><label for="sec-adv">Adviser</label>
          <select id="sec-adv" name="adviser_id"><option value="">— None —</option>
            <?php foreach ($advisers as $a): ?><option value="<?= e($a['user_id']) ?>"><?= e($a['last_name'] . ', ' . $a['first_name']) ?></option><?php endforeach; ?>
          </select></div>
        <div><button class="btn btn-primary" type="submit">Add section</button></div>
      </form>
    </details>
  </div>
  <?php elseif ($tab === 'years'): ?>
  <div class="page-actions">
    <details class="add-panel head-panel">
      <summary class="btn btn-primary"><?= icon('calendar') ?>Add a school year</summary>
      <form data-api="/api/admin/school-years" data-reload data-success="School year created." class="form-grid">
        <div class="field"><label for="sy-label">Label</label><input id="sy-label" name="label" placeholder="2027-2028" required maxlength="9"></div>
        <div class="field"><label for="sy-start">Starts on</label><input id="sy-start" name="starts_on" type="date" required></div>
        <div class="field"><label for="sy-end">Ends on</label><input id="sy-end" name="ends_on" type="date" required></div>
        <div class="field"><label class="checkbox-row"><input type="checkbox" name="is_active"> Make active</label></div>
        <div><button class="btn btn-primary" type="submit">Add school year</button></div>
      </form>
    </details>
  </div>
  <?php endif; ?>
</header>

<?php
$tabs = ['roster' => 'Learners', 'sections' => 'Sections', 'years' => 'School years'];
$keep = ['sy_id' => $sy['sy_id'] ?? null, 'section_id' => ($tab === 'roster' ? ($section['section_id'] ?? null) : null)];
?>
<div class="toolbar toolbar-tabbed">
  <?php if ($isAdmin) { include __DIR__ . '/../partials/page_tabs.php'; } ?>
  <?php if ($tab !== 'years'): ?>
  <div class="toolbar-filters">
  <?php if ($tab === 'roster'): ?>
    <?php include __DIR__ . '/../partials/sy_section_picker.php'; ?>
  <?php elseif ($tab === 'sections'): ?>
  <div class="field">
    <label for="sec-sy">School year</label>
    <select id="sec-sy" data-nav-select="sy_id">
      <?php foreach ($years as $y): ?><option value="<?= e($y['sy_id']) ?>"<?= $sy && $y['sy_id'] == $sy['sy_id'] ? ' selected' : '' ?>><?= e($y['label']) ?><?= $y['is_active'] ? ' (active)' : '' ?></option><?php endforeach; ?>
    </select>
  </div>
  <?php endif; ?>
  </div>
  <?php endif; ?>
</div>

<?php if ($tab === 'roster'): ?>
  <?php if ($section): ?>
  <section class="card card-flush">
    <div class="card-head">
      <div>
        <h2>Grade <?= e($section['grade_level']) ?> – <?= e($section['name']) ?></h2>
        <p class="muted mb-0"><?= count($roster) ?> learner<?= count($roster) === 1 ? '' : 's' ?> · Adviser: <?= e($section['adviser_name'] ?? '—') ?></p>
      </div>
    </div>

    <?php if (!$roster): ?>
      <div class="state"><strong>No learners enrolled</strong>Use “Enroll learner” above to add one by LRN.</div>
    <?php else: ?>
    <div class="table-wrap"><table class="table table-stack">
      <caption class="sr-only">Enrolled learners</caption>
      <thead><tr><th scope="col">Learner</th><th scope="col">LRN</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
      <tbody>
      <?php foreach ($roster as $r): ?>
        <tr>
          <td data-primary><strong><?= e($r['last_name'] . ', ' . $r['first_name']) ?></strong><?= $r['is_active'] ? '' : ' <span class="badge badge-archived">Inactive</span>' ?></td>
          <td class="mono" data-label="LRN"><?= e($r['lrn']) ?></td>
          <td class="table-actions cell-right">
            <button type="button" class="btn btn-ghost btn-sm" data-reset-password="<?= e($r['user_id']) ?>" data-name="<?= e($r['first_name'] . ' ' . $r['last_name']) ?>"><?= icon('key') ?>Reset password</button>
            <?php if ((int) $r['grade_rows'] === 0): ?>
            <form data-api="/api/admin/enrollments/<?= e($r['enrollment_id']) ?>" data-method="DELETE" data-reload data-success="Learner removed from roster." data-danger
                  data-confirm="Remove <?= e($r['first_name'] . ' ' . $r['last_name']) ?> from this section? Their account is kept." data-confirm-label="Remove">
              <button class="btn btn-danger btn-sm" type="submit">Remove</button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <p class="hint card-foot">Learners who already have grades can't be removed, to protect their academic records.</p>
    <?php endif; ?>
  </section>
  <?php endif; ?>

<?php elseif ($tab === 'sections'): ?>
  <section class="card card-flush">
    <div class="card-head">
      <h2>Sections</h2>
    </div>
    <?php if ($sections): ?>
    <div class="table-wrap"><table class="table table-stack">
      <caption class="sr-only">Sections and advisers</caption>
      <thead><tr><th scope="col">Section</th><th scope="col" class="num">Learners</th><th scope="col">Adviser</th></tr></thead>
      <tbody>
      <?php foreach ($sections as $s): ?>
        <tr>
          <td data-primary><a href="?<?= e(http_build_query(['tab' => 'roster', 'sy_id' => $sy['sy_id'], 'section_id' => $s['section_id']])) ?>"><strong>Grade <?= e($s['grade_level']) ?> – <?= e($s['name']) ?></strong></a></td>
          <td class="num" data-label="Learners"><?= e($s['learner_count']) ?></td>
          <td data-label="Adviser">
            <form data-api="/api/admin/sections/<?= e($s['section_id']) ?>" data-method="PATCH" data-success="Adviser updated." class="btn-row nowrap-row">
              <label class="sr-only" for="adv-<?= e($s['section_id']) ?>">Adviser for <?= e($s['name']) ?></label>
              <select id="adv-<?= e($s['section_id']) ?>" name="adviser_id">
                <option value="">— None —</option>
                <?php foreach ($advisers as $a): ?>
                  <option value="<?= e($a['user_id']) ?>"<?= $a['user_id'] == $s['adviser_id'] ? ' selected' : '' ?>><?= e($a['last_name'] . ', ' . $a['first_name']) ?></option>
                <?php endforeach; ?>
              </select>
              <button class="btn btn-ghost btn-sm" type="submit">Save</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php else: ?>
      <div class="state"><strong>No sections yet</strong>Use “Add a section” above to create the first one for this school year.</div>
    <?php endif; ?>

  </section>

<?php else: /* years */ ?>
  <section class="card card-flush">
    <div class="card-head"><h2>School years</h2></div>
    <div class="table-wrap"><table class="table table-stack">
      <caption class="sr-only">School years</caption>
      <thead><tr><th scope="col">School year</th><th scope="col">Dates</th><th scope="col">Status</th></tr></thead>
      <tbody>
      <?php foreach ($years as $y): ?>
        <tr>
          <td class="nowrap" data-primary><strong><?= e($y['label']) ?></strong></td>
          <td class="nowrap" data-label="Dates"><?= e(date('M Y', strtotime($y['starts_on']))) ?> – <?= e(date('M Y', strtotime($y['ends_on']))) ?></td>
          <td data-label="Status">
            <?php if ($y['is_active']): ?>
              <span class="badge badge-locked"><?= icon('check') ?>Active</span>
            <?php else: ?>
            <form data-api="/api/admin/school-years/<?= e($y['sy_id']) ?>" data-method="PATCH" data-reload data-success="Active school year updated."
                  data-confirm="Make <?= e($y['label']) ?> the active school year? Learner reviewer access and default views will follow the active year." data-confirm-label="Set active">
              <input type="hidden" name="is_active" value="1">
              <button class="btn btn-ghost btn-sm" type="submit">Set active</button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  </section>
<?php endif; ?>
<?php include __DIR__ . '/../partials/temp_password_dialog.php'; ?>
