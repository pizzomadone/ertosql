<?php
/**
 * @var array{id:int,category_id:int,position:int} $article
 * @var array{id:int,lang:string,slug:string,title:string,description:string,seo_title:string,seo_description:string,status:string,blocks:array} $text
 * @var array<string,array<string,mixed>> $translations @var array<int,array{id:int,name:string}> $categories
 * @var string|null $copiedFrom @var array<string,string> $errors
 * @var array<int,array<string,string>> $catSlugs categoria → lingua → indirizzo
 */
$adminTab = 'articles';
$articlesTab = 'articles';
$langs = \App\I18n::available();
$isNew = (int) $article['id'] === 0;
$lang = $text['lang'];
$saved = $translations[$lang] ?? null;
$isPage = (int) $article['category_id'] === 0;
$catSlug = $catSlugs[(int) $article['category_id']][$lang] ?? null;
// pagina a sé: l'indirizzo sta subito dopo la lingua (/it/guide)
$prefix = url($isPage ? '/' : ($catSlug !== null ? '/' . $catSlug . '/' : '/…/'), [], $lang);
if ($isPage) {
    $prefix = rtrim($prefix, '/') . '/';
}
$seoOpen = ($text['seo_title'] ?? '') !== '' || ($text['seo_description'] ?? '') !== '';
$err = function (string $key) use ($errors): string {
    return isset($errors[$key]) ? '<span class="field-error" id="err-' . e($key) . '">' . e($errors[$key]) . '</span>' : '';
};
$invalid = function (string $key) use ($errors): string {
    return isset($errors[$key]) ? ' aria-invalid="true" aria-describedby="err-' . e($key) . '"' : '';
};
?>
<header class="page-head wrap">
    <h1><?= e($text['title'] !== '' ? $text['title'] : t('article_admin.new_title')) ?></h1>
