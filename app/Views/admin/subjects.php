<?php /** @var bool $isAdmin @var string $tab @var array $years @var ?array $sy @var array $sections @var ?array $section @var array $mappings @var array $subjects @var array $unmapped @var array $teachers */ ?>
<section class="page-head">
  <div>
    <h1>Subjects &amp; Assignments</h1>
    <p class="lead">Choose which subjects each section takes and who teaches them.</p>
  </div>
</section>

<?php $tabs = ['section' => 'Teachers per section', 'catalog' => 'Subject list']; $keep = ['sy_id' => $sy['sy_id'] ?? null, 'section_id' => $section['section_id'] ?? null]; include __DIR__ . '/../partials/page_tabs.php'; ?>

<?php if ($tab === 'section'): ?>
  <?php include __DIR__ . '/../partials/sy_section_picker.php'; ?>

  <?php if ($section): ?>
  <section class="card">
    <div class="card-head"><h2>Grade <?= e($section['grade_level']) ?> – <?= e($section['name']) ?></h2></div>
    <?php if (!$mappings): ?>
      <div class="state"><strong>No subjects yet</strong>Add the learning areas this section takes.</div>
    <?php else: ?>
    <div class="table-wrap"><table class="table">
      <thead><tr><th scope="col">Learning area</th><th scope="col">Subject teacher</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
      <tbody>
      <?php foreach ($mappings as $m): ?>
        <tr>
          <td><strong><?= e($m['subject_name']) ?></strong></td>
          <td>
            <form data-api="/api/admin/mappings/<?= e($m['mapping_id']) ?>" data-method="PATCH" data-success="Teacher assignment saved." data-dirty-save class="btn-row nowrap-row">
              <label class="sr-only" for="t-<?= e($m['mapping_id']) ?>">Teacher for <?= e($m['subject_name']) ?></label>
              <select id="t-<?= e($m['mapping_id']) ?>" name="teacher_id">
                <option value="">— Unassigned —</option>
                <?php foreach ($teachers as $t): ?>
                  <option value="<?= e($t['user_id']) ?>"<?= $t['user_id'] == $m['teacher_id'] ? ' selected' : '' ?>><?= e($t['last_name'] . ', ' . $t['first_name']) ?></option>
                <?php endforeach; ?>
              </select>
              <button class="btn btn-ghost btn-sm" type="submit">Save</button>
            </form>
          </td>
          <td class="cell-right">
            <?php if ((int) $m['lock_rows'] === 0): ?>
            <form data-api="/api/admin/mappings/<?= e($m['mapping_id']) ?>" data-method="DELETE" data-reload data-danger data-success="Subject removed from section."
                  data-confirm="Remove <?= e($m['subject_name']) ?> from this section?" data-confirm-label="Remove">
              <button class="btn btn-danger btn-sm" type="submit">Remove</button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endif; ?>

    <?php if ($unmapped): ?>
    <details class="add-panel">
      <summary class="btn btn-accent"><?= icon('layers') ?>Add a subject to this section</summary>
      <form data-api="/api/admin/mappings" data-reload data-success="Subject added to section." class="form-grid">
        <input type="hidden" name="section_id" value="<?= e($section['section_id']) ?>">
        <div class="field"><label for="map-sub">Subject</label>
          <select id="map-sub" name="subject_id" required>
            <?php foreach ($unmapped as $s): ?><option value="<?= e($s['subject_id']) ?>"><?= e($s['subject_name']) ?></option><?php endforeach; ?>
          </select></div>
        <div class="field"><label for="map-t">Teacher</label>
          <select id="map-t" name="teacher_id"><option value="">— Unassigned —</option>
            <?php foreach ($teachers as $t): ?><option value="<?= e($t['user_id']) ?>"><?= e($t['last_name'] . ', ' . $t['first_name']) ?></option><?php endforeach; ?>
          </select></div>
        <div><button class="btn btn-primary" type="submit">Add</button></div>
      </form>
    </details>
    <?php endif; ?>
  </section>
  <?php endif; ?>

<?php else: /* catalog */ ?>
  <section class="card">
    <div class="card-head"><h2>Subject list</h2><span class="muted"><?= count($subjects) ?> subjects</span></div>
    <div class="table-wrap"><table class="table">
      <thead><tr><th scope="col">Code</th><th scope="col">Name</th></tr></thead>
      <tbody>
      <?php foreach ($subjects as $s): ?>
        <tr>
          <td class="mono nowrap"><?= e($s['subject_code']) ?></td>
          <td>
            <?php if ($isAdmin): ?>
            <form data-api="/api/admin/subjects/<?= e($s['subject_id']) ?>" data-method="PATCH" data-success="Subject renamed." data-dirty-save class="btn-row nowrap-row">
              <label class="sr-only" for="sn-<?= e($s['subject_id']) ?>">Name of <?= e($s['subject_code']) ?></label>
              <input id="sn-<?= e($s['subject_id']) ?>" name="subject_name" value="<?= e($s['subject_name']) ?>" maxlength="120" required>
              <button class="btn btn-ghost btn-sm" type="submit">Save</button>
            </form>
            <?php else: ?><?= e($s['subject_name']) ?><?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php if ($isAdmin): ?>
    <details class="add-panel">
      <summary class="btn btn-accent"><?= icon('layers') ?>Add a subject</summary>
      <form data-api="/api/admin/subjects" data-reload data-success="Subject added." class="form-grid">
        <div class="field"><label for="sub-code">Code</label><input id="sub-code" name="subject_code" maxlength="20" required placeholder="e.g. MATH"></div>
        <div class="field"><label for="sub-name">Name</label><input id="sub-name" name="subject_name" maxlength="120" required></div>
        <div><button class="btn btn-primary" type="submit">Add subject</button></div>
      </form>
    </details>
    <?php endif; ?>
  </section>
<?php endif; ?>
