<?php
declare(strict_types=1);

namespace App;

/**
 * Statistiche delle visite senza cookie: ogni visitatore è identificato da
 * un'impronta (IP + browser + sale giornaliero) che cambia ogni giorno e non
 * permette di risalire all'indirizzo IP. L'IP non viene mai salvato.
 * Bot e crawler sono contati a parte, nella tabella bot_hits.
 */
final class Stats
{
    /** Eventi riconosciuti dal client (gli altri vengono scartati) */
    public const EVENTS = [
        'sql_copy', 'sql_download', 'export_png', 'export_svg', 'export_json',
        'import_json', 'project_saved', 'project_shared', 'example_opened', 'notation_switch',
    ];

    /** @var string|null */
    private static $salt;

    public static function enabled(): bool
    {
        return (bool) config('stats.enabled', true) && App::get()->hasDb();
    }

    public static function isBot(string $ua): bool
    {
        return UserAgent::bot($ua) !== null;
    }

    private static function shouldSkip(): bool
    {
        if (!self::enabled()) {
            return true;
        }
        $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
        if (self::isBot($ua)) {
            return true;
        }
        if (config('stats.exclude_admins', true) && is_admin()) {
            return true;
        }
        return false;
    }

    public static function visitorHash(): string
    {
        $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
        return substr(hash('sha256', self::dailySalt() . '|' . client_ip() . '|' . $ua), 0, 16);
    }

    private static function dailySalt(): string
    {
        if (self::$salt !== null) {
            return self::$salt;
        }
        $db = db();
        $today = date('Y-m-d');
        $date = Settings::get($db, 'stats_salt_date');
        $salt = Settings::get($db, 'stats_salt');
        if ($date !== $today || !$salt) {
            $salt = bin2hex(random_bytes(16));
            Settings::set($db, 'stats_salt', $salt);
            Settings::set($db, 'stats_salt_date', $today);
        }
        self::$salt = $salt;
        return $salt;
    }

    /** @var string|null token della pagina vista corrente, usato dal beacon */
    public static $viewToken;

    public static function recordVisit(string $routeName, string $path): void
    {
        try {
            if (!self::enabled()) {
                return;
            }
            $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
            $route = App::get()->route;
            $pattern = (string) ($route['pattern'] ?? $path);

            // Bot e crawler vengono contati a parte
            $bot = UserAgent::bot($ua);
            if ($bot !== null) {
                db()->insert('bot_hits', [
                    'created_at' => now(),
                    'visit_date' => date('Y-m-d'),
                    'bot' => substr($bot['name'], 0, 40),
                    'category' => $bot['category'],
                    'path' => substr($pattern, 0, 191),
                ]);
                return;
            }
            if (config('stats.exclude_admins', true) && is_admin()) {
                return;
            }

            $info = UserAgent::parse($ua);
            [$country, $countrySrc] = self::countryFromRequest();
            $token = bin2hex(random_bytes(8));
            $ref = self::referrer();
            db()->insert('visits', [
                'created_at' => now(),
                'visit_date' => date('Y-m-d'),
                'visit_hour' => (int) date('G'),
                'route' => substr($routeName !== '' ? $routeName : 'other', 0, 40),
                'path' => substr($pattern, 0, 191),
                'visitor' => self::visitorHash(),
                'referrer' => $ref['host'],
                'device' => $info['device'],
                'browser' => $info['browser'],
                'os' => $info['os'],
                'lang' => self::language(),
                'user_id' => Auth::id(),
                'view_token' => $token,
                'page_lang' => I18n::lang(),
                'country' => $country,
                'country_src' => $countrySrc,
                'browser_ver' => $info['browser_ver'],
                'os_ver' => $info['os_ver'],
                'device_brand' => $info['device_brand'],
                'device_model' => $info['device_model'],
                'in_app' => $info['in_app'],
                'ref_page' => $ref['page'],
                'utm_source' => self::utm('utm_source', 60),
                'utm_medium' => self::utm('utm_medium', 60),
                'utm_campaign' => self::utm('utm_campaign', 80),
            ]);
            self::$viewToken = $token;
        } catch (\Throwable $e) {
            Log::error('Stats::recordVisit ' . $e->getMessage());
        }
    }

