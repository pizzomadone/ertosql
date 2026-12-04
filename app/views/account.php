<?php /** @var array $user @var array $languages */ ?>
<header class="page-head wrap">
    <h1><?= e(t('account.title')) ?></h1>
    <p><?= e(t('account.lead', ['date' => format_date((string) $user['created_at'])])) ?></p>
</header>
<div class="wrap wrap-narrow">
    <section class="card">
        <h2><?= e(t('account.profile')) ?></h2>
        <form method="post" action="<?= e(url('/account/profile')) ?>">
            <?= csrf_field() ?>
            <div class="grid-2">
                <label class="field"><span class="field-label"><?= e(t('auth.first_name')) ?></span>
                    <input class="input" type="text" name="name" value="<?= e($user['name']) ?>" required minlength="2" maxlength="100" autocomplete="given-name"></label>
                <label class="field"><span class="field-label"><?= e(t('auth.surname')) ?></span>
                    <input class="input" type="text" name="surname" value="<?= e((string) ($user['surname'] ?? '')) ?>" required maxlength="100" autocomplete="family-name"></label>
            </div>
            <?php $selected = (string) ($user['nationality'] ?? ''); include __DIR__ . '/partials/nationality.php'; ?>
            <label class="field"><span class="field-label"><?= e(t('auth.email')) ?></span>
                <input class="input" type="email" name="email" value="<?= e($user['email']) ?>" required></label>
            <?php if (count($languages) > 1): ?>
                <label class="field"><span class="field-label"><?= e(t('nav.language')) ?></span>
                    <select class="select" name="lang">
                        <?php foreach ($languages as $code => $label): ?>
                            <option value="<?= e($code) ?>"<?= ($user['lang'] ?? '') === $code ? ' selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select></label>
            <?php endif; ?>
            <button type="submit" class="btn btn-primary"><?= e(t('common.save')) ?></button>
        </form>
    </section>

    <section class="card">
        <h2><?= e(t('account.change_password')) ?></h2>
        <form method="post" action="<?= e(url('/account/password')) ?>">
            <?= csrf_field() ?>
            <label class="field"><span class="field-label"><?= e(t('account.current_password')) ?></span>
                <input class="input" type="password" name="current" required autocomplete="current-password"></label>
            <label class="field"><span class="field-label"><?= e(t('auth.new_password')) ?></span>
                <input class="input" type="password" name="password" required minlength="8" autocomplete="new-password"></label>
            <label class="field"><span class="field-label"><?= e(t('auth.password_confirm')) ?></span>
                <input class="input" type="password" name="password_confirm" required minlength="8" autocomplete="new-password"></label>
            <button type="submit" class="btn btn-primary"><?= e(t('account.update_password')) ?></button>
        </form>
    </section>

    <section class="card">
        <h2><?= e(t('account.delete_title')) ?></h2>
        <p><?= e(t('account.delete_text')) ?></p>
        <form method="post" action="<?= e(url('/account/delete')) ?>" data-confirm="<?= e(t('account.delete_confirm')) ?>">
            <?= csrf_field() ?>
            <label class="field"><span class="field-label"><?= e(t('account.current_password')) ?></span>
                <input class="input" type="password" name="password" required autocomplete="current-password"></label>
            <button type="submit" class="btn btn-danger"><?= e(t('account.delete_submit')) ?></button>
        </form>
    </section>
</div>
