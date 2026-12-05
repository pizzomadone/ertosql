<?php
declare(strict_types=1);

namespace App;

use Throwable;

/**
 * Contenitore principale dell'applicazione: configurazione, database,
 * sessione, lingua, routing.
 */
final class App
{
    /** @var App|null */
    private static $instance;

    /** @var array<string,mixed> */
    private $config = [];
    /** @var bool */
    public $installed = false;
    /** @var Database|null */
    private $db;
    /** @var string percorso base dell'app (es. '' oppure '/ertosql') */
    public $basePath = '';
    /** @var string percorso richiesto, relativo al basePath (es. '/editor') */
    public $path = '/';
    /** @var string */
    public $method = 'GET';
    /** @var array<string,mixed>|null rotta corrente */
    public $route;
    /** @var string|null lingua indicata nell'URL (/it/..., /es/...), null per la lingua predefinita */
    public $urlLang;
    /** @var string percorso così come richiesto (dopo il basePath), per correggere le varianti */
    public $rawPath = '/';
    /** @var bool l'URL inizia con il codice della lingua predefinita (/en/...) */
    public $defaultLangPrefix = false;
    /**
     * Indirizzi della pagina nelle altre lingue, quando cambiano da una lingua all'altra
     * (articoli: lingua → percorso, solo le traduzioni che esistono). null = stesso percorso.
     * @var array<string,string>|null
     */
    public $alternates;
    /** @var string dove porta il menu delle lingue se la pagina non esiste in quella lingua */
    public $alternatesFallback = '/';

    public static function get(): App
    {
        if (!self::$instance) {
            throw new \RuntimeException('App non inizializzata');
        }
        return self::$instance;
    }

    public static function boot(): App
    {
        $app = new self();
        self::$instance = $app;

        $configFile = ERTOSQL_ROOT . '/config/config.php';
        $defaults = require ERTOSQL_ROOT . '/config/defaults.php';
        if (is_file($configFile)) {
            $user = require $configFile;
            $app->config = self::merge($defaults, is_array($user) ? $user : []);
            $app->installed = true;
        } else {
            $app->config = $defaults;
        }

        date_default_timezone_set((string) $app->config('timezone', 'Europe/Rome'));
        mb_internal_encoding('UTF-8');

        $app->registerErrorHandlers();

        if (PHP_SAPI !== 'cli') {
            $app->resolveRequest();
            Session::start($app->isHttps());
        }

        I18n::init($app);

        if ($app->installed) {
            $app->db = Database::connect($app->config('db'));
            Migrator::ensure($app->db);
            if (PHP_SAPI !== 'cli') {
                Auth::init();
                Stats::excludeAdminBrowser();
            }
            Maintenance::maybeRun($app->db);
        }

        return $app;
    }

    /**
     * @param array<string,mixed> $base
     * @param array<string,mixed> $over
     * @return array<string,mixed>
     */
    private static function merge(array $base, array $over): array
    {
        foreach ($over as $k => $v) {
            if ($k !== 'languages' && is_array($v) && isset($base[$k]) && is_array($base[$k]) && array_keys($v) !== range(0, count($v) - 1)) {
                $base[$k] = self::merge($base[$k], $v);
            } else {
                $base[$k] = $v;
            }
        }
        return $base;
    }

    /**
     * Legge un valore di configurazione con notazione puntata ('db.driver').
     * @param mixed $default
     * @return mixed
     */
    public function config(string $key, $default = null)
    {
        $node = $this->config;
        foreach (explode('.', $key) as $part) {
            if (!is_array($node) || !array_key_exists($part, $node)) {
                return $default;
            }
            $node = $node[$part];
        }
        return $node;
    }

    public function db(): Database
    {
        if (!$this->db) {
            throw new \RuntimeException('Database non configurato');
        }
        return $this->db;
    }

    public function hasDb(): bool
    {
        return $this->db !== null;
    }

