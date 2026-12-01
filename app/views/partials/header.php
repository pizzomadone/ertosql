<?php
$user = current_user();
$path = app()->path;
$nav = [
    '/editor' => t('nav.editor'),
    '/esempi' => t('nav.examples'),
    '/guida' => t('nav.guide'),
];
$languages = \App\I18n::available();
?>
<a class="skip-link" href="#main"><?= e(t('nav.skip')) ?></a>
<header class="site-header">
    <div class="wrap header-inner">
        <a class="brand" href="<?= e(url('/')) ?>" aria-label="ERtoSQL — <?= e(t('nav.home')) ?>">
            <img src="<?= e(asset('img/logo.svg')) ?>" alt="" width="30" height="30">
            <span>ERtoSQL</span>
        </a>
        <nav class="main-nav" aria-label="<?= e(t('nav.main')) ?>">
            <?php foreach ($nav as $href => $label): ?>
                <a href="<?= e(url($href)) ?>"<?= strpos($path, $href) === 0 ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="header-actions">
            <?php if (count($languages) > 1): ?>
                <form method="get" action="" class="lang-form">
                    <label class="visually-hidden" for="lang-select"><?= e(t('nav.language')) ?></label>
                    <select id="lang-select" name="lang" class="select select-small" data-autosubmit>
                        <?php foreach ($languages as $code => $label): ?>
                            <option value="<?= e($code) ?>"<?= $code === \App\I18n::lang() ? ' selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>
            <?php endif; ?>
            <?php if ($user): ?>
                <a href="<?= e(url('/progetti')) ?>" class="nav-link"><?= e(t('nav.my_projects')) ?></a>
                <?php if (is_admin()): ?>
                    <a href="<?= e(url('/admin')) ?>" class="nav-link"><?= e(t('nav.admin')) ?></a>
                <?php endif; ?>
                <details class="user-menu">
                    <summary><?= e($user['name']) ?></summary>
                    <div class="user-menu-panel">
                        <a href="<?= e(url('/account')) ?>"><?= e(t('nav.account')) ?></a>
                        <form method="post" action="<?= e(url('/logout')) ?>">
                            <?= csrf_field() ?>
                            <button type="submit" class="linkish"><?= e(t('nav.logout')) ?></button>
                        </form>
                    </div>
                </details>
            <?php else: ?>
                <a href="<?= e(url('/login')) ?>" class="nav-link"><?= e(t('nav.login')) ?></a>
                <a href="<?= e(url('/registrati')) ?>" class="btn btn-primary btn-small"><?= e(t('nav.register')) ?></a>
            <?php endif; ?>
        </div>
    </div>
</header>
