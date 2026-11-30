<?php /** @var array $errors @var string $identifier @var array $flash */ ?>
<div class="auth-card">
  <div class="auth-brand">
    <img src="<?= e(asset('images/dtech-logo-224.png')) ?>" alt="DTech logo" width="112" height="112" decoding="async">
    <h1>DTech Student Portal</h1>
    <p>Learner Grade Viewing &amp; Offline Reviewer Hub</p>
  </div>

  <?php foreach ($flash ?? [] as $f): ?>
    <div class="alert alert-<?= e($f['type']) ?>" role="status"><?= e($f['message']) ?></div>
  <?php endforeach; ?>
  <?php if (!empty($errors['form'])): ?>
    <div class="alert alert-error" role="alert" id="login-error"><?= e($errors['form']) ?></div>
  <?php endif; ?>

  <form method="post" action="<?= e(base_path()) ?>/login" class="stack" novalidate>
    <?= csrf_field() ?>
    <div class="field">
      <label for="identifier">LRN or username</label>
      <input id="identifier" name="identifier" type="text" autocomplete="username" required maxlength="64"
             value="<?= e($identifier) ?>" autofocus<?= !empty($errors['form']) ? ' aria-describedby="login-error" aria-invalid="true"' : '' ?>>
      <p class="hint">Learners: use your 12-digit LRN. Staff: use your assigned username.</p>
    </div>
    <div class="field">
      <label for="password">Password</label>
      <input id="password" name="password" type="password" autocomplete="current-password" required maxlength="128" data-toggle-visibility>
    </div>
    <button type="submit" class="btn btn-primary btn-block">Sign in</button>
  </form>
  <p class="auth-note">No account or forgot your password? Ask your class adviser or the ICT coordinator for a reset.</p>
</div>
