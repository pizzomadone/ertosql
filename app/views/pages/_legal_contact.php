<?php
/**
 * Riquadro con i dati del titolare. Nell'HTML della pagina non c'è nessun
 * dato personale: arrivano solo quando una persona preme il pulsante
 * (richiesta POST con token di sessione e timbro firmato, vedi App\Legal).
 * @var array|null $revealed righe già mostrate (invio del form senza JavaScript)
 */
$rows = $revealed ?? null;
$contactRows = function (array $rows): string {
    $html = '<dl class="legal-contact-data">';
    foreach ($rows as [$label, $value, $kind]) {
        $html .= '<dt>' . e($label) . '</dt><dd>';
        $html .= $kind === 'email' ? '<a href="mailto:' . e($value) . '">' . e($value) . '</a>' : e($value);
        $html .= '</dd>';
    }
    return $html . '</dl>';
};
?>
<div class="legal-contact" id="controller" data-nosnippet>
    <?php if ($rows): ?>
        <?= $contactRows($rows) ?>
    <?php elseif (\App\Legal::configured()): ?>
        <p class="legal-contact-intro"><?= e(t('legal.contact_intro')) ?></p>
        <form method="post" action="<?= e(url('/privacy/contact')) ?>" data-reveal-contact data-error="<?= e(t('legal.contact_error')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="t" value="<?= e(\App\Legal::stamp()) ?>">
            <button type="submit" class="btn btn-ghost"><?= e(t('legal.contact_show')) ?></button>
        </form>
        <div class="legal-contact-out" data-contact-out aria-live="polite"></div>
    <?php else: ?>
        <p class="notice"><?= e(t('legal.contact_missing')) ?>
            <?php if (is_admin()): ?> <a href="<?= e(url('/admin/legal')) ?>"><?= e(t('legal.contact_admin_hint')) ?></a><?php endif; ?></p>
    <?php endif; ?>
</div>
