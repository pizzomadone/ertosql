<?php
/**
 * @var int $days @var array $ranges @var array $summary @var array $previous @var array $daily
 * @var array $pages @var array $referrers @var array $refPages @var array $utmSources @var array $utmMediums
 * @var array $utmCampaigns @var array $devices @var array $browsers @var array $browserVersions
 * @var array $systems @var array $systemVersions @var array $deviceModels @var array $inApp
 * @var array $screens @var array $viewports @var array $densities @var array $connections
 * @var array $languages @var array $pageLangs @var array $countries @var array $countrySources
 * @var array $timezones @var array $entries @var array $exits @var array $engagement @var array $quality
 * @var array $embeds @var array $bots @var array $hourly @var array $events @var int $live @var array $totals @var array $storage
 * @var array $retention @var array $channels
 */
use App\Charts;

push_script('js/pages/admin.js');
$n = function ($v) {
    return format_number($v, is_float($v) && floor($v) != $v ? 1 : 0);
};
$duration = function ($seconds): string {
    if ($seconds === null) {
        return '—';
    }
    $seconds = (int) round((float) $seconds);
    if ($seconds < 60) {
        return t('admin.dur_s', ['s' => (string) $seconds]);
    }
    return t('admin.dur_ms', ['m' => (string) intdiv($seconds, 60), 's' => (string) ($seconds % 60)]);
};
$percent = function ($v): string {
    return $v === null ? '—' : format_number($v) . '%';
};
$delta = function (string $key) use ($summary, $previous) {
    $cur = (float) $summary[$key];
    $prev = (float) $previous[$key];
    if ($prev <= 0) {
        return ['', $cur > 0 ? t('admin.new_period') : ''];
    }
    $pct = (int) round(($cur - $prev) / $prev * 100);
    return [$pct >= 0 ? 'up' : 'down', ($pct >= 0 ? '+' : '') . $pct . '% ' . t('admin.vs_previous')];
};
/**
 * Elenco a barre orizzontali. $label può essere un prefisso di traduzione
 * (es. "admin.device_") oppure una funzione che trasforma l'etichetta.
 */