    /** Paese dagli header del server (Cloudflare, CDN, mod_geoip) o dalla lingua del browser */
    private static function countryFromRequest(): array
    {
        foreach (['HTTP_CF_IPCOUNTRY', 'HTTP_CLOUDFRONT_VIEWER_COUNTRY', 'HTTP_X_COUNTRY_CODE', 'HTTP_X_VERCEL_IP_COUNTRY',
                  'HTTP_X_APPENGINE_COUNTRY', 'GEOIP_COUNTRY_CODE', 'HTTP_X_GEO_COUNTRY', 'MM_COUNTRY_CODE'] as $h) {
            $v = strtoupper((string) ($_SERVER[$h] ?? ''));
            if (preg_match('/^[A-Z]{2}$/', $v) && !in_array($v, ['XX', 'T1', 'A1', 'A2', 'O1', 'EU', 'AP'], true)) {
                return [$v, 'ip'];
            }
        }
        $al = (string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '');
        if (preg_match('/^[a-z]{2,3}[-_]([A-Za-z]{2})\b/', trim($al), $m)) {
            return [strtoupper($m[1]), 'lang'];
        }
        return [null, null];
    }

    /** @return array{host:?string,page:?string} sito e pagina di provenienza (solo esterni) */
    private static function referrer(): array
    {
        $ref = (string) ($_SERVER['HTTP_REFERER'] ?? '');
        if ($ref === '') {
            return ['host' => null, 'page' => null];
        }
        $host = strtolower((string) parse_url($ref, PHP_URL_HOST));
        $own = strtolower(explode(':', (string) ($_SERVER['HTTP_HOST'] ?? ''))[0]);
        if ($host === '' || $host === $own) {
            return ['host' => null, 'page' => null];
        }
        if (strpos($host, 'www.') === 0) {
            $host = substr($host, 4);
        }
        $path = (string) parse_url($ref, PHP_URL_PATH);
        $page = $path !== '' && $path !== '/' ? $host . $path : null;
        return ['host' => substr($host, 0, 191), 'page' => $page !== null ? substr($page, 0, 191) : null];
    }

    private static function utm(string $key, int $max): ?string
    {
        $v = isset($_GET[$key]) ? trim((string) $_GET[$key]) : '';
        if ($v === '') {
            return null;
        }
        return substr(preg_replace('/[^\w .:\/+-]/u', '', $v), 0, $max);
    }

    /**
     * Dati inviati dal browser dopo il caricamento (schermo, fuso orario, tema,
     * tempo di caricamento) e all'uscita dalla pagina (tempo attivo, scorrimento).
     */
    public static function recordBeacon(array $in): void
    {
        $token = (string) ($in['t'] ?? '');
        if (!preg_match('/^[a-f0-9]{16}$/', $token)) {
            return;
        }
        $v = db()->one('SELECT id, created_at, country_src, os, os_ver, device_brand, device_model, screen, engaged_s, scroll_pct FROM visits WHERE view_token = ?', [$token]);
        if (!$v || strtotime((string) $v['created_at']) < time() - 6 * 3600) {
            return;
        }
        $fields = [];
        if (isset($in['sw']) && $v['screen'] === null) {
            $sw = (int) $in['sw'];
            $sh = (int) ($in['sh'] ?? 0);
            if ($sw > 0 && $sw < 20000 && $sh > 0 && $sh < 20000) {
                $fields['screen'] = $sw . 'x' . $sh;
            }
            $vw = (int) ($in['vw'] ?? 0);
            if ($vw > 0 && $vw < 20000) {
                $fields['viewport_w'] = $vw;
            }
            $dpr = (float) ($in['dpr'] ?? 0);
            if ($dpr > 0 && $dpr < 10) {
                $fields['dpr'] = (string) round($dpr, 2);
            }
            $tz = (string) ($in['tz'] ?? '');
            if (preg_match('#^[A-Za-z_]+(/[A-Za-z0-9_+-]+){0,2}$#', $tz) && strlen($tz) <= 40) {
                $fields['timezone'] = $tz;
                if ($v['country_src'] !== 'ip') {
                    $map = require ERTOSQL_ROOT . '/app/data/timezones.php';
                    if (isset($map[$tz])) {
                        $fields['country'] = $map[$tz];
                        $fields['country_src'] = 'tz';
                    }
                }
            }
            $fields['dark'] = !empty($in['dark']) ? 1 : 0;
            $fields['touch'] = !empty($in['touch']) ? 1 : 0;
            $conn = (string) ($in['conn'] ?? '');
            if (in_array($conn, ['slow-2g', '2g', '3g', '4g'], true)) {
                $fields['connection'] = $conn;
            }
            $load = (int) ($in['load'] ?? 0);
            if ($load > 0 && $load < 120000) {
                $fields['load_ms'] = $load;
            }
            // Client hints: versione reale di Windows/macOS/Android e modello del telefono
            $pv = (string) ($in['pv'] ?? '');
            $platforms = ['Windows' => 'Windows', 'macOS' => 'macOS', 'Android' => 'Android', 'ChromeOS' => 'Chrome OS'];
            $samePlatform = isset($platforms[$v['os']]) && strcasecmp((string) ($in['pf'] ?? ''), $platforms[$v['os']]) === 0;
            if ($samePlatform && preg_match('/^(\d+)(\.\d+)*$/', $pv, $m)) {
                $major = (int) $m[1];
                if ($v['os'] === 'Windows') {
                    $fields['os_ver'] = $major >= 13 ? '11' : ($major > 0 ? '10' : $v['os_ver']);
                } elseif ($major > 0) {
                    $fields['os_ver'] = (string) $major;
                }
            }
            $model = trim((string) ($in['model'] ?? ''));
            if ($model !== '' && strlen($model) <= 40 && preg_match('/^[\w .()+-]+$/u', $model)) {
                $fields['device_model'] = $model;
                $fields['device_brand'] = UserAgent::brandFromModel($model) ?? $v['device_brand'];
            }
        }
        if (isset($in['e'])) {
            $e = max(0, min(3600, (int) $in['e']));
            if ($e > (int) $v['engaged_s']) {
                $fields['engaged_s'] = $e;
            }
            $sc = max(0, min(100, (int) ($in['s'] ?? 0)));
            if ($sc > (int) $v['scroll_pct']) {
                $fields['scroll_pct'] = $sc;
            }
        }
        if ($fields) {
            db()->update('visits', $fields, 'id = :id', ['id' => (int) $v['id']]);
        }
    }

