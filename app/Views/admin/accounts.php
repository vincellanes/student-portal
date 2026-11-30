<?php /** @var array $users @var string $role @var string $q @var int $page @var int $pages @var int $total @var array $sections @var ?array $sy */ ?>
<header class="page-head">
  <div class="page-title">
    <h1>Accounts</h1>
    <p class="lead">Create accounts for learners and staff, reset passwords, or deactivate accounts.</p>
  </div>
  <div class="page-actions">
<details class="add-panel head-panel">
  <summary class="btn btn-primary"><?= icon('key') ?>New account</summary>
  <div class="add-panel-body">
    <form data-api="/api/admin/users" data-temp-password class="form-grid" data-account-form>
      <div class="field"><label for="acc-role">Role</label>
        <select id="acc-role" name="role" required data-role-select>
          <option value="learner">Learner</option><option value="teacher">Subject Teacher</option>
          <option value="adviser">Class Adviser</option><option value="admin">ICT Administrator</option>
        </select></div>
      <div class="field" data-learner-only><label for="acc-lrn">LRN</label><input id="acc-lrn" name="lrn" inputmode="numeric" maxlength="12" placeholder="12 digits"></div>
      <div class="field" data-staff-only hidden><label for="acc-user">Username</label><input id="acc-user" name="username" maxlength="64" placeholder="e.g. teacher.delacruz" disabled></div>
      <div class="field"><label for="acc-fn">First name</label><input id="acc-fn" name="first_name" maxlength="80" required></div>
      <div class="field"><label for="acc-ln">Last name</label><input id="acc-ln" name="last_name" maxlength="80" required></div>
      <div class="field" data-learner-only><label for="acc-sec">Enroll in section <?= $sy ? '(' . e($sy['label']) . ')' : '' ?></label>
        <select id="acc-sec" name="section_id"><option value="">— Not now —</option>
          <?php foreach ($sections as $s): ?><option value="<?= e($s['section_id']) ?>">Grade <?= e($s['grade_level']) ?> – <?= e($s['name']) ?></option><?php endforeach; ?>
        </select></div>
      <div><button class="btn btn-primary" type="submit">Create account</button></div>
    </form>
    <p class="hint">A one-time temporary password is shown once after creating. The user must change it at first sign-in.</p>
  </div>
</details>
  </div>
</header>


<section class="card card-flush">
  <div class="card-head"><h2>All accounts</h2><span class="muted"><?= e($total) ?> account<?= $total === 1 ? '' : 's' ?></span></div>
  <form method="get" class="toolbar card-toolbar" role="search">
    <div class="field field-sm">
      <label for="f-role">Role</label>
      <select id="f-role" name="role">
        <option value="">All roles</option>
        <?php foreach (['learner', 'teacher', 'adviser', 'admin'] as $r): ?><option value="<?= $r ?>"<?= $role === $r ? ' selected' : '' ?>><?= e(role_label($r)) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="field field-search"><label for="f-q">Search</label><input id="f-q" type="search" name="q" value="<?= e($q) ?>" placeholder="Name, username or LRN"></div>
    <button class="btn btn-ghost" type="submit">Filter</button>
  </form>
  <div class="table-wrap"><table class="table table-stack">
    <thead><tr><th scope="col">Name</th><th scope="col">Role</th><th scope="col">Status</th><th scope="col">Last sign-in</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
    <tbody>
    <?php if (!$users): ?><tr><td colspan="5"><div class="state"><strong>No accounts match</strong></div></td></tr><?php endif; ?>
    <?php foreach ($users as $a): ?>
      <tr>
        <td data-primary><strong><?= e($a['last_name'] . ', ' . $a['first_name']) ?></strong><span class="cell-sub phone-only"><?= e(role_label($a['role'])) ?></span><span class="cell-sub mono"><?= e($a['username']) ?></span></td>
        <td class="phone-hide" data-label="Role"><?= e(role_label($a['role'])) ?></td>
        <td data-status>
          <?= $a['is_active'] ? '<span class="badge badge-active">Active</span>' : '<span class="badge badge-archived">Inactive</span>' ?>
          <?= $a['must_change_password'] ? '<span class="cell-sub">Password change pending</span>' : '' ?>
        </td>
        <td class="nowrap" data-label="Last sign-in"><?= e(local_dt($a['last_login_at'])) ?></td>
        <td class="table-actions cell-right">
          <details class="row-menu">
            <summary class="btn btn-ghost btn-sm" aria-label="Actions for <?= e($a['first_name'] . ' ' . $a['last_name']) ?>">Actions<?= icon('chevron-down') ?></summary>
            <div class="row-menu-list">
          <button type="button" class="btn btn-ghost btn-sm" data-reset-password="<?= e($a['user_id']) ?>" data-name="<?= e($a['first_name'] . ' ' . $a['last_name']) ?>"><?= icon('key') ?>Reset password</button>
          <?php if ((int) $a['user_id'] !== (int) $user['user_id']): ?>
          <form data-api="/api/admin/users/<?= e($a['user_id']) ?>" data-method="PATCH" data-reload
                data-success="Account <?= $a['is_active'] ? 'deactivated' : 'activated' ?>."
                data-confirm="<?= $a['is_active'] ? 'Deactivate' : 'Reactivate' ?> the account of <?= e($a['first_name'] . ' ' . $a['last_name']) ?>?<?= $a['is_active'] ? ' They will be signed out and unable to sign in. Records are kept.' : '' ?>"
                data-confirm-label="<?= $a['is_active'] ? 'Deactivate' : 'Activate' ?>"<?= $a['is_active'] ? ' data-danger' : '' ?>>
            <input type="hidden" name="is_active" value="<?= $a['is_active'] ? '0' : '1' ?>">
            <button class="btn btn-ghost<?= $a['is_active'] ? ' btn-quiet-danger' : '' ?> btn-sm" type="submit"><?= icon($a['is_active'] ? 'user-x' : 'user-check') ?><?= $a['is_active'] ? 'Deactivate' : 'Activate' ?></button>
          </form>
          <?php endif; ?>
            </div>
          </details>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>
<?php if ($pages > 1): ?>
<nav class="pager" aria-label="Pagination">
  <?php $qsBase = '&role=' . rawurlencode($role) . '&q=' . rawurlencode($q); ?>
  <?php if ($page > 1): ?><a class="btn btn-ghost btn-sm" href="?page=<?= $page - 1 ?><?= e($qsBase) ?>">Previous</a><?php endif; ?>
  <span>Page <?= e($page) ?> of <?= e($pages) ?></span>
  <?php if ($page < $pages): ?><a class="btn btn-ghost btn-sm" href="?page=<?= $page + 1 ?><?= e($qsBase) ?>">Next</a><?php endif; ?>
</nav>
<?php endif; ?>
<?php include __DIR__ . '/../partials/temp_password_dialog.php'; ?>
