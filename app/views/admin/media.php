<?php
/** @var array<int,array<string,mixed>> $items @var array<int,int> $usage @var int $maxMb */
$adminTab = 'articles';
$articlesTab = 'media';
$size = function (int $bytes): string {
    return $bytes >= 1048576 ? number_format($bytes / 1048576, 1, ',', '.') . ' MB' : max(1, (int) round($bytes / 1024)) . ' KB';
};
?>
<header class="page-head wrap">
    <h1><?= e(t('article_admin.media_title')) ?></h1>
    <p><?= e(t('article_admin.media_lead')) ?></p>
</header>
<div class="wrap">
    <?php include __DIR__ . '/nav.php'; ?>
    <?php include __DIR__ . '/_articles_nav.php'; ?>
    <form method="post" action="<?= e(url('/admin/media')) ?>" enctype="multipart/form-data" class="card media-upload">
        <?= csrf_field() ?>
        <div class="field">
            <label class="field-label" for="media-files"><?= e(t('article_admin.media_choose')) ?></label>
            <input class="input" type="file" id="media-files" name="files[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple required>
            <span class="field-hint"><?= e(t('article_admin.media_hint', ['mb' => (string) $maxMb, 'px' => (string) \App\Media::MAX_WIDTH])) ?></span>
            <span class="field-hint"><?= e(t('article_admin.media_name_hint')) ?></span>
        </div>
        <button class="btn btn-primary" type="submit"><?= e(t('article_admin.media_upload')) ?></button>
    </form>
    <?php if (!$items): ?>
        <p class="muted"><?= e(t('article_admin.media_none')) ?></p>
    <?php else: ?>
        <ul class="media-grid">
            <?php foreach ($items as $m): $used = $usage[(int) $m['id']] ?? 0; ?>
                <li class="media-card">
                    <a href="<?= e(\App\Media::url((string) $m['file'])) ?>" target="_blank" rel="noopener" class="media-thumb">
                        <img src="<?= e(\App\Media::url((string) ($m['small'] ?: $m['file']))) ?>" alt="" loading="lazy" width="<?= (int) $m['width'] ?>" height="<?= (int) $m['height'] ?>">
                    </a>
                    <div class="media-info">
                        <form method="post" action="<?= e(url('/admin/media/' . (int) $m['id'] . '/rename')) ?>" class="media-rename">
                            <?= csrf_field() ?>
                            <label class="visually-hidden" for="mf-<?= (int) $m['id'] ?>"><?= e(t('article_admin.media_file_name')) ?></label>
                            <span class="media-rename-row">
                                <input class="input" id="mf-<?= (int) $m['id'] ?>" name="file" value="<?= e(pathinfo((string) $m['file'], PATHINFO_FILENAME)) ?>" maxlength="80" spellcheck="false" autocapitalize="off" required>
                                <span class="media-ext">.<?= e(pathinfo((string) $m['file'], PATHINFO_EXTENSION)) ?></span>
                            </span>
                            <button class="linkish" type="submit"><?= e(t('article_admin.media_rename')) ?></button>
                        </form>
                        <span><?= (int) $m['width'] ?>×<?= (int) $m['height'] ?> px, <?= e($size((int) $m['bytes'])) ?></span>
                        <span class="<?= $used ? 'chip chip-good' : 'chip' ?>"><?= e($used ? t('article_admin.media_used', ['count' => (string) $used]) : t('article_admin.media_unused')) ?></span>
                        <?php if (!$used): ?>
                            <form method="post" action="<?= e(url('/admin/media/' . (int) $m['id'] . '/delete')) ?>" data-confirm="<?= e(t('article_admin.media_delete_confirm')) ?>">
                                <?= csrf_field() ?>
                                <button class="linkish" type="submit"><?= e(t('common.delete')) ?></button>
                            </form>
                        <?php endif; ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>
