<?php
declare(strict_types=1);

namespace App;

/**
 * Dati del pannello statistiche per un periodo. Legge i totali giornalieri
 * (stats_day, stats_daily) e, per i giorni non ancora riassunti (oggi e, nelle
 * prime ore del mattino, ieri), li calcola al volo dalle visite dettagliate.
 *
 * I visitatori sono riconosciuti solo all'interno di un giorno, quindi i
 * visitatori di un periodo sono la somma dei visitatori di ogni giorno:
 * il risultato è lo stesso che si avrebbe dalle visite dettagliate.
 */
final class StatsReport
{
    /** @var string */
    private $from;
    /** @var string */
    private $to;
    /** @var string|null ultimo giorno letto dai totali salvati */
    private $storedTo;
    /** @var array<string,array> giorno => dati calcolati al volo */
    private $live = [];
    /** @var array<string,array>|null giorno => riga di stats_day */
    private $days;

    public function __construct(string $from, string $to)
    {
        $this->from = $from;
        $this->to = $to;
        $rolled = StatsRollup::rolledUntil();
        $this->storedTo = $rolled !== null ? min($rolled, $to) : null;
        $start = $rolled !== null ? max($from, date('Y-m-d', strtotime($rolled . ' +1 day'))) : $from;
        $end = min($to, date('Y-m-d'));
        if ($rolled === null) {
            // Nessun giorno ancora riassunto: si parte dal primo giorno con visite
            $first = db()->value('SELECT MIN(visit_date) FROM visits');
            $start = $first ? max($start, (string) $first) : $end;
        }
        for ($d = $start; $d <= $end; $d = date('Y-m-d', strtotime($d . ' +1 day'))) {
            $this->live[$d] = StatsRollup::compute($d, false);
        }
    }

    /** @return array<string,array<string,int>> giorno => totali */
    private function days(): array
    {
        if ($this->days !== null) {
            return $this->days;
        }
        $this->days = [];
        if ($this->storedTo !== null && $this->storedTo >= $this->from) {
            foreach (db()->all('SELECT * FROM stats_day WHERE day BETWEEN ? AND ?', [$this->from, $this->storedTo]) as $r) {
                $this->days[(string) $r['day']] = array_map('intval', array_diff_key($r, ['day' => 1, 'created_at' => 1]));
            }
        }
        foreach ($this->live as $d => $data) {
            if ($data['day']['views'] > 0) {
                $this->days[$d] = $data['day'];
            }
        }
        ksort($this->days);
        return $this->days;
    }

    private function sum(string $field): int
    {
        $n = 0;
        foreach ($this->days() as $row) {
            $n += (int) ($row[$field] ?? 0);
        }
        return $n;
    }

    /**
     * Valori di una voce nel periodo, uniti tra totali salvati e giorni calcolati al volo.
     * @return array<string,array{views:int,visitors:int,total:int,last:string}>
     */
    public function values(string $dim): array
    {
        $out = [];
        $counter = in_array($dim, StatsRollup::COUNTER_DIMS, true);
        // I contatori (bot, eventi) sono sempre in stats_daily, anche per oggi
        $to = $counter ? $this->to : $this->storedTo;
        if ($to !== null && $to >= $this->from) {
            $rows = db()->all(
                'SELECT value, SUM(views) AS views, SUM(visitors) AS visitors, SUM(total) AS total, MAX(day) AS last
                 FROM stats_daily WHERE dim = ? AND day BETWEEN ? AND ? GROUP BY value',
                [$dim, $this->from, $to]
            );
            foreach ($rows as $r) {
                $out[(string) $r['value']] = ['views' => (int) $r['views'], 'visitors' => (int) $r['visitors'], 'total' => (int) $r['total'], 'last' => (string) $r['last']];
            }
        }
        if (!$counter) {
            foreach ($this->live as $d => $data) {
                foreach ($data['dims'][$dim] ?? [] as $value => $m) {
                    $value = (string) $value;
                    if (!isset($out[$value])) {
                        $out[$value] = ['views' => 0, 'visitors' => 0, 'total' => 0, 'last' => $d];
                    }
                    $out[$value]['views'] += $m['views'];
                    $out[$value]['visitors'] += $m['visitors'];
                    $out[$value]['total'] += $m['total'];
                    $out[$value]['last'] = max($out[$value]['last'], $d);
                }
            }
        }
        return $out;
    }

