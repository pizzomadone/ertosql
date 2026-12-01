<?php
/**
 * @var int $days @var array $ranges @var array $summary @var array $previous @var array $daily
 * @var array $pages @var array $referrers @var array $devices @var array $browsers @var array $systems
 * @var array $languages @var array $hourly @var array $events @var int $live @var array $totals
 */
use App\Charts;

push_script('js/pages/admin.js');
$n = function ($v) { return number_format((float) $v, is_float($v) && floor($v) != $v ? 1 : 0, ',', '.'); };
$delta = function (string $key) use ($summary, $previous) {
    $cur = (float) $summary[$key];
    $prev = (float) $previous[$key];
    if ($prev <= 0) {
        return ['', $cur > 0 ? t('admin.new_period') : ''];
    }
    $pct = (int) round(($cur - $prev) / $prev * 100);
    return [$pct >= 0 ? 'up' : 'down', ($pct >= 0 ? '+' : '') . $pct . '% ' . t('admin.vs_previous')];
};
$bars = function (array $items, string $labelPrefix = '') {
    if (!$items) {
        return '<p class="muted">' . e(t('admin.no_data')) . '</p>';
    }
    $max = max(array_column($items, 'value')) ?: 1;
    $out = '<ul class="bars">';
    foreach ($items as $it) {
        $label = $it['label'];
        if ($labelPrefix !== '') {
            $tr = t($labelPrefix . $label);
            $label = $tr === $labelPrefix . $label ? $label : $tr;
        }
        $out .= '<li><span>' . e($label !== '' ? $label : '—') . '</span><span class="num">' . number_format((int) $it['value'], 0, ',', '.') . '</span>'
            . '<span class="bar"><span style="width:' . round($it['value'] / $max * 100, 1) . '%"></span></span></li>';
    }
    return $out . '</ul>';
};
$kpis = [
    ['views', t('admin.kpi_views')],
    ['uniques', t('admin.kpi_uniques')],
    ['editor_visitors', t('admin.kpi_editor')],
    ['sql_exports', t('admin.kpi_sql')],
];
?>
<header class="page-head wrap">
    <h1><?= e(t('admin.stats_title')) ?></h1>
    <p><?= e(t('admin.stats_lead')) ?></p>
</header>
<div class="wrap">
    <?php include __DIR__ . '/nav.php'; ?>

    <form method="get" class="range-pick" action="<?= e(url('/admin')) ?>">
        <div class="seg" role="group" aria-label="<?= e(t('admin.range')) ?>">
            <?php foreach ($ranges as $r): ?>
                <a class="seg-btn" href="<?= e(url('/admin', ['giorni' => $r])) ?>" aria-pressed="<?= $r === $days ? 'true' : 'false' ?>"><?= e(t('admin.last_days', ['days' => (string) $r])) ?></a>
            <?php endforeach; ?>
        </div>
        <span class="live"><span class="live-dot" aria-hidden="true"></span><?= e(t('admin.live', ['count' => (string) $live])) ?></span>
    </form>

    <div class="kpis">
        <?php foreach ($kpis as [$key, $label]): [$cls, $txt] = $delta($key); ?>
            <div class="kpi">
                <div class="kpi-label"><?= e($label) ?></div>
                <div class="kpi-value"><?= e($n($summary[$key])) ?></div>
                <div class="kpi-delta <?= e($cls) ?>"><?= e($txt) ?></div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="admin-grid">
        <section class="card chart-card">
            <h2><?= e(t('admin.daily_title')) ?></h2>
            <?= Charts::line(
                array_column($daily, 'date'),
                [
                    ['name' => t('admin.series_views'), 'values' => array_column($daily, 'views')],
                    ['name' => t('admin.series_uniques'), 'values' => array_column($daily, 'uniques')],
                ],
                t('admin.daily_title')
            ) ?>
            <details class="chart-table">
                <summary><?= e(t('admin.show_table')) ?></summary>
                <div class="table-scroll">
                    <table class="data-table">
                        <thead><tr><th><?= e(t('admin.col_date')) ?></th><th class="num"><?= e(t('admin.series_views')) ?></th><th class="num"><?= e(t('admin.series_uniques')) ?></th></tr></thead>
                        <tbody>
                        <?php foreach (array_reverse($daily) as $d): ?>
                            <tr><td><?= e(format_date($d['date'])) ?></td><td class="num"><?= e($n($d['views'])) ?></td><td class="num"><?= e($n($d['uniques'])) ?></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </details>
        </section>

        <section class="card">
            <h2><?= e(t('admin.pages_title')) ?></h2>
            <?= $bars($pages, 'admin.route_') ?>
        </section>
        <section class="card">
            <h2><?= e(t('admin.referrers_title')) ?></h2>
            <?= $bars($referrers) ?>
        </section>

        <section class="card chart-card">
            <h2><?= e(t('admin.hourly_title')) ?></h2>
            <?= Charts::columns($hourly, t('admin.hourly_title'), t('admin.unit_views')) ?>
        </section>

        <section class="card">
            <h2><?= e(t('admin.devices_title')) ?></h2>
            <?= $bars($devices, 'admin.device_') ?>
            <h2 style="margin-top:1.5rem"><?= e(t('admin.languages_title')) ?></h2>
            <?= $bars($languages) ?>
        </section>
        <section class="card">
            <h2><?= e(t('admin.browsers_title')) ?></h2>
            <?= $bars($browsers) ?>
            <h2 style="margin-top:1.5rem"><?= e(t('admin.systems_title')) ?></h2>
            <?= $bars($systems) ?>
        </section>

        <section class="card">
            <h2><?= e(t('admin.events_title')) ?></h2>
            <?= $bars($events, 'admin.event_') ?>
        </section>
        <section class="card">
            <h2><?= e(t('admin.totals_title')) ?></h2>
            <table class="data-table">
                <tbody>
                    <tr><td><?= e(t('admin.total_users')) ?></td><td class="num"><?= e($n($totals['users'])) ?></td></tr>
                    <tr><td><?= e(t('admin.new_users')) ?></td><td class="num"><?= e($n($summary['new_users'])) ?></td></tr>
                    <tr><td><?= e(t('admin.total_projects')) ?></td><td class="num"><?= e($n($totals['projects'])) ?></td></tr>
                    <tr><td><?= e(t('admin.guest_projects')) ?></td><td class="num"><?= e($n($totals['guest_projects'])) ?></td></tr>
                    <tr><td><?= e(t('admin.projects_period')) ?></td><td class="num"><?= e($n($summary['projects_user'] + $summary['projects_guest'])) ?></td></tr>
                    <tr><td><?= e(t('admin.shared_views')) ?></td><td class="num"><?= e($n($totals['shared_views'])) ?></td></tr>
                    <tr><td><?= e(t('admin.pages_per_visitor')) ?></td><td class="num"><?= e($n($summary['pages_per_visitor'])) ?></td></tr>
                </tbody>
            </table>
            <p class="field-hint" style="margin-top:1rem"><?= e(t('admin.privacy_note')) ?></p>
        </section>
    </div>
</div>
