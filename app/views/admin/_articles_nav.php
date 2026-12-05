<?php /** @var string $articlesTab articles|categories|media */ ?>
<nav class="sub-nav" aria-label="<?= e(t('article_admin.subnav')) ?>">
    <a href="<?= e(url('/admin/articles')) ?>"<?= $articlesTab === 'articles' ? ' aria-current="page"' : '' ?>><?= e(t('article_admin.tab_articles')) ?></a>
    <a href="<?= e(url('/admin/articles/categories')) ?>"<?= $articlesTab === 'categories' ? ' aria-current="page"' : '' ?>><?= e(t('article_admin.tab_categories')) ?></a>
    <a href="<?= e(url('/admin/media')) ?>"<?= $articlesTab === 'media' ? ' aria-current="page"' : '' ?>><?= e(t('article_admin.tab_media')) ?></a>
</nav>
