<?php /** @var array $tabs [key => label] @var string $tab @var array $keep extra query params */
$keep = array_filter($keep ?? [], fn ($v) => $v !== null && $v !== '');
?>
<nav class="tabs" aria-label="Sections of this page">
  <?php foreach ($tabs as $k => $label): ?>
    <a href="?<?= e(http_build_query(['tab' => $k] + $keep)) ?>"<?= $tab === $k ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
  <?php endforeach; ?>
</nav>
