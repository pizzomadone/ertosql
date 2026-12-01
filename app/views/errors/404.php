<section class="wrap error-page">
    <p class="code">404</p>
    <h1><?= e(t('errors.http_404')) ?></h1>
    <p><?= e(!empty($message) ? $message : t('errors.not_found_text')) ?></p>
    <p><a class="btn btn-primary" href="<?= e(url('/')) ?>"><?= e(t('errors.back_home')) ?></a>
       <a class="btn btn-ghost" href="<?= e(url('/editor')) ?>"><?= e(t('home.cta_start')) ?></a></p>
</section>