    public static function recordEvent(string $name, ?string $meta = null): void
    {
        try {
            if (!in_array($name, self::EVENTS, true) || self::shouldSkip()) {
                return;
            }
            db()->insert('stat_events', [
                'created_at' => now(),
                'event_date' => date('Y-m-d'),
                'name' => $name,
                'visitor' => self::visitorHash(),
                'meta' => $meta !== null ? substr(preg_replace('/[^\w.:-]/', '', $meta), 0, 100) : null,
            ]);
        } catch (\Throwable $e) {
            Log::error('Stats::recordEvent ' . $e->getMessage());
        }
    }

    public static function device(string $ua): string
    {
        $android = stripos($ua, 'android') !== false;
        if (preg_match('/ipad|tablet|kindle|silk|playbook/i', $ua) || ($android && stripos($ua, 'mobile') === false)) {
            return 'tablet';
        }
        if (preg_match('/mobi|iphone|ipod|android.*mobile|windows phone|blackberry|opera mini/i', $ua)) {
            return 'mobile';
        }
        return 'desktop';
    }

    private static function language(): string
    {
        $al = (string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '');
        $code = strtolower(substr(trim($al), 0, 2));
        return preg_match('/^[a-z]{2}$/', $code) ? $code : '--';
    }

    // ------------------------------------------------------------------
    // Interrogazioni per il pannello di amministrazione
    // ------------------------------------------------------------------

    /** @return array<string,int|float> */
    public static function summary(string $from, string $to): array
    {
        $db = db();
        $views = (int) $db->value('SELECT COUNT(*) FROM visits WHERE visit_date BETWEEN ? AND ?', [$from, $to]);
        $uniques = (int) $db->value(
            'SELECT COUNT(*) FROM (SELECT DISTINCT visit_date, visitor FROM visits WHERE visit_date BETWEEN ? AND ?) t',
            [$from, $to]
        );
        $editorVisitors = (int) $db->value(
            "SELECT COUNT(*) FROM (SELECT DISTINCT visit_date, visitor FROM visits WHERE route IN ('editor_new','editor_edit') AND visit_date BETWEEN ? AND ?) t",
            [$from, $to]
        );
        $fromDt = $from . ' 00:00:00';
        $toDt = $to . ' 23:59:59';
        $newUsers = (int) $db->value('SELECT COUNT(*) FROM users WHERE created_at BETWEEN ? AND ?', [$fromDt, $toDt]);
        $projectsUser = (int) $db->value('SELECT COUNT(*) FROM projects WHERE user_id IS NOT NULL AND created_at BETWEEN ? AND ?', [$fromDt, $toDt]);
        $projectsGuest = (int) $db->value('SELECT COUNT(*) FROM projects WHERE user_id IS NULL AND created_at BETWEEN ? AND ?', [$fromDt, $toDt]);
        $sqlExports = (int) $db->value(
            "SELECT COUNT(*) FROM stat_events WHERE name IN ('sql_copy','sql_download') AND event_date BETWEEN ? AND ?",
            [$from, $to]
        );
        return [
            'views' => $views,
            'uniques' => $uniques,
            'pages_per_visitor' => $uniques > 0 ? round($views / $uniques, 1) : 0,
            'editor_visitors' => $editorVisitors,
            'new_users' => $newUsers,
            'projects_user' => $projectsUser,
            'projects_guest' => $projectsGuest,
            'sql_exports' => $sqlExports,
        ];
    }