    /**
     * Valori più frequenti di una voce, "altro" sempre in fondo.
     * @return array<int,array{label:string,value:int}>
     */
    public function top(string $dim, int $limit = 10, string $measure = 'visitors'): array
    {
        $values = $this->values($dim);
        $other = $values[StatsRollup::OTHER] ?? null;
        unset($values[StatsRollup::OTHER]);
        uasort($values, function ($a, $b) use ($measure) {
            return $b[$measure] <=> $a[$measure];
        });
        $out = [];
        foreach (array_slice($values, 0, $limit, true) as $label => $m) {
            $out[] = ['label' => (string) $label, 'value' => (int) $m[$measure]];
        }
        if ($other !== null && $other[$measure] > 0) {
            $out[] = ['label' => StatsRollup::OTHER, 'value' => (int) $other[$measure]];
        }
        return $out;
    }

    /** @return array<string,int|float> */
    public function summary(): array
    {
        $db = db();
        $views = $this->sum('views');
        $uniques = $this->sum('visitors');
        $events = $this->values('event');
        $fromDt = $this->from . ' 00:00:00';
        $toDt = $this->to . ' 23:59:59';
        return [
            'views' => $views,
            'uniques' => $uniques,
            'pages_per_visitor' => $uniques > 0 ? round($views / $uniques, 1) : 0,
            'editor_visitors' => $this->sum('editor_visitors'),
            'new_users' => (int) $db->value('SELECT COUNT(*) FROM users WHERE created_at BETWEEN ? AND ?', [$fromDt, $toDt]),
            'projects_user' => (int) $db->value('SELECT COUNT(*) FROM projects WHERE user_id IS NOT NULL AND created_at BETWEEN ? AND ?', [$fromDt, $toDt]),
            'projects_guest' => (int) $db->value('SELECT COUNT(*) FROM projects WHERE user_id IS NULL AND created_at BETWEEN ? AND ?', [$fromDt, $toDt]),
            'sql_exports' => ($events['sql_copy']['views'] ?? 0) + ($events['sql_download']['views'] ?? 0),
        ];
    }

    /** @return array<int,array{date:string,views:int,uniques:int}> */
    public function daily(): array
    {
        $days = $this->days();
        $out = [];
        for ($ts = strtotime($this->from); $ts <= strtotime($this->to); $ts = strtotime('+1 day', $ts)) {
            $d = date('Y-m-d', $ts);
            $out[] = ['date' => $d, 'views' => (int) ($days[$d]['views'] ?? 0), 'uniques' => (int) ($days[$d]['visitors'] ?? 0)];
        }
        return $out;
    }

    /** @return array<int,array{label:string,value:int}> */
    public function hourly(): array
    {
        $values = $this->values('hour');
        $out = [];
        for ($h = 0; $h < 24; $h++) {
            $out[] = ['label' => sprintf('%02d', $h), 'value' => (int) ($values[(string) $h]['views'] ?? 0)];
        }
        return $out;
    }

    /** @return array<int,array{label:string,value:int}> */
    public function events(): array
    {
        return $this->top('event', 20, 'views');
    }

    /** Indicatori di qualità: rimbalzi, tempo attivo, scorrimento, caricamento, tema scuro, touch */
    public function quality(): array
    {
        $visitors = $this->sum('visitors');
        $measured = $this->sum('measured');
        $scrollN = $this->sum('scroll_n');
        $daysWithData = count($this->days());
        return [
            'bounce' => $visitors > 0 ? round($this->sum('bounces') / $visitors * 100) : null,
            'dark' => $measured > 0 ? round($this->sum('dark') / $measured * 100) : null,
            'touch' => $measured > 0 ? round($this->sum('touch') / $measured * 100) : null,
            'scroll_avg' => $scrollN > 0 ? round($this->sum('scroll_sum') / $scrollN) : null,
            'load_median' => $this->percentile('load_b', StatsRollup::LOAD_BUCKETS, 0.5),
            'load_p75' => $this->percentile('load_b', StatsRollup::LOAD_BUCKETS, 0.75),
            'engaged_median' => $this->percentile('eng_b', StatsRollup::ENGAGED_BUCKETS, 0.5),
            'users_per_day' => $daysWithData > 0 ? round($this->sum('users') / $daysWithData, 1) : 0,
        ];
    }

