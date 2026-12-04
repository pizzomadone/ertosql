<?php push_script('js/pages/antibot.js'); ?>
<div class="auth-card">
    <h1><?= e(t('auth.forgot_title')) ?></h1>
    <p class="lead"><?= e(t('auth.forgot_lead')) ?></p>
    <form method="post" action="<?= e(url('/forgot-password')) ?>">
        <?= csrf_field() ?>
        <label class="field"><span class="field-label"><?= e(t('auth.email')) ?></span>
            <input class="input" type="email" name="email" required autocomplete="email" autofocus></label>
        <?= \App\AntiBot::fields() ?>
        <button type="submit" class="btn btn-primary"><?= e(t('auth.forgot_submit')) ?></button>
    </form>
    <p class="auth-alt"><a href="<?= e(url('/login')) ?>"><?= e(t('auth.back_to_login')) ?></a></p>
</div>