</header>
<div class="wrap">
    <?php include __DIR__ . '/nav.php'; ?>
    <?php include __DIR__ . '/_articles_nav.php'; ?>

    <?php if (!$isNew): ?>
        <nav class="lang-tabs" aria-label="<?= e(t('article_admin.versions')) ?>">
            <?php foreach ($langs as $code => $label):
                $tr = $translations[$code] ?? null;
                $state = $tr ? ($tr['status'] === 'published' ? 'published' : 'draft') : 'missing'; ?>
                <a href="<?= e(url('/admin/articles/' . (int) $article['id'] . '/edit/' . $code)) ?>" class="lang-tab is-<?= $state ?>"<?= $code === $lang ? ' aria-current="page"' : '' ?>>
                    <?= e($label) ?> <small><?= e(t('article_admin.state_' . $state)) ?></small>
                </a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>

    <?php if ($copiedFrom !== null): ?>
        <p class="article-copy-note"><?= e(t('article_admin.copied_from', ['lang' => $langs[$lang] ?? $lang, 'from' => $langs[$copiedFrom] ?? $copiedFrom])) ?></p>
    <?php elseif (!$isNew && !$saved): ?>
        <p class="article-copy-note"><?= e(t('article_admin.new_translation', ['lang' => $langs[$lang] ?? $lang])) ?></p>
    <?php endif; ?>

    <form id="article-form" method="post" action="<?= e(url('/admin/articles/save')) ?>" class="article-edit" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="article_id" value="<?= (int) $article['id'] ?>">
        <input type="hidden" name="blocks" id="blocks-json" value="">
        <?php if (!$isNew): ?>
            <input type="hidden" name="lang" value="<?= e($lang) ?>">
        <?php endif; ?>

        <div class="article-edit-main">
            <div class="field">
                <label class="field-label" for="art-title"><?= e(t('article_admin.f_title')) ?></label>
                <input class="input input-title" id="art-title" name="title" maxlength="200" value="<?= e($text['title']) ?>" required<?= $invalid('title') ?>>
                <?= $err('title') ?>
            </div>
            <?= $err('blocks') ?>
            <div id="block-editor" class="block-editor" aria-label="<?= e(t('article_admin.content')) ?>">
                <noscript><p class="field-error"><?= e(t('article_admin.needs_js')) ?></p></noscript>
            </div>
        </div>

        <aside class="article-edit-side card">
            <?php if ($isNew): ?>
                <div class="field">
                    <label class="field-label" for="art-lang"><?= e(t('article_admin.f_lang')) ?></label>
                    <select class="select" id="art-lang" name="lang">
                        <?php foreach ($langs as $code => $label): ?>
                            <option value="<?= e($code) ?>"<?= $code === $lang ? ' selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
            <div class="field">
                <label class="field-label" for="art-status"><?= e(t('article_admin.f_status')) ?></label>
                <select class="select" id="art-status" name="status">
                    <option value="draft"<?= $text['status'] !== 'published' ? ' selected' : '' ?>><?= e(t('article_admin.state_draft')) ?></option>
                    <option value="published"<?= $text['status'] === 'published' ? ' selected' : '' ?>><?= e(t('article_admin.state_published')) ?></option>
                </select>
            </div>
            <div class="field">
                <label class="field-label" for="art-category"><?= e(t('article_admin.f_category')) ?></label>
                <select class="select" id="art-category" name="category_id" aria-describedby="page-warning"<?= $invalid('category_id') ?>>
                    <option value="0"><?= e(t('article_admin.no_category_option')) ?></option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int) $c['id'] ?>"<?= (int) $c['id'] === (int) $article['category_id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= $err('category_id') ?>
                <p class="page-warning" id="page-warning"<?= $isPage ? '' : ' hidden' ?>><?= e(t('article_admin.page_warning')) ?></p>
                <span class="field-hint"><?= e(t('article_admin.f_category_hint')) ?> <a href="<?= e(url('/admin/articles/categories')) ?>"><?= e(t('article_admin.manage_categories')) ?></a></span>
            </div>
            <div class="field">
                <label class="field-label" for="art-slug"><?= e(t('article_admin.f_slug')) ?></label>
                <div class="slug-row"><span class="slug-prefix" id="slug-prefix" title="<?= e($prefix) ?>"><?= e($prefix) ?></span>
                    <input class="input" id="art-slug" name="slug" maxlength="160" value="<?= e($text['slug']) ?>" spellcheck="false" autocapitalize="off"<?= $invalid('slug') ?>></div>
                <?= $err('slug') ?>
                <span class="field-hint"><?= e(t('article_admin.f_slug_hint')) ?></span>
            </div>
            <div class="field">
                <label class="field-label" for="art-desc"><?= e(t('article_admin.f_description')) ?></label>
                <textarea class="textarea" id="art-desc" name="description" rows="4" maxlength="300"><?= e($text['description']) ?></textarea>
                <span class="field-hint" id="desc-count"><?= e(t('article_admin.f_description_hint')) ?></span>
            </div>
            <details class="seo-fields"<?= $seoOpen ? ' open' : '' ?>>
                <summary><?= e(t('article_admin.f_seo')) ?></summary>
                <div class="field">
                    <label class="field-label" for="art-seo-title"><?= e(t('article_admin.f_seo_title')) ?></label>
                    <input class="input" id="art-seo-title" name="seo_title" maxlength="200" value="<?= e($text['seo_title'] ?? '') ?>">
                    <span class="field-hint" id="seo-title-count"><?= e(t('article_admin.f_seo_title_hint')) ?></span>
                </div>
                <div class="field">
                    <label class="field-label" for="art-seo-desc"><?= e(t('article_admin.f_seo_description')) ?></label>
                    <textarea class="textarea" id="art-seo-desc" name="seo_description" rows="3" maxlength="300"><?= e($text['seo_description'] ?? '') ?></textarea>
                    <span class="field-hint" id="seo-desc-count"><?= e(t('article_admin.f_seo_description_hint')) ?></span>
                </div>
            </details>
            <div class="field" id="position-field"<?= $isPage ? ' hidden' : '' ?>>
                <label class="field-label" for="art-position"><?= e(t('article_admin.f_position')) ?></label>
                <input class="input" type="number" id="art-position" name="position" value="<?= (int) $article['position'] ?>" step="1">
                <span class="field-hint"><?= e(t('article_admin.f_position_hint')) ?></span>
            </div>
            <div class="article-edit-actions">
                <button type="submit" class="btn btn-primary"><?= e(t('common.save')) ?></button>
                <button type="submit" class="btn btn-ghost" formaction="<?= e(url('/admin/articles/preview')) ?>" formtarget="_blank" data-preview><?= e(t('article_admin.preview')) ?></button>
                <?php if ($saved && $saved['status'] === 'published'): ?>
                    <a class="btn btn-ghost" href="<?= e(url(\App\Articles::path((string) $saved['slug'], $article['category_id'], $lang), [], $lang)) ?>" target="_blank" rel="noopener"><?= e(t('article_admin.view')) ?></a>
                <?php endif; ?>
            </div>
        </aside>
    </form>

    <?php if (!$isNew && $saved): ?>
        <div class="article-danger">
            <?php if (count($translations) > 1): ?>
                <form method="post" action="<?= e(url('/admin/articles/' . (int) $article['id'] . '/delete/' . $lang)) ?>" data-confirm="<?= e(t('article_admin.delete_translation_confirm', ['lang' => $langs[$lang] ?? $lang])) ?>">
                    <?= csrf_field() ?>
                    <button class="btn btn-danger btn-small" type="submit"><?= e(t('article_admin.delete_translation', ['lang' => $langs[$lang] ?? $lang])) ?></button>
                </form>
            <?php endif; ?>
            <form method="post" action="<?= e(url('/admin/articles/' . (int) $article['id'] . '/delete')) ?>" data-confirm="<?= e(t('article_admin.delete_confirm', ['title' => $text['title']])) ?>">
                <?= csrf_field() ?>
                <button class="btn btn-danger btn-small" type="submit"><?= e(t('article_admin.delete_all')) ?></button>
            </form>
        </div>
    <?php endif; ?>
</div>
