<?php
/** @var string $title */
$pageTitle = isset($title) && $title !== '' ? $title . ' — ' . config('app_name', 'ERtoSQL') : config('app_name', 'ERtoSQL');
$metaDescription = $description ?? t('home.meta_description');
$canonical = absolute_url(app()->path);
$alternates = language_alternates();
?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($metaDescription) ?>">
<?php if (!empty($noindex)): ?>
<meta name="robots" content="noindex, nofollow">
<?php else: ?>
<link rel="canonical" href="<?= e($canonical) ?>">
<?php foreach ($alternates as $code => $alt): ?>
<link rel="alternate" hreflang="<?= e($code) ?>" href="<?= e($alt['absolute']) ?>">
<?php endforeach; ?>
<link rel="alternate" hreflang="x-default" href="<?= e(absolute_url(app()->path, (string) config('default_lang', 'en'))) ?>">
<?php endif; ?>
<meta property="og:type" content="website">
<meta property="og:title" content="<?= e($pageTitle) ?>">
<meta property="og:description" content="<?= e($metaDescription) ?>">
<meta property="og:url" content="<?= e($canonical) ?>">
<meta property="og:site_name" content="ERtoSQL">
<meta property="og:locale" content="<?= e(t('meta.locale')) ?>">
<meta name="theme-color" content="#1e4fa3">
<link rel="icon" href="<?= e(asset('img/logo.svg')) ?>" type="image/svg+xml">
<link rel="preload" href="<?= e(strtok(asset('fonts/atkinson-hyperlegible-latin-400-normal.woff2'), '?')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?= e(strtok(asset('fonts/atkinson-hyperlegible-latin-700-normal.woff2'), '?')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
