<?php
/** @var array $config */
$user = $config['user'];
$icon = function (string $name): string {
    $paths = [
        'select' => '<path d="M5 3l12 8-5.5 1.2L9 18z"/>',
        'entity' => '<rect x="3" y="5" width="16" height="13" rx="1"/><path d="M3 9.5h16"/>',
        'relationship' => '<path d="M2 11h5M15 11h5"/><path d="M11 6.5l4.5 4.5-4.5 4.5-4.5-4.5z"/>',
        'attribute' => '<ellipse cx="11" cy="11" rx="8" ry="5"/><path d="M8 11h6"/>',
        'generalization' => '<rect x="6.5" y="2" width="9" height="5" rx="0.8"/><rect x="1.5" y="15" width="8" height="5" rx="0.8"/><rect x="12.5" y="15" width="8" height="5" rx="0.8"/><path d="M11 7.5l-2.6 3.2h5.2z" fill="currentColor"/><path d="M11 10.7v1.8M5.5 15v-2.5h11V15"/>',
        'note' => '<path d="M4 4h14v10l-4 4H4z"/><path d="M14 18v-4h4"/>',
        'delete' => '<path d="M5 7h12M9 7V4.5h4V7M7 7l1 11h6l1-11"/>',
        'undo' => '<path d="M8 6L4 10l4 4"/><path d="M4 10h9a5 5 0 010 10h-2"/>',
        'redo' => '<path d="M14 6l4 4-4 4"/><path d="M18 10H9a5 5 0 000 10h2"/>',
        'minus' => '<path d="M6 11h10"/>',
        'plus' => '<path d="M6 11h10M11 6v10"/>',
        'fit' => '<path d="M4 8V4h4M14 4h4v4M18 14v4h-4M8 18H4v-4"/>',
        'chevron' => '<path d="M6 9l5 5 5-5"/>',
        'panel' => '<rect x="2.5" y="4" width="17" height="14" rx="1.5"/><path d="M13.5 4v14"/>',
        'fullscreen' => '<path d="M3 8V3h5M14 3h5v5M19 14v5h-5M8 19H3v-5"/>',
        'collapse' => '<path d="M6 6l5 5-5 5M12 6l5 5-5 5"/>',
        'expand' => '<path d="M16 6l-5 5 5 5M10 6l-5 5 5 5"/>',
        'share' => '<circle cx="16" cy="5" r="2.5"/><circle cx="6" cy="11" r="2.5"/><circle cx="16" cy="17" r="2.5"/><path d="M8.2 9.8l5.6-3.3M8.2 12.2l5.6 3.3"/>',
    ];
    return '<svg viewBox="0 0 22 22" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($paths[$name] ?? '') . '</svg>';
};
$tools = [
    ['select', 'V'], ['entity', 'E'], ['relationship', 'A'], ['generalization', 'G'], ['attribute', 'T'], ['note', 'C'],
];
?><!doctype html>
<html lang="<?= e(\App\I18n::lang()) ?>">
<head>
<?php
$description = t('editor.meta_description');
$noindex = !empty($config['project']['id']);
$schema = $noindex ? null : [schema_app(), schema_publisher(), schema_breadcrumb([[t('nav.home'), '/'], [t('nav.editor'), '/editor']])];
// Sul telefono la tastiera restringe la pagina invece di coprirla: il pannello resta sopra la tastiera
$viewportExtra = ', interactive-widget=resizes-content';
include __DIR__ . '/partials/head.php';
?>
<link rel="stylesheet" href="<?= e(asset('css/editor.css')) ?>">
</head>
<body class="editor-body">
<h1 class="visually-hidden"><?= e(empty($config['project']['id']) ? t('editor.meta_title') : $title) ?></h1>
<header class="ed-top">
    <a class="ed-brand" href="<?= e(url('/')) ?>" title="ERtoSQL">
        <img src="<?= e(asset('img/logo.svg')) ?>" alt="ERtoSQL" width="28" height="28">
    </a>
    <label class="visually-hidden" for="ed-title"><?= e(t('editor.title_label')) ?></label>
    <input id="ed-title" class="ed-title" type="text" maxlength="150" autocomplete="off">

    <div class="seg ed-notation" role="group" aria-label="<?= e(t('editor.notation')) ?>">
        <button type="button" class="seg-btn" data-notation="box" aria-pressed="false"><?= e(t('editor.notation_short_box')) ?></button>
        <button type="button" class="seg-btn" data-notation="chen" aria-pressed="false"><?= e(t('editor.notation_short_chen')) ?></button>
        <button type="button" class="seg-btn" data-notation="crow" aria-pressed="false"><?= e(t('editor.notation_short_crow')) ?></button>
    </div>

    <div class="ed-group">
        <button type="button" id="btn-undo" class="icon-btn" title="<?= e(t('editor.undo')) ?> (Ctrl+Z)" aria-label="<?= e(t('editor.undo')) ?>"><?= $icon('undo') ?></button>
        <button type="button" id="btn-redo" class="icon-btn" title="<?= e(t('editor.redo')) ?> (Ctrl+Y)" aria-label="<?= e(t('editor.redo')) ?>"><?= $icon('redo') ?></button>
    </div>
    <div class="ed-group ed-zoom">
        <button type="button" id="btn-zoom-out" class="icon-btn" aria-label="<?= e(t('editor.zoom_out')) ?>" title="<?= e(t('editor.zoom_out')) ?>"><?= $icon('minus') ?></button>
        <button type="button" id="zoom-label" class="zoom-label" title="<?= e(t('editor.zoom_reset')) ?>">100%</button>
        <button type="button" id="btn-zoom-in" class="icon-btn" aria-label="<?= e(t('editor.zoom_in')) ?>" title="<?= e(t('editor.zoom_in')) ?>"><?= $icon('plus') ?></button>
        <button type="button" id="btn-fit" class="icon-btn" aria-label="<?= e(t('editor.fit')) ?>" title="<?= e(t('editor.fit')) ?> (F)"><?= $icon('fit') ?></button>
    </div>
    <div class="ed-group ed-view">
        <button type="button" id="btn-panel" class="icon-btn" aria-pressed="true" aria-controls="sheet" aria-label="<?= e(t('editor.toggle_panel')) ?>" title="<?= e(t('editor.toggle_panel')) ?> (P)"><?= $icon('panel') ?></button>
    </div>

    <span class="ed-spacer"></span>

    <div class="ed-menu">
        <button type="button" id="btn-file" class="btn btn-ghost btn-small" aria-haspopup="true" aria-expanded="false" aria-controls="file-menu"><?= e(t('editor.file')) ?> <?= $icon('chevron') ?></button>
        <div id="file-menu" class="menu" role="menu" hidden>
            <?php /* Su telefono la barra ha poco spazio: la notazione sta qui (Condividi è anche nella barra, come icona) */ ?>
            <div class="menu-narrow">
                <span class="menu-label"><?= e(t('editor.notation')) ?></span>
                <?php foreach (['box', 'chen', 'crow'] as $n): ?>
                    <button role="menuitemradio" type="button" data-action="notation" data-notation="<?= e($n) ?>" aria-checked="false"><?= e(t('editor.notation_short_' . $n)) ?></button>
                <?php endforeach; ?>
                <hr>
                <button role="menuitem" type="button" data-action="share"><?= e(t('editor.share')) ?></button>
                <hr>
            </div>
            <a role="menuitem" href="<?= e(url('/editor')) ?>"><?= e(t('editor.new_project')) ?></a>
            <a role="menuitem" href="<?= e(url('/projects')) ?>"><?= e(t('editor.my_projects')) ?></a>
            <button role="menuitem" type="button" data-action="examples"><?= e(t('editor.open_example')) ?></button>
            <button role="menuitem" type="button" data-action="import-sql"><?= e(t('sqlimport.menu')) ?></button>
            <button role="menuitem" type="button" data-action="fullscreen" hidden data-on="<?= e(t('editor.fullscreen')) ?>" data-off="<?= e(t('editor.fullscreen_exit')) ?>"><?= e(t('editor.fullscreen')) ?></button>
            <hr>
            <button role="menuitem" type="button" data-action="png"><?= e(t('editor.export_png')) ?></button>
            <button role="menuitem" type="button" data-action="svg"><?= e(t('editor.export_svg')) ?></button>
            <button role="menuitem" type="button" data-action="sql"><?= e(t('editor.export_sql')) ?></button>
            <button role="menuitem" type="button" data-action="mermaid"><?= e(t('editor.export_mermaid')) ?></button>
            <button role="menuitem" type="button" data-action="dbml"><?= e(t('editor.export_dbml')) ?></button>
            <button role="menuitem" type="button" data-action="json"><?= e(t('editor.export_json')) ?></button>
            <button role="menuitem" type="button" data-action="import"><?= e(t('editor.import_json')) ?></button>
            <?php if (!$user): ?>
                <hr>
                <a role="menuitem" href="<?= e(url('/login')) ?>"><?= e(t('nav.login')) ?></a>
            <?php endif; ?>
        </div>
        <input type="file" id="import-file" accept=".json,application/json" hidden>
    </div>
    <span id="save-status" class="save-status" aria-live="polite"></span>
    <button type="button" id="btn-share" class="btn btn-ghost btn-small" aria-label="<?= e(t('editor.share')) ?>" title="<?= e(t('editor.share')) ?>"><?= $icon('share') ?><span class="btn-text"><?= e(t('editor.share')) ?></span></button>
    <button type="button" id="btn-save" class="btn btn-primary btn-small"><?= e(t('common.save')) ?></button>
    <?php if ($user): ?>
        <a class="ed-user" href="<?= e(url('/projects')) ?>" title="<?= e($user['email']) ?>"><?= e(mb_strtoupper(mb_substr($user['name'], 0, 1))) ?></a>
    <?php else: ?>
        <a class="btn btn-ghost btn-small ed-login" href="<?= e(url('/login')) ?>"><?= e(t('nav.login')) ?></a>
    <?php endif; ?>
