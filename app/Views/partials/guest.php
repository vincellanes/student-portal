<?php /** @var string $content @var string $title */ ?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? 'Sign in') ?> · DTech Student Portal</title>
  <link rel="icon" type="image/png" href="<?= e(asset('images/dtech-logo-64.png')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/base.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/layout.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/components.css')) ?>">
</head>
<body class="guest">
  <main id="main" class="guest-main">
    <?= $content ?>
  </main>
  <script type="module" src="<?= e(asset('js/password-toggle.js')) ?>"></script>
</body>
</html>
