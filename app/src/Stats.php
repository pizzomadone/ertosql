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
        'import_sql', 'format_copy', 'format_download', 'sqlpage_submit',
    ];

    /** @var string|null */
    private static $salt;

    /** Cookie impostato da chi chiede di non essere contato (pagina Cookie policy) */
    public const OPT_OUT_COOKIE = 'ertosql_nostats';

    public static function optedOut(): bool
    {
        return ($_COOKIE[self::OPT_OUT_COOKIE] ?? '') === '1';
    }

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
        if (!self::enabled() || self::optedOut()) {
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
            // Chi ha chiesto di essere escluso non viene registrato (i bot si contano comunque)
            if (self::optedOut() && UserAgent::bot($ua) === null) {
                return;
            }
            $route = App::get()->route;
            $pattern = (string) ($route['pattern'] ?? $path);

            // Bot e crawler: solo un contatore al giorno per bot, nessuna riga per richiesta
            $bot = UserAgent::bot($ua);
            if ($bot !== null) {
                StatsRollup::increment('bot', $bot['name']);
                StatsRollup::increment('botcat', $bot['category']);
                return;
            }
            if (config('stats.exclude_admins', true) && is_admin()) {
                return;
            }
            // Un singolo visitore che apre migliaia di pagine (script, ricarica continua)
            // non deve riempire il database: oltre la soglia giornaliera non si registra più
            $visitor = self::visitorHash();
            $cap = (int) config('stats.max_views_per_visitor', 300);
            if ($cap > 0 && (int) db()->value('SELECT COUNT(*) FROM visits WHERE visit_date = ? AND visitor = ?', [date('Y-m-d'), $visitor]) >= $cap) {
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
                'visitor' => $visitor,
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
            StatsRollup::increment('event', $name);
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
    // Dati in tempo reale per il pannello (il resto è in StatsReport)
    // ------------------------------------------------------------------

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
