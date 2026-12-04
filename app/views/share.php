<?php
/** @var array $project @var bool $owner */
push_script('js/pages/share.js');
$author = !empty($project['author_name']) ? t('share.by', ['name' => (string) $project['author_name']]) : t('share.by_guest');
?>
<div class="wrap">
    <div class="share-head">
        <div>
            <h1><?= e($project['title']) ?></h1>
            <p class="meta">
                <?= e(t('share.read_only')) ?>, <?= e($author) ?>,
                <?= e(t('dashboard.updated', ['date' => format_date((string) $project['updated_at'])])) ?>
                <?php if (!empty($project['expires_at'])): ?>
                    — <?= e(t('dashboard.expires', ['date' => format_date((string) $project['expires_at'])])) ?>
                <?php endif; ?>
            </p>
        </div>
        <div class="share-actions">
            <?php if ($owner): ?>
                <a class="btn btn-primary" href="<?= e(url('/editor/' . (int) $project['id'])) ?>"><?= e(t('share.edit')) ?></a>
            <?php endif; ?>
            <a class="btn <?= $owner ? 'btn-ghost' : 'btn-primary' ?>" href="<?= e(url('/editor', ['fork' => $project['share_token']])) ?>"><?= e(t('share.make_copy')) ?></a>
            <button type="button" class="btn btn-ghost" data-copy="<?= e(absolute_url('/p/' . $project['share_token'], '')) ?>" data-copied="<?= e(t('common.copied')) ?>"><?= e(t('share.copy_link')) ?></button>
        </div>
    </div>
    <div class="viewer" id="viewer">
        <div class="viewer-zoom">
            <button type="button" class="icon-btn" id="v-zoom-out" aria-label="<?= e(t('editor.zoom_out')) ?>">−</button>
            <button type="button" class="icon-btn" id="v-fit" aria-label="<?= e(t('editor.fit')) ?>">⤢</button>
            <button type="button" class="icon-btn" id="v-zoom-in" aria-label="<?= e(t('editor.zoom_in')) ?>">+</button>
        </div>
    </div>
    <?php if (!$owner): ?>
        <aside class="made-with">
            <p><?= e(t('share.made_with')) ?></p>
            <a class="btn btn-primary btn-small" href="<?= e(url('/editor')) ?>"><?= e(t('share.try_cta')) ?></a>
        </aside>
    <?php endif; ?>
    <section class="share-output" id="share-output" aria-label="<?= e(t('editor.results')) ?>"></section>
</div>
