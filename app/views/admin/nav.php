<nav class="admin-nav" aria-label="<?= e(t('admin.nav')) ?>">
    <a href="<?= e(url('/admin')) ?>"<?= ($adminTab ?? '') === 'stats' ? ' aria-current="page"' : '' ?>><?= e(t('admin.tab_stats')) ?></a>
    <a href="<?= e(url('/admin/visits')) ?>"<?= ($adminTab ?? '') === 'visits' ? ' aria-current="page"' : '' ?>><?= e(t('admin.tab_visits')) ?></a>
    <a href="<?= e(url('/admin/users')) ?>"<?= ($adminTab ?? '') === 'users' ? ' aria-current="page"' : '' ?>><?= e(t('admin.tab_users')) ?></a>
    <a href="<?= e(url('/admin/projects')) ?>"<?= ($adminTab ?? '') === 'projects' ? ' aria-current="page"' : '' ?>><?= e(t('admin.tab_projects')) ?></a>
    <a href="<?= e(url('/admin/articles')) ?>"<?= ($adminTab ?? '') === 'articles' ? ' aria-current="page"' : '' ?>><?= e(t('admin.tab_articles')) ?></a>
    <a href="<?= e(url('/admin/email')) ?>"<?= ($adminTab ?? '') === 'email' ? ' aria-current="page"' : '' ?>><?= e(t('admin.tab_email')) ?></a>
    <a href="<?= e(url('/admin/legal')) ?>"<?= ($adminTab ?? '') === 'legal' ? ' aria-current="page"' : '' ?>><?= e(t('admin.tab_legal')) ?></a>
</nav>
