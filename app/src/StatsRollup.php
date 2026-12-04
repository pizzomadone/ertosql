<?php
declare(strict_types=1);

namespace App;

/**
 * Riassume le visite dettagliate di un giorno in pochi conteggi:
 *  - stats_day: una riga per giorno (pagine viste, visitatori, rimbalzi...);
 *  - stats_daily: una riga per giorno, voce e valore (es. country = IT).
 *
 * Le visite dettagliate restano solo per stats.raw_days giorni, poi vengono
 * cancellate: i totali bastano per tutti i grafici del pannello. Così il
 * database cresce di poche centinaia di righe al giorno, qualunque sia il
 * traffico.
 */
final class StatsRollup
{
    /** Voci ricavate dalle visite (le altre, bot ed eventi, sono contatori) */
    public const COUNTER_DIMS = ['event', 'bot', 'botcat', 'embed'];

    /** Colonne semplici: voce => colonna della tabella visits */
    private const COLUMNS = [
        'route' => 'route', 'hour' => 'visit_hour', 'device' => 'device', 'browser' => 'browser', 'os' => 'os',
        'lang' => 'lang', 'page_lang' => 'page_lang', 'country' => 'country', 'country_src' => 'country_src',
        'timezone' => 'timezone', 'referrer' => 'referrer', 'ref_page' => 'ref_page', 'utm_source' => 'utm_source',
        'utm_medium' => 'utm_medium', 'utm_campaign' => 'utm_campaign', 'in_app' => 'in_app', 'screen' => 'screen',
        'dpr' => 'dpr', 'connection' => 'connection',
    ];

    /** Colonne sempre valorizzate (le altre possono essere NULL o vuote) */
    private const ALWAYS = ['route', 'hour', 'device', 'browser', 'os', 'lang'];

    /** Coppie di colonne unite in un'unica etichetta, es. "Chrome 131" */
    private const PAIRS = [
        'browser_ver' => ['browser', 'browser_ver'],
        'os_ver' => ['os', 'os_ver'],
        'model' => ['device_brand', 'device_model'],
    ];

    /** Soglie (limite inferiore) degli istogrammi */
    public const LOAD_BUCKETS = [0, 100, 200, 300, 400, 500, 650, 800, 1000, 1250, 1500, 2000, 2500, 3000, 4000, 5000, 7000, 10000, 15000];
    /** Fasce dei giorni passati dalla visita precedente e del numero di visite */
    public const GAP_BUCKETS = ['1' => 1, '2-3' => 3, '4-7' => 7, '8-14' => 14, '15-30' => 30, '31-90' => 90, '91+' => null];
    public const VISIT_N_BUCKETS = ['1' => 1, '2' => 2, '3-5' => 5, '6-10' => 10, '11-30' => 30, '31+' => null];
    /** Voci calcolate per visita (sessione) e non per pagina vista */
    public const SESSION_DIMS = ['channel', 'channel_act'];
    public const ENGAGED_BUCKETS = [0, 3, 6, 10, 15, 20, 30, 45, 60, 90, 120, 180, 240, 300, 450, 600, 900, 1200, 1800];

    public const OTHER = '~other';

    /** Ultimo giorno già riassunto (o null) */
    public static function rolledUntil(): ?string
    {
        $v = Settings::get(db(), 'stats_rolled_until', '');
        return $v !== '' ? $v : null;
    }

    /**
     * Un giorno si riassume quando è finito da almeno 6 ore: così arrivano
     * anche i dati inviati dal browser di chi è rimasto sulla pagina a lungo.
     */
    public static function lastRollableDay(): string
    {
        return date('Y-m-d', time() - 6 * 3600 - 86400);
    }

    /**
     * Riassume i giorni ancora da elaborare (fino a ieri) e cancella le visite
     * dettagliate troppo vecchie. Si ferma dopo $seconds secondi: riprende
     * alla volta successiva.
     * @return int giorni elaborati
     */
    public static function catchUp(float $seconds = 8.0): int
    {
        $db = db();
        $start = microtime(true);
        $last = self::lastRollableDay();
        $done = self::rolledUntil();
        $first = $done !== null
            ? date('Y-m-d', strtotime($done . ' +1 day'))
            : $db->value('SELECT MIN(visit_date) FROM visits');
        $count = 0;
        if ($first) {
            for ($d = (string) $first; $d <= $last; $d = date('Y-m-d', strtotime($d . ' +1 day'))) {
                self::rollupDay($d);
                Settings::set($db, 'stats_rolled_until', $d);
                $count++;
                if (microtime(true) - $start > $seconds) {
                    break;
                }
            }
        }
        self::purge();
        return $count;
    }

