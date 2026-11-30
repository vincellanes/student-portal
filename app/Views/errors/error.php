<?php /** @var int $status @var string $message @var ?array $user @var ?string $headline */ ?>
<div class="<?= $user ? 'card narrow' : 'auth-card' ?> error-page">
  <p class="error-code" aria-hidden="true"><?= e($status) ?></p>
  <h1><?= e($headline ?? $title) ?></h1>
  <p><?= e($message) ?></p>
  <a class="btn btn-primary" href="<?= e(base_path()) ?>/"><?= $user ? 'Back to dashboard' : 'Go to sign in' ?></a>
</div>
