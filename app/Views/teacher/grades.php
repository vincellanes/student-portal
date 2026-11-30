<?php /** @var array $years @var ?array $sy @var array $assignments @var ?array $selected @var int $quarter */ ?>
<section class="page-head">
  <div>
    <h1>Grade Encoding</h1>
    <p class="lead">Pick a class and quarter, type the ratings, save, then submit the quarter to your class adviser.</p>
  </div>
</section>

<section class="card">
  <form method="get" class="filters" action="<?= e(base_path()) ?>/teacher/grades">
    <div class="field">
      <label for="g-sy">School year</label>
      <select id="g-sy" name="sy_id" data-nav-select="sy_id" data-nav-reset="mapping_id,quarter">
        <?php foreach ($years as $y): ?><option value="<?= e($y['sy_id']) ?>"<?= $sy && $y['sy_id'] == $sy['sy_id'] ? ' selected' : '' ?>><?= e($y['label']) ?><?= $y['is_active'] ? ' (active)' : '' ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="g-map">Section and subject</label>
      <select id="g-map" name="mapping_id" data-nav-select="mapping_id" data-nav-reset="quarter"<?= $assignments ? '' : ' disabled' ?>>
        <?php if (!$assignments): ?><option>No assignments</option><?php endif; ?>
        <?php foreach ($assignments as $a): ?>
          <option value="<?= e($a['mapping_id']) ?>"<?= $selected && $a['mapping_id'] == $selected['mapping_id'] ? ' selected' : '' ?>>Grade <?= e($a['grade_level']) ?> – <?= e($a['section_name']) ?> · <?= e($a['subject_name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="g-q">Quarter</label>
      <select id="g-q" name="quarter" data-nav-select="quarter">
        <?php for ($q = 1; $q <= 4; $q++): ?><option value="<?= $q ?>"<?= $q === $quarter ? ' selected' : '' ?>>Quarter <?= $q ?></option><?php endfor; ?>
      </select>
    </div>
    <noscript><div><button type="submit" class="btn btn-ghost">Load roster</button></div></noscript>
  </form>
</section>

<?php if ($selected): ?>
<section class="card" data-encoder data-mapping-id="<?= e($selected['mapping_id']) ?>" data-quarter="<?= e($quarter) ?>">
  <div class="card-head">
    <div>
      <h2 data-enc-title>Grade <?= e($selected['grade_level']) ?> – <?= e($selected['section_name']) ?> · <?= e($selected['subject_name']) ?> · Q<?= e($quarter) ?></h2>
      <p class="muted mb-0">Whole numbers 0–100. Leave blank to keep a rating missing while drafting.</p>
    </div>
    <div data-enc-status></div>
  </div>
  <div data-enc-alert></div>
  <form data-enc-form novalidate>
    <div class="table-wrap table-narrow" data-enc-body>
      <div class="state" role="status"><div class="spinner" aria-hidden="true"></div><strong>Loading roster…</strong></div>
    </div>
    <div class="btn-row" data-enc-actions hidden>
      <button type="submit" class="btn btn-primary" data-enc-save>Save draft</button>
      <button type="button" class="btn btn-accent" data-enc-submit><?= icon('shield') ?>Submit quarter for verification</button>
      <span class="muted" data-enc-progress aria-live="polite"></span>
    </div>
  </form>
</section>
<?php else: ?>
<section class="card"><div class="state"><strong>No class assignments</strong>You have no assigned sections for this school year.</div></section>
<?php endif; ?>