    /** Cancella le visite dettagliate già riassunte e i totali oltre il periodo di conservazione */
    public static function purge(): array
    {
        $db = db();
        $out = ['visits' => 0, 'aggregates' => 0];
        $done = self::rolledUntil();
        $rawDays = max(1, (int) config('stats.raw_days', 30));
        if ($done !== null) {
            $limit = min($done, date('Y-m-d', strtotime('-' . $rawDays . ' days')));
            // visit_date <= ultimo giorno riassunto: niente va perso
            $out['visits'] = $db->run('DELETE FROM visits WHERE visit_date <= ?', [$limit])->rowCount();
            $out['visits'] += $db->run('DELETE FROM stats_events WHERE visit_date <= ?', [$limit])->rowCount();
        }
        $keep = (int) config('stats.retention_days', 1825);
        if ($keep > 0) {
            $limit = date('Y-m-d', strtotime('-' . $keep . ' days'));
            $out['aggregates'] = $db->run('DELETE FROM stats_daily WHERE day < ?', [$limit])->rowCount()
                + $db->run('DELETE FROM stats_day WHERE day < ?', [$limit])->rowCount();
        }
        return $out;
    }

    /** Calcola e salva i totali di un giorno (si può ripetere senza duplicati) */
    public static function rollupDay(string $day): void
    {
        $data = self::compute($day, true);
        if ($data['day']['views'] === 0) {
            // Nessuna visita dettagliata (giorno vuoto o già ripulito): i totali esistenti restano intatti
            return;
        }
        $db = db();
        $db->transaction(function () use ($db, $day, $data) {
            $rolled = array_values(array_diff(array_merge(array_keys(self::COLUMNS), array_keys(self::PAIRS),
                ['viewport', 'entry', 'exit', 'eng_route', 'load_b', 'eng_b', 'ret_gap', 'visit_n', 'first_src'], self::SESSION_DIMS), self::COUNTER_DIMS));
            $in = implode(',', array_fill(0, count($rolled), '?'));
            $db->run("DELETE FROM stats_daily WHERE day = ? AND dim IN ($in)", array_merge([$day], $rolled));
            $db->run('DELETE FROM stats_day WHERE day = ?', [$day]);
            $db->insert('stats_day', array_merge(['day' => $day], $data['day'], ['created_at' => now()]));
            $rows = [];
            foreach ($data['dims'] as $dim => $values) {
                foreach ($values as $value => $m) {
                    $rows[] = [$day, $dim, (string) $value, $m['views'], $m['visitors'], $m['total']];
                }
            }
            foreach (array_chunk($rows, 200) as $chunk) {
                $sql = 'INSERT INTO stats_daily (day, dim, value, views, visitors, total) VALUES '
                    . implode(',', array_fill(0, count($chunk), '(?,?,?,?,?,?)'));
                $db->run($sql, array_merge(...$chunk));
            }
        });
    }

    /**
     * Ricalcola un giorno già riassunto dopo che alcune visite sono state tolte
     * (es. quelle di un amministratore). I giorni non ancora riassunti si
     * calcolano comunque dalle visite dettagliate.
     */
    public static function refreshDay(string $day): void
    {
        $until = self::rolledUntil();
        if ($until === null || $day > $until) {
            return;
        }
        if (self::compute($day, true)['day']['views'] > 0) {
            self::rollupDay($day);
            return;
        }
        // Nessuna visita rimasta: via i totali ricavati dalle visite, restano i contatori
        $db = db();
        $in = implode(',', array_fill(0, count(self::COUNTER_DIMS), '?'));
        $db->transaction(function () use ($db, $day, $in) {
            $db->run("DELETE FROM stats_daily WHERE day = ? AND dim NOT IN ($in)", array_merge([$day], self::COUNTER_DIMS));
            $db->run('DELETE FROM stats_day WHERE day = ?', [$day]);
        });
    }