    public function isHttps(): bool
    {
        if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
            return true;
        }
        if (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https'
            || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_SSL'] ?? '')) === 'on'
            || strpos((string) ($_SERVER['HTTP_CF_VISITOR'] ?? ''), '"https"') !== false) {
            return true;
        }
        return (int) ($_SERVER['SERVER_PORT'] ?? 80) === 443;
    }

    /** URL assoluto della radice del sito, senza slash finale. */
    public function baseUrl(): string
    {
        $configured = rtrim((string) $this->config('app_url', ''), '/');
        if ($configured !== '') {
            return $configured;
        }
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return ($this->isHttps() ? 'https' : 'http') . '://' . $host . $this->basePath;
    }

    private function resolveRequest(): void
    {
        $this->method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $uriPath = rawurldecode((string) parse_url($uri, PHP_URL_PATH));

        $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
        // Con alcuni server SCRIPT_NAME coincide con l'URL richiesto (es. /thumb/1.svg):
        // in quel caso non indica la cartella dell'applicazione.
        $scriptDir = basename($script) === 'index.php' ? rtrim(dirname($script), '/') : '';
        if ($scriptDir !== '' && strpos($uriPath, $scriptDir) !== 0 && substr($scriptDir, -7) === '/public') {
            // Document root sulla cartella del repository: /public non compare negli URL
            $scriptDir = substr($scriptDir, 0, -7);
        }
        if ($scriptDir !== '' && strpos($uriPath, $scriptDir) === 0) {
            $uriPath = substr($uriPath, strlen($scriptDir));
        }
        $this->basePath = $scriptDir;
        $this->rawPath = $uriPath === '' ? '/' : $uriPath;
        if (strpos($uriPath, '/index.php') === 0) {
            $uriPath = substr($uriPath, 10);
        }
        $path = '/' . trim($uriPath, '/');

        // Prefisso di lingua: /it/editor → lingua "it", percorso "/editor"
        if (preg_match('#^/([a-z]{2})(/.*)?$#', $path, $m)) {
            $code = $m[1];
            $languages = (array) $this->config('languages', []);
            if (isset($languages[$code]) && is_file(ERTOSQL_ROOT . '/lang/' . $code . '.php')) {
                if ($code === (string) $this->config('default_lang', 'en')) {
                    $this->defaultLangPrefix = true;
                } else {
                    $this->urlLang = $code;
                }
                $path = isset($m[2]) && $m[2] !== '' ? $m[2] : '/';
            }
        }
        $this->path = $path;
    }

    public function handle(): void
    {
        $router = new Router();
        require ERTOSQL_ROOT . '/app/routes.php';

        if (!$this->installed && strpos($this->path, '/install') !== 0) {
            redirect('/install');
        }

        $this->sendSecurityHeaders();

        $match = $router->match($this->method, $this->path);
        if (in_array($this->method, ['GET', 'HEAD'], true) && PHP_SAPI !== 'cli') {
            $this->canonicalRedirect($match !== null);
        }
        if ($match !== null && in_array($this->method, ['GET', 'HEAD'], true) && !empty($match['route']['track'])) {
            // auto_lang = false: l'indirizzo dipende dalla lingua (articoli), quindi niente
            // passaggio automatico alla lingua preferita; resta la scelta esplicita dal menu
            $this->languageRedirect(($match['route']['auto_lang'] ?? true) !== false);
        }
        if ($match === null) {
            if ($router->pathExists($this->path)) {
                http_response_code(405);
                echo e(t('errors.http_405'));
                return;
            }
            abort(404);
        }

        $this->route = $match['route'];
        // track_manual: la pagina registra la visita da sé, solo se esiste (articoli e categorie)
        if ($this->installed && !empty($this->route['track']) && empty($this->route['track_manual']) && $this->method === 'GET') {
            Stats::recordVisit($this->route['name'] ?? '', $this->path);
        }

        $handler = $match['route']['handler'];
        $params = $match['params'];
        if (is_array($handler)) {
            [$class, $methodName] = $handler;
            $controller = new $class();
            $controller->$methodName(...array_values($params));
        } else {
            $handler(...array_values($params));
        }
    }

    /**
     * Un solo indirizzo per ogni pagina (importante per i motori di ricerca):
     *  - dominio e protocollo di app_url (con/senza www, http → https);
     *  - niente barra finale (/guide/ → /guide), radice di lingua con la barra (/it → /it/),
     *    niente /index.php nell'indirizzo.
     * I reindirizzamenti sono permanenti (301).
     */
    private function canonicalRedirect(bool $routeExists): void
    {
        $query = (string) ($_SERVER['QUERY_STRING'] ?? '');
        $suffix = $query !== '' ? '?' . $query : '';
        $appUrl = (string) $this->config('app_url', '');
        if ($this->installed && $appUrl !== '' && $this->config('canonical_redirect', true)) {
            $u = parse_url($appUrl) ?: [];
            $wantHost = strtolower((string) ($u['host'] ?? ''));
            $wantHttps = strtolower((string) ($u['scheme'] ?? '')) === 'https';
            $host = strtolower(explode(':', (string) ($_SERVER['HTTP_HOST'] ?? ''))[0]);
            $wwwVariant = $host !== '' && $wantHost !== '' && $host !== $wantHost
                && ('www.' . $host === $wantHost || 'www.' . $wantHost === $host);
            if ($wwwVariant || ($wantHttps && !$this->isHttps() && $host === $wantHost)) {
                $port = isset($u['port']) ? ':' . $u['port'] : '';
                $this->permanentRedirect(($wantHttps ? 'https' : 'http') . '://' . $wantHost . $port . ($_SERVER['REQUEST_URI'] ?? '/'));
            }
        }
        if (!$routeExists || $this->defaultLangPrefix) {
            return;
        }
        $expected = url($this->path, [], $this->urlLang ?? (string) $this->config('default_lang', 'en'));
        $actual = $this->basePath . $this->rawPath;
        if ($expected !== $actual) {
            $this->permanentRedirect($expected . $suffix);
        }
    }

    private function permanentRedirect(string $location): void
    {
        header('Location: ' . $location, true, 301);
        exit;
    }

    /**
     * Porta il visitatore nella sua lingua:
     *  - ?lang=xx (scelta esplicita dal menu): salva la preferenza e apre la pagina in quella lingua;
     *  - /en/... → stesso indirizzo senza prefisso (l'inglese non ha prefisso);
     *  - pagina senza prefisso: se il visitatore preferisce un'altra lingua (cookie, account o
     *    browser) viene portato alla versione tradotta. I motori di ricerca restano sull'inglese.
     */
    /**
     * Lingua in cui portare chi apre una pagina senza prefisso (inglese) ma ne preferisce
     * un'altra (cookie, account o browser); null se resta dov'è. I motori di ricerca restano.
     * Le pagine a sé la usano da sole, perché l'indirizzo tradotto dipende dalla pagina.
     */
    public function autoLanguage(): ?string
    {
        if ($this->urlLang !== null || isset($_GET['lang'])) {
            return null;
        }
        if (Stats::isBot((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''))) {
            return null;
        }
        $pref = I18n::preferredLanguage();
        return $pref !== null && $pref !== (string) $this->config('default_lang', 'en') ? $pref : null;
    }

    private function languageRedirect(bool $auto = true): void
    {
        $default = (string) $this->config('default_lang', 'en');
        $available = I18n::available();
        $query = $_GET;
        $target = null;

        if (isset($query['lang']) && isset($available[(string) $query['lang']])) {
            $target = (string) $query['lang'];
            Session::setCookie('ertosql_lang', $target, time() + 365 * 86400);
            unset($query['lang']);
            if (Auth::check()) {
                db()->update('users', ['lang' => $target], 'id = :id', ['id' => (int) Auth::id()]);
            }
        } elseif ($this->defaultLangPrefix) {
            $target = $default;
        } elseif ($auto) {
            $target = $this->autoLanguage();
        }
        if ($target === null) {
            return;
        }
        $current = $this->urlLang ?? $default;
        if ($target === $current && !$this->defaultLangPrefix && !isset($_GET['lang'])) {
            return;
        }
        header('Vary: Accept-Language, Cookie');
        // /en/... è solo un doppione dell'indirizzo senza prefisso: redirect permanente
        $permanent = $this->defaultLangPrefix && !isset($_GET['lang']);
        // L'indirizzo contiene già il prefisso della lingua scelta: va inviato così com'è
        // (redirect() aggiungerebbe di nuovo il prefisso della lingua attuale: /fr/de/...)
        header('Location: ' . url($this->path, $query, $target), true, $permanent ? 301 : 302);
        exit;
    }

    private function sendSecurityHeaders(): void
    {
        if (headers_sent()) {
            return;
        }
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; font-src 'self' data:; connect-src 'self'; frame-ancestors 'self'; base-uri 'self'; form-action 'self'");
        if ($this->isHttps()) {
            header('Strict-Transport-Security: max-age=31536000');
        }
    }

    private function registerErrorHandlers(): void
    {
        $debug = (bool) $this->config('debug', false);
        error_reporting(E_ALL);
        ini_set('display_errors', $debug ? '1' : '0');
        ini_set('log_errors', '1');
        $logDir = ERTOSQL_ROOT . '/storage/logs';
        if (is_dir($logDir) && is_writable($logDir)) {
            ini_set('error_log', $logDir . '/php-errors.log');
        }

        set_error_handler(function (int $severity, string $message, string $file, int $line) {
            if (!(error_reporting() & $severity)) {
                return false;
            }
            throw new \ErrorException($message, 0, $severity, $file, $line);
        });

        set_exception_handler(function (Throwable $e) use ($debug) {
            Log::error($e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() . "\n" . $e->getTraceAsString());
            if (PHP_SAPI === 'cli') {
                fwrite(STDERR, (string) $e . PHP_EOL);
                exit(1);
            }
            if (!headers_sent()) {
                http_response_code(500);
            }
            if (is_api_request()) {
                json_response(['ok' => false, 'error' => $debug ? $e->getMessage() : t('errors.server')], 500);
                return;
            }
            try {
                echo view('errors/500', ['debug' => $debug ? (string) $e : null]);
            } catch (Throwable $inner) {
                echo 'Internal server error.';
            }
        });
    }
}
