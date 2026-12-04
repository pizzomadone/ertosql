<?php push_script('js/pages/antibot.js'); ?>
<div class="auth-card">
    <h1><?= e(t('auth.register_title')) ?></h1>
    <?php if (empty($open)): ?>
        <p class="lead"><?= e(t('auth.registration_closed')) ?></p>
    <?php else: ?>
    <p class="lead"><?= e(t('auth.register_lead')) ?></p>
    <form method="post" action="<?= e(url('/register')) ?>">
        <?= csrf_field() ?>
        <div class="grid-2">
            <label class="field"><span class="field-label"><?= e(t('auth.first_name')) ?></span>
                <input class="input" type="text" name="name" value="<?= e(old('name')) ?>" required minlength="2" maxlength="100" autocomplete="given-name" autofocus></label>
            <label class="field"><span class="field-label"><?= e(t('auth.surname')) ?></span>
                <input class="input" type="text" name="surname" value="<?= e(old('surname')) ?>" required maxlength="100" autocomplete="family-name"></label>
        </div>
        <?php $selected = (string) old('nationality'); include __DIR__ . '/../partials/nationality.php'; ?>
        <label class="field"><span class="field-label"><?= e(t('auth.email')) ?></span>
            <input class="input" type="email" name="email" value="<?= e(old('email')) ?>" required autocomplete="email"></label>
        <label class="field"><span class="field-label"><?= e(t('auth.password')) ?></span>
            <input class="input" type="password" name="password" required minlength="8" autocomplete="new-password">
            <span class="field-hint"><?= e(t('auth.password_hint')) ?></span></label>
        <label class="field"><span class="field-label"><?= e(t('auth.password_confirm')) ?></span>
            <input class="input" type="password" name="password_confirm" required minlength="8" autocomplete="new-password"></label>
        <label class="hp" aria-hidden="true">Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
        <?php
        // "Accetto i {terms} e ho letto l'{privacy}": i due link dentro la frase tradotta
        $links = [
            '{terms}' => '<a href="' . e(url('/terms')) . '" target="_blank" rel="noopener">' . e(t('auth.terms_link')) . '</a>',
            '{privacy}' => '<a href="' . e(url('/privacy')) . '" target="_blank" rel="noopener">' . e(t('auth.privacy_link')) . '</a>',
        ];
        $sentence = strtr(e(t('auth.accept_terms', ['age' => (string) config('legal.min_age', 14)])), $links);
        ?>
        <label class="check"><input type="checkbox" name="privacy" value="1" required>
            <span><?= $sentence ?></span></label>
        <?= \App\AntiBot::fields() ?>
        <button type="submit" class="btn btn-primary"><?= e(t('auth.register_submit')) ?></button>
    </form>
    <p class="auth-alt"><?= e(t('auth.have_account')) ?> <a href="<?= e(url('/login')) ?>"><?= e(t('auth.login_link')) ?></a></p>
    <?php endif; ?>
</div>
