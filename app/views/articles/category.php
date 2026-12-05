<?php
/**
 * @var array $category @var array{name:string,slug:string,description:string} $text
 * @var array<int,array<string,mixed>> $articles @var array<int,array<string,mixed>> $covers
 */
?>
<header class="page-head wrap">
    <nav class="crumbs" aria-label="<?= e(t('articles.breadcrumb')) ?>">
        <a href="<?= e(url('/articles')) ?>"><?= e(t('nav.articles')) ?></a>
    </nav>
    <h1><?= e($text['name']) ?></h1>
    <?php if ($text['description'] !== ''): ?>
        <p><?= e($text['description']) ?></p>
    <?php endif; ?>
</header>
<div class="wrap article-index">
    <?php if ($articles): ?>
        <?php $items = $articles; $headingTag = 'h2'; include __DIR__ . '/_list.php'; ?>
    <?php else: ?>
        <p class="article-empty"><?= e(t('articles.category_empty')) ?></p>
    <?php endif; ?>
</div>
