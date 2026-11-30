<?php /** @var array $checks @var bool $ready @var array $db @var bool $allowDemo @var array $errors @var array $old */
$err = fn (string $k) => isset($errors[$k]) ? '<p class="field-error" id="' . e($k) . '-err">' . e($errors[$k]) . '</p>' : '';
?>
<div class="auth-card setup-card">
  <div class="auth-brand">
    <img src="<?= e(asset('images/dtech-logo-224.png')) ?>" alt="DTech logo" width="96" height="96" decoding="async">
    <h1>Set up DTech Student Portal</h1>
    <p>One-time setup. This page disappears once the portal is installed.</p>
  </div>

  <?php if (!empty($errors['form'])): ?><div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>

  <h2 class="setup-h">1. Requirements</h2>
  <ul class="checklist">
    <?php foreach ($checks as [$label, $ok, $fix]): ?>
      <li class="<?= $ok ? 'ok' : 'bad' ?>">
        <?= icon($ok ? 'check' : 'x') ?>
        <span><strong><?= e($label) ?></strong><span class="sr-only"><?= $ok ? ' — OK' : ' — problem' ?></span>
          <?php if (!$ok): ?><br><small><?= e($fix) ?></small><?php endif; ?></span>
      </li>
    <?php endforeach; ?>
  </ul>
  <p class="hint">Database: <code><?= e($db['name']) ?></code> on <code><?= e($db['host']) ?>:<?= e($db['port']) ?></code> as <code><?= e($db['user']) ?></code> (from <code>.env</code>). It will be created automatically.</p>

  <?php if (!$ready): ?>
    <a class="btn btn-primary btn-block" href="<?= e(url('/setup')) ?>">Check again</a>
  <?php else: ?>
    <h2 class="setup-h">2. Install</h2>
    <?php if ($allowDemo): ?>
    <form method="post" action="<?= e(url('/setup')) ?>" class="stack">
      <?= csrf_field() ?>
      <input type="hidden" name="mode" value="demo">
      <button type="submit" class="btn btn-accent btn-block">Install with demo data (recommended for trying it out)</button>
      <p class="hint">Creates sample learners, teachers, grades and PDF reviewers. All of the data is made up. Password for every demo account: <code>DTechDemo2026</code>.</p>
    </form>
    <p class="setup-or"><span>or</span></p>
    <form method="post" action="<?= e(url('/setup')) ?>" class="stack">
      <?= csrf_field() ?>
      <input type="hidden" name="mode" value="school">
      <button type="submit" class="btn btn-accent btn-block">Install full school demo (5 sections × 30 learners)</button>
      <p class="hint">Five sections, 150 learners, seven subjects, seven teaching staff, Q1–Q2 grades with mixed approval states, and 21 reviewers. Same password for every account: <code>DTechDemo2026</code>.</p>
    </form>
    <p class="setup-or"><span>or</span></p>
    <?php endif; ?>
    <form method="post" action="<?= e(url('/setup')) ?>" class="stack" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="mode" value="admin">
      <p class="mb-0"><strong>Start empty</strong> with your own administrator account:</p>
      <div class="field"><label for="su-user">Admin username</label>
        <input id="su-user" name="username" maxlength="64" value="<?= e($old['username'] ?? '') ?>" autocomplete="username"<?= isset($errors['username']) ? ' aria-invalid="true" aria-describedby="username-err"' : '' ?>><?= $err('username') ?></div>
      <div class="field"><label for="su-pass">Password</label>
        <input id="su-pass" name="password" type="password" maxlength="128" autocomplete="new-password" data-toggle-visibility<?= isset($errors['password']) ? ' aria-invalid="true" aria-describedby="password-err"' : '' ?>><?= $err('password') ?>
        <p class="hint">At least 10 characters with a letter and a digit.</p></div>
      <div class="field"><label for="su-pass2">Confirm password</label>
        <input id="su-pass2" name="password_confirm" type="password" maxlength="128" autocomplete="new-password" data-toggle-visibility<?= isset($errors['password_confirm']) ? ' aria-invalid="true" aria-describedby="password_confirm-err"' : '' ?>><?= $err('password_confirm') ?></div>
      <button type="submit" class="btn btn-primary btn-block">Install and create admin</button>
    </form>
  <?php endif; ?>
</div>
