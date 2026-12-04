<?php
/**
 * Diagramma incorporato in un altro sito (iframe). Pagina minima, senza menu:
 * il disegno in sola lettura e una riga con il titolo e "Creato con ERtoSQL".
 * @var array|null $project @var array|null $config @var array $utm
 */
$home = absolute_url('/') . ($utm ? '?' . http_build_query($utm) : '');
?><!doctype html>
<html lang="<?= e(\App\I18n::lang()) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?= e($project ? $project['title'] . ' — ERtoSQL' : 'ERtoSQL') ?></title>
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="embed-body">
<?php if ($project): ?>
    <div class="embed">
        <div class="viewer embed-viewer" id="viewer">
            <div class="viewer-zoom">
                <button type="button" class="icon-btn" id="v-zoom-out" aria-label="<?= e(t('editor.zoom_out')) ?>" title="<?= e(t('editor.zoom_out')) ?>">−</button>
                <button type="button" class="icon-btn" id="v-fit" aria-label="<?= e(t('editor.fit')) ?>" title="<?= e(t('editor.fit')) ?>">⤢</button>
                <button type="button" class="icon-btn" id="v-zoom-in" aria-label="<?= e(t('editor.zoom_in')) ?>" title="<?= e(t('editor.zoom_in')) ?>">+</button>
            </div>
        </div>
        <div class="embed-bar">
            <a class="embed-title" href="<?= e(absolute_url('/p/' . $project['share_token'], '') . '?' . http_build_query($utm)) ?>" target="_blank" rel="noopener"><?= e($project['title']) ?></a>
            <a class="embed-brand" href="<?= e($home) ?>" target="_blank" rel="noopener"><img src="<?= e(asset('img/logo.svg')) ?>" alt="" width="18" height="18"><?= e(t('share.embed_brand')) ?></a>
        </div>
    </div>
    <script type="application/json" id="app-config"><?= json_encode($config, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
    <script type="module" src="<?= e(asset('js/pages/embed.js')) ?>"></script>
<?php else: ?>
    <div class="embed-missing">
        <p><?= e(t('share.embed_unavailable')) ?></p>
        <a href="<?= e($home) ?>" target="_blank" rel="noopener"><?= e(t('share.embed_brand')) ?></a>
    </div>
<?php endif; ?>
</body>
</html>