    /**
     * Percentile stimato da un istogramma: si trova la fascia che contiene il
     * valore cercato e si interpola linearmente al suo interno.
     */
    private function percentile(string $dim, array $bounds, float $p): ?float
    {
        $counts = [];
        $total = 0;
        foreach ($this->values($dim) as $lower => $m) {
            $counts[(int) $lower] = ($counts[(int) $lower] ?? 0) + $m['views'];
            $total += $m['views'];
        }
        if ($total === 0) {
            return null;
        }
        $target = $p * $total;
        $cum = 0;
        $n = count($bounds);
        for ($i = 0; $i < $n; $i++) {
            $c = $counts[$bounds[$i]] ?? 0;
            if ($c > 0 && $cum + $c >= $target) {
                $lower = $bounds[$i];
                $upper = $bounds[$i + 1] ?? (int) round($lower * 1.5);
                return round($lower + ($upper - $lower) * ($target - $cum) / $c, 1);
            }
            $cum += $c;
        }
        return (float) end($bounds);
    }

    /** Tempo attivo medio per pagina (in secondi, massimo 30 minuti per visita) */
    public function engagementByPage(int $limit = 8): array
    {
        $values = $this->values('eng_route');
        uasort($values, function ($a, $b) {
            return $b['views'] <=> $a['views'];
        });
        $out = [];
        foreach (array_slice($values, 0, $limit, true) as $route => $m) {
            if ($m['views'] > 0) {
                $out[] = ['label' => (string) $route, 'value' => (int) round($m['total'] / $m['views'])];
            }
        }
        return $out;
    }

    /** @return array{categories:array,bots:array,total:int} */
    public function bots(): array
    {
        $cats = $this->top('botcat', 10, 'views');
        $bots = [];
        $values = $this->values('bot');
        uasort($values, function ($a, $b) {
            return $b['views'] <=> $a['views'];
        });
        foreach (array_slice($values, 0, 20, true) as $name => $m) {
            $bots[] = ['label' => (string) $name, 'category' => UserAgent::categoryOf((string) $name), 'value' => $m['views'], 'last_seen' => $m['last']];
        }
        return [
            'categories' => $cats,
            'bots' => $bots,
            'total' => array_sum(array_column($cats, 'value')),
        ];
    }

    /**
     * Visitatori nuovi e di ritorno, dopo quanti giorni tornano, quante volte
     * sono venuti e da dove erano arrivati la prima volta.
     */
    public function retention(): array
    {
        $new = $this->sum('new_visitors');
        $ret = $this->sum('ret_visitors');
        $ordered = function (string $dim, array $buckets): array {
            $values = $this->values($dim);
            $out = [];
            foreach (array_keys($buckets) as $label) {
                if (!empty($values[$label]['visitors'])) {
                    $out[] = ['label' => (string) $label, 'value' => (int) $values[$label]['visitors']];
                }
            }
            return $out;
        };
        // "non si sa" solo nei giorni in cui il dato esisteva già (dopo l'aggiornamento delle statistiche)
        $unknown = 0;
        foreach ($this->days() as $row) {
            if ((int) ($row['sessions'] ?? 0) > 0) {
                $unknown += max(0, (int) $row['visitors'] - (int) ($row['new_visitors'] ?? 0) - (int) ($row['ret_visitors'] ?? 0));
            }
        }
        return [
            'new' => $new,
            'returning' => $ret,
            'unknown' => $unknown,
            'sessions' => $this->sum('sessions'),
            'gaps' => $ordered('ret_gap', StatsRollup::GAP_BUCKETS),
            'visit_n' => $ordered('visit_n', StatsRollup::VISIT_N_BUCKETS),
            'first_src' => $this->top('first_src', 8),
        ];
    }

    /** Canali: visite, quante aprono l'editor e quante ottengono un risultato */
    public function channels(): array
    {
        $act = $this->values('channel_act');
        $rows = [];
        foreach ($this->values('channel') as $label => $m) {
            $sessions = (int) $m['views'];
            if ($sessions <= 0) {
                continue;
            }
            $rows[] = [
                'label' => (string) $label,
                'sessions' => $sessions,
                'editor_pct' => round($m['total'] / $sessions * 100, 1),
                'action_pct' => round(($act[$label]['views'] ?? 0) / $sessions * 100, 1),
            ];
        }
        usort($rows, function ($a, $b) {
            return $b['sessions'] <=> $a['sessions'];
        });
        return $rows;
    }

    /** Righe salvate: per mostrare che il database resta piccolo */
    public static function storage(): array
    {
        $db = db();
        return [
            'raw' => (int) $db->value('SELECT COUNT(*) FROM visits'),
            'summary' => (int) $db->value('SELECT COUNT(*) FROM stats_daily') + (int) $db->value('SELECT COUNT(*) FROM stats_day'),
            'since' => (string) ($db->value('SELECT MIN(day) FROM stats_day') ?: ''),
        ];
    }
}