    /** @return array<int,array{date:string,views:int,uniques:int}> */
    public static function daily(string $from, string $to): array
    {
        $rows = db()->all(
            'SELECT visit_date AS d, COUNT(*) AS views, COUNT(DISTINCT visitor) AS uniques
             FROM visits WHERE visit_date BETWEEN ? AND ? GROUP BY visit_date ORDER BY visit_date',
            [$from, $to]
        );
        $byDate = [];
        foreach ($rows as $r) {
            $byDate[(string) $r['d']] = $r;
        }
        $out = [];
        for ($ts = strtotime($from); $ts <= strtotime($to); $ts = strtotime('+1 day', $ts)) {
            $d = date('Y-m-d', $ts);
            $out[] = [
                'date' => $d,
                'views' => (int) ($byDate[$d]['views'] ?? 0),
                'uniques' => (int) ($byDate[$d]['uniques'] ?? 0),
            ];
        }
        return $out;
    }

    /** @return array<int,array{label:string,value:int}> */
    public static function breakdown(string $column, string $from, string $to, int $limit = 10): array
    {
        $allowed = ['route', 'path', 'referrer', 'device', 'browser', 'os', 'lang', 'visit_hour', 'country', 'page_lang',
            'in_app', 'screen', 'connection', 'dpr', 'utm_source', 'utm_medium', 'utm_campaign', 'ref_page', 'timezone'];
        if (!in_array($column, $allowed, true)) {
            return [];
        }
        $count = $column === 'route' || $column === 'path' ? 'COUNT(*)' : 'COUNT(DISTINCT visit_date || visitor)';
        if (db()->driver() === 'mysql' && $count !== 'COUNT(*)') {
            $count = 'COUNT(DISTINCT visit_date, visitor)';
        }
        $where = in_array($column, ['route', 'path', 'device', 'browser', 'os', 'lang', 'visit_hour'], true) ? '' : " AND {$column} IS NOT NULL AND {$column} <> ''";
        $rows = db()->all(
            "SELECT {$column} AS label, {$count} AS value FROM visits
             WHERE visit_date BETWEEN ? AND ?{$where}
             GROUP BY {$column} ORDER BY value DESC LIMIT " . (int) $limit,
            [$from, $to]
        );
        return array_map(function ($r) {
            return ['label' => (string) $r['label'], 'value' => (int) $r['value']];
        }, $rows);
    }

    /** @return array<int,array{label:string,value:int}> */
    public static function hourly(string $from, string $to): array
    {
        $rows = db()->all(
            'SELECT visit_hour AS h, COUNT(*) AS value FROM visits WHERE visit_date BETWEEN ? AND ? GROUP BY visit_hour',
            [$from, $to]
        );
        $by = [];
        foreach ($rows as $r) {
            $by[(int) $r['h']] = (int) $r['value'];
        }
        $out = [];
        for ($h = 0; $h < 24; $h++) {
            $out[] = ['label' => sprintf('%02d', $h), 'value' => $by[$h] ?? 0];
        }
        return $out;
    }

    /** @return array<int,array{label:string,value:int}> */
    public static function events(string $from, string $to): array
    {
        $rows = db()->all(
            'SELECT name AS label, COUNT(*) AS value FROM stat_events WHERE event_date BETWEEN ? AND ? GROUP BY name ORDER BY value DESC',
            [$from, $to]
        );
        return array_map(function ($r) {
            return ['label' => (string) $r['label'], 'value' => (int) $r['value']];
        }, $rows);
    }

