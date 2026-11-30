<?php /** @var array $logs @var array $types @var string $type @var int $page @var int $pages @var int $total @var bool $showSignins */ ?>
<header class="page-head">
  <div class="page-title">
    <h1>Audit Logs</h1>
    <p class="lead">A record of every change to grades, rosters, accounts and reviewers. Only the ICT administrator can see this page.</p>
  </div>
</header>
<form method="get" class="toolbar" role="search" aria-label="Filter audit logs">
  <div class="field">
    <label for="f-type">Record type</label>
    <select id="f-type" name="entity_type"><option value="">All</option>
      <?php foreach ($types as $t): ?><option value="<?= e($t) ?>"<?= $type === $t ? ' selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
    </select>
  </div>
  <label class="checkbox-row signin-toggle"><input type="checkbox" name="show_signins" value="1"<?= $showSignins ? ' checked' : '' ?>><span>Show sign-ins</span></label>
  <button class="btn btn-ghost" type="submit">Filter</button>
</form>

<section class="card card-flush">
  <div class="card-head"><h2><?= e($total) ?> entr<?= $total === 1 ? 'y' : 'ies' ?><?php if (!$showSignins): ?> <span class="muted card-head-note">(sign-ins hidden)</span><?php endif; ?></h2></div>
  <div class="table-wrap"><table class="table table-stack table-dense">
    <caption class="sr-only">Audit log entries</caption>
    <thead><tr><th scope="col">When (Asia/Manila)</th><th scope="col">Who</th><th scope="col">Action</th><th scope="col">Record</th><th scope="col">Changes</th></tr></thead>
    <tbody>
    <?php if (!$logs): ?><tr><td colspan="5"><div class="state"><strong>No audit entries</strong></div></td></tr><?php endif; ?>
    <?php foreach ($logs as $l): ?>
      <tr>
        <td class="nowrap" data-label="When"><?= e(local_dt($l['created_at'], 'Y-m-d H:i:s')) ?></td>
        <td data-label="Who"><?= e($l['actor_name'] ?? 'System') ?><?php if ($l['actor_role']): ?><span class="cell-sub"><?= e(role_label($l['actor_role'])) ?></span><?php endif; ?></td>
        <td data-primary><?= e(audit_action_label($l['action'])) ?><span class="cell-sub mono"><?= e($l['action']) ?></span></td>
        <td data-label="Record"><?= e(audit_entity_label($l['entity_type'])) ?><?= $l['entity_id'] ? ' #' . e($l['entity_id']) : '' ?></td>
        <td data-label="Changes">
          <?php if ($l['before_json'] || $l['after_json']): ?>
          <details class="log-details">
            <summary>View</summary>
            <?php if ($l['before_json']): ?><p class="label">Before</p><pre class="json"><?= e(json_encode(json_decode($l['before_json']), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre><?php endif; ?>
            <?php if ($l['after_json']): ?><p class="label">After</p><pre class="json"><?= e(json_encode(json_decode($l['after_json']), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre><?php endif; ?>
          </details>
          <?php else: ?><span class="muted">—</span><?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>
<?php if ($pages > 1): ?>
<nav class="pager" aria-label="Pagination">
  <?php if ($page > 1): ?><a class="btn btn-ghost btn-sm" href="?page=<?= $page - 1 ?>&amp;entity_type=<?= e(rawurlencode($type)) ?><?= $showSignins ? '&amp;show_signins=1' : '' ?>">Newer</a><?php endif; ?>
  <span>Page <?= e($page) ?> of <?= e($pages) ?></span>
  <?php if ($page < $pages): ?><a class="btn btn-ghost btn-sm" href="?page=<?= $page + 1 ?>&amp;entity_type=<?= e(rawurlencode($type)) ?><?= $showSignins ? '&amp;show_signins=1' : '' ?>">Older</a><?php endif; ?>
</nav>
<?php endif; ?>
