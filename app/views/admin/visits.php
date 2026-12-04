<?php
/**
 * @var int $rawDays @var array $days @var string $day @var array $filters @var array $channels @var array $countries
 * @var array $dayTotals @var int $filteredCount @var array $sessions @var int $page @var int $pages @var array $overview
 */
$n = function ($v) {
    return format_number($v, is_float($v) && floor($v) != $v ? 1 : 0);
};
$pct = function ($v): string {
    return $v === null ? '—' : format_number($v, $v >= 10 || floor($v) == $v ? 0 : 1) . '%';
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
$tr = function (string $key, string $fallback): string {
    $v = t($key);
    return $v === $key ? $fallback : $v;
};
$route = function (string $r) use ($tr): string {
    return $tr('admin.route_' . $r, $r);
};
$event = function (string $name) use ($tr): string {
    return $tr('admin.event_' . $name, $name);
};
$channel = function (string $c): string {
    return t('admin.ch_' . $c);
};
$site = function (string $v) {
    return $v === '-' ? t('admin.v_direct') : $v;
};
$gapLabel = function (string $b): string {
    if ($b === '1') {
        return t('admin.gap_one');
    }
    if (substr($b, -1) === '+') {
        return t('admin.gap_over', ['n' => (string) ((int) $b - 1)]);
    }
    return t('admin.gap_range', ['range' => str_replace('-', '–', $b)]);
};
$visitNLabel = function (string $b): string {
    if ($b === '1') {
        return t('admin.vn_one');
    }
    if (substr($b, -1) === '+') {
        return t('admin.vn_over', ['n' => (string) ((int) $b - 1)]);
    }
    return t('admin.vn_range', ['range' => str_replace('-', '–', $b)]);
};
$visitor = function (array $s): string {
    if ($s['type'] === 'returning') {
        $text = (int) $s['ret_gap'] === 1 ? t('admin.vis_back_one') : t('admin.vis_back', ['days' => (string) $s['ret_gap']]);
        return $s['visit_n'] ? $text . ' · ' . t('admin.vis_nth', ['n' => (string) $s['visit_n']]) : $text;
    }
    return $s['type'] === 'new' ? t('admin.type_new') : '—';
};
$device = function (array $s) use ($tr): string {
    $parts = [$tr('admin.device_' . $s['device'], (string) $s['device'])];
    $model = trim($s['brand'] . ' ' . $s['model']);
    if ($model !== '') {
        $parts[] = $model;
    } elseif ($s['os']) {
        $parts[] = $s['os'];
    }
    if ($s['browser']) {
        $parts[] = $s['browser'];
    }
    return implode(' · ', $parts);
};
$bars = function (array $items, callable $label) use ($n) {
    if (!$items) {
        return '<p class="muted">' . e(t('admin.no_data')) . '</p>';
    }
    $max = max(array_column($items, 'value')) ?: 1;
    $out = '<ul class="bars">';
    foreach ($items as $it) {
        $out .= '<li><span>' . e($label((string) $it['label'])) . '</span><span class="num">' . e($n($it['value'])) . '</span>'
            . '<span class="bar"><span style="width:' . round($it['value'] / $max * 100, 1) . '%"></span></span></li>';
    }
    return $out . '</ul>';
};
/** Tabella "qualità": per ogni gruppo visite, ritorni, pagine, tempo, editor, risultato, iscrizioni */
$quality = function (array $rows, callable $label, string $caption) use ($n, $pct, $duration) {
    if (!$rows) {
        return '<p class="muted">' . e(t('admin.no_data')) . '</p>';
    }
    $html = '<div class="table-scroll"><table class="data-table quality-table"><caption class="visually-hidden">' . e($caption) . '</caption><thead><tr>'
        . '<th scope="col"></th>'
        . '<th scope="col" class="num">' . e(t('admin.col_sessions')) . '</th>'
        . '<th scope="col" class="num">' . e(t('admin.col_returning')) . '</th>'
        . '<th scope="col" class="num">' . e(t('admin.col_pages')) . '</th>'
        . '<th scope="col" class="num">' . e(t('admin.col_active')) . '</th>'
        . '<th scope="col" class="num">' . e(t('admin.col_editor')) . '</th>'
        . '<th scope="col" class="num">' . e(t('admin.col_action')) . '</th>'
        . '<th scope="col" class="num">' . e(t('admin.col_signups')) . '</th>'
        . '</tr></thead><tbody>';
    foreach ($rows as $r) {
        $html .= '<tr><th scope="row">' . e($label((string) $r['label'])) . '</th>'
            . '<td class="num">' . e($n($r['sessions'])) . '</td>'
            . '<td class="num">' . e($pct($r['returning_pct'])) . '</td>'
            . '<td class="num">' . e($n($r['pages'])) . '</td>'
            . '<td class="num">' . e($duration($r['active'])) . '</td>'
            . '<td class="num">' . e($pct($r['editor_pct'])) . '</td>'
            . '<td class="num">' . e($pct($r['action_pct'])) . '</td>'
            . '<td class="num">' . e($n($r['signups'])) . '</td></tr>';
    }
    return $html . '</tbody></table></div>';
};
$qs = function (array $extra = []) use ($day, $filters) {
    return array_filter(array_merge(['day' => $day], $filters, $extra), function ($v) {
        return $v !== '' && $v !== null;
    });
};
$tot = $overview['totals'];
?>
<header class="page-head wrap">
    <h1><?= e(t('admin.visits_title')) ?></h1>
    <p><?= e(t('admin.visits_lead', ['days' => (string) $rawDays])) ?></p>
</header>
<div class="wrap">
    <?php include __DIR__ . '/nav.php'; ?>

    <nav class="stats-jump" aria-label="<?= e(t('admin.sections')) ?>">
        <a href="#overview"><?= e(t('admin.v_overview', ['days' => (string) $rawDays])) ?></a>
        <a href="#byday"><?= e(t('admin.v_by_day')) ?></a>
    </nav>

    <!-- Quadro degli ultimi giorni -->
    <h2 class="stats-section" id="overview"><?= e(t('admin.v_overview', ['days' => (string) $rawDays])) ?></h2>
    <?php if (!$overview['days']): ?>
        <p class="muted"><?= e(t('admin.no_data')) ?></p>
    <?php else: ?>
        <p class="field-hint"><?= e(t('admin.v_overview_range', ['from' => format_date($overview['from']), 'to' => format_date($overview['to'])])) ?></p>
        <div class="kpis kpis-6">
            <div class="kpi">
                <div class="kpi-label"><?= e(t('admin.v_kpi_sessions')) ?></div>
                <div class="kpi-value"><?= e($n($tot['sessions'])) ?></div>
                <div class="kpi-delta"><?= e(t('admin.v_kpi_sessions_hint', ['visitors' => $n($tot['visitors']), 'pages' => $n($tot['pages'])])) ?></div>
            </div>
            <div class="kpi">
                <div class="kpi-label"><?= e(t('admin.v_kpi_returning')) ?></div>
                <div class="kpi-value"><?= e($pct($tot['returning_pct'])) ?></div>
                <div class="kpi-delta"><?= e(t('admin.v_kpi_returning_hint')) ?></div>
            </div>
            <div class="kpi">
                <div class="kpi-label"><?= e(t('admin.v_kpi_active')) ?></div>
                <div class="kpi-value"><?= e($duration($tot['active'])) ?></div>
                <div class="kpi-delta"><?= e(t('admin.v_kpi_active_hint')) ?></div>
            </div>
            <div class="kpi">
                <div class="kpi-label"><?= e(t('admin.v_kpi_editor')) ?></div>
                <div class="kpi-value"><?= e($pct($tot['editor_pct'])) ?></div>
                <div class="kpi-delta"><?= e(t('admin.v_kpi_editor_hint')) ?></div>
            </div>
            <div class="kpi">
                <div class="kpi-label"><?= e(t('admin.v_kpi_action')) ?></div>
                <div class="kpi-value"><?= e($pct($tot['action_pct'])) ?></div>
                <div class="kpi-delta"><?= e(t('admin.v_kpi_action_hint')) ?></div>
            </div>
            <div class="kpi">
                <div class="kpi-label"><?= e(t('admin.v_kpi_signups')) ?></div>
                <div class="kpi-value"><?= e($n($tot['signups'])) ?></div>
                <div class="kpi-delta"><?= e(t('admin.v_kpi_signups_hint')) ?></div>
            </div>
        </div>

        <div class="admin-grid">
            <section class="card full">
                <h3><?= e(t('admin.v_channels')) ?></h3>
                <?= $quality($overview['channel'], $channel, t('admin.v_channels')) ?>
                <p class="field-hint"><?= e(t('admin.v_quality_hint')) ?></p>
            </section>
            <section class="card full">
                <h3><?= e(t('admin.v_sites')) ?></h3>
                <?= $quality($overview['site'], $site, t('admin.v_sites')) ?>
            </section>
            <section class="card">
                <h3><?= e(t('admin.v_return_gap')) ?></h3>
                <?= $bars($overview['gaps'], $gapLabel) ?>
                <p class="field-hint"><?= e(t('admin.v_return_gap_hint')) ?></p>
            </section>
            <section class="card">
                <h3><?= e(t('admin.v_visit_n')) ?></h3>
                <?= $bars($overview['visit_n'], $visitNLabel) ?>
            </section>
            <section class="card">
                <h3><?= e(t('admin.v_first_src')) ?></h3>
                <?= $bars($overview['first_src'], $site) ?>
                <p class="field-hint"><?= e(t('admin.v_first_src_hint')) ?></p>
            </section>
            <section class="card full">
                <h3><?= e(t('admin.v_countries')) ?></h3>
                <?= $quality($overview['country'], function ($c) { return $c === '--' ? t('admin.unknown') : country_label($c); }, t('admin.v_countries')) ?>
            </section>
            <section class="card full">
                <h3><?= e(t('admin.v_devices')) ?></h3>
                <?= $quality($overview['device'], function ($d) use ($tr) { return $tr('admin.device_' . $d, $d); }, t('admin.v_devices')) ?>
            </section>
            <section class="card full">
                <h3><?= e(t('admin.v_entries')) ?></h3>
                <?= $quality($overview['entry'], $route, t('admin.v_entries')) ?>
            </section>
            <section class="card full">
                <h3><?= e(t('admin.v_weekdays')) ?></h3>
                <?= $quality($overview['weekday'], function ($w) { return t('admin.weekday_' . $w); }, t('admin.v_weekdays')) ?>
            </section>
        </div>
    <?php endif; ?>

    <!-- Giorno per giorno -->
    <h2 class="stats-section" id="byday"><?= e(t('admin.v_by_day')) ?></h2>
    <?php if (!$days): ?>
        <p class="muted"><?= e(t('admin.no_data')) ?></p>
    <?php else: ?>
        <nav class="day-strip" aria-label="<?= e(t('admin.v_by_day')) ?>">
            <?php foreach ($days as $d => $c): $ts = strtotime($d); ?>
                <a href="<?= e(url('/admin/visits', ['day' => $d]) . '#byday') ?>"<?= $d === $day ? ' aria-current="page"' : '' ?>>
                    <span class="day-strip-date"><?= e(t('admin.weekday_short_' . date('N', $ts))) ?> <?= e(date(t('format.short_date'), $ts)) ?></span>
                    <span class="day-strip-count"><?= e($n($c['sessions'])) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="day-head">
            <h3><?= e(t('admin.v_day_title', ['date' => format_date($day), 'count' => $n($dayTotals['sessions'])])) ?></h3>
            <p class="day-facts">
                <?= e(t('admin.v_day_facts', [
                    'visitors' => $n($dayTotals['visitors']),
                    'returning' => $pct($dayTotals['returning_pct']),
                    'active' => $duration($dayTotals['active']),
                    'editor' => $pct($dayTotals['editor_pct']),
                    'action' => $pct($dayTotals['action_pct']),
                    'signups' => $n($dayTotals['signups']),
                ])) ?>
            </p>
        </div>

        <form method="get" class="visit-filters" action="<?= e(url('/admin/visits')) ?>#byday">
            <input type="hidden" name="day" value="<?= e($day) ?>">
            <label><span><?= e(t('admin.f_channel')) ?></span>
                <select name="channel" class="input">
                    <option value=""><?= e(t('admin.f_all')) ?></option>
                    <?php foreach ($channels as $c): ?>
                        <option value="<?= e($c) ?>"<?= $filters['channel'] === $c ? ' selected' : '' ?>><?= e($channel($c)) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label><span><?= e(t('admin.f_type')) ?></span>
                <select name="type" class="input">
                    <option value=""><?= e(t('admin.f_all')) ?></option>
                    <?php foreach (['new', 'returning', 'unknown'] as $ty): ?>
                        <option value="<?= e($ty) ?>"<?= $filters['type'] === $ty ? ' selected' : '' ?>><?= e(t('admin.type_' . $ty)) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label><span><?= e(t('admin.f_did')) ?></span>
                <select name="did" class="input">
                    <option value=""><?= e(t('admin.f_all')) ?></option>
                    <?php foreach (['editor', 'action', 'signup'] as $dd): ?>
                        <option value="<?= e($dd) ?>"<?= $filters['did'] === $dd ? ' selected' : '' ?>><?= e(t('admin.did_' . $dd)) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label><span><?= e(t('admin.f_country')) ?></span>
                <select name="country" class="input">
                    <option value=""><?= e(t('admin.f_all')) ?></option>
                    <?php foreach ($countries as $cc): ?>
                        <option value="<?= e($cc) ?>"<?= $filters['country'] === $cc ? ' selected' : '' ?>><?= e(country_label($cc)) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button type="submit" class="btn btn-primary btn-small"><?= e(t('admin.f_apply')) ?></button>
            <?php if (array_filter($filters)): ?>
                <a class="btn btn-ghost btn-small" href="<?= e(url('/admin/visits', ['day' => $day]) . '#byday') ?>"><?= e(t('admin.f_reset')) ?></a>
            <?php endif; ?>
        </form>
        <p class="visit-csv">
            <a href="<?= e(url('/admin/visits.csv', $qs())) ?>"><?= e(t('admin.v_csv_day')) ?></a>
            <a href="<?= e(url('/admin/visits.csv', array_merge($qs(), ['day' => 'all']))) ?>"><?= e(t('admin.v_csv_all', ['days' => (string) count($days)])) ?></a>
        </p>

        <?php if (array_filter($filters)): ?>
            <p class="field-hint"><?= e(t('admin.v_filtered', ['count' => $n($filteredCount), 'total' => $n($dayTotals['sessions'])])) ?></p>
        <?php endif; ?>

        <?php if (!$sessions): ?>
            <p class="muted"><?= e(t(array_filter($filters) ? 'admin.v_none_filtered' : 'admin.v_none')) ?></p>
        <?php else: ?>
            <div class="visit-list">
                <div class="visit-row visit-headings" aria-hidden="true">
                    <span><?= e(t('admin.h_time')) ?></span>
                    <span><?= e(t('admin.h_country')) ?></span>
                    <span><?= e(t('admin.h_source')) ?></span>
                    <span><?= e(t('admin.h_visitor')) ?></span>
                    <span><?= e(t('admin.h_pages')) ?></span>
                    <span><?= e(t('admin.h_active')) ?></span>
                    <span><?= e(t('admin.h_device')) ?></span>
                    <span><?= e(t('admin.h_actions')) ?></span>
                </div>
                <?php foreach ($sessions as $s):
                    $entry = $s['pages'] ? $s['pages'][0]['route'] : '';
                    $exit = $s['pages'] ? $s['pages'][count($s['pages']) - 1]['route'] : '';
                    $names = [];
                    foreach ($s['events'] as $ev) {
                        $names[$ev['name']] = true;
                    }
                ?>
                    <details class="visit">
                        <summary class="visit-row">
                            <span class="v-time"><?= e(substr($s['start'], 11, 5)) ?></span>
                            <span class="v-country"><?= e($s['country'] ? country_label((string) $s['country']) : '—') ?></span>
                            <span class="v-src">
                                <span class="chip ch-<?= e($s['channel']) ?>"><?= e($channel($s['channel'])) ?></span>
                                <?php if ($s['referrer']): ?><span class="v-site"><?= e($s['referrer']) ?></span><?php endif; ?>
                                <?php if ($s['utm_campaign']): ?><span class="v-site">“<?= e($s['utm_campaign']) ?>”</span><?php endif; ?>
                            </span>
                            <span class="v-type v-type-<?= e($s['type']) ?>"><?= e($visitor($s)) ?></span>
                            <span class="v-pages"><?= e($n($s['views'])) ?> · <?= e($route($entry)) ?><?= $s['views'] > 1 && $exit !== $entry ? ' → ' . e($route($exit)) : '' ?></span>
                            <span class="v-active"><?= e($s['engaged'] > 0 ? $duration($s['engaged']) : '—') ?></span>
                            <span class="v-dev"><?= e($device($s)) ?></span>
                            <span class="v-acts">
                                <?php if ($s['signup']): ?><span class="chip chip-strong"><?= e(t('admin.did_signup')) ?></span><?php endif; ?>
                                <?php if ($s['editor']): ?><span class="chip"><?= e(t('admin.chip_editor')) ?></span><?php endif; ?>
                                <?php foreach (array_keys($names) as $nm): if ($nm === 'signup') { continue; } ?>
                                    <span class="chip<?= in_array($nm, \App\Stats::KEY_EVENTS, true) ? ' chip-good' : '' ?>"><?= e($event($nm)) ?></span>
                                <?php endforeach; ?>
                            </span>
                        </summary>
                        <div class="visit-body">
                            <dl>
                                <dt><?= e(t('admin.d_source')) ?></dt>
                                <dd>
                                    <?= e($channel($s['channel'])) ?><?= $s['in_app'] ? ' · ' . e(t('admin.l_inapp')) . ' ' . e($s['in_app']) : '' ?><br>
                                    <?php if ($s['ref_page'] || $s['referrer']): ?><?= e(t('admin.l_page')) ?>: <?= e((string) ($s['ref_page'] ?: $s['referrer'])) ?><br><?php endif; ?>
                                    <?php if ($s['utm_source'] || $s['utm_medium'] || $s['utm_campaign']): ?>
                                        <?= e(t('admin.l_campaign')) ?>: <?= e(implode(' / ', array_filter([(string) $s['utm_source'], (string) $s['utm_medium'], (string) $s['utm_campaign']]))) ?>
                                    <?php endif; ?>
                                </dd>
                                <dt><?= e(t('admin.d_visitor')) ?></dt>
                                <dd>
                                    <?= e($s['type'] === 'unknown' ? t('admin.type_unknown') : $visitor($s)) ?><br>
                                    <?php if ($s['first_age'] !== null): ?>
                                        <?= e(t('admin.l_first_visit')) ?>: <?= e((int) $s['first_age'] === 0
                                            ? t('admin.l_first_today', ['source' => $site((string) $s['first_src'])])
                                            : t('admin.l_first_ago', ['days' => (string) $s['first_age'], 'source' => $site((string) $s['first_src'])])) ?><br>
                                    <?php endif; ?>
                                    <?= e(t('admin.l_account')) ?>: <?= e($s['account'] ? t('admin.l_account_yes') : t('admin.no')) ?>
                                </dd>
                                <dt><?= e(t('admin.d_device')) ?></dt>
                                <dd>
                                    <?= e($device($s)) ?><br>
                                    <?= e(t('admin.l_os')) ?>: <?= e(trim($s['os'] . ' ' . $s['os_ver']) ?: '—') ?> · <?= e(t('admin.l_browser')) ?>: <?= e(trim($s['browser'] . ' ' . $s['browser_ver']) ?: '—') ?><br>
                                    <?php if ($s['screen']): ?>
                                        <?= e(t('admin.l_screen')) ?>: <?= e((string) $s['screen']) ?><?= $s['dpr'] ? ' @' . e((string) $s['dpr']) . '×' : '' ?><?= $s['viewport'] ? ' · ' . e(t('admin.l_window')) . ' ' . e((string) $s['viewport']) . ' px' : '' ?><br>
                                    <?php endif; ?>
                                    <?php if ($s['load_ms']): ?><?= e(t('admin.l_load')) ?>: <?= e(format_number($s['load_ms'] / 1000, 1)) ?> s<?= $s['connection'] ? ' · ' . e((string) $s['connection']) : '' ?><?php endif; ?>
                                </dd>
                                <dt><?= e(t('admin.d_place')) ?></dt>
                                <dd>
                                    <?= e($s['country'] ? country_label((string) $s['country']) : t('admin.unknown')) ?><?= $s['country_src'] ? ' (' . e(t('admin.country_src_' . $s['country_src'])) . ')' : '' ?><br>
                                    <?php if ($s['timezone']): ?><?= e(t('admin.l_tz')) ?>: <?= e((string) $s['timezone']) ?><br><?php endif; ?>
                                    <?= e(t('admin.l_lang')) ?>: <?= e((string) $s['lang']) ?> · <?= e(t('admin.l_site_lang')) ?>: <?= e((string) $s['page_lang']) ?>
                                </dd>
                            </dl>
                            <div class="visit-path">
                                <h4><?= e(t('admin.d_path')) ?></h4>
                                <ol>
                                    <?php foreach ($s['pages'] as $p): ?>
                                        <li><span class="t"><?= e(substr($p['time'], 11, 8)) ?></span> <?= e($route($p['route'])) ?><?= $p['engaged'] ? ' <span class="muted">· ' . e($duration($p['engaged'])) . '</span>' : '' ?></li>
                                    <?php endforeach; ?>
                                </ol>
                                <?php if ($s['events']): ?>
                                    <h4><?= e(t('admin.d_actions')) ?></h4>
                                    <ol>
                                        <?php foreach ($s['events'] as $ev): ?>
                                            <li><span class="t"><?= e(substr($ev['time'], 11, 8)) ?></span> <?= e($event($ev['name'])) ?><?= $ev['meta'] ? ' <span class="muted">· ' . e((string) $ev['meta']) . '</span>' : '' ?></li>
                                        <?php endforeach; ?>
                                    </ol>
                                <?php endif; ?>
                            </div>
                            <form class="visit-delete" method="post" action="<?= e(url('/admin/visits/delete')) ?>" data-confirm="<?= e(t('admin.v_delete_confirm')) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="day" value="<?= e($day) ?>">
                                <input type="hidden" name="key" value="<?= e($s['key']) ?>">
                                <button class="linkish" type="submit"><?= e(t('admin.v_delete')) ?></button>
                            </form>
                        </div>
                    </details>
                <?php endforeach; ?>
            </div>

            <?php if ($pages > 1): ?>
                <nav class="pager" aria-label="<?= e(t('admin.v_pages_nav')) ?>">
                    <?php if ($page > 1): ?><a class="btn btn-ghost btn-small" href="<?= e(url('/admin/visits', $qs(['page' => $page - 1])) . '#byday') ?>"><?= e(t('admin.v_prev')) ?></a><?php endif; ?>
                    <span><?= e(t('admin.v_page', ['n' => (string) $page, 'total' => (string) $pages])) ?></span>
                    <?php if ($page < $pages): ?><a class="btn btn-ghost btn-small" href="<?= e(url('/admin/visits', $qs(['page' => $page + 1])) . '#byday') ?>"><?= e(t('admin.v_next')) ?></a><?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
        <p class="field-hint visit-privacy"><?= e(t('admin.v_admin_hint')) ?></p>
        <p class="field-hint visit-privacy"><?= e(t('admin.v_privacy')) ?></p>
    <?php endif; ?>
</div>