    private static function uniqueExpr(): string
    {
        return db()->driver() === 'mysql' ? 'COUNT(DISTINCT visit_date, visitor)' : 'COUNT(DISTINCT visit_date || visitor)';
    }

    /**
     * Raggruppa per due colonne e unisce le etichette in PHP (es. "Chrome 131").
     * @return array<int,array{label:string,value:int}>
     */
    public static function breakdown2(string $a, string $b, string $from, string $to, int $limit = 10): array
    {
        $allowed = ['browser' => 'browser_ver', 'os' => 'os_ver', 'device_brand' => 'device_model'];
        if (!isset($allowed[$a]) || $allowed[$a] !== $b) {
            return [];
        }
        $u = self::uniqueExpr();
        $where = $a === 'device_brand' ? ' AND (device_brand IS NOT NULL OR device_model IS NOT NULL)' : '';
        $rows = db()->all(
            "SELECT {$a} AS a, {$b} AS b, {$u} AS value FROM visits WHERE visit_date BETWEEN ? AND ?{$where}
             GROUP BY {$a}, {$b} ORDER BY value DESC LIMIT " . (int) $limit,
            [$from, $to]
        );
        return array_map(function ($r) {
            $label = trim((string) $r['a'] . ' ' . (string) $r['b']);
            return ['label' => $label !== '' ? $label : '—', 'value' => (int) $r['value']];
        }, $rows);
    }

    /** Pagine di ingresso (prima pagina del visitatore nel giorno) o di uscita (ultima) */
    public static function entryExit(string $from, string $to, bool $entry, int $limit = 8): array
    {
        $fn = $entry ? 'MIN' : 'MAX';
        $rows = db()->all(
            "SELECT v.route AS label, COUNT(*) AS value FROM visits v
             JOIN (SELECT {$fn}(id) AS id FROM visits WHERE visit_date BETWEEN ? AND ? GROUP BY visit_date, visitor) f ON f.id = v.id
             GROUP BY v.route ORDER BY value DESC LIMIT " . (int) $limit,
            [$from, $to]
        );
        return array_map(function ($r) {
            return ['label' => (string) $r['label'], 'value' => (int) $r['value']];
        }, $rows);
    }

    /** Larghezza della finestra raggruppata in fasce */
    public static function viewports(string $from, string $to): array
    {
        $rows = db()->all('SELECT viewport_w AS w FROM visits WHERE visit_date BETWEEN ? AND ? AND viewport_w IS NOT NULL', [$from, $to]);
        $bands = ['< 576' => 0, '576–991' => 0, '992–1439' => 0, '1440–1919' => 0, '≥ 1920' => 0];
        foreach ($rows as $r) {
            $w = (int) $r['w'];
            $k = $w < 576 ? '< 576' : ($w < 992 ? '576–991' : ($w < 1440 ? '992–1439' : ($w < 1920 ? '1440–1919' : '≥ 1920')));
            $bands[$k]++;
        }
        $out = [];
        foreach ($bands as $label => $value) {
            if ($value > 0) {
                $out[] = ['label' => $label . ' px', 'value' => $value];
            }
        }
        return $out;
    }

