<?php
/**
 * Menu della nazionalità (registrazione e Account).
 * In cima, se c'è, il paese probabile del visitatore: chi arriva dall'Italia
 * trova "Italia" subito, senza scorrere tutto l'elenco. Non è mai preselezionato.
 * @var string $selected codice ISO già scelto ('' se nessuno)
 */
$list = countries();
$selected = strtoupper((string) ($selected ?? ''));
$guess = $selected === '' ? \App\Stats::guessCountry() : null;
?>
<label class="field"><span class="field-label"><?= e(t('auth.nationality')) ?></span>
    <select class="select" name="nationality" required autocomplete="off">
        <option value=""<?= $selected === '' ? ' selected' : '' ?> disabled><?= e(t('auth.nationality_choose')) ?></option>
        <?php if ($guess !== null && isset($list[$guess])): ?>
            <option value="<?= e($guess) ?>"><?= e($list[$guess]) ?></option>
            <option value="" disabled>──────────</option>
        <?php endif; ?>
        <?php foreach ($list as $code => $label): ?>
            <option value="<?= e($code) ?>"<?= $code === $selected ? ' selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
    </select></label>