    /**
     * Totali di un giorno calcolati dalle visite dettagliate.
     * @return array{day:array<string,int>,dims:array<string,array<string,array{views:int,visitors:int,total:int}>>}
     */
    public static function compute(string $day, bool $capped = true): array
    {
        $db = db();
        $p = [$day];
        $t = $db->one(
            "SELECT COUNT(*) AS views, COUNT(DISTINCT visitor) AS visitors, COUNT(DISTINCT user_id) AS users,
                    COUNT(screen) AS measured,
                    SUM(CASE WHEN screen IS NOT NULL AND dark = 1 THEN 1 ELSE 0 END) AS dark,
                    SUM(CASE WHEN screen IS NOT NULL AND touch = 1 THEN 1 ELSE 0 END) AS touch,
                    COUNT(scroll_pct) AS scroll_n, COALESCE(SUM(scroll_pct), 0) AS scroll_sum
             FROM visits WHERE visit_date = ?",
            $p
        ) ?: [];
        $out = [
            'day' => [
                'views' => (int) ($t['views'] ?? 0),
                'visitors' => (int) ($t['visitors'] ?? 0),
                'bounces' => (int) $db->value('SELECT COUNT(*) FROM (SELECT visitor FROM visits WHERE visit_date = ? GROUP BY visitor HAVING COUNT(*) = 1) b', $p),
                'editor_visitors' => (int) $db->value("SELECT COUNT(DISTINCT visitor) FROM visits WHERE visit_date = ? AND route IN ('editor_new','editor_edit')", $p),
                'users' => (int) ($t['users'] ?? 0),
                'measured' => (int) ($t['measured'] ?? 0),
                'dark' => (int) ($t['dark'] ?? 0),
                'touch' => (int) ($t['touch'] ?? 0),
                'scroll_n' => (int) ($t['scroll_n'] ?? 0),
                'scroll_sum' => (int) ($t['scroll_sum'] ?? 0),
                'sessions' => 0,
                'new_visitors' => 0,
                'ret_visitors' => 0,
                'act_sessions' => 0,
            ],
            'dims' => [],
        ];
        if ($out['day']['views'] === 0) {
            return $out;
        }

        // Visite (sessioni), visitatori nuovi e di ritorno, visite con un'azione utile
        $out['day']['sessions'] = (int) $db->value('SELECT COUNT(DISTINCT COALESCE(session, visitor)) FROM visits WHERE visit_date = ?', $p);
        $rv = $db->one(
            'SELECT SUM(r) AS ret, SUM(CASE WHEN k = 1 AND r = 0 THEN 1 ELSE 0 END) AS fresh FROM (
                SELECT visitor, MAX(CASE WHEN ret_gap IS NOT NULL THEN 1 ELSE 0 END) AS r,
                       MAX(CASE WHEN visit_n IS NOT NULL THEN 1 ELSE 0 END) AS k
                FROM visits WHERE visit_date = ? GROUP BY visitor) x',
            $p
        ) ?: [];
        $out['day']['ret_visitors'] = (int) ($rv['ret'] ?? 0);
        $out['day']['new_visitors'] = (int) ($rv['fresh'] ?? 0);
        $keyIn = implode(',', array_fill(0, count(Stats::KEY_EVENTS), '?'));
        $actSessions = array_flip(array_map('strval', array_column($db->all(
            "SELECT DISTINCT session FROM stats_events WHERE visit_date = ? AND session IS NOT NULL AND name IN ($keyIn)",
            array_merge($p, Stats::KEY_EVENTS)
        ), 'session')));
        $out['day']['act_sessions'] = count($actSessions);

