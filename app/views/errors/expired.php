<section class="wrap error-page">
    <p class="code">∅</p>
    <h1><?= e(t('share.not_found_title')) ?></h1>
    <p><?= e(t('share.not_found_text', ['days' => (string) config('guest_retention_days', 15)])) ?></p>
    <p><a class="btn btn-primary" href="<?= e(url('/editor')) ?>"><?= e(t('home.cta_start')) ?></a></p>
</section>
