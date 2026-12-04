<?php
/** @var array $checks @var string $detectedUrl @var array $errors @var string|null $configText */
$sqliteOk = extension_loaded('pdo_sqlite');
$mysqlOk = extension_loaded('pdo_mysql');
$driver = old('driver', $mysqlOk ? 'mysql' : 'sqlite');
?><!doctype html>
<html lang="<?= e(\App\I18n::lang()) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?= e(t('install.title')) ?> — ERtoSQL</title>
<link rel="icon" href="<?= e(asset('img/logo.svg')) ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="squared">
<main class="install">
    <div class="card">
        <p class="brand"><img src="<?= e(asset('img/logo.svg')) ?>" alt="" width="30" height="30"> ERtoSQL</p>
        <h1><?= e(t('install.title')) ?></h1>
        <p><?= e(t('install.intro')) ?></p>

        <h2><?= e(t('install.requirements')) ?></h2>
        <ul class="checks">
            <?php foreach ($checks as $c): ?>
                <li class="<?= $c['ok'] ? '' : 'bad' ?>"><?= e($c['label']) ?><?= $c['ok'] ? '' : ' — ' . e($c['hint']) ?></li>
            <?php endforeach; ?>
        </ul>

        <?php foreach ($errors as $err): ?>
            <p class="flash flash-error"><?= e($err) ?></p>
        <?php endforeach; ?>

        <?php if ($configText): ?>
            <p><?= e(t('install.manual_config')) ?></p>
            <pre class="code config"><?= e($configText) ?></pre>
        <?php endif; ?>

        <form method="post" action="<?= e(url('/install')) ?>">
            <?= csrf_field() ?>
            <h2><?= e(t('install.site')) ?></h2>
            <label class="field">
                <span class="field-label"><?= e(t('install.app_url')) ?></span>
                <input class="input" type="url" name="app_url" value="<?= e(old('app_url', $detectedUrl)) ?>" placeholder="https://ertosql.com">
                <span class="field-hint"><?= e(t('install.app_url_hint')) ?></span>
            </label>

            <h2><?= e(t('install.database')) ?></h2>
            <div class="radio-cards">
                <label class="radio-card">
                    <input type="radio" name="driver" value="mysql" <?= $driver === 'mysql' ? 'checked' : '' ?> <?= $mysqlOk ? '' : 'disabled' ?>>
                    <div><strong>MySQL / MariaDB</strong><span><?= e(t('install.mysql_desc')) ?></span></div>
                </label>
                <label class="radio-card">
                    <input type="radio" name="driver" value="sqlite" <?= $driver === 'sqlite' ? 'checked' : '' ?> <?= $sqliteOk ? '' : 'disabled' ?>>
                    <div><strong>SQLite</strong><span><?= e(t('install.sqlite_desc')) ?></span></div>
                </label>
            </div>
            <div data-mysql-only>
                <div class="grid-2">
                    <label class="field"><span class="field-label"><?= e(t('install.db_host')) ?></span>
                        <input class="input" type="text" name="db_host" value="<?= e(old('host', 'localhost')) ?>"></label>
                    <label class="field"><span class="field-label"><?= e(t('install.db_port')) ?></span>
                        <input class="input" type="number" name="db_port" value="<?= e(old('port', '3306')) ?>"></label>
                </div>
                <label class="field"><span class="field-label"><?= e(t('install.db_name')) ?></span>
                    <input class="input" type="text" name="db_name" value="<?= e(old('database')) ?>" placeholder="utente_ertosql"></label>
                <div class="grid-2">
                    <label class="field"><span class="field-label"><?= e(t('install.db_user')) ?></span>
                        <input class="input" type="text" name="db_user" value="<?= e(old('username')) ?>" autocomplete="off"></label>
                    <label class="field"><span class="field-label"><?= e(t('install.db_pass')) ?></span>
                        <input class="input" type="password" name="db_pass" autocomplete="new-password"></label>
                </div>
                <p class="field-hint"><?= e(t('install.cpanel_hint')) ?></p>
            </div>

            <h2><?= e(t('install.admin')) ?></h2>
            <div class="grid-2">
                <label class="field"><span class="field-label"><?= e(t('auth.first_name')) ?></span>
                    <input class="input" type="text" name="admin_name" value="<?= e(old('admin_name')) ?>" required autocomplete="given-name"></label>
                <label class="field"><span class="field-label"><?= e(t('auth.surname')) ?></span>
                    <input class="input" type="text" name="admin_surname" value="<?= e(old('admin_surname')) ?>" required maxlength="100" autocomplete="family-name"></label>
            </div>
            <label class="field"><span class="field-label"><?= e(t('auth.email')) ?></span>
                <input class="input" type="email" name="admin_email" value="<?= e(old('admin_email')) ?>" required></label>
            <label class="field"><span class="field-label"><?= e(t('auth.password')) ?></span>
                <input class="input" type="password" name="admin_password" minlength="8" required autocomplete="new-password">
                <span class="field-hint"><?= e(t('auth.password_hint')) ?></span></label>
            <label class="field"><span class="field-label"><?= e(t('install.mail_from')) ?></span>
                <input class="input" type="email" name="mail_from" value="<?= e(old('mail_from')) ?>" placeholder="noreply@ertosql.com">
                <span class="field-hint"><?= e(t('install.mail_from_hint')) ?></span></label>

            <button type="submit" class="btn btn-primary btn-large"><?= e(t('install.submit')) ?></button>
        </form>
    </div>
</main>
<script src="<?= e(asset('js/site.js')) ?>" defer></script>
</body>
</html>
