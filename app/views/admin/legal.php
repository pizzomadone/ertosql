<?php
/** @var array<string,string> $values @var array<string,string> $errors */
$adminTab = 'legal';
$field = function (string $key, string $type = 'text', bool $required = false, string $autocomplete = 'off') use ($values, $errors): string {
    $id = 'legal-' . $key;
    $hintKey = 'admin.legal_' . $key . '_hint';
    $hint = t($hintKey);
    $html = '<div class="field"><label class="field-label" for="' . e($id) . '">' . e(t('admin.legal_' . $key)) . '</label>';
    $html .= '<input class="input" type="' . e($type) . '" id="' . e($id) . '" name="' . e($key) . '" value="' . e($values[$key] ?? '') . '"'
        . ' maxlength="' . (int) \App\Legal::FIELDS[$key] . '" autocomplete="' . e($autocomplete) . '"' . ($required ? ' required' : '')
        . (isset($errors[$key]) ? ' aria-invalid="true" aria-describedby="' . e($id) . '-err"' : '') . '>';
    if (isset($errors[$key])) {
        $html .= '<span class="field-error" id="' . e($id) . '-err">' . e($errors[$key]) . '</span>';
    }
    if ($hint !== $hintKey) {
        $html .= '<span class="field-hint">' . e($hint) . '</span>';
    }
    return $html . '</div>';
};
?>
<header class="page-head wrap">
    <h1><?= e(t('admin.legal_title')) ?></h1>
    <p><?= e(t('admin.legal_lead')) ?></p>
</header>
<div class="wrap">
    <?php include __DIR__ . '/nav.php'; ?>
    <div class="admin-legal">
        <form method="post" action="<?= e(url('/admin/legal')) ?>" class="card" novalidate>
            <?= csrf_field() ?>
            <h2><?= e(t('admin.legal_owner')) ?></h2>
            <?= $field('name', 'text', true, 'name') ?>
            <?= $field('address', 'text', false, 'street-address') ?>
            <?= $field('email', 'email', true, 'email') ?>
            <?= $field('pec', 'email') ?>
            <?= $field('vat') ?>

            <h2><?= e(t('admin.legal_server')) ?></h2>
            <?= $field('hosting') ?>
            <?= $field('country') ?>
            <div class="field">
                <label class="field-label" for="legal-region"><?= e(t('admin.legal_region')) ?></label>
                <select class="select" id="legal-region" name="region">
                    <?php foreach (['' => 'admin.legal_region_unknown', 'eea' => 'admin.legal_region_eea', 'outside' => 'admin.legal_region_outside'] as $v => $label): ?>
                        <option value="<?= e($v) ?>"<?= ($values['region'] ?? '') === $v ? ' selected' : '' ?>><?= e(t($label)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <p class="field-hint"><?= e(t('admin.legal_updated', ['date' => format_date(\App\Legal::updated())])) ?></p>
            <button type="submit" class="btn btn-primary"><?= e(t('common.save')) ?></button>
        </form>

        <aside class="card">
            <h2><?= e(t('admin.legal_protection_title')) ?></h2>
            <p><?= e(t('admin.legal_protection_1')) ?></p>
            <p><?= e(t('admin.legal_protection_2')) ?></p>
            <p><?= e(t('admin.legal_protection_3')) ?></p>
            <ul class="plain-links">
                <li><a href="<?= e(url('/privacy')) ?>" target="_blank" rel="noopener"><?= e(t('legal.privacy_title')) ?></a></li>
                <li><a href="<?= e(url('/cookies')) ?>" target="_blank" rel="noopener"><?= e(t('legal.cookies_title')) ?></a></li>
                <li><a href="<?= e(url('/terms')) ?>" target="_blank" rel="noopener"><?= e(t('legal.terms_title')) ?></a></li>
            </ul>
        </aside>
    </div>
</div>
