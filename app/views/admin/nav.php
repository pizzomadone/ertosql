<nav class="admin-nav" aria-label="<?= e(t('admin.nav')) ?>">
    <a href="<?= e(url('/admin')) ?>"<?= ($adminTab ?? '') === 'stats' ? ' aria-current="page"' : '' ?>><?= e(t('admin.tab_stats')) ?></a>
    <a href="<?= e(url('/admin/utenti')) ?>"<?= ($adminTab ?? '') === 'users' ? ' aria-current="page"' : '' ?>><?= e(t('admin.tab_users')) ?></a>
    <a href="<?= e(url('/admin/progetti')) ?>"<?= ($adminTab ?? '') === 'projects' ? ' aria-current="page"' : '' ?>><?= e(t('admin.tab_projects')) ?></a>
</nav>
