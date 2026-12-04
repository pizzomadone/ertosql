<?php
declare(strict_types=1);

namespace App;

/**
 * Visite (sessioni) degli ultimi stats.raw_days giorni, ricostruite dalle
 * pagine viste e dalle azioni dell'editor: per la pagina "Visite" del
 * pannello e per l'esportazione CSV.
 *
 * Una visita = pagine viste dallo stesso visitatore (codice del giorno) senza
 * pause più lunghe di stats.session_gap_minutes. Se il visitatore era già
 * venuto in altri giorni lo dice il suo browser (ret_gap, visit_n): non c'è
 * nessun codice che colleghi visite di giorni diversi.
 */
final class StatsSessions
{
    public const PER_PAGE = 100;
    private const CACHE_SECONDS = 600;

    /** Colonne lette per ogni pagina vista */
    private const COLUMNS = 'id, created_at, route, path, visitor, session, referrer, ref_page, device, browser, browser_ver, os, os_ver,
        device_brand, device_model, lang, page_lang, user_id, country, country_src, in_app, utm_source, utm_medium, utm_campaign,
        screen, viewport_w, dpr, timezone, dark, touch, connection, load_ms, engaged_s, scroll_pct, ret_gap, visit_n, first_src, first_age';

    /** Giorni con il dettaglio delle visite, dal più recente: [giorno => [visite, pagine]] */
    public static function days(): array
    {
        $out = [];
        foreach (db()->all('SELECT visit_date AS d, COUNT(DISTINCT COALESCE(session, visitor)) AS s, COUNT(*) AS v
                            FROM visits GROUP BY visit_date ORDER BY visit_date DESC') as $r) {
            $out[(string) $r['d']] = ['sessions' => (int) $r['s'], 'views' => (int) $r['v']];
        }
        return $out;
    }

    /** Tutte le visite di un giorno, dalla più recente */
    public static function forDay(string $day): array
    {
        $db = db();
        $rows = $db->all('SELECT ' . self::COLUMNS . ' FROM visits WHERE visit_date = ? ORDER BY id', [$day]);
        $events = $db->all('SELECT created_at, visitor, session, name, meta FROM stats_events WHERE visit_date = ? ORDER BY id', [$day]);
        return array_reverse(self::build($rows, $events));
    }

    /**
     * Raggruppa le pagine viste in visite e ci aggiunge le azioni.
     * @return array<int,array<string,mixed>>
     */
    private static function build(array $rows, array $events): array
    {
        $sessions = [];
        $byVisitor = [];
        foreach ($rows as $r) {
            $key = (string) ($r['session'] ?: $r['visitor']);
            if (!isset($sessions[$key])) {
                $sessions[$key] = [
                    'key' => $key,
                    'visitor' => (string) $r['visitor'],
                    'start' => (string) $r['created_at'],
                    'end' => (string) $r['created_at'],
                    'views' => 0,
                    'pages' => [],
                    'engaged' => 0,
                    'scroll' => null,
                    'country' => $r['country'],
                    'country_src' => $r['country_src'],
                    'referrer' => $r['referrer'],
                    'ref_page' => $r['ref_page'],
                    'utm_source' => $r['utm_source'],
                    'utm_medium' => $r['utm_medium'],
                    'utm_campaign' => $r['utm_campaign'],
                    'in_app' => $r['in_app'],
                    'channel' => Stats::channel($r['referrer'], $r['utm_source'], $r['utm_medium'], $r['in_app']),
                    'device' => $r['device'],
                    'browser' => $r['browser'],
                    'browser_ver' => $r['browser_ver'],
                    'os' => $r['os'],
                    'os_ver' => $r['os_ver'],
                    'brand' => $r['device_brand'],
                    'model' => $r['device_model'],
                    'screen' => $r['screen'],
                    'viewport' => $r['viewport_w'],
                    'dpr' => $r['dpr'],
                    'timezone' => $r['timezone'],
                    'dark' => $r['dark'],
                    'touch' => $r['touch'],
                    'connection' => $r['connection'],
                    'load_ms' => $r['load_ms'],
                    'lang' => $r['lang'],
                    'page_lang' => $r['page_lang'],
                    'visit_n' => null,
                    'ret_gap' => null,
                    'first_src' => null,
                    'first_age' => null,
                    'account' => false,
                    'editor' => false,
                    'events' => [],
                    'action' => false,
                    'signup' => false,
                ];
                $byVisitor[(string) $r['visitor']][] = $key;
            }
            $s = &$sessions[$key];
            $s['end'] = (string) $r['created_at'];
            $s['views']++;
            $engaged = $r['engaged_s'] !== null ? min(1800, (int) $r['engaged_s']) : null;
            $s['engaged'] += (int) $engaged;
            if ($r['scroll_pct'] !== null) {
                $s['scroll'] = max((int) $s['scroll'], (int) $r['scroll_pct']);
            }
            if (count($s['pages']) < 60) {
                $s['pages'][] = ['time' => (string) $r['created_at'], 'route' => (string) $r['route'], 'path' => (string) $r['path'], 'engaged' => $engaged];
            }
            if ($r['user_id'] !== null) {
                $s['account'] = true;
            }
            if (in_array($r['route'], ['editor_new', 'editor_edit'], true)) {
                $s['editor'] = true;
            }
            // dati che arrivano dal browser: il primo valore disponibile della visita
            foreach (['visit_n', 'ret_gap', 'first_src', 'first_age'] as $f) {
                if ($s[$f] === null && $r[$f] !== null) {
                    $s[$f] = $r[$f];
                }
            }
            foreach (['screen', 'viewport', 'dpr', 'timezone', 'dark', 'touch', 'connection', 'load_ms'] as $f) {
                $col = $f === 'viewport' ? 'viewport_w' : $f;
                if ($s[$f] === null && $r[$col] !== null) {
                    $s[$f] = $r[$col];
                }
            }
            if ($r['country_src'] === 'tz' && $s['country_src'] !== 'ip') {
                $s['country'] = $r['country'];
                $s['country_src'] = 'tz';
            }
            unset($s);
        }
        foreach ($events as $ev) {
            $key = $ev['session'] && isset($sessions[(string) $ev['session']]) ? (string) $ev['session'] : null;
            if ($key === null) {
                // azioni senza visita collegata: la visita dello stesso visitatore più vicina
                foreach ($byVisitor[(string) $ev['visitor']] ?? [] as $k) {
                    if ($sessions[$k]['start'] <= $ev['created_at'] || $key === null) {
                        $key = $k;
                    }
                }
            }
            if ($key === null) {
                continue;
            }
            $sessions[$key]['events'][] = ['time' => (string) $ev['created_at'], 'name' => (string) $ev['name'], 'meta' => $ev['meta']];
            if (in_array($ev['name'], Stats::KEY_EVENTS, true)) {
                $sessions[$key]['action'] = true;
            }
            if ($ev['name'] === 'signup') {
                $sessions[$key]['signup'] = true;
            }
        }
        foreach ($sessions as &$s) {
            $s['type'] = $s['ret_gap'] !== null ? 'returning' : ($s['visit_n'] !== null ? 'new' : 'unknown');
        }
        unset($s);
        return array_values($sessions);
    }

    /** Filtri della pagina: canale, tipo di visitatore, che cosa ha fatto, paese */
    public static function filter(array $sessions, array $f): array
    {
        return array_values(array_filter($sessions, function ($s) use ($f) {
            if (($f['channel'] ?? '') !== '' && $s['channel'] !== $f['channel']) {
                return false;
            }
            if (($f['type'] ?? '') !== '' && $s['type'] !== $f['type']) {
                return false;
            }
            if (($f['country'] ?? '') !== '' && strtoupper((string) $s['country']) !== $f['country']) {
                return false;
            }
            $did = $f['did'] ?? '';
            if ($did === 'editor' && !$s['editor']) {
                return false;
            }
            if ($did === 'action' && !$s['action']) {
                return false;
            }
            if ($did === 'signup' && !$s['signup']) {
                return false;
            }
            return true;
        }));
    }

    /** Riepilogo delle visite di un elenco (un giorno o tutto il periodo) */
    public static function totals(array $sessions): array
    {
        $acc = self::newGroup();
        $visitors = [];
        foreach ($sessions as $s) {
            self::add($acc, $s);
            $visitors[$s['visitor'] . '|' . substr($s['start'], 0, 10)] = true;
        }
        $out = self::finish($acc);
        $out['visitors'] = count($visitors);
        return $out;
    }

    /**
     * Quadro degli ultimi giorni: canali, siti, paesi, dispositivi, pagine
     * d'ingresso, giorni della settimana, ritorni. Calcolato un giorno alla
     * volta (la memoria non cresce con il traffico) e tenuto 10 minuti.
     */
    public static function overview(): array
    {
        $file = ERTOSQL_ROOT . '/storage/cache/stats-overview.json';
        if (is_file($file) && filemtime($file) > time() - self::CACHE_SECONDS) {
            $cached = json_decode((string) file_get_contents($file), true);
            if (is_array($cached) && ($cached['version'] ?? 0) === 1) {
                return $cached;
            }
        }
        $groups = ['channel' => [], 'site' => [], 'country' => [], 'device' => [], 'entry' => [], 'weekday' => []];
        $all = self::newGroup();
        $gaps = [];
        $visitN = [];
        $firstSrc = [];
        $visitors = 0;
        $days = array_keys(self::days());
        foreach ($days as $day) {
            $sessions = self::forDay($day);
            $dayVisitors = [];
            foreach ($sessions as $s) {
                $dayVisitors[$s['visitor']] = true;
                self::add($all, $s);
                $keys = [
                    'channel' => $s['channel'],
                    'site' => $s['referrer'] ?: ($s['utm_source'] ? 'utm: ' . $s['utm_source'] : '-'),
                    'country' => $s['country'] ?: '--',
                    'device' => (string) $s['device'],
                    'entry' => $s['pages'] ? $s['pages'][0]['route'] : 'other',
                    'weekday' => (string) date('N', strtotime($s['start'])),
                ];
                foreach ($keys as $g => $k) {
                    if (!isset($groups[$g][$k])) {
                        $groups[$g][$k] = self::newGroup();
                    }
                    self::add($groups[$g][$k], $s);
                }
                if ($s['type'] === 'returning') {
                    $b = self::bucket((int) $s['ret_gap'], StatsRollup::GAP_BUCKETS);
                    $gaps[$b] = ($gaps[$b] ?? 0) + 1;
                    if ($s['first_src']) {
                        $firstSrc[$s['first_src']] = ($firstSrc[$s['first_src']] ?? 0) + 1;
                    }
                }
                if ($s['visit_n'] !== null) {
                    $b = self::bucket((int) $s['visit_n'], StatsRollup::VISIT_N_BUCKETS);
                    $visitN[$b] = ($visitN[$b] ?? 0) + 1;
                }
            }
            $visitors += count($dayVisitors);
        }
        $out = [
            'version' => 1,
            'computed_at' => now(),
            'days' => count($days),
            'from' => $days ? end($days) : null,
            'to' => $days ? $days[0] : null,
            'totals' => self::finish($all) + ['visitors' => $visitors],
        ];
        $limits = ['channel' => 20, 'site' => 15, 'country' => 15, 'device' => 5, 'entry' => 10, 'weekday' => 7];
        foreach ($groups as $g => $items) {
            $rows = [];
            foreach ($items as $k => $acc) {
                $rows[] = ['label' => (string) $k] + self::finish($acc);
            }
            if ($g === 'weekday') {
                usort($rows, function ($a, $b) {
                    return (int) $a['label'] <=> (int) $b['label'];
                });
            } else {
                usort($rows, function ($a, $b) {
                    return $b['sessions'] <=> $a['sessions'];
                });
            }
            $out[$g] = array_slice($rows, 0, $limits[$g]);
        }
        $order = function (array $counts, array $buckets): array {
            $rows = [];
            foreach (array_keys($buckets) as $label) {
                if (!empty($counts[$label])) {
                    $rows[] = ['label' => (string) $label, 'value' => $counts[$label]];
                }
            }
            return $rows;
        };
        $out['gaps'] = $order($gaps, StatsRollup::GAP_BUCKETS);
        $out['visit_n'] = $order($visitN, StatsRollup::VISIT_N_BUCKETS);
        arsort($firstSrc);
        $out['first_src'] = [];
        foreach (array_slice($firstSrc, 0, 10, true) as $k => $v) {
            $out['first_src'][] = ['label' => (string) $k, 'value' => $v];
        }
        if (is_dir(dirname($file)) || @mkdir(dirname($file), 0775, true)) {
            @file_put_contents($file, json_encode($out), LOCK_EX);
        }
        return $out;
    }

    /** Svuota il quadro tenuto in memoria (dopo la pulizia dei dati) */
    public static function clearCache(): void
    {
        $file = ERTOSQL_ROOT . '/storage/cache/stats-overview.json';
        if (is_file($file)) {
            @unlink($file);
        }
    }

    private static function bucket(int $n, array $buckets): string
    {
        $last = '';
        foreach ($buckets as $label => $max) {
            $last = (string) $label;
            if ($max !== null && $n <= $max) {
                return (string) $label;
            }
        }
        return $last;
    }

    private static function newGroup(): array
    {
        return ['sessions' => 0, 'known' => 0, 'returning' => 0, 'views' => 0, 'engaged' => [], 'editor' => 0, 'action' => 0, 'signups' => 0];
    }

    private static function add(array &$acc, array $s): void
    {
        $acc['sessions']++;
        $acc['views'] += $s['views'];
        if ($s['type'] !== 'unknown') {
            $acc['known']++;
            if ($s['type'] === 'returning') {
                $acc['returning']++;
            }
        }
        // il tempo attivo arriva dal browser: le visite senza misura non contano
        $measured = false;
        foreach ($s['pages'] as $p) {
            if ($p['engaged'] !== null) {
                $measured = true;
                break;
            }
        }
        if ($measured && count($acc['engaged']) < 50000) {
            $acc['engaged'][] = (int) $s['engaged'];
        }
        $acc['editor'] += $s['editor'] ? 1 : 0;
        $acc['action'] += $s['action'] ? 1 : 0;
        $acc['signups'] += $s['signup'] ? 1 : 0;
    }

    private static function finish(array $acc): array
    {
        $n = $acc['sessions'];
        $median = null;
        if ($acc['engaged']) {
            sort($acc['engaged']);
            $c = count($acc['engaged']);
            $median = $c % 2 ? $acc['engaged'][intdiv($c, 2)] : ($acc['engaged'][$c / 2 - 1] + $acc['engaged'][$c / 2]) / 2;
        }
        $pct = function (int $part, int $whole): ?float {
            return $whole > 0 ? round($part / $whole * 100, 1) : null;
        };
        return [
            'sessions' => $n,
            'returning_pct' => $pct($acc['returning'], $acc['known']),
            'pages' => $n > 0 ? round($acc['views'] / $n, 1) : 0,
            'active' => $median,
            'editor_pct' => $pct($acc['editor'], $n),
            'action_pct' => $pct($acc['action'], $n),
            'signups' => $acc['signups'],
        ];
    }

    /** Righe per il file CSV (una per visita) */
    public static function csvRows(array $sessions): \Generator
    {
        yield [
            t('admin.col_date'), t('admin.h_time'), t('admin.csv_end'), t('admin.h_country'), t('admin.l_channel'), t('admin.l_site'),
            t('admin.l_page'), 'utm_source', 'utm_medium', 'utm_campaign', t('admin.csv_entry'), t('admin.csv_exit'), t('admin.h_pages'),
            t('admin.csv_active_s'), t('admin.csv_scroll'), t('admin.h_visitor'), t('admin.csv_gap'), t('admin.csv_visit_n'),
            t('admin.csv_first_src'), t('admin.csv_first_age'), t('admin.h_device'), t('admin.l_model'), t('admin.l_browser'),
            t('admin.l_os'), t('admin.l_screen'), t('admin.l_lang'), t('admin.l_site_lang'), t('admin.l_tz'), t('admin.csv_inapp'),
            t('admin.l_account'), t('admin.did_editor'), t('admin.h_actions'), t('admin.did_signup'),
        ];
        $route = function (string $r): string {
            $label = t('admin.route_' . $r);
            return $label === 'admin.route_' . $r ? $r : $label;
        };
        foreach ($sessions as $s) {
            $last = $s['pages'] ? $s['pages'][count($s['pages']) - 1]['route'] : '';
            yield [
                substr($s['start'], 0, 10), substr($s['start'], 11, 5), substr($s['end'], 11, 5),
                $s['country'] ? trim((string) preg_replace('/^[^\p{L}]+/u', '', country_label((string) $s['country']))) : '', t('admin.ch_' . $s['channel']),
                (string) $s['referrer'], (string) $s['ref_page'], (string) $s['utm_source'], (string) $s['utm_medium'], (string) $s['utm_campaign'],
                $s['pages'] ? $route($s['pages'][0]['route']) : '', $last !== '' ? $route($last) : '', $s['views'],
                $s['engaged'], $s['scroll'] ?? '', t('admin.type_' . $s['type']), $s['ret_gap'] ?? '', $s['visit_n'] ?? '',
                $s['first_src'] === '-' ? t('admin.v_direct') : (string) $s['first_src'], $s['first_age'] ?? '',
                t('admin.device_' . $s['device']), trim($s['brand'] . ' ' . $s['model']), trim($s['browser'] . ' ' . $s['browser_ver']),
                trim($s['os'] . ' ' . $s['os_ver']), (string) $s['screen'], (string) $s['lang'], (string) $s['page_lang'],
                (string) $s['timezone'], (string) $s['in_app'], $s['account'] ? t('admin.yes') : t('admin.no'),
                $s['editor'] ? t('admin.yes') : t('admin.no'), implode(', ', array_map(function ($e) {
                    $label = t('admin.event_' . $e['name']);
                    return $label === 'admin.event_' . $e['name'] ? $e['name'] : $label;
                }, $s['events'])), $s['signup'] ? t('admin.yes') : t('admin.no'),
            ];
        }
    }
}
