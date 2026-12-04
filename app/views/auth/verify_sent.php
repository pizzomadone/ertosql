<?php
/** "Controlla la tua email": dopo la registrazione o un accesso con l'account da confermare. @var string $email */
push_script('js/pages/antibot.js');
?>
<div class="auth-card">
    <h1><?= e(t('auth.verify_sent_title')) ?></h1>
    <?php if ($email !== ''): ?>
        <p class="lead"><?= e(t('auth.verify_sent_text', ['email' => $email, 'hours' => (string) \App\EmailVerification::hours()])) ?></p>
    <?php else: ?>
        <p class="lead"><?= e(t('auth.verify_sent_generic', ['hours' => (string) \App\EmailVerification::hours()])) ?></p>
    <?php endif; ?>
    <p><?= e(t('auth.verify_spam_hint')) ?></p>
    <form method="post" action="<?= e(url('/verify-email')) ?>">
        <?= csrf_field() ?>
        <label class="field"><span class="field-label"><?= e(t('auth.email')) ?></span>
            <input class="input" type="email" name="email" value="<?= e($email) ?>" required autocomplete="email"></label>
        <?= \App\AntiBot::fields() ?>
        <button type="submit" class="btn btn-ghost"><?= e(t('auth.verify_resend')) ?></button>
    </form>
    <p class="auth-alt"><?= e(t('auth.verify_wrong_email')) ?> <a href="<?= e(url('/register')) ?>"><?= e(t('auth.register_again')) ?></a></p>
</div>
