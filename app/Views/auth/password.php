<?php /** @var array $errors @var bool $forced */
$field = function (string $name, string $label, string $auto) use ($errors) {
    $err = $errors[$name] ?? null; ?>
    <div class="field">
      <label for="<?= e($name) ?>"><?= e($label) ?></label>
      <input id="<?= e($name) ?>" name="<?= e($name) ?>" type="password" autocomplete="<?= e($auto) ?>" required maxlength="128" data-toggle-visibility
        <?= $err ? 'aria-invalid="true" aria-describedby="' . e($name) . '-err"' : '' ?>>
      <?php if ($err): ?><p class="field-error" id="<?= e($name) ?>-err"><?= e($err) ?></p><?php endif; ?>
    </div>
<?php }; ?>
<header class="page-head">
  <div class="page-title">
    <h1>Change password</h1>
    <?php if ($forced): ?>
      <p class="lead">For your security, set a new password before using the portal.</p>
    <?php endif; ?>
  </div>
</header>
<div class="card narrow">
  <form method="post" action="<?= e(base_path()) ?>/password" class="stack" novalidate>
    <?= csrf_field() ?>
    <?php $field('current_password', 'Current (temporary) password', 'current-password'); ?>
    <?php $field('new_password', 'New password', 'new-password'); ?>
    <p class="hint">At least 10 characters, including a letter and a digit.</p>
    <?php $field('confirm_password', 'Confirm new password', 'new-password'); ?>
    <button type="submit" class="btn btn-primary">Update password</button>
  </form>
</div>