        foreach (self::COLUMNS as $dim => $col) {
            $where = in_array($dim, self::ALWAYS, true) ? '' : " AND {$col} IS NOT NULL AND {$col} <> ''";
            $rows = $db->all("SELECT {$col} AS v, COUNT(*) AS views, COUNT(DISTINCT visitor) AS visitors FROM visits WHERE visit_date = ?{$where} GROUP BY {$col}", $p);
            $out['dims'][$dim] = self::collect($rows);
        }
        foreach (self::PAIRS as $dim => [$a, $b]) {
            $rows = $db->all("SELECT {$a} AS a, {$b} AS b, COUNT(*) AS views, COUNT(DISTINCT visitor) AS visitors FROM visits
                WHERE visit_date = ? AND {$b} IS NOT NULL AND {$b} <> '' GROUP BY {$a}, {$b}", $p);
            foreach ($rows as &$r) {
                $r['v'] = trim(($r['a'] ?? '') . ' ' . $r['b']);
            }
            unset($r);
            $out['dims'][$dim] = self::collect($rows);
        }
        $vp = "CASE WHEN viewport_w < 576 THEN '< 576' WHEN viewport_w < 992 THEN '576–991' WHEN viewport_w < 1440 THEN '992–1439'
               WHEN viewport_w < 1920 THEN '1440–1919' ELSE '≥ 1920' END";
        $out['dims']['viewport'] = self::collect($db->all(
            "SELECT {$vp} AS v, COUNT(*) AS views, COUNT(DISTINCT visitor) AS visitors FROM visits WHERE visit_date = ? AND viewport_w IS NOT NULL GROUP BY {$vp}", $p));
        foreach (['entry' => 'MIN', 'exit' => 'MAX'] as $dim => $fn) {
            $out['dims'][$dim] = self::collect($db->all(
                "SELECT v.route AS v, COUNT(*) AS views, COUNT(*) AS visitors FROM visits v
                 JOIN (SELECT {$fn}(id) AS id FROM visits WHERE visit_date = ? GROUP BY visitor) f ON f.id = v.id GROUP BY v.route", $p));
        }
        $out['dims']['eng_route'] = self::collect($db->all(
            'SELECT route AS v, COUNT(*) AS views, 0 AS visitors, SUM(CASE WHEN engaged_s > 1800 THEN 1800 ELSE engaged_s END) AS total
             FROM visits WHERE visit_date = ? AND engaged_s IS NOT NULL GROUP BY route', $p));
        // Dopo quanti giorni tornano, quante volte sono venuti, da dove erano arrivati la prima volta
        $out['dims']['ret_gap'] = self::collect($db->all(
            'SELECT ' . self::bucketCase('ret_gap', self::GAP_BUCKETS) . ' AS v, COUNT(*) AS views, COUNT(DISTINCT visitor) AS visitors
             FROM visits WHERE visit_date = ? AND ret_gap IS NOT NULL GROUP BY 1', $p));
        $out['dims']['visit_n'] = self::collect($db->all(
            'SELECT ' . self::bucketCase('visit_n', self::VISIT_N_BUCKETS) . ' AS v, COUNT(*) AS views, COUNT(DISTINCT visitor) AS visitors
             FROM visits WHERE visit_date = ? AND visit_n IS NOT NULL GROUP BY 1', $p));
        $out['dims']['first_src'] = self::collect($db->all(
            "SELECT first_src AS v, COUNT(*) AS views, COUNT(DISTINCT visitor) AS visitors
             FROM visits WHERE visit_date = ? AND ret_gap IS NOT NULL AND first_src IS NOT NULL AND first_src <> '' GROUP BY first_src", $p));
        // Canali: si guarda la prima pagina di ogni visita
        $sessions = [];
        foreach ($db->all('SELECT COALESCE(session, visitor) AS s, visitor, referrer, utm_source, utm_medium, in_app, route
                           FROM visits WHERE visit_date = ? ORDER BY id', $p) as $r) {
            $key = (string) $r['s'];
            if (!isset($sessions[$key])) {
                $sessions[$key] = [
                    'channel' => Stats::channel($r['referrer'], $r['utm_source'], $r['utm_medium'], $r['in_app']),
                    'visitor' => (string) $r['visitor'],
                    'editor' => false,
                ];
            }
            if (in_array($r['route'], ['editor_new', 'editor_edit'], true)) {
                $sessions[$key]['editor'] = true;
            }
        }
        $channel = [];
        $channelAct = [];
        $channelVisitors = [];
        foreach ($sessions as $key => $sv) {
            $c = $sv['channel'];
            $channel[$c] = $channel[$c] ?? ['views' => 0, 'visitors' => 0, 'total' => 0];
            $channel[$c]['views']++;
            $channel[$c]['total'] += $sv['editor'] ? 1 : 0;
            $channelVisitors[$c][$sv['visitor']] = true;
            if (isset($actSessions[$key])) {
                $channelAct[$c] = $channelAct[$c] ?? ['views' => 0, 'visitors' => 0, 'total' => 0];
                $channelAct[$c]['views']++;
            }
        }
        foreach ($channel as $c => $m) {
            $channel[$c]['visitors'] = count($channelVisitors[$c]);
        }
        $out['dims']['channel'] = $channel;
        $out['dims']['channel_act'] = $channelAct;
        $out['dims']['load_b'] = self::histogram('load_ms', self::LOAD_BUCKETS, $day);
        $out['dims']['eng_b'] = self::histogram('engaged_s', self::ENGAGED_BUCKETS, $day);

        if ($capped) {
            $top = max(10, (int) config('stats.top_values', 100));
            foreach ($out['dims'] as $dim => $values) {
                $out['dims'][$dim] = self::cap($values, $top);
            }
        }
        return $out;
    }

    /** CASE SQL che mette un numero nella sua fascia ('2-3', '91+'...) */
    private static function bucketCase(string $col, array $buckets): string
    {
        $case = 'CASE';
        $last = '';
        foreach ($buckets as $label => $max) {
            $last = $label;
            if ($max !== null) {
                $case .= " WHEN {$col} <= " . (int) $max . " THEN '" . $label . "'";
            }
        }
        return $case . " ELSE '" . $last . "' END";
    }

    private static function histogram(string $col, array $bounds, string $day): array
    {
        $case = 'CASE';
        for ($i = count($bounds) - 1; $i >= 1; $i--) {
            $case .= " WHEN {$col} >= {$bounds[$i]} THEN '{$bounds[$i]}'";
        }
        $case .= " ELSE '0' END";
        return self::collect(db()->all(
            "SELECT {$case} AS v, COUNT(*) AS views, 0 AS visitors FROM visits WHERE visit_date = ? AND {$col} IS NOT NULL GROUP BY {$case}", [$day]));
    }

    /** @return array<string,array{views:int,visitors:int,total:int}> */
    private static function collect(array $rows): array
    {
        $out = [];
        foreach ($rows as $r) {
            $v = mb_substr((string) $r['v'], 0, 191);
            if (!isset($out[$v])) {
                $out[$v] = ['views' => 0, 'visitors' => 0, 'total' => 0];
            }
            $out[$v]['views'] += (int) $r['views'];
            $out[$v]['visitors'] += (int) $r['visitors'];
            $out[$v]['total'] += (int) ($r['total'] ?? 0);
        }
        return $out;
    }

    /** Tiene i valori più frequenti e somma gli altri in "altro" */
    private static function cap(array $values, int $top): array
    {
        if (count($values) <= $top) {
            return $values;
        }
        uasort($values, function ($a, $b) {
            return $b['views'] <=> $a['views'];
        });
        $kept = array_slice($values, 0, $top, true);
        $other = ['views' => 0, 'visitors' => 0, 'total' => 0];
        foreach (array_slice($values, $top, null, true) as $m) {
            $other['views'] += $m['views'];
            $other['visitors'] += $m['visitors'];
            $other['total'] += $m['total'];
        }
        $kept[self::OTHER] = $other;
        return $kept;
    }

    /** Aggiunge 1 a un contatore giornaliero (bot ed eventi dell'editor) */
    public static function increment(string $dim, string $value, int $visitors = 0): void
    {
        $db = db();
        $value = mb_substr($value, 0, 191);
        $day = date('Y-m-d');
        if ($db->driver() === 'mysql') {
            $db->run('INSERT INTO stats_daily (day, dim, value, views, visitors, total) VALUES (?, ?, ?, 1, ?, 0)
                      ON DUPLICATE KEY UPDATE views = views + 1, visitors = visitors + VALUES(visitors)', [$day, $dim, $value, $visitors]);
        } else {
            $db->run('INSERT INTO stats_daily (day, dim, value, views, visitors, total) VALUES (?, ?, ?, 1, ?, 0)
                      ON CONFLICT(dim, day, value) DO UPDATE SET views = views + 1, visitors = visitors + excluded.visitors', [$day, $dim, $value, $visitors]);
        }
    }
}
