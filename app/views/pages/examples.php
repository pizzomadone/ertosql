<?php
push_script('js/pages/diagrams.js');
$examples = [
    ['key' => 'museums', 'notation' => 'box'],
    ['key' => 'hospital', 'notation' => 'box'],
    ['key' => 'school', 'notation' => 'chen'],
    ['key' => 'movies', 'notation' => 'crow'],
    ['key' => 'university', 'notation' => 'box'],
];
?>
<header class="page-head wrap">
    <h1><?= e(t('examples.title')) ?></h1>
    <p><?= e(t('examples.lead')) ?></p>
</header>
<div class="wrap example-cards">
    <?php foreach ($examples as $ex): ?>
        <article class="example-card">
            <div class="preview squared" data-example="<?= e($ex['key']) ?>"></div>
            <div class="example-card-body">
                <h2><?= e(t('examples.' . $ex['key'] . '_title')) ?></h2>
                <p><?= e(t('examples.' . $ex['key'] . '_text')) ?></p>
                <p class="muted"><?= e(t('editor.notation_' . $ex['notation'])) ?></p>
                <a class="btn btn-primary" href="<?= e(url('/editor', ['example' => $ex['key']])) ?>"><?= e(t('examples.open')) ?></a>
            </div>
        </article>
    <?php endforeach; ?>
</div>
