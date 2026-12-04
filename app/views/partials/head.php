<?php
/**
 * @var string $title @var string|null $description @var bool|null $noindex
 * @var array|null $schema dati strutturati della pagina (schema.org)
 * @var string|null $ogType @var bool|null $plainTitle titolo senza " — ERtoSQL"
 * @var string|null $viewportExtra parametri in più per il meta viewport (editor)
 */
$appName = (string) config('app_name', 'ERtoSQL');
$pageTitle = isset($title) && $title !== '' ? (!empty($plainTitle) ? $title : $title . ' — ' . $appName) : $appName;
$metaDescription = $description ?? t('home.meta_description');
$canonical = absolute_url(app()->path);
$alternates = language_alternates();
$ogImage = og_image();
$locales = ['en' => 'en_US', 'it' => 'it_IT', 'es' => 'es_ES', 'fr' => 'fr_FR', 'de' => 'de_DE', 'pt' => 'pt_BR'];
?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1<?= e($viewportExtra ?? '') ?>">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($metaDescription) ?>">
<?php if (!empty($noindex)): ?>
<meta name="robots" content="noindex, follow">
<?php else: ?>
<meta name="robots" content="index, follow, max-image-preview:large">
<link rel="canonical" href="<?= e($canonical) ?>">
<?php foreach ($alternates as $code => $alt): ?>
<link rel="alternate" hreflang="<?= e($code) ?>" href="<?= e($alt['absolute']) ?>">
<?php endforeach; ?>
<link rel="alternate" hreflang="x-default" href="<?= e(absolute_url(app()->path, (string) config('default_lang', 'en'))) ?>">
<?php endif; ?>
<meta property="og:type" content="<?= e($ogType ?? 'website') ?>">
<meta property="og:title" content="<?= e($pageTitle) ?>">
<meta property="og:description" content="<?= e($metaDescription) ?>">
<meta property="og:url" content="<?= e($canonical) ?>">
<meta property="og:site_name" content="ERtoSQL">
<meta property="og:locale" content="<?= e(t('meta.locale')) ?>">
<?php foreach ($alternates as $code => $alt): if ($code !== \App\I18n::lang()): ?>
<meta property="og:locale:alternate" content="<?= e($locales[$code] ?? $code) ?>">
<?php endif; endforeach; ?>
<meta property="og:image" content="<?= e($ogImage) ?>">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="<?= e(t('meta.og_image_alt')) ?>">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= e($pageTitle) ?>">
<meta name="twitter:description" content="<?= e($metaDescription) ?>">
<meta name="twitter:image" content="<?= e($ogImage) ?>">
<meta name="theme-color" content="#1e4fa3">
<link rel="icon" href="<?= e(asset('img/logo.svg')) ?>" type="image/svg+xml">
<link rel="icon" href="<?= e(asset('img/icon-32.png')) ?>" type="image/png" sizes="32x32">
<link rel="apple-touch-icon" href="<?= e(asset('img/apple-touch-icon.png')) ?>">
<link rel="manifest" href="<?= e(url('/manifest.webmanifest', [], '')) ?>">
<link rel="preload" href="<?= e(strtok(asset('fonts/atkinson-hyperlegible-latin-400-normal.woff2'), '?')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?= e(strtok(asset('fonts/atkinson-hyperlegible-latin-700-normal.woff2'), '?')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<?php if (!empty($schema) && empty($noindex)): ?>
<?= json_ld($schema) ?>

<?php endif; ?>
