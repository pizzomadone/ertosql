<section class="wrap error-page">
    <p class="code">403</p>
    <h1><?= e(t('errors.http_403')) ?></h1>
    <p><?= e(!empty($message) ? $message : t('errors.forbidden_text')) ?></p>
    <p><a class="btn btn-primary" href="<?= e(url('/')) ?>"><?= e(t('errors.back_home')) ?></a></p>
</section>
