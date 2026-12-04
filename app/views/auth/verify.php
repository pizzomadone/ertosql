<?php
/**
 * Pagina del link di conferma. Si attiva con un pulsante e non aprendo il link,
 * perché alcuni programmi di posta aprono da soli i link delle email per controllarli.
 * @var array|null $user @var string $token @var string $email
 */
if (!$user) {
    push_script('js/pages/antibot.js');
}
?>
<div class="auth-card">
    <?php if ($user): ?>
        <h1><?= e(t('auth.verify_title')) ?></h1>
        <p class="lead"><?= e(t('auth.verify_text', ['name' => (string) $user['name'], 'email' => (string) $user['email']])) ?></p>
        <form method="post" action="<?= e(url('/verify-email/' . $token)) ?>">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-primary" autofocus><?= e(t('auth.verify_submit')) ?></button>
        </form>
    <?php else: ?>
        <h1><?= e(t('auth.verify_invalid_title')) ?></h1>
        <p class="lead"><?= e(t('auth.verify_invalid_text', ['hours' => (string) \App\EmailVerification::hours()])) ?></p>
        <form method="post" action="<?= e(url('/verify-email')) ?>">
            <?= csrf_field() ?>
            <label class="field"><span class="field-label"><?= e(t('auth.email')) ?></span>
                <input class="input" type="email" name="email" value="<?= e($email) ?>" required autocomplete="email"></label>
            <?= \App\AntiBot::fields() ?>
            <button type="submit" class="btn btn-primary"><?= e(t('auth.verify_resend')) ?></button>
        </form>
        <p class="auth-alt"><a href="<?= e(url('/login')) ?>"><?= e(t('auth.back_to_login')) ?></a></p>
    <?php endif; ?>
</div>
