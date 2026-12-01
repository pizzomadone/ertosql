<?php
// Pagina d'errore autonoma: non dipende dal layout né dal database.
$home = '/';
try {
    $home = url('/');
} catch (Throwable $e) {
    $home = '/';
}
$css = '/assets/css/app.css';
try {
    $css = asset('css/app.css');
} catch (Throwable $e) {
    $css = '/assets/css/app.css';
}
?><!doctype html>
<html lang="<?= e(\App\I18n::lang()) ?>">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title><?= e(t('errors.http_500')) ?> — ERtoSQL</title>
<link rel="stylesheet" href="<?= e($css) ?>"></head>
<body>
<main class="wrap error-page">
    <p class="code">500</p>
    <h1><?= e(t('errors.http_500')) ?></h1>
    <p><?= e(t('errors.server_text')) ?></p>
    <p><a class="btn btn-primary" href="<?= e($home) ?>"><?= e(t('errors.back_home')) ?></a></p>
    <?php if (!empty($debug)): ?><pre class="code" style="text-align:left"><?= e($debug) ?></pre><?php endif; ?>
</main>
</body>
</html>