</header>

<?php if (!$user): ?>
<div id="guest-banner" class="guest-banner" hidden>
    <span class="banner-long" data-text></span>
    <span class="banner-short" data-text-short></span>
    <a href="<?= e(url('/register')) ?>"><span class="banner-long"><?= e(t('editor.register_cta')) ?></span><span class="banner-short"><?= e(t('editor.register_short')) ?></span></a>
    <button type="button" class="banner-close" data-banner-close aria-label="<?= e(t('common.close')) ?>" title="<?= e(t('common.close')) ?>">×</button>
</div>
<?php endif; ?>

<div class="ed-main">
    <nav class="ed-tools" role="toolbar" aria-label="<?= e(t('editor.tools')) ?>">
        <?php foreach ($tools as [$tool, $key]): ?>
            <button type="button" class="tool-btn" data-tool="<?= e($tool) ?>" aria-pressed="false"
                    title="<?= e(t('editor.tool_' . $tool)) ?> (<?= e($key) ?>)" aria-label="<?= e(t('editor.tool_' . $tool)) ?>">
                <?= $icon($tool) ?><span class="tool-label"><?= e(t('editor.tool_' . $tool . '_short')) ?></span>
            </button>
        <?php endforeach; ?>
        <span class="tools-sep" aria-hidden="true"></span>
        <button type="button" id="btn-delete" class="tool-btn" title="<?= e(t('editor.delete_selected')) ?> (<?= e(t('editor.key_delete')) ?>)" aria-label="<?= e(t('editor.delete_selected')) ?>">
            <?= $icon('delete') ?><span class="tool-label"><?= e(t('common.delete')) ?></span>
        </button>
    </nav>

    <div class="ed-work">
        <div id="canvas-wrap" class="canvas-wrap" data-tool="select" tabindex="-1">
            <p id="canvas-hint" class="canvas-hint" hidden></p>
            <div id="canvas-empty" class="canvas-empty" hidden>
                <h2><?= e(t('editor.empty_title')) ?></h2>
                <p><?= e(t('editor.empty_text')) ?></p>
                <div class="canvas-empty-actions">
                    <button type="button" id="empty-entity" class="btn btn-primary"><?= e(t('editor.empty_add_entity')) ?></button>
                    <button type="button" id="empty-example" class="btn btn-ghost"><?= e(t('editor.open_example')) ?></button>
                    <button type="button" id="empty-sql" class="btn btn-ghost"><?= e(t('sqlimport.empty_button')) ?></button>
                </div>
            </div>
        </div>
        <section id="output" class="ed-output" aria-label="<?= e(t('editor.results')) ?>">
            <div id="output-resize" class="output-resize" role="separator" aria-orientation="horizontal" title="<?= e(t('editor.resize')) ?>"></div>
            <button type="button" id="btn-output-toggle" class="output-toggle icon-btn" aria-expanded="true" aria-controls="output-body" title="<?= e(t('editor.toggle_results')) ?>"><?= $icon('chevron') ?></button>
            <div id="output-body" class="output-body"></div>
        </section>
    </div>

    <aside id="sheet" class="ed-sheet" aria-label="<?= e(t('editor.properties')) ?>">
        <button type="button" id="sheet-handle" class="sheet-handle" aria-label="<?= e(t('editor.sheet_handle')) ?>" title="<?= e(t('editor.sheet_handle')) ?>"><span aria-hidden="true"></span></button>
        <button type="button" id="sheet-collapse" class="icon-btn sheet-collapse" aria-label="<?= e(t('editor.panel_close')) ?>" title="<?= e(t('editor.panel_close')) ?> (P)"><?= $icon('collapse') ?></button>
        <button type="button" id="sheet-expand" class="sheet-expand" aria-label="<?= e(t('editor.panel_open')) ?>" title="<?= e(t('editor.panel_open')) ?> (P)"><?= $icon('expand') ?><span><?= e(t('editor.properties')) ?></span></button>
        <div id="panel" class="ed-panel"></div>
    </aside>
</div>

<script type="application/json" id="app-config"><?= json_encode($config, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<script type="module" src="<?= e(asset('js/editor/main.js')) ?>"></script>
<?= stats_beacon_tag() ?>
</body>
</html>
