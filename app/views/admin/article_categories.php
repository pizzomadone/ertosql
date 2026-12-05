<?php
/**
 * @var array<int,array{id:int,position:int,texts:array}> $categories @var array<int,int> $counts
 * @var array{id:int,position:int,texts:array} $form @var array<string,string> $errors
 */
$adminTab = 'articles';
$articlesTab = 'categories';
$langs = \App\I18n::available();
$uiLang = \App\I18n::lang();
$editing = (int) $form['id'] > 0;
?>
<header class="page-head wrap">
    <h1><?= e(t('article_admin.categories_title')) ?></h1>
    <p><?= e(t('article_admin.categories_lead')) ?></p>
</header>
<div class="wrap">
    <?php include __DIR__ . '/nav.php'; ?>
    <?php include __DIR__ . '/_articles_nav.php'; ?>
    <div class="admin-legal">
        <div class="card">
            <h2><?= e(t('article_admin.categories_list')) ?></h2>
            <?php if (!$categories): ?>
                <p class="muted"><?= e(t('article_admin.categories_none')) ?></p>
            <?php else: ?>
                <div class="table-scroll">
                    <table class="data-table">
                        <thead><tr>
                            <th class="num"><?= e(t('article_admin.col_position')) ?></th>
                            <th><?= e(t('article_admin.f_name')) ?></th>
                            <th><?= e(t('article_admin.col_languages')) ?></th>
                            <th class="num"><?= e(t('article_admin.col_articles')) ?></th>
                            <th></th>
                        </tr></thead>
                        <tbody>
                        <?php foreach ($categories as $c): $n = $counts[$c['id']] ?? 0; ?>
                            <tr>
                                <td class="num"><?= (int) $c['position'] ?></td>
                                <td><a href="<?= e(url('/admin/articles/categories', ['edit' => $c['id']])) ?>"><?= e(\App\Articles::categoryText($c, $uiLang)['name']) ?></a></td>
                                <td class="lang-chips">
                                    <?php foreach ($langs as $code => $label): $has = isset($c['texts'][$code]); ?>
                                        <span class="lang-chip is-<?= $has ? 'published' : 'missing' ?>" title="<?= e($label) ?>"><?= e(strtoupper($code)) ?></span>
                                    <?php endforeach; ?>
                                </td>
                                <td class="num"><?= $n ?></td>
                                <td>
                                    <?php if ($n === 0): ?>
                                        <form method="post" action="<?= e(url('/admin/articles/categories/' . $c['id'] . '/delete')) ?>" data-confirm="<?= e(t('article_admin.category_delete_confirm')) ?>">
                                            <?= csrf_field() ?>
                                            <button class="linkish" type="submit"><?= e(t('common.delete')) ?></button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <form method="post" action="<?= e(url('/admin/articles/categories')) ?>" class="card category-form" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
            <h2><?= e(t($editing ? 'article_admin.category_edit' : 'article_admin.category_new')) ?></h2>
            <p class="field-hint"><?= e(t('article_admin.category_langs_hint')) ?></p>
            <?php if (isset($errors['name'])): ?><p class="field-error"><?= e($errors['name']) ?></p><?php endif; ?>
            <?php foreach ($langs as $code => $label): $tx = $form['texts'][$code] ?? []; ?>
                <fieldset class="lang-fields">
                    <legend><?= e($label) ?></legend>
                    <div class="grid-2">
                        <div class="field">
                            <label class="field-label" for="cn-<?= e($code) ?>"><?= e(t('article_admin.f_name')) ?></label>
                            <input class="input" id="cn-<?= e($code) ?>" name="name[<?= e($code) ?>]" maxlength="120" value="<?= e($tx['name'] ?? '') ?>" lang="<?= e($code) ?>">
                        </div>
                        <div class="field">
                            <label class="field-label" for="cs-<?= e($code) ?>"><?= e(t('article_admin.f_slug')) ?></label>
                            <input class="input" id="cs-<?= e($code) ?>" name="slug[<?= e($code) ?>]" maxlength="140" value="<?= e($tx['slug'] ?? '') ?>" spellcheck="false" autocapitalize="off"<?= isset($errors['slug_' . $code]) ? ' aria-invalid="true"' : '' ?>>
                            <?php if (isset($errors['slug_' . $code])): ?><span class="field-error"><?= e($errors['slug_' . $code]) ?></span><?php endif; ?>
                        </div>
                    </div>
                    <div class="field">
                        <label class="field-label" for="cd-<?= e($code) ?>"><?= e(t('article_admin.f_category_description')) ?></label>
                        <input class="input" id="cd-<?= e($code) ?>" name="description[<?= e($code) ?>]" maxlength="300" value="<?= e($tx['description'] ?? '') ?>" lang="<?= e($code) ?>">
                    </div>
                </fieldset>
            <?php endforeach; ?>
            <div class="field">
                <label class="field-label" for="c-position"><?= e(t('article_admin.f_position')) ?></label>
                <input class="input" type="number" id="c-position" name="position" value="<?= (int) $form['position'] ?>" step="1">
                <span class="field-hint"><?= e(t('article_admin.f_category_position_hint')) ?></span>
            </div>
            <button class="btn btn-primary" type="submit"><?= e(t('common.save')) ?></button>
            <?php if ($editing): ?>
                <a class="btn btn-ghost" href="<?= e(url('/admin/articles/categories')) ?>"><?= e(t('common.cancel')) ?></a>
            <?php endif; ?>
        </form>
    </div>
</div>
