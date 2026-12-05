<?php
/**
 * @var array<int,array{category:array,text:array,articles:array}> $groups
 * @var array<int,array<string,mixed>> $covers @var string[] $otherLangs
 */
$perGroup = 6;
$labels = \App\I18n::available();
?>
<header class="page-head wrap">
    <h1><?= e(t('articles.index_title')) ?></h1>
    <p><?= e(t('articles.index_description')) ?></p>
</header>
<div class="wrap article-index">
    <?php if (!$groups): ?>
        <p class="article-empty"><?= e(t('articles.empty')) ?></p>
        <?php if ($otherLangs): ?>
            <p><?= e(t('articles.empty_other_langs')) ?>
                <?php foreach ($otherLangs as $i => $code): ?>
                    <?= $i > 0 ? ', ' : '' ?><a href="<?= e(url('/articles', [], $code)) ?>" hreflang="<?= e($code) ?>" lang="<?= e($code) ?>"><?= e($labels[$code] ?? $code) ?></a>
                <?php endforeach; ?>
            </p>
        <?php endif; ?>
    <?php endif; ?>
    <?php foreach ($groups as $g): $catUrl = url(\App\Articles::categoryPath($g['category'], \App\I18n::lang())); ?>
        <section class="article-group">
            <h2><a href="<?= e($catUrl) ?>"><?= e($g['text']['name']) ?></a></h2>
            <?php if ($g['text']['description'] !== ''): ?>
                <p class="article-group-lead"><?= e($g['text']['description']) ?></p>
            <?php endif; ?>
            <?php $items = array_slice($g['articles'], 0, $perGroup); include __DIR__ . '/_list.php'; ?>
            <?php if (count($g['articles']) > $perGroup): ?>
                <p class="article-group-more"><a href="<?= e($catUrl) ?>"><?= e(t('articles.see_all', ['count' => (string) count($g['articles']), 'name' => $g['text']['name']])) ?></a></p>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
</div>
