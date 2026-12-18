<?php $page = $page ?? ''; $title = ($title ?? 'Home') . ' | ' . $config['app_name']; ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($title) ?>: plan painting jobs and mix colours.">
<?php if (in_array($page, ['saved', 'report'], true)): ?><meta name="robots" content="noindex"><?php endif; ?>
<script src="<?= e(BASE) ?>/assets/js/theme.js"></script>
<link rel="stylesheet" href="<?= e(BASE) ?>/assets/css/style.css">
<script src="<?= e(BASE) ?>/assets/js/app.js" defer></script>
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<header class="wrap bar">
<a class="logo" href="<?= e(BASE) ?>/index.php"><?= e($config['app_name']) ?></a>
<nav aria-label="Main">
<?php foreach (['index' => 'Home', 'plan' => 'Plan', 'mix' => 'MixColour', 'saved' => 'Saved'] as $f => $label): ?>
<a href="<?= e(BASE) . "/$f.php" ?>"<?= $page === $f ? ' aria-current="page"' : '' ?>><?= $label ?></a>
<?php endforeach; ?>
<button type="button" id="theme" class="alt" aria-label="Switch theme">&#9680;</button>
</nav>
</header>
<main id="main" class="wrap">
<?php if (get('saved') === '1'): ?><p class="card ok" role="status">Saved.</p><?php endif; ?>
