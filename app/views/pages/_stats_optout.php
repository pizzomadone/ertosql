<?php /** Esclusione delle proprie visite dalle statistiche (cookie ertosql_nostats) @var array $legal */ ?>
<div class="legal-optout" id="statistics-choice">
    <p><strong><?= e(t($legal['optedOut'] ? 'legal.stats_out_status' : 'legal.stats_in_status')) ?></strong></p>
    <form method="post" action="<?= e(url('/cookies/statistics')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="choice" value="<?= $legal['optedOut'] ? 'in' : 'out' ?>">
        <button type="submit" class="btn btn-ghost btn-small"><?= e(t($legal['optedOut'] ? 'legal.stats_in_button' : 'legal.stats_out_button')) ?></button>
    </form>
</div>
