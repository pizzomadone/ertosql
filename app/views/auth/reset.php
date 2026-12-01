<div class="auth-card">
    <h1><?= e(t('auth.reset_title')) ?></h1>
    <p class="lead"><?= e(t('auth.reset_lead')) ?></p>
    <form method="post" action="<?= e(url('/reimposta-password/' . $token)) ?>">
        <?= csrf_field() ?>
        <label class="field"><span class="field-label"><?= e(t('auth.new_password')) ?></span>
            <input class="input" type="password" name="password" required minlength="8" autocomplete="new-password" autofocus>
            <span class="field-hint"><?= e(t('auth.password_hint')) ?></span></label>
        <label class="field"><span class="field-label"><?= e(t('auth.password_confirm')) ?></span>
            <input class="input" type="password" name="password_confirm" required minlength="8" autocomplete="new-password"></label>
        <button type="submit" class="btn btn-primary"><?= e(t('auth.reset_submit')) ?></button>
    </form>
</div>