$bars = function (array $items, $label = null, ?callable $value = null) {
    if (!$items) {
        return '<p class="muted">' . e(t('admin.no_data')) . '</p>';
    }
    $max = max(array_column($items, 'value')) ?: 1;
    $out = '<ul class="bars">';
    foreach ($items as $it) {
        $text = (string) $it['label'];
        if ($text === \App\StatsRollup::OTHER) {
            $text = t('admin.other');
        } elseif (is_string($label) && $label !== '') {
            $tr = t($label . $text);
            $text = $tr === $label . $text ? $text : $tr;
        } elseif (is_callable($label)) {
            $text = $label($text);
        }
        $shown = $value ? $value($it) : format_number((int) $it['value']);
        $out .= '<li><span>' . e($text !== '' ? $text : '—') . '</span><span class="num">' . e($shown) . '</span>'
            . '<span class="bar"><span style="width:' . round($it['value'] / $max * 100, 1) . '%"></span></span></li>';
    }
    return $out . '</ul>';
};
$languageName = function (string $code): string {
    if ($code === '--') {
        return t('admin.unknown');
    }
    if (class_exists('Locale')) {
        $name = \Locale::getDisplayLanguage($code, \App\I18n::lang());
        if (is_string($name) && $name !== '' && $name !== $code) {
            return mb_convert_case(mb_substr($name, 0, 1), MB_CASE_UPPER) . mb_substr($name, 1) . ' (' . $code . ')';
        }
    }
    return $code;
};
$dprLabel = function (string $v): string {
    return $v . '×';
};
$rangeLabel = function (string $one, string $range, string $over) {
    return function (string $b) use ($one, $range, $over): string {
        if ($b === '1') {
            return t($one);
        }
        if (substr($b, -1) === '+') {
            return t($over, ['n' => (string) ((int) $b - 1)]);
        }
        return t($range, ['range' => str_replace('-', '–', $b)]);
    };
};
$siteLabel = function (string $v): string {
    return $v === '-' ? t('admin.v_direct') : $v;
};
$kpis = [
    ['views', t('admin.kpi_views')],
    ['uniques', t('admin.kpi_uniques')],
    ['editor_visitors', t('admin.kpi_editor')],
    ['sql_exports', t('admin.kpi_sql')],
];
$sections = [
    'traffic' => t('admin.sec_traffic'),
    'audience' => t('admin.sec_audience'),
    'behaviour' => t('admin.sec_behaviour'),
    'acquisition' => t('admin.sec_acquisition'),
    'technology' => t('admin.sec_technology'),
    'bots' => t('admin.sec_bots'),
    'editor' => t('admin.sec_editor'),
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
                <a class="seg-btn" href="<?= e(url('/admin', ['days' => $r])) ?>" aria-pressed="<?= $r === $days ? 'true' : 'false' ?>"><?= e(t('admin.last_days', ['days' => (string) $r])) ?></a>
            <?php endforeach; ?>
        </div>
        <span class="live"><span class="live-dot" aria-hidden="true"></span><?= e(t('admin.live', ['count' => (string) $live])) ?></span>
    </form>

    <nav class="stats-jump" aria-label="<?= e(t('admin.sections')) ?>">
        <?php foreach ($sections as $id => $label): ?>
            <a href="#<?= e($id) ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>

    <!-- Traffico -->
    <h2 class="stats-section" id="traffic"><?= e($sections['traffic']) ?></h2>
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
            <h3><?= e(t('admin.daily_title')) ?></h3>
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
            <h3><?= e(t('admin.pages_title')) ?></h3>
            <?= $bars($pages, 'admin.route_') ?>
        </section>
        <section class="card wide">
            <h3><?= e(t('admin.hourly_title')) ?></h3>
            <?= Charts::columns($hourly, t('admin.hourly_title'), t('admin.unit_views')) ?>
            <p class="field-hint"><?= e(t('admin.hourly_hint', ['tz' => date_default_timezone_get()])) ?></p>
        </section>
    </div>

    <!-- Pubblico -->
    <h2 class="stats-section" id="audience"><?= e($sections['audience']) ?></h2>
    <div class="admin-grid">
        <section class="card">
            <h3><?= e(t('admin.countries_title')) ?></h3>
            <?= $bars($countries, function ($code) { return country_label($code); }) ?>
            <?php if ($countrySources): ?>
                <p class="field-hint">
                    <?= e(t('admin.country_sources')) ?>
                    <?php foreach ($countrySources as $i => $src): ?>
                        <?= $i ? ' · ' : '' ?><?= e(t('admin.country_src_' . $src['label'])) ?> <?= e($n($src['value'])) ?>
                    <?php endforeach; ?>
                </p>
            <?php endif; ?>
        </section>
        <section class="card">
            <h3><?= e(t('admin.languages_title')) ?></h3>
            <?= $bars($languages, $languageName) ?>
            <h3 class="sub"><?= e(t('admin.page_langs_title')) ?></h3>
            <?= $bars($pageLangs, $languageName) ?>
        </section>
        <section class="card">
            <h3><?= e(t('admin.timezones_title')) ?></h3>
            <?= $bars($timezones) ?>
        </section>
        <section class="card">
            <h3><?= e(t('admin.new_returning_title')) ?></h3>
            <?= $bars(array_values(array_filter([
                ['label' => t('admin.type_new'), 'value' => $retention['new']],
                ['label' => t('admin.type_returning'), 'value' => $retention['returning']],
                ['label' => t('admin.type_unknown'), 'value' => $retention['unknown']],
            ], function ($it) { return $it['value'] > 0; }))) ?>
            <p class="field-hint"><?= e(t('admin.new_returning_hint')) ?></p>
        </section>
        <section class="card">
            <h3><?= e(t('admin.v_return_gap')) ?></h3>
            <?= $bars($retention['gaps'], $rangeLabel('admin.gap_one', 'admin.gap_range', 'admin.gap_over')) ?>
            <h3 class="sub"><?= e(t('admin.v_visit_n')) ?></h3>
            <?= $bars($retention['visit_n'], $rangeLabel('admin.vn_one', 'admin.vn_range', 'admin.vn_over')) ?>
        </section>
    </div>
    <p><a href="<?= e(url('/admin/visits')) ?>"><?= e(t('admin.link_visits')) ?></a></p>

    <!-- Comportamento -->
    <h2 class="stats-section" id="behaviour"><?= e($sections['behaviour']) ?></h2>
    <div class="kpis">
        <div class="kpi">
            <div class="kpi-label"><?= e(t('admin.kpi_bounce')) ?></div>
            <div class="kpi-value"><?= e($percent($quality['bounce'])) ?></div>
            <div class="kpi-delta"><?= e(t('admin.kpi_bounce_hint')) ?></div>
        </div>
        <div class="kpi">
            <div class="kpi-label"><?= e(t('admin.kpi_engaged')) ?></div>
            <div class="kpi-value"><?= e($duration($quality['engaged_median'])) ?></div>
            <div class="kpi-delta"><?= e(t('admin.kpi_engaged_hint')) ?></div>
        </div>
        <div class="kpi">
            <div class="kpi-label"><?= e(t('admin.kpi_scroll')) ?></div>
            <div class="kpi-value"><?= e($percent($quality['scroll_avg'])) ?></div>
            <div class="kpi-delta"><?= e(t('admin.kpi_scroll_hint')) ?></div>
        </div>
        <div class="kpi">
            <div class="kpi-label"><?= e(t('admin.kpi_load')) ?></div>
            <div class="kpi-value"><?= e($quality['load_median'] === null ? '—' : format_number($quality['load_median'] / 1000, 1) . ' s') ?></div>
            <div class="kpi-delta"><?= e($quality['load_p75'] === null ? '' : t('admin.kpi_load_hint', ['p75' => format_number($quality['load_p75'] / 1000, 1) . ' s'])) ?></div>
        </div>
    </div>
    <div class="admin-grid">
        <section class="card">
            <h3><?= e(t('admin.entries_title')) ?></h3>
            <?= $bars($entries, 'admin.route_') ?>
        </section>
        <section class="card">
            <h3><?= e(t('admin.exits_title')) ?></h3>
            <?= $bars($exits, 'admin.route_') ?>
        </section>
        <section class="card">
            <h3><?= e(t('admin.engagement_title')) ?></h3>
            <?= $bars($engagement, 'admin.route_', function ($it) use ($duration) { return $duration($it['value']); }) ?>
            <p class="field-hint"><?= e(t('admin.engagement_hint')) ?></p>
        </section>
    </div>

    <!-- Provenienza -->
    <h2 class="stats-section" id="acquisition"><?= e($sections['acquisition']) ?></h2>
    <div class="admin-grid">
        <section class="card wide">
            <h3><?= e(t('admin.v_channels')) ?></h3>
            <?php if (!$channels): ?>
                <p class="muted"><?= e(t('admin.no_data')) ?></p>
            <?php else: ?>
                <div class="table-scroll">
                    <table class="data-table">
                        <thead><tr><th></th><th class="num"><?= e(t('admin.col_sessions')) ?></th><th class="num"><?= e(t('admin.col_editor')) ?></th><th class="num"><?= e(t('admin.col_action')) ?></th></tr></thead>
                        <tbody>
                        <?php foreach ($channels as $c): ?>
                            <tr><td><?= e(t('admin.ch_' . $c['label'])) ?></td><td class="num"><?= e($n($c['sessions'])) ?></td><td class="num"><?= e($percent($c['editor_pct'])) ?></td><td class="num"><?= e($percent($c['action_pct'])) ?></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            <p class="field-hint"><?= e(t('admin.channels_hint')) ?></p>
        </section>
        <section class="card">
            <h3><?= e(t('admin.referrers_title')) ?></h3>
            <?= $bars($referrers) ?>
        </section>
        <section class="card">
            <h3><?= e(t('admin.embeds_title')) ?></h3>
            <?= $bars($embeds, function ($host) { return $host === '-' ? t('admin.embed_unknown') : $host; }) ?>
            <p class="field-hint"><?= e(t('admin.embeds_hint')) ?></p>
        </section>
        <section class="card">
            <h3><?= e(t('admin.v_first_src')) ?></h3>
            <?= $bars($retention['first_src'], $siteLabel) ?>
        </section>
        <section class="card">
            <h3><?= e(t('admin.ref_pages_title')) ?></h3>
            <?= $bars($refPages) ?>
        </section>
        <section class="card">
            <h3><?= e(t('admin.campaigns_title')) ?></h3>
            <?php if (!$utmSources && !$utmCampaigns): ?>
                <p class="muted"><?= e(t('admin.no_campaigns')) ?></p>
            <?php else: ?>
                <h4><?= e(t('admin.utm_source')) ?></h4>
                <?= $bars($utmSources) ?>
                <h4><?= e(t('admin.utm_medium')) ?></h4>
                <?= $bars($utmMediums) ?>
                <h4><?= e(t('admin.utm_campaign')) ?></h4>
                <?= $bars($utmCampaigns) ?>
            <?php endif; ?>
        </section>
    </div>

    <!-- Tecnologia -->
    <h2 class="stats-section" id="technology"><?= e($sections['technology']) ?></h2>
    <div class="admin-grid">
        <section class="card">
            <h3><?= e(t('admin.devices_title')) ?></h3>
            <?= $bars($devices, 'admin.device_') ?>
            <h3 class="sub"><?= e(t('admin.models_title')) ?></h3>
            <?= $bars($deviceModels) ?>
        </section>
        <section class="card">
            <h3><?= e(t('admin.browsers_title')) ?></h3>
            <?= $bars($browsers) ?>
            <h3 class="sub"><?= e(t('admin.browser_versions_title')) ?></h3>
            <?= $bars($browserVersions) ?>
        </section>
        <section class="card">
            <h3><?= e(t('admin.systems_title')) ?></h3>
            <?= $bars($systems) ?>
            <h3 class="sub"><?= e(t('admin.system_versions_title')) ?></h3>
            <?= $bars($systemVersions) ?>
        </section>
        <section class="card">
            <h3><?= e(t('admin.screens_title')) ?></h3>
            <?= $bars($screens) ?>
            <h3 class="sub"><?= e(t('admin.viewports_title')) ?></h3>
            <?= $bars($viewports, function ($v) { return $v . ' px'; }) ?>
        </section>
        <section class="card">
            <h3><?= e(t('admin.in_app_title')) ?></h3>
            <?= $bars($inApp) ?>
            <p class="field-hint"><?= e(t('admin.in_app_hint')) ?></p>
            <h3 class="sub"><?= e(t('admin.connection_title')) ?></h3>
            <?= $bars($connections) ?>
        </section>
        <section class="card">
            <h3><?= e(t('admin.display_title')) ?></h3>
            <table class="data-table">
                <tbody>
                    <tr><td><?= e(t('admin.dark_mode')) ?></td><td class="num"><?= e($percent($quality['dark'])) ?></td></tr>
                    <tr><td><?= e(t('admin.touch_screen')) ?></td><td class="num"><?= e($percent($quality['touch'])) ?></td></tr>
                </tbody>
            </table>
            <h3 class="sub"><?= e(t('admin.density_title')) ?></h3>
            <?= $bars($densities, $dprLabel) ?>
        </section>
    </div>

    <!-- Bot -->
    <h2 class="stats-section" id="bots"><?= e($sections['bots']) ?></h2>
    <div class="admin-grid">
        <section class="card">
            <h3><?= e(t('admin.bot_categories_title')) ?></h3>
            <?= $bars($bots['categories'], 'admin.botcat_') ?>
            <p class="field-hint"><?= e(t('admin.bots_hint', ['count' => format_number($bots['total'])])) ?></p>
        </section>
        <section class="card wide">
            <h3><?= e(t('admin.bots_title')) ?></h3>
            <?php if (!$bots['bots']): ?>
                <p class="muted"><?= e(t('admin.no_data')) ?></p>
            <?php else: ?>
                <div class="table-scroll">
                    <table class="data-table">
                        <thead><tr><th><?= e(t('admin.col_bot')) ?></th><th><?= e(t('admin.col_category')) ?></th><th class="num"><?= e(t('admin.col_requests')) ?></th><th><?= e(t('admin.col_last_seen')) ?></th></tr></thead>
                        <tbody>
                        <?php foreach ($bots['bots'] as $b): ?>
                            <tr>
                                <td><?= e($b['label']) ?></td>
                                <td><?= e(t('admin.botcat_' . $b['category'])) ?></td>
                                <td class="num"><?= e($n((int) $b['value'])) ?></td>
                                <td><?= e(format_date($b['last_seen'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <!-- Editor e totali -->
    <h2 class="stats-section" id="editor"><?= e($sections['editor']) ?></h2>
    <div class="admin-grid">
        <section class="card">
            <h3><?= e(t('admin.events_title')) ?></h3>
            <?= $bars($events, 'admin.event_') ?>
        </section>
        <section class="card">
            <h3><?= e(t('admin.totals_title')) ?></h3>
            <table class="data-table">
                <tbody>
                    <tr><td><?= e(t('admin.total_users')) ?></td><td class="num"><?= e($n($totals['users'])) ?></td></tr>
                    <tr><td><?= e(t('admin.new_users')) ?></td><td class="num"><?= e($n($summary['new_users'])) ?></td></tr>
                    <tr><td><?= e(t('admin.active_users')) ?></td><td class="num"><?= e($n($quality['users_per_day'])) ?></td></tr>
                    <tr><td><?= e(t('admin.total_projects')) ?></td><td class="num"><?= e($n($totals['projects'])) ?></td></tr>
                    <tr><td><?= e(t('admin.guest_projects')) ?></td><td class="num"><?= e($n($totals['guest_projects'])) ?></td></tr>
                    <tr><td><?= e(t('admin.projects_period')) ?></td><td class="num"><?= e($n($summary['projects_user'] + $summary['projects_guest'])) ?></td></tr>
                    <tr><td><?= e(t('admin.shared_views')) ?></td><td class="num"><?= e($n($totals['shared_views'])) ?></td></tr>
                    <tr><td><?= e(t('admin.pages_per_visitor')) ?></td><td class="num"><?= e($n($summary['pages_per_visitor'])) ?></td></tr>
                    <tr><td><?= e(t('admin.raw_rows', ['days' => (string) config('stats.raw_days', 30)])) ?></td><td class="num"><?= e($n($storage['raw'])) ?></td></tr>
                    <tr><td><?= e(t('admin.summary_rows')) ?></td><td class="num"><?= e($n($storage['summary'])) ?></td></tr>
                </tbody>
            </table>
            <p class="field-hint" style="margin-top:1rem"><?= e(t('admin.privacy_note')) ?></p>
        </section>
    </div>
</div>
