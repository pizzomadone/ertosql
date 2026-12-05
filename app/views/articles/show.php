<?php
/**
 * @var array<string,mixed> $row @var string $html @var array<int,array{id:string,text:string}> $toc
 * @var array|null $category @var array|null $categoryText @var array<int,array<string,mixed>> $others
 * @var bool $draft @var bool $preview @var string $published @var string $modified
 * @var bool $isPage pagina a sé (senza categoria): niente "Articoli ›" né data in cima
 */
$lang = (string) $row['lang'];
$withToc = count($toc) >= 2;
$canEdit = is_admin() && !$preview && !empty($row['article_id']);
?>
<header class="page-head wrap article-head">
    <?php if (!$isPage): ?>
        <nav class="crumbs" aria-label="<?= e(t('articles.breadcrumb')) ?>">
            <a href="<?= e(url('/articles')) ?>"><?= e(t('nav.articles')) ?></a>
            <?php if ($category): ?>
                <span aria-hidden="true">›</span>
                <a href="<?= e(url(\App\Articles::categoryPath($category, $lang))) ?>"><?= e($categoryText['name']) ?></a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
    <?php if ($preview || $draft): ?>
        <p class="article-status"><?= e(t($preview ? 'articles.preview_notice' : 'articles.draft_notice')) ?></p>
    <?php endif; ?>
    <h1><?= e($row['title']) ?></h1>
    <?php if ((string) $row['description'] !== ''): ?>
        <p><?= e($row['description']) ?></p>
    <?php endif; ?>
    <?php if (!$isPage || $canEdit): ?>
        <p class="article-meta">
            <?php if (!$isPage): ?>
                <?= e(t('articles.updated', ['date' => format_date($modified)])) ?>
            <?php endif; ?>
            <?php if ($canEdit): ?>
                <a class="article-edit-link" href="<?= e(url('/admin/articles/' . (int) $row['article_id'] . '/edit/' . $lang)) ?>"><?= e(t('articles.edit')) ?></a>
            <?php endif; ?>
        </p>
    <?php endif; ?>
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
    <article class="prose article-body<?= $isPage ? ' article-page' : '' ?>">
        <?= $html ?>
    </article>
</div>

<?php if ($others): ?>
    <section class="wrap article-more" aria-labelledby="article-more-title">
        <h2 id="article-more-title"><?= e(t('articles.more_in', ['name' => $categoryText['name']])) ?></h2>
        <?php $items = $others; $covers = \App\Media::findMany(array_column($others, 'cover_media')); include __DIR__ . '/_list.php'; ?>
    </section>
<?php endif; ?>
