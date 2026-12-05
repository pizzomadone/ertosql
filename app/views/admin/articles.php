<?php
/** @var array<int,array<string,mixed>> $articles @var bool $hasCategories */
$adminTab = 'articles';
$articlesTab = 'articles';
$langs = \App\I18n::available();
?>
<header class="page-head wrap">
    <h1><?= e(t('article_admin.title')) ?></h1>
    <p><?= e(t('article_admin.lead')) ?></p>
</header>
<div class="wrap">
    <?php include __DIR__ . '/nav.php'; ?>
    <?php include __DIR__ . '/_articles_nav.php'; ?>
    <div class="range-pick">
        <?php if ($hasCategories): ?>
            <a class="btn btn-primary btn-small" href="<?= e(url('/admin/articles/new')) ?>"><?= e(t('article_admin.new')) ?></a>
        <?php else: ?>
            <p class="muted"><?= e(t('article_admin.need_category')) ?> <a href="<?= e(url('/admin/articles/categories')) ?>"><?= e(t('article_admin.create_category')) ?></a></p>
        <?php endif; ?>
    </div>
    <?php if (!$articles): ?>
        <p class="muted"><?= e(t('article_admin.none')) ?></p>
    <?php else: ?>
        <div class="table-scroll">
            <table class="data-table">
                <thead><tr>
                    <th><?= e(t('article_admin.col_title')) ?></th>
                    <th><?= e(t('article_admin.col_category')) ?></th>
                    <th><?= e(t('article_admin.col_languages')) ?></th>
                    <th class="num"><?= e(t('article_admin.col_position')) ?></th>
                    <th><?= e(t('admin.col_updated')) ?></th>
                    <th></th>
                </tr></thead>
                <tbody>
                <?php foreach ($articles as $a): ?>
                    <tr>
                        <td><a href="<?= e(url('/admin/articles/' . $a['id'] . '/edit/' . $a['mainLang'])) ?>"><?= e($a['title']) ?></a></td>
                        <td><?= $a['category'] !== null ? e($a['category']) : '<span class="muted">' . e(t('article_admin.no_category')) . '</span>' ?></td>
                        <td class="lang-chips">
                            <?php foreach ($langs as $code => $label):
                                $tr = $a['texts'][$code] ?? null;
                                $state = $tr ? ($tr['status'] === 'published' ? 'published' : 'draft') : 'missing'; ?>
                                <a class="lang-chip is-<?= $state ?>" href="<?= e(url('/admin/articles/' . $a['id'] . '/edit/' . $code)) ?>"
                                   title="<?= e($label . ': ' . t('article_admin.state_' . $state)) ?>"><?= e(strtoupper($code)) ?><span class="visually-hidden"> <?= e(t('article_admin.state_' . $state)) ?></span></a>
                            <?php endforeach; ?>
                        </td>
                        <td class="num"><?= (int) $a['position'] ?></td>
                        <td><?= e(format_date($a['updated'], true)) ?></td>
                        <td>
                            <form method="post" action="<?= e(url('/admin/articles/' . $a['id'] . '/delete')) ?>" data-confirm="<?= e(t('article_admin.delete_confirm', ['title' => $a['title']])) ?>">
                                <?= csrf_field() ?>
                                <button class="linkish" type="submit"><?= e(t('common.delete')) ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="field-hint lang-legend">
            <span class="lang-chip is-published">IT</span> <?= e(t('article_admin.state_published')) ?>
            <span class="lang-chip is-draft">IT</span> <?= e(t('article_admin.state_draft')) ?>
            <span class="lang-chip is-missing">IT</span> <?= e(t('article_admin.state_missing')) ?>
        </p>
    <?php endif; ?>
</div>
