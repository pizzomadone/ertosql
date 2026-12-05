<?php
/**
 * @var array<string,string> $values @var array<string,string> $errors @var bool $hasPass
 * @var string $from @var string $testTo @var string[] $failures
 */
$adminTab = 'email';
$field = function (string $key, string $type, string $hint = '', array $attrs = []) use ($values, $errors): string {
    $id = 'mail-' . $key;
    $html = '<div class="field"><label class="field-label" for="' . e($id) . '">' . e(t('admin.email_' . $key)) . '</label>';
    $html .= '<input class="input" type="' . e($type) . '" id="' . e($id) . '" name="' . e($key) . '"'
        . ($type === 'password' ? '' : ' value="' . e($values[$key] ?? '') . '"');
    foreach ($attrs as $a => $v) {
        $html .= ' ' . $a . '="' . e((string) $v) . '"';
    }
    $html .= (isset($errors[$key]) ? ' aria-invalid="true" aria-describedby="' . e($id) . '-err"' : '') . '>';
    if (isset($errors[$key])) {
        $html .= '<span class="field-error" id="' . e($id) . '-err">' . e($errors[$key]) . '</span>';
    }
    if ($hint !== '') {
        $html .= '<span class="field-hint">' . e($hint) . '</span>';
    }
    return $html . '</div>';
};
$smtp = ($values['host'] ?? '') !== '';
?>
<header class="page-head wrap">
    <h1><?= e(t('admin.email_title')) ?></h1>
    <p><?= e(t('admin.email_lead')) ?></p>
</header>
<div class="wrap">
    <?php include __DIR__ . '/nav.php'; ?>
    <div class="admin-legal">
        <form method="post" action="<?= e(url('/admin/email')) ?>" class="card" novalidate autocomplete="off">
            <?= csrf_field() ?>
            <p class="mail-method"><?= e($smtp
                ? t('admin.email_method_smtp', ['server' => $values['host'] . ':' . $values['port']])
                : t('admin.email_method_php')) ?></p>

            <?= $field('from', 'email', t('admin.email_from_hint', ['email' => $from]), ['maxlength' => 191, 'placeholder' => $from]) ?>

            <h2><?= e(t('admin.email_smtp_title')) ?></h2>
            <?= $field('host', 'text', t('admin.email_host_hint'), ['maxlength' => 191, 'placeholder' => 'mail.example.com', 'spellcheck' => 'false', 'autocapitalize' => 'off']) ?>
            <div class="grid-2">
                <div class="field">
                    <label class="field-label" for="mail-secure"><?= e(t('admin.email_secure')) ?></label>
                    <select class="select" id="mail-secure" name="secure">
                        <?php foreach (['ssl' => 'admin.email_secure_ssl', 'tls' => 'admin.email_secure_tls', 'none' => 'admin.email_secure_none'] as $v => $label): ?>
                            <option value="<?= e($v) ?>"<?= ($values['secure'] ?? 'ssl') === $v ? ' selected' : '' ?>><?= e(t($label)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?= $field('port', 'number', '', ['min' => 1, 'max' => 65535, 'inputmode' => 'numeric']) ?>
            </div>
            <?= $field('user', 'text', t('admin.email_user_hint'), ['maxlength' => 191, 'autocomplete' => 'off', 'spellcheck' => 'false', 'autocapitalize' => 'off']) ?>
            <?= $field('pass', 'password', $hasPass ? t('admin.email_pass_keep') : '', ['autocomplete' => 'new-password', 'placeholder' => $hasPass ? '••••••••' : '']) ?>
            <?php if ($hasPass): ?>
                <label class="check"><input type="checkbox" name="clear_pass" value="1"> <?= e(t('admin.email_pass_clear')) ?></label>
            <?php endif; ?>
            <button type="submit" class="btn btn-primary"><?= e(t('common.save')) ?></button>
        </form>

        <aside class="card">
            <h2><?= e(t('admin.email_test_title')) ?></h2>
            <p><?= e(t('admin.email_test_lead')) ?></p>
            <form method="post" action="<?= e(url('/admin/email/test')) ?>" class="mail-test">
                <?= csrf_field() ?>
                <div class="field">
                    <label class="field-label" for="mail-test-to"><?= e(t('admin.email_test_to')) ?></label>
                    <input class="input" type="email" id="mail-test-to" name="to" value="<?= e($testTo) ?>" maxlength="191" required>
                </div>
                <button type="submit" class="btn btn-ghost"><?= e(t('admin.email_test_send')) ?></button>
            </form>

            <h2><?= e(t('admin.email_failures_title')) ?></h2>
            <?php if ($failures): ?>
                <ul class="mail-failures">
                    <?php foreach ($failures as $line): ?>
                        <li><?= e($line) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="muted"><?= e(t('admin.email_failures_none')) ?></p>
            <?php endif; ?>

            <h2><?= e(t('admin.email_help_title')) ?></h2>
            <p><?= e(t('admin.email_help_1')) ?></p>
            <p><?= e(t('admin.email_help_2')) ?></p>
            <p><?= e(t('admin.email_help_3')) ?></p>
        </aside>
    </div>
</div>
