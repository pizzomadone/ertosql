<?php
declare(strict_types=1);

namespace App;

/**
 * Statistiche delle visite senza cookie: ogni visitatore è identificato da
 * un'impronta (IP + browser + sale giornaliero) che cambia ogni giorno e non
 * permette di risalire all'indirizzo IP. L'IP non viene mai salvato.
 *
 * Le pagine viste dallo stesso visitatore senza pause lunghe formano una
 * visita (colonna session). Se è già venuto in altri giorni lo dice il suo
 * browser, che ricorda solo le date delle visite (ertosql_seen, vedi
 * beacon.js): il server riceve "torna dopo N giorni, è la visita numero M",
 * mai un identificativo che colleghi le visite di giorni diversi.
 * Bot e crawler sono solo contatori giornalieri.
 */
final class Stats
{
    /** Eventi riconosciuti dal client (gli altri vengono scartati) */
    public const EVENTS = [
        'sql_copy', 'sql_download', 'export_png', 'export_svg', 'export_json',
        'import_json', 'project_saved', 'project_shared', 'example_opened', 'notation_switch',
        'import_sql', 'format_copy', 'format_download', 'sqlpage_submit', 'embed_copy',
    ];

    /** Eventi registrati dal server (non accettati dal browser) */
    public const SERVER_EVENTS = ['signup'];

