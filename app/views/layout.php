<!doctype html>
<html lang="<?= e(\App\I18n::lang()) ?>">
<head>
<?php include __DIR__ . '/partials/head.php'; ?>
</head>
<body class="<?= e($bodyClass ?? 'page-default') ?>">
<?php include __DIR__ . '/partials/header.php'; ?>
<?php $flashes = take_flashes(); ?>
<?php if ($flashes): ?>
<div class="wrap flashes" role="status">
    <?php foreach ($flashes as $f): ?>
        <p class="flash flash-<?= e($f['type']) ?>"><?= e($f['message']) ?></p>
    <?php endforeach; ?>
</div>
<?php endif; ?>
<main id="main">
<?= $content ?>
</main>
<?php include __DIR__ . '/partials/footer.php'; ?>
<?php if (!empty($config)): ?>
<script type="application/json" id="app-config"><?= json_encode($config, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<?php endif; ?>
<script src="<?= e(asset('js/site.js')) ?>" defer></script>
<?= stats_beacon_tag() ?>
<?php foreach (pushed_scripts() as $s): ?>
<script type="module" src="<?= e(asset($s)) ?>"></script>
<?php endforeach; ?>
</body>
</html>
