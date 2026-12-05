<?php
$user = current_user();
$path = app()->path;
$nav = [
    '/editor' => t('nav.editor'),
    '/examples' => t('nav.examples'),
    '/guide' => t('nav.guide'),
];
// la voce Articoli compare solo nelle lingue in cui c'è almeno un articolo pubblicato
if (in_array(\App\I18n::lang(), \App\Articles::publishedLangs(), true)) {
    $nav['/articles'] = t('nav.articles');
}
$alternates = language_alternates();
$currentLang = \App\I18n::lang();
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
            <?php if (count($alternates) > 1): ?>
                <details class="lang-menu">
                    <summary aria-label="<?= e(t('nav.language')) ?>"><?= e(strtoupper($currentLang)) ?></summary>
                    <ul class="lang-menu-panel">
                        <?php foreach ($alternates as $code => $alt): ?>
                            <li><a href="<?= e(url($alt['path'], ['lang' => $code], $code)) ?>" hreflang="<?= e($code) ?>" lang="<?= e($code) ?>" rel="nofollow"<?= $code === $currentLang ? ' aria-current="true"' : '' ?>><?= e($alt['label']) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </details>
            <?php endif; ?>
            <?php if ($user): ?>
                <a href="<?= e(url('/projects')) ?>" class="nav-link nav-wide"><?= e(t('nav.my_projects')) ?></a>
                <?php if (is_admin()): ?>
                    <a href="<?= e(url('/admin')) ?>" class="nav-link nav-wide"><?= e(t('nav.admin')) ?></a>
                <?php endif; ?>
                <details class="user-menu">
                    <summary><?= e($user['name']) ?></summary>
                    <div class="user-menu-panel">
                        <a href="<?= e(url('/projects')) ?>" class="nav-narrow"><?= e(t('nav.my_projects')) ?></a>
                        <?php if (is_admin()): ?>
                            <a href="<?= e(url('/admin')) ?>" class="nav-narrow"><?= e(t('nav.admin')) ?></a>
                        <?php endif; ?>
                        <a href="<?= e(url('/account')) ?>"><?= e(t('nav.account')) ?></a>
                        <form method="post" action="<?= e(url('/logout')) ?>">
                            <?= csrf_field() ?>
                            <button type="submit" class="linkish"><?= e(t('nav.logout')) ?></button>
                        </form>
                    </div>
                </details>
            <?php else: ?>
                <a href="<?= e(url('/login')) ?>" class="nav-link"><?= e(t('nav.login')) ?></a>
                <a href="<?= e(url('/register')) ?>" class="btn btn-primary btn-small"><?= e(t('nav.register')) ?></a>
            <?php endif; ?>
        </div>
    </div>
</header>