    /** Azioni che dicono che il sito è servito davvero (per la "qualità" delle visite) */
    public const KEY_EVENTS = [
        'sql_copy', 'sql_download', 'export_png', 'export_svg', 'export_json', 'project_saved', 'project_shared',
        'import_sql', 'format_copy', 'format_download', 'embed_copy', 'signup',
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

    /**
     * Pagine viste e azioni registrate da questo browser nella sessione corrente:
     * se poi entra un amministratore, si sa esattamente cosa togliere.
     * @param string|int $item
     */
    private static function remember(string $list, $item): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }
        $items = (array) ($_SESSION[$list] ?? []);
        $items[] = $item;
        $_SESSION[$list] = array_slice($items, -300);
    }

    /**
     * Un amministratore non va mai contato. Appena entra:
     *  - il suo browser riceve il cookie di esclusione (ertosql_nostats), così
     *    non viene contato nemmeno dopo l'uscita dall'account;
     *  - le pagine e le azioni registrate da questo browser prima dell'accesso
     *    vengono tolte dalle statistiche.
     */
    public static function excludeAdminBrowser(): void
    {
        try {
            if (!config('stats.exclude_admins', true) || !is_admin() || !App::get()->hasDb()) {
                return;
            }
            $today = date('Y-m-d');
            if (!self::optedOut() || ($_SESSION['_stats_admin'] ?? '') !== $today) {
                // rinnovato una volta al giorno: resta valido finché l'amministratore usa il sito
                Session::setCookie(self::OPT_OUT_COOKIE, '1', time() + 365 * 86400);
                $_SESSION['_stats_admin'] = $today;
            }
            $tokens = array_values(array_filter((array) ($_SESSION['_stats_views'] ?? []), function ($t) {
                return is_string($t) && preg_match('/^[a-f0-9]{16}$/', $t);
            }));
            $eventIds = array_values(array_filter(array_map('intval', (array) ($_SESSION['_stats_events'] ?? []))));
            unset($_SESSION['_stats_views'], $_SESSION['_stats_events']);
            if (!$tokens && !$eventIds) {
                return;
            }
            $visitIds = [];
            foreach (array_chunk($tokens, 100) as $chunk) {
                $in = implode(',', array_fill(0, count($chunk), '?'));
                foreach (db()->all("SELECT id FROM visits WHERE view_token IN ($in)", $chunk) as $r) {
                    $visitIds[] = (int) $r['id'];
                }
            }
            self::deleteRecorded($visitIds, $eventIds);
        } catch (\Throwable $e) {
            Log::error('Stats::excludeAdminBrowser ' . $e->getMessage());
        }
    }

    /**
     * Toglie una visita (tutte le sue pagine e azioni) dalle statistiche.
     * @return int pagine viste cancellate
     */
    public static function deleteSession(string $day, string $key): int
    {
        $db = db();
        $where = 'visit_date = ? AND (session = ? OR (session IS NULL AND visitor = ?))';
        $params = [$day, $key, $key];
        $visitIds = array_map('intval', array_column($db->all("SELECT id FROM visits WHERE $where", $params), 'id'));
        $eventIds = array_map('intval', array_column($db->all("SELECT id FROM stats_events WHERE $where", $params), 'id'));
        self::deleteRecorded($visitIds, $eventIds);
        return count($visitIds);
    }

    /**
     * Cancella pagine viste e azioni e corregge i totali: contatori delle azioni
     * e riassunti dei giorni già chiusi.
     * @param int[] $visitIds
     * @param int[] $eventIds
     */
    private static function deleteRecorded(array $visitIds, array $eventIds): void
    {
        if (!$visitIds && !$eventIds) {
            return;
        }
        $db = db();
        $days = [];
        foreach (array_chunk($eventIds, 200) as $chunk) {
            $in = implode(',', array_fill(0, count($chunk), '?'));
            foreach ($db->all("SELECT visit_date, name, COUNT(*) AS n FROM stats_events WHERE id IN ($in) GROUP BY visit_date, name", $chunk) as $r) {
                $n = (int) $r['n'];
                $db->run("UPDATE stats_daily SET views = CASE WHEN views > ? THEN views - ? ELSE 0 END WHERE day = ? AND dim = 'event' AND value = ?",
                    [$n, $n, (string) $r['visit_date'], (string) $r['name']]);
                $days[(string) $r['visit_date']] = true;
            }
            $db->run("DELETE FROM stats_events WHERE id IN ($in)", $chunk);
        }
        foreach (array_chunk($visitIds, 200) as $chunk) {
            $in = implode(',', array_fill(0, count($chunk), '?'));
            foreach ($db->all("SELECT DISTINCT visit_date FROM visits WHERE id IN ($in)", $chunk) as $r) {
                $days[(string) $r['visit_date']] = true;
            }
            $db->run("DELETE FROM visits WHERE id IN ($in)", $chunk);
        }
        foreach (array_keys($days) as $day) {
            StatsRollup::refreshDay($day);
        }
        StatsSessions::clearCache();
    }

    /**
     * Un diagramma incorporato è stato mostrato: si conta solo il sito che lo
     * ospita (dal Referer), nessun dato sul visitatore.
     * @return string|null il sito che ospita il diagramma, se noto
     */
    public static function recordEmbed(): ?string
    {
        $ref = (string) ($_SERVER['HTTP_REFERER'] ?? '');
        $host = self::bareHost((string) parse_url($ref, PHP_URL_HOST));
        $host = $host !== '' ? substr($host, 0, 191) : null;
        try {
            if (!config('stats.enabled', true) || !App::get()->hasDb() || self::optedOut()) {
                return $host;
            }
            $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
            if ($ua === '' || self::isBot($ua)) {
                return $host;
            }
            if ($host !== null && self::isOwnHost($host)) {
                return $host; // anteprima aperta dal nostro sito
            }
            StatsRollup::increment('embed', $host ?? '-');
        } catch (\Throwable $e) {
            Log::error('Stats::recordEmbed ' . $e->getMessage());
        }
        return $host;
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
            $today = date('Y-m-d');
            $last = db()->one('SELECT COUNT(*) AS n, MAX(id) AS last_id FROM visits WHERE visit_date = ? AND visitor = ?', [$today, $visitor]) ?: [];
            $cap = (int) config('stats.max_views_per_visitor', 300);
            if ($cap > 0 && (int) ($last['n'] ?? 0) >= $cap) {
                return;
            }
            // Stessa visita se l'ultima pagina è stata vista da poco, altrimenti ne inizia una nuova
            $session = null;
            if ((int) ($last['n'] ?? 0) > 0) {
                $prev = db()->one('SELECT created_at, session FROM visits WHERE id = ?', [(int) $last['last_id']]);
                $gap = max(5, (int) config('stats.session_gap_minutes', 30)) * 60;
                if ($prev && !empty($prev['session']) && strtotime((string) $prev['created_at']) >= time() - $gap) {
                    $session = (string) $prev['session'];
                }
            }
            if ($session === null) {
                $session = bin2hex(random_bytes(8));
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
                'session' => $session,
            ]);
            self::$viewToken = $token;
            self::remember('_stats_views', $token);
        } catch (\Throwable $e) {
            Log::error('Stats::recordVisit ' . $e->getMessage());
        }
    }

    /** Paese probabile del visitatore (dagli header del server o dalla lingua del browser), o null */
    public static function guessCountry(): ?string
    {
        return self::countryFromRequest()[0];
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
        $host = self::bareHost((string) parse_url($ref, PHP_URL_HOST));
        // navigazione interna (anche tra www.dominio e dominio): non è una provenienza
        if ($host === '' || self::isOwnHost($host)) {
            return ['host' => null, 'page' => null];
        }
        $path = (string) parse_url($ref, PHP_URL_PATH);
        $page = $path !== '' && $path !== '/' ? $host . $path : null;
        return ['host' => substr($host, 0, 191), 'page' => $page !== null ? substr($page, 0, 191) : null];
    }

    /** Nome del sito in minuscolo, senza "www." iniziale né punto finale */
    public static function bareHost(string $host): string
    {
        $host = rtrim(strtolower(trim($host)), '.');
        return strpos($host, 'www.') === 0 ? substr($host, 4) : $host;
    }

    /** I nomi con cui risponde questo sito (dall'indirizzo richiesto e da app_url), senza "www." */
    public static function ownHosts(): array
    {
        $hosts = [
            self::bareHost(explode(':', (string) ($_SERVER['HTTP_HOST'] ?? ''))[0]),
            self::bareHost((string) parse_url((string) config('app_url', ''), PHP_URL_HOST)),
        ];
        return array_values(array_unique(array_filter($hosts, function (string $h): bool {
            return $h !== '' && $h !== 'localhost';
        })));
    }

    public static function isOwnHost(string $host): bool
    {
        $host = self::bareHost($host);
        if ($host === '') {
            return false;
        }
        $own = self::bareHost(explode(':', (string) ($_SERVER['HTTP_HOST'] ?? ''))[0]);
        return $host === $own || in_array($host, self::ownHosts(), true);
    }

    /**
     * Toglie dalle statistiche già salvate le "provenienze" dal sito stesso,
     * registrate prima della correzione (navigazione tra www.dominio e dominio).
     * Si esegue una volta sola. @return int visite corrette
     */
    public static function forgetSelfReferrals(): int
    {
        $db = db();
        if (Settings::get($db, 'stats_selfref_fixed') !== null) {
            return 0;
        }
        $own = self::ownHosts();
        if (!$own) {
            return 0; // senza app_url, da riga di comando non si sa il nome del sito: si riprova dal web
        }
        $in = implode(',', array_fill(0, count($own), '?'));
        $days = array_column($db->all("SELECT DISTINCT visit_date AS d FROM visits WHERE referrer IN ($in)", $own), 'd');
        $fixed = $db->run("UPDATE visits SET referrer = NULL, ref_page = NULL WHERE referrer IN ($in)", $own)->rowCount();
        // giorni già riassunti: si ricalcolano dalle visite corrette
        foreach ($days as $day) {
            StatsRollup::refreshDay((string) $day);
        }
        // giorni più vecchi, di cui restano solo i totali: via le voci del sito stesso
        $like = implode(' OR ', array_fill(0, count($own), 'value LIKE ?'));
        $db->run("DELETE FROM stats_daily WHERE dim = 'referrer' AND value IN ($in)", $own);
        $db->run("DELETE FROM stats_daily WHERE dim = 'ref_page' AND ($like)", array_map(function (string $h): string {
            return $h . '/%';
        }, $own));
        Settings::set($db, 'stats_selfref_fixed', now());
        return $fixed;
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
        $v = db()->one('SELECT id, created_at, country_src, os, os_ver, device_brand, device_model, screen, engaged_s, scroll_pct, visit_n FROM visits WHERE view_token = ?', [$token]);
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
            // Visite precedenti, come le ricorda il browser: numero della visita, giorni
            // dall'ultima, giorni dalla prima e sito da cui era arrivato la prima volta
            if (isset($in['rn']) && $v['visit_n'] === null) {
                $visitN = (int) $in['rn'];
                if ($visitN >= 1 && $visitN <= 100000) {
                    $fields['visit_n'] = $visitN;
                    $gap = (int) ($in['rg'] ?? 0);
                    if ($gap >= 1 && $gap <= 1000) {
                        $fields['ret_gap'] = $gap;
                    }
                    $age = (int) ($in['fa'] ?? -1);
                    if ($age >= 0 && $age <= 1000) {
                        $fields['first_age'] = $age;
                    }
                    $fs = strtolower(trim((string) ($in['fs'] ?? '')));
                    if ($fs === '-' || preg_match('/^[a-z0-9]([a-z0-9.-]{0,98}[a-z0-9])?$/', $fs)) {
                        $fields['first_src'] = $fs;
                    }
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

    /**
     * Evento dell'editor (dal browser) o del server (registrazione): un contatore
     * giornaliero e, per stats.raw_days giorni, una riga collegata alla visita.
     */
    public static function recordEvent(string $name, ?string $meta = null, bool $fromServer = false): void
    {
        try {
            $allowed = $fromServer ? array_merge(self::EVENTS, self::SERVER_EVENTS) : self::EVENTS;
            if (!in_array($name, $allowed, true) || self::shouldSkip()) {
                return;
            }
            StatsRollup::increment('event', $name);
            $visitor = self::visitorHash();
            $today = date('Y-m-d');
            $session = db()->value('SELECT session FROM visits WHERE visit_date = ? AND visitor = ? ORDER BY id DESC LIMIT 1', [$today, $visitor]);
            $meta = $meta !== null ? mb_substr((string) preg_replace('/[^\w .:\/+-]/u', '', $meta), 0, 60) : null;
            $id = db()->insert('stats_events', [
                'created_at' => now(),
                'visit_date' => $today,
                'visitor' => $visitor,
                'session' => $session ? (string) $session : null,
                'name' => $name,
                'meta' => $meta !== '' ? $meta : null,
            ]);
            self::remember('_stats_events', $id);
        } catch (\Throwable $e) {
            Log::error('Stats::recordEvent ' . $e->getMessage());
        }
    }

    /**
     * Canale di provenienza di una visita: diretto, motori di ricerca,
     * assistenti AI, social, scuola e università, email, campagne...
     */
    public static function channel(?string $host, ?string $utmSource = null, ?string $utmMedium = null, ?string $inApp = null): string
    {
        $medium = strtolower(trim((string) $utmMedium));
        if ($medium !== '') {
            if (preg_match('/^(cpc|ppc|paid|paid[-_ ]?search|paid[-_ ]?social|display|ads?|banner|cpm|cpv|sponsored)$/', $medium)) {
                return 'ads';
            }
            if (preg_match('/^(e-?mail|newsletter|mailing)$/', $medium)) {
                return 'email';
            }
            if (preg_match('/^(social|social[-_ ]?media|sm)$/', $medium)) {
                return 'social';
            }
        }
        $h = strtolower(trim((string) $host));
        if ($h === '') {
            if (trim((string) $utmSource) !== '') {
                return 'campaign';
            }
            if ($inApp === 'Google App') {
                return 'search';
            }
            if ($inApp !== null && $inApp !== '' && !in_array($inApp, ['WebView Android', 'Microsoft Teams'], true)) {
                return 'social';
            }
            return 'direct';
        }
        $is = function (array $domains) use ($h): bool {
            foreach ($domains as $d) {
                if ($h === $d || substr($h, -strlen($d) - 1) === '.' . $d) {
                    return true;
                }
            }
            return false;
        };
        if ($is(['mail.google.com', 'com.google.android.gm', 'outlook.live.com', 'outlook.office.com', 'outlook.office365.com',
            'mail.yahoo.com', 'mail.proton.me', 'mail.aol.com', 'mail.libero.it', 'email.virgilio.it', 'webmail.aruba.it', 'mail.tiscali.it'])
            || preg_match('/^(web)?mail\./', $h)) {
            return 'email';
        }
        if ($is(['chatgpt.com', 'chat.openai.com', 'openai.com', 'perplexity.ai', 'gemini.google.com', 'bard.google.com',
            'copilot.microsoft.com', 'claude.ai', 'poe.com', 'you.com', 'phind.com', 'mistral.ai', 'deepseek.com', 'grok.com',
            'meta.ai', 'kimi.com', 'qwen.ai', 'duck.ai', 'chat.deepseek.com', 'com.openai.chatgpt'])) {
            return 'ai';
        }
        if ($is(['classroom.google.com', 'instructure.com', 'schoology.com', 'blackboard.com', 'edmodo.com', 'weschool.com',
            'padlet.com', 'spaggiari.eu', 'portaleargo.it', 'axioscloud.it', 'madisoft.it', 'istruzione.it', 'khanacademy.org',
            'coursera.org', 'udemy.com', 'edx.org'])
            || preg_match('/(^|\.)(edu|ac|sch|k12)\.[a-z]{2,3}$|\.edu$|moodle|scuola|school|liceo|istituto|universit|(^|\.)(uni[a-z]{2,6}[0-9]?|poli[a-z]{2,4})\.it$/', $h)) {
            return 'education';
        }
        if ($is(['com.google.android.googlequicksearchbox', 'bing.com', 'duckduckgo.com', 'yahoo.com', 'search.yahoo.com', 'yandex.ru',
            'yandex.com', 'ya.ru', 'baidu.com', 'ecosia.org', 'qwant.com', 'startpage.com', 'search.brave.com', 'naver.com', 'seznam.cz',
            'sogou.com', 'so.com', 'ask.com', 'mojeek.com', 'kagi.com', 'yep.com', 'petalsearch.com', 'search.aol.com', 'virgilio.it'])
            || preg_match('/^((www|news|images|scholar)\.)?google\.[a-z]{2,3}(\.[a-z]{2})?$/', $h) || preg_match('/(^|\.)yahoo\.[a-z.]+$/', $h)) {
            return 'search';
        }
        if ($is(['facebook.com', 'fb.com', 'instagram.com', 't.co', 'twitter.com', 'x.com', 'linkedin.com', 'lnkd.in', 'reddit.com',
            'youtube.com', 'youtu.be', 'tiktok.com', 'whatsapp.com', 'wa.me', 'telegram.org', 't.me', 'threads.net', 'bsky.app',
            'discord.com', 'snapchat.com', 'quora.com', 'news.ycombinator.com', 'vk.com', 'tumblr.com', 'medium.com', 'dev.to',
            'mastodon.social', 'com.instagram.android', 'com.facebook.katana', 'com.linkedin.android', 'org.telegram.messenger'])
            || preg_match('/(^|\.)pinterest\.[a-z.]+$/', $h)) {
            return 'social';
        }
        if (trim((string) $utmSource) !== '') {
            return 'campaign';
        }
        return 'referral';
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