    /** Indicatori di qualità: caricamento, tempo attivo, scorrimento, rimbalzo, tema scuro, touch */
    public static function quality(string $from, string $to): array
    {
        $db = db();
        $median = function (array $values): ?float {
            if (!$values) {
                return null;
            }
            sort($values);
            $n = count($values);
            return $n % 2 ? (float) $values[intdiv($n, 2)] : ($values[$n / 2 - 1] + $values[$n / 2]) / 2;
        };
        $pct = function (array $values, float $p): ?float {
            if (!$values) {
                return null;
            }
            sort($values);
            return (float) $values[(int) floor((count($values) - 1) * $p)];
        };
        $load = array_map('intval', array_column($db->all('SELECT load_ms FROM visits WHERE visit_date BETWEEN ? AND ? AND load_ms IS NOT NULL ORDER BY id DESC LIMIT 20000', [$from, $to]), 'load_ms'));
        $eng = array_map('intval', array_column($db->all('SELECT engaged_s FROM visits WHERE visit_date BETWEEN ? AND ? AND engaged_s IS NOT NULL ORDER BY id DESC LIMIT 20000', [$from, $to]), 'engaged_s'));
        $scroll = $db->value('SELECT AVG(scroll_pct) FROM visits WHERE visit_date BETWEEN ? AND ? AND scroll_pct IS NOT NULL', [$from, $to]);
        $flags = $db->one('SELECT AVG(dark) AS dark, AVG(touch) AS touch, COUNT(screen) AS measured FROM visits WHERE visit_date BETWEEN ? AND ? AND screen IS NOT NULL', [$from, $to]);
        $sessions = (int) $db->value('SELECT COUNT(*) FROM (SELECT 1 FROM visits WHERE visit_date BETWEEN ? AND ? GROUP BY visit_date, visitor) t', [$from, $to]);
        $single = (int) $db->value('SELECT COUNT(*) FROM (SELECT 1 FROM visits WHERE visit_date BETWEEN ? AND ? GROUP BY visit_date, visitor HAVING COUNT(*) = 1) t', [$from, $to]);
        $registered = (int) $db->value('SELECT COUNT(DISTINCT user_id) FROM visits WHERE visit_date BETWEEN ? AND ? AND user_id IS NOT NULL', [$from, $to]);
        return [
            'load_median' => $median($load),
            'load_p75' => $pct($load, 0.75),
            'engaged_median' => $median($eng),
            'scroll_avg' => $scroll !== null ? round((float) $scroll) : null,
            'bounce' => $sessions > 0 ? round($single / $sessions * 100) : null,
            'dark' => $flags && $flags['measured'] ? round((float) $flags['dark'] * 100) : null,
            'touch' => $flags && $flags['measured'] ? round((float) $flags['touch'] * 100) : null,
            'registered_active' => $registered,
        ];
    }

    /** Tempo attivo mediano per pagina */
    public static function engagementByPage(string $from, string $to, int $limit = 8): array
    {
        $rows = db()->all('SELECT route, engaged_s FROM visits WHERE visit_date BETWEEN ? AND ? AND engaged_s IS NOT NULL ORDER BY id DESC LIMIT 30000', [$from, $to]);
        $by = [];
        foreach ($rows as $r) {
            $by[(string) $r['route']][] = (int) $r['engaged_s'];
        }
        $out = [];
        foreach ($by as $route => $vals) {
            sort($vals);
            $n = count($vals);
            $out[] = ['label' => $route, 'value' => (int) ($n % 2 ? $vals[intdiv($n, 2)] : ($vals[$n / 2 - 1] + $vals[$n / 2]) / 2), 'n' => $n];
        }
        usort($out, function ($a, $b) {
            return $b['n'] <=> $a['n'];
        });
        return array_slice($out, 0, $limit);
    }

    /** @return array{categories:array,bots:array,total:int} */
    public static function bots(string $from, string $to): array
    {
        $db = db();
        $cats = $db->all('SELECT category AS label, COUNT(*) AS value FROM bot_hits WHERE visit_date BETWEEN ? AND ? GROUP BY category ORDER BY value DESC', [$from, $to]);
        $bots = $db->all('SELECT bot AS label, category, COUNT(*) AS value, MAX(created_at) AS last_seen FROM bot_hits WHERE visit_date BETWEEN ? AND ? GROUP BY bot, category ORDER BY value DESC LIMIT 20', [$from, $to]);
        $total = (int) $db->value('SELECT COUNT(*) FROM bot_hits WHERE visit_date BETWEEN ? AND ?', [$from, $to]);
        return [
            'categories' => array_map(function ($r) { return ['label' => (string) $r['label'], 'value' => (int) $r['value']]; }, $cats),
            'bots' => $bots,
            'total' => $total,
        ];
    }

    public static function liveVisitors(int $minutes = 5): int
    {
        return (int) db()->value(
            'SELECT COUNT(DISTINCT visitor) FROM visits WHERE created_at >= ?',
            [date('Y-m-d H:i:s', time() - $minutes * 60)]
        );
    }

    /** @return array<string,int> */
    public static function totals(): array
    {
        $db = db();
        $now = now();
        return [
            'users' => (int) $db->value('SELECT COUNT(*) FROM users'),
            'projects' => (int) $db->value('SELECT COUNT(*) FROM projects WHERE user_id IS NOT NULL'),
            'guest_projects' => (int) $db->value('SELECT COUNT(*) FROM projects WHERE user_id IS NULL AND (expires_at IS NULL OR expires_at > ?)', [$now]),
            'shared_views' => (int) $db->value('SELECT COALESCE(SUM(views),0) FROM projects'),
        ];
    }
}
