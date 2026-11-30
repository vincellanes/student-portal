<?php /** @var array $years @var ?array $sy @var array $sections @var ?array $section */ ?>
<div class="card">
  <div class="filters">
    <div class="field">
      <label for="pick-sy">School year</label>
      <select id="pick-sy" data-nav-select="sy_id" data-nav-reset="section_id">
        <?php foreach ($years as $y): ?>
          <option value="<?= e($y['sy_id']) ?>"<?= $sy && $y['sy_id'] == $sy['sy_id'] ? ' selected' : '' ?>>
            <?= e($y['label']) ?><?= $y['is_active'] ? ' (active)' : '' ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="pick-section">Section</label>
      <select id="pick-section" data-nav-select="section_id"<?= $sections ? '' : ' disabled' ?>>
        <?php if (!$sections): ?><option>No sections in your scope</option><?php endif; ?>
        <?php foreach ($sections as $s): ?>
          <option value="<?= e($s['section_id']) ?>"<?= $section && $s['section_id'] == $section['section_id'] ? ' selected' : '' ?>>
            Grade <?= e($s['grade_level']) ?> – <?= e($s['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>
</div>
