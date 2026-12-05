<footer class="site-footer">
    <div class="wrap footer-inner">
        <div class="footer-brand">
            <img src="<?= e(asset('img/logo.svg')) ?>" alt="" width="24" height="24">
            <span>ERtoSQL</span>
            <p><?= e(t('footer.tagline')) ?></p>
        </div>
        <nav class="footer-nav" aria-label="<?= e(t('footer.nav')) ?>">
            <a href="<?= e(url('/editor')) ?>"><?= e(t('nav.editor')) ?></a>
            <a href="<?= e(url('/sql-to-er-diagram')) ?>"><?= e(t('footer.sql_import')) ?></a>
            <a href="<?= e(url('/examples')) ?>"><?= e(t('nav.examples')) ?></a>
            <a href="<?= e(url('/guide')) ?>"><?= e(t('nav.guide')) ?></a>
            <?php if (in_array(\App\I18n::lang(), \App\Articles::publishedLangs(), true)): ?>
                <a href="<?= e(url('/articles')) ?>"><?= e(t('nav.articles')) ?></a>
            <?php endif; ?>
            <a href="<?= e(url('/privacy')) ?>"><?= e(t('footer.privacy')) ?></a>
            <a href="<?= e(url('/cookies')) ?>"><?= e(t('footer.cookies')) ?></a>
            <a href="<?= e(url('/terms')) ?>"><?= e(t('footer.terms')) ?></a>
        </nav>
        <div class="footer-langs">
            <?php foreach (language_alternates() as $code => $alt): ?>
                <a href="<?= e(url($alt['path'], ['lang' => $code], $code)) ?>" hreflang="<?= e($code) ?>" lang="<?= e($code) ?>" rel="nofollow"<?= $code === \App\I18n::lang() ? ' aria-current="true"' : '' ?>><?= e($alt['label']) ?></a>
            <?php endforeach; ?>
            <p class="footer-small">© <?= date('Y') ?> ERtoSQL.com</p>
        </div>
    </div>
</footer>
