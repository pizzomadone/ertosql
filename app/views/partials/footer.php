<footer class="site-footer">
    <div class="wrap footer-inner">
        <div class="footer-brand">
            <img src="<?= e(asset('img/logo.svg')) ?>" alt="" width="24" height="24">
            <span>ERtoSQL</span>
            <p><?= e(t('footer.tagline')) ?></p>
        </div>
        <nav class="footer-nav" aria-label="<?= e(t('footer.nav')) ?>">
            <a href="<?= e(url('/editor')) ?>"><?= e(t('nav.editor')) ?></a>
            <a href="<?= e(url('/esempi')) ?>"><?= e(t('nav.examples')) ?></a>
            <a href="<?= e(url('/guida')) ?>"><?= e(t('nav.guide')) ?></a>
            <a href="<?= e(url('/privacy')) ?>"><?= e(t('footer.privacy')) ?></a>
        </nav>
        <p class="footer-small">© <?= date('Y') ?> ERtoSQL.com</p>
    </div>
</footer>
