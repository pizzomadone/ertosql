<div class="auth-card">
    <h1><?= e(t('auth.register_title')) ?></h1>
    <?php if (empty($open)): ?>
        <p class="lead"><?= e(t('auth.registration_closed')) ?></p>
    <?php else: ?>
    <p class="lead"><?= e(t('auth.register_lead')) ?></p>
    <form method="post" action="<?= e(url('/registrati')) ?>">
        <?= csrf_field() ?>
        <label class="field"><span class="field-label"><?= e(t('auth.name')) ?></span>
            <input class="input" type="text" name="name" value="<?= e(old('name')) ?>" required minlength="2" maxlength="100" autocomplete="name" autofocus></label>
        <label class="field"><span class="field-label"><?= e(t('auth.email')) ?></span>
            <input class="input" type="email" name="email" value="<?= e(old('email')) ?>" required autocomplete="email"></label>
        <label class="field"><span class="field-label"><?= e(t('auth.password')) ?></span>
            <input class="input" type="password" name="password" required minlength="8" autocomplete="new-password">
            <span class="field-hint"><?= e(t('auth.password_hint')) ?></span></label>
        <label class="field"><span class="field-label"><?= e(t('auth.password_confirm')) ?></span>
            <input class="input" type="password" name="password_confirm" required minlength="8" autocomplete="new-password"></label>
        <label class="hp" aria-hidden="true">Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
        <label class="check"><input type="checkbox" name="privacy" value="1" required>
            <span><?= e(t('auth.privacy_accept')) ?> <a href="<?= e(url('/privacy')) ?>" target="_blank" rel="noopener"><?= e(t('auth.privacy_link')) ?></a></span></label>
        <button type="submit" class="btn btn-primary"><?= e(t('auth.register_submit')) ?></button>
    </form>
    <p class="auth-alt"><?= e(t('auth.have_account')) ?> <a href="<?= e(url('/login')) ?>"><?= e(t('auth.login_link')) ?></a></p>
    <?php endif; ?>
</div>
