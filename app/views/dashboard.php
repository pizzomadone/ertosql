<?php
/** @var array $projects @var bool $guest */
push_script('js/pages/dashboard.js');
?>
<header class="page-head wrap">
    <h1><?= e($guest ? t('dashboard.guest_title') : t('dashboard.title')) ?></h1>
    <p><?= e($guest ? t('dashboard.guest_lead', ['days' => (string) config('guest_retention_days', 15)]) : t('dashboard.lead')) ?></p>
</header>
<div class="wrap">
    <div class="projects-bar">
        <a class="btn btn-primary" href="<?= e(url('/editor')) ?>"><?= e(t('dashboard.new')) ?></a>
        <?php if ($guest): ?>
            <p class="notice"><?= e(t('dashboard.guest_notice')) ?> <a href="<?= e(url('/register')) ?>"><?= e(t('editor.register_cta')) ?></a></p>
        <?php endif; ?>
    </div>

    <?php if (!$projects): ?>
        <div class="empty-state">
            <h2><?= e(t('dashboard.empty_title')) ?></h2>
            <p><?= e(t('dashboard.empty_text')) ?></p>
            <a class="btn btn-primary" href="<?= e(url('/editor')) ?>"><?= e(t('home.cta_start')) ?></a>
            <a class="btn btn-ghost" href="<?= e(url('/examples')) ?>"><?= e(t('home.cta_examples')) ?></a>
        </div>
    <?php else: ?>
        <ul class="projects">
            <?php foreach ($projects as $p): ?>
                <li class="project" data-project-id="<?= (int) $p['id'] ?>">
                    <a class="project-thumb squared" href="<?= e(url('/editor/' . (int) $p['id'])) ?>" tabindex="-1" aria-hidden="true">
                        <?php if (!empty($p['has_thumb'])): ?>
                            <img src="<?= e(url('/thumb/' . (int) $p['id'] . '.svg', ['v' => strtotime((string) $p['updated_at'])], '')) ?>" alt="" loading="lazy">
                        <?php else: ?>
                            <span class="placeholder"><?= e(t('dashboard.no_preview')) ?></span>
                        <?php endif; ?>
                    </a>
                    <div class="project-body">
                        <a class="project-title" href="<?= e(url('/editor/' . (int) $p['id'])) ?>"><?= e($p['title']) ?></a>
                        <span class="project-meta">
                            <?= e(t('editor.notation_' . $p['notation'])) ?>,
                            <?= e(t('dashboard.updated', ['date' => format_date((string) $p['updated_at'], true)])) ?>
                            <?php if ((int) $p['views'] > 0): ?>, <?= e(t('share.views', ['count' => (string) (int) $p['views']])) ?><?php endif; ?>
                        </span>
                        <?php if (!empty($p['expires_at'])): ?>
                            <span class="project-expiry"><?= e(t('dashboard.expires', ['date' => format_date((string) $p['expires_at'])])) ?></span>
                        <?php endif; ?>
                        <div class="project-actions">
                            <a class="btn btn-ghost btn-small" href="<?= e(url('/editor/' . (int) $p['id'])) ?>"><?= e(t('common.open')) ?></a>
                            <button type="button" class="btn btn-ghost btn-small" data-action="share" data-url="<?= e(absolute_url('/p/' . $p['share_token'], '')) ?>" data-enabled="<?= (int) $p['share_enabled'] ?>"><?= e(t('editor.share')) ?></button>
                            <button type="button" class="btn btn-ghost btn-small" data-action="duplicate"><?= e(t('editor.duplicate')) ?></button>
                            <button type="button" class="btn btn-danger btn-small" data-action="delete" data-title="<?= e($p['title']) ?>"><?= e(t('common.delete')) ?></button>
                        </div>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>
