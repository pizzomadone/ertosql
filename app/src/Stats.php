<?php
declare(strict_types=1);

namespace App;

/**
 * Statistiche delle visite senza cookie: ogni visitatore è identificato da
 * un'impronta (IP + browser + sale giornaliero) che cambia ogni giorno e non
 * permette di risalire all'indirizzo IP. Bot e crawler vengono ignorati.
 */
final class Stats
{
    private const BOT_PATTERN = '/bot|crawl|spider|slurp|mediapartners|facebookexternalhit|embedly|quora link|whatsapp|telegram|preview|monitor|uptime|pingdom|curl|wget|python|java\/|go-http|okhttp|headless|lighthouse|phantom|scrapy|httpclient|feedfetcher|validator|semrush|ahrefs|mj12|dotbot|petalbot|yandex|bingpreview|axios|node-fetch|libwww|apache-httpclient/i';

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
        return $ua === '' || (bool) preg_match(self::BOT_PATTERN, $ua);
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

    public static function recordVisit(string $routeName, string $path): void
    {
        try {
            if (self::shouldSkip()) {
                return;
            }
            $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
            $route = App::get()->route;
            $pattern = (string) ($route['pattern'] ?? $path);
            db()->insert('visits', [
                'created_at' => now(),
                'visit_date' => date('Y-m-d'),
                'visit_hour' => (int) date('G'),
                'route' => substr($routeName !== '' ? $routeName : 'other', 0, 40),
                'path' => substr($pattern, 0, 191),
                'visitor' => self::visitorHash(),
                'referrer' => self::referrerHost(),
                'device' => self::device($ua),
                'browser' => self::browser($ua),
                'os' => self::os($ua),
                'lang' => self::language(),
                'user_id' => Auth::id(),
            ]);
        } catch (\Throwable $e) {
            Log::error('Stats::recordVisit ' . $e->getMessage());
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

    private static function referrerHost(): ?string
    {
        $ref = (string) ($_SERVER['HTTP_REFERER'] ?? '');
        if ($ref === '') {
            return null;
        }
        $host = strtolower((string) parse_url($ref, PHP_URL_HOST));
        $own = strtolower(explode(':', (string) ($_SERVER['HTTP_HOST'] ?? ''))[0]);
        if ($host === '' || $host === $own) {
            return null;
        }
        if (strpos($host, 'www.') === 0) {
            $host = substr($host, 4);
        }
        return substr($host, 0, 191);
    }

    public static function device(string $ua): string
    {
        if (preg_match('/ipad|tablet|kindle|silk|playbook|(android(?!.*mobile))/i', $ua)) {
            return 'tablet';
        }
        if (preg_match('/mobi|iphone|ipod|android.*mobile|windows phone|blackberry|opera mini/i', $ua)) {
            return 'mobile';
        }
        return 'desktop';
    }

    public static function browser(string $ua): string
    {
        $map = [
            '/edg(e|a|ios)?\//i' => 'Edge',
            '/opr\/|opera/i' => 'Opera',
            '/samsungbrowser/i' => 'Samsung Internet',
            '/yabrowser/i' => 'Yandex',
            '/firefox|fxios/i' => 'Firefox',
            '/chrome|crios|chromium/i' => 'Chrome',
            '/safari/i' => 'Safari',
            '/msie|trident/i' => 'Internet Explorer',
        ];
        foreach ($map as $re => $name) {
            if (preg_match($re, $ua)) {
                return $name;
            }
        }
        return 'Altro';
    }

    public static function os(string $ua): string
    {
        $map = [
            '/windows/i' => 'Windows',
            '/iphone|ipad|ipod/i' => 'iOS',
            '/mac os x|macintosh/i' => 'macOS',
            '/android/i' => 'Android',
            '/cros/i' => 'ChromeOS',
            '/linux/i' => 'Linux',
        ];
        foreach ($map as $re => $name) {
            if (preg_match($re, $ua)) {
                return $name;
            }
        }
        return 'Altro';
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
        $allowed = ['route', 'path', 'referrer', 'device', 'browser', 'os', 'lang', 'visit_hour'];
        if (!in_array($column, $allowed, true)) {
            return [];
        }
        $count = $column === 'route' || $column === 'path' ? 'COUNT(*)' : 'COUNT(DISTINCT visit_date || visitor)';
        if (db()->driver() === 'mysql' && $count !== 'COUNT(*)') {
            $count = 'COUNT(DISTINCT visit_date, visitor)';
        }
        $where = $column === 'referrer' ? ' AND referrer IS NOT NULL' : '';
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
