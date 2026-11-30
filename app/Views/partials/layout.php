<?php
/** @var array $user @var string $content @var string $active @var array $flash @var ?array $activeSy @var string $title */
$pageScripts = $scripts ?? [];
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="base-path" content="<?= e(base_path()) ?>">
  <meta name="csrf-token" content="<?= e(\App\Core\Session::csrfToken()) ?>">
  <title><?= e($title ?? 'Portal') ?> · DTech Student Portal</title>
  <link rel="icon" type="image/png" href="<?= e(asset('images/dtech-logo-64.png')) ?>">
  <link rel="preload" href="<?= e(base_path() . '/assets/fonts/public-sans-latin-wght-normal.woff2') ?>" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="<?= e(asset('css/base.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/layout.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/components.css')) ?>">
  <script type="module" src="<?= e(asset('js/app.js')) ?>"></script>
  <?php foreach ($pageScripts as $s): ?>
  <script type="module" src="<?= e(asset('js/' . $s)) ?>"></script>
  <?php endforeach; ?>
</head>
<body>
  <a class="skip-link" href="#main">Skip to main content</a>
  <div class="shell" data-shell>
    <aside class="sidebar" id="sidebar" aria-label="Main navigation">
      <div class="sidebar-brand">
        <img src="<?= e(asset('images/dtech-logo-224.png')) ?>" alt="" width="32" height="32" decoding="async">
        <div><strong>DTech</strong><span>Student Portal</span></div>
      </div>
      <p class="sidebar-role"><span class="sr-only">Signed in as </span><?= e(role_label($user['role'])) ?></p>
      <nav>
        <ul class="nav-list">
          <?php $group = null; $gi = 0; foreach (nav_items($user) as [$key, $href, $label, $ic, $grp]): ?>
          <?php if ($grp !== $group): ?>
            <?php if ($group): ?></ul></li><?php endif; ?>
            <?php $group = $grp; if ($grp !== ''): $gi++; ?><li class="nav-section"><span class="nav-group" id="nav-g-<?= $gi ?>"><?= e($grp) ?></span><ul class="nav-sub" aria-labelledby="nav-g-<?= $gi ?>"><?php endif; ?>
          <?php endif; ?>
          <li><a href="<?= e(url($href)) ?>" class="nav-link<?= $active === $key ? ' is-active' : '' ?>"<?= $active === $key ? ' aria-current="page"' : '' ?>><?= icon($ic) ?><span><?= e($label) ?></span></a></li>
          <?php endforeach; ?>
          <?php if ($group): ?></ul></li><?php endif; ?>
        </ul>
      </nav>
      <div class="sidebar-foot">
        <form method="post" action="<?= e(base_path()) ?>/logout">
          <?= csrf_field() ?>
          <button type="submit" class="nav-link"><?= icon('logout') ?><span>Logout</span></button>
        </form>
      </div>
    </aside>
    <div class="sidebar-backdrop" data-nav-close hidden></div>

    <div class="main-col">
      <header class="topbar">
        <button type="button" class="icon-btn nav-toggle" aria-controls="sidebar" aria-expanded="false" data-nav-toggle>
          <?= icon('menu') ?><span class="sr-only">Open navigation</span>
        </button>
        <?php /* $hideSyPill is set by the controller for pages that carry their own school-year select */ if (empty($hideSyChip) && empty($hideSyPill)): ?>
        <div class="topbar-sy">
          <?= icon('calendar') ?>
          <span>S.Y. <?= e($activeSy['label'] ?? 'not set') ?></span>
        </div>
        <?php endif; ?>
        <div class="topbar-profile">
          <span class="avatar" aria-hidden="true"><?= e(mb_substr($user['first_name'], 0, 1) . mb_substr($user['last_name'], 0, 1)) ?></span>
          <span class="profile-text">
            <strong><?= e($user['first_name'] . ' ' . $user['last_name']) ?></strong>
            <small><?= e(role_label($user['role'])) ?></small>
          </span>
        </div>
      </header>

      <main id="main" class="content" tabindex="-1">
        <div class="toast-region" aria-live="polite" aria-atomic="false" data-toasts>
          <?php foreach ($flash ?? [] as $f): ?>
            <div class="toast toast-<?= e($f['type']) ?>" role="status"><?= e($f['message']) ?></div>
          <?php endforeach; ?>
        </div>
        <?= $content ?>
      </main>
      <footer class="site-footer">
        <p>DTech Student Portal<?= $user['role'] === 'learner' ? ' · Grades shown here are not an official SF9 report card.' : '' ?></p>
      </footer>
    </div>
  </div>

  <dialog class="modal" data-confirm-dialog aria-labelledby="confirm-title">
    <form method="dialog" class="modal-body">
      <h2 id="confirm-title" data-confirm-title>Please confirm</h2>
      <p data-confirm-message></p>
      <div class="field" data-confirm-reason-wrap hidden>
        <label for="confirm-reason">Reason <span class="req" aria-hidden="true">*</span></label>
        <textarea id="confirm-reason" rows="3" maxlength="500" data-confirm-reason></textarea>
        <p class="field-error" data-confirm-reason-error hidden>Please enter a reason.</p>
      </div>
      <div class="modal-actions">
        <button type="button" class="btn btn-ghost" value="cancel" data-confirm-cancel>Cancel</button>
        <button type="button" class="btn btn-primary" value="ok" data-confirm-ok>Confirm</button>
      </div>
    </form>
  </dialog>
</body>
</html>
