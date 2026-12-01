<div class="auth-card">
    <h1><?= e(t('auth.login_title')) ?></h1>
    <p class="lead"><?= e(t('auth.login_lead')) ?></p>
    <form method="post" action="<?= e(url('/login')) ?>">
        <?= csrf_field() ?>
        <label class="field"><span class="field-label"><?= e(t('auth.email')) ?></span>
            <input class="input" type="email" name="email" value="<?= e(old('email')) ?>" required autocomplete="email" autofocus></label>
        <label class="field"><span class="field-label"><?= e(t('auth.password')) ?></span>
            <input class="input" type="password" name="password" required autocomplete="current-password"></label>
        <label class="check"><input type="checkbox" name="remember" value="1" checked> <?= e(t('auth.remember')) ?></label>
        <button type="submit" class="btn btn-primary"><?= e(t('auth.login_submit')) ?></button>
    </form>
    <p class="auth-alt">
        <a href="<?= e(url('/password-dimenticata')) ?>"><?= e(t('auth.forgot_link')) ?></a><br>
        <?= e(t('auth.no_account')) ?> <a href="<?= e(url('/registrati')) ?>"><?= e(t('auth.register_link')) ?></a>
    </p>
</div>
