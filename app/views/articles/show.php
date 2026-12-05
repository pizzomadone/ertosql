<?php
/**
 * @var array<string,mixed> $row @var string $html @var array<int,array{id:string,text:string}> $toc
 * @var array|null $category @var array|null $categoryText @var array<int,array<string,mixed>> $others
 * @var bool $draft @var bool $preview @var string $published @var string $modified
 */
$lang = (string) $row['lang'];
$withToc = count($toc) >= 2;
?>
<header class="page-head wrap article-head">
    <nav class="crumbs" aria-label="<?= e(t('articles.breadcrumb')) ?>">
        <a href="<?= e(url('/articles')) ?>"><?= e(t('nav.articles')) ?></a>
        <?php if ($category): ?>
            <span aria-hidden="true">›</span>
            <a href="<?= e(url(\App\Articles::categoryPath($category, $lang))) ?>"><?= e($categoryText['name']) ?></a>
        <?php endif; ?>
    </nav>
    <?php if ($preview || $draft): ?>
        <p class="article-status"><?= e(t($preview ? 'articles.preview_notice' : 'articles.draft_notice')) ?></p>
    <?php endif; ?>
    <h1><?= e($row['title']) ?></h1>
    <?php if ((string) $row['description'] !== ''): ?>
        <p><?= e($row['description']) ?></p>
    <?php endif; ?>
    <p class="article-meta">
        <?= e(t('articles.updated', ['date' => format_date($modified)])) ?>
        <?php if (is_admin() && !$preview && !empty($row['article_id'])): ?>
            <a class="article-edit-link" href="<?= e(url('/admin/articles/' . (int) $row['article_id'] . '/edit/' . $lang)) ?>"><?= e(t('articles.edit')) ?></a>
        <?php endif; ?>
    </p>
</header>

<div class="wrap <?= $withToc ? 'guide-layout' : 'article-single' ?>">
    <?php if ($withToc): ?>
        <nav class="toc" aria-label="<?= e(t('articles.toc')) ?>">
            <ol>
                <?php foreach ($toc as $item): ?>
                    <li><a href="#<?= e($item['id']) ?>"><?= e($item['text']) ?></a></li>
                <?php endforeach; ?>
            </ol>
        </nav>
    <?php endif; ?>
    <article class="prose article-body">
        <?= $html ?>
    </article>
</div>

<?php if ($others): ?>
    <section class="wrap article-more" aria-labelledby="article-more-title">
        <h2 id="article-more-title"><?= e(t('articles.more_in', ['name' => $categoryText['name']])) ?></h2>
        <?php $items = $others; $covers = \App\Media::findMany(array_column($others, 'cover_media')); include __DIR__ . '/_list.php'; ?>
    </section>
<?php endif; ?>
