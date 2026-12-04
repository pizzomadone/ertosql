<?php /** @var array $projects @var string $filter @var int $page @var int $pages @var int $total */ ?>
<header class="page-head wrap">
    <h1><?= e(t('admin.projects_title')) ?></h1>
    <p><?= e(t('admin.projects_lead', ['count' => (string) $total, 'days' => (string) config('guest_retention_days', 15)])) ?></p>
</header>
<div class="wrap">
    <?php include __DIR__ . '/nav.php'; ?>
    <div class="range-pick">
        <div class="seg" role="group">
            <?php foreach (['all' => t('admin.filter_all'), 'users' => t('admin.filter_users'), 'guests' => t('admin.filter_guests')] as $k => $label): ?>
                <a class="seg-btn" href="<?= e(url('/admin/projects', ['type' => $k])) ?>" aria-pressed="<?= $filter === $k ? 'true' : 'false' ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </div>
        <form method="post" action="<?= e(url('/admin/maintenance')) ?>" class="live">
            <?= csrf_field() ?>
            <button class="btn btn-ghost btn-small" type="submit"><?= e(t('admin.run_cleanup')) ?></button>
        </form>
    </div>
    <div class="table-scroll">
        <table class="data-table">
            <thead><tr>
                <th><?= e(t('admin.col_title')) ?></th><th><?= e(t('admin.col_author')) ?></th><th><?= e(t('editor.notation')) ?></th>
                <th class="num"><?= e(t('admin.col_views')) ?></th><th><?= e(t('admin.col_updated')) ?></th><th><?= e(t('admin.col_expires')) ?></th><th></th>
            </tr></thead>
            <tbody>
            <?php foreach ($projects as $p): ?>
                <tr>
                    <td><a href="<?= e(url('/p/' . $p['share_token'])) ?>"><?= e($p['title']) ?></a><?= (int) $p['share_enabled'] === 1 ? '' : ' <span class="muted">(' . e(t('admin.link_off')) . ')</span>' ?></td>
                    <td><?= e($p['author'] ? full_name($p, 'author', 'author_surname') : t('admin.guest')) ?></td>
                    <td><?= e(t('editor.notation_short_' . $p['notation'])) ?></td>
                    <td class="num"><?= (int) $p['views'] ?></td>
                    <td><?= e(format_date((string) $p['updated_at'], true)) ?></td>
                    <td><?= e($p['expires_at'] ? format_date((string) $p['expires_at']) : '—') ?></td>
                    <td>
                        <form method="post" action="<?= e(url('/admin/projects/' . (int) $p['id'] . '/delete')) ?>" data-confirm="<?= e(t('dashboard.delete_confirm', ['title' => $p['title']])) ?>">
                            <?= csrf_field() ?>
                            <button class="linkish" type="submit"><?= e(t('common.delete')) ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pages > 1): ?>
        <nav class="pagination" aria-label="<?= e(t('admin.pagination')) ?>">
            <?php if ($page > 1): ?><a class="btn btn-ghost btn-small" href="<?= e(url('/admin/projects', ['type' => $filter, 'page' => $page - 1])) ?>">‹</a><?php endif; ?>
            <span><?= e(t('admin.page_of', ['page' => (string) $page, 'pages' => (string) $pages])) ?></span>
            <?php if ($page < $pages): ?><a class="btn btn-ghost btn-small" href="<?= e(url('/admin/projects', ['type' => $filter, 'page' => $page + 1])) ?>">›</a><?php endif; ?>
        </nav>
    <?php endif; ?>
</div>
