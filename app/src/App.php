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
                $u = Auth::user();
                if ($u && !empty($u['lang']) && empty($_GET['lang']) && empty($_COOKIE['ertosql_lang'])
                    && isset(I18n::available()[(string) $u['lang']])) {
                    I18n::setLang((string) $u['lang']);
                }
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
            if (is_array($v) && isset($base[$k]) && is_array($base[$k]) && array_keys($v) !== range(0, count($v) - 1)) {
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
        if (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') {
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
        if (strpos($uriPath, '/index.php') === 0) {
            $uriPath = substr($uriPath, 10);
        }
        $path = '/' . trim($uriPath, '/');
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
        if ($match === null) {
            if ($router->pathExists($this->path)) {
                http_response_code(405);
                echo 'Metodo non consentito';
                return;
            }
            abort(404);
        }

        $this->route = $match['route'];
        if ($this->installed && !empty($this->route['track']) && $this->method === 'GET') {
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
                echo 'Errore interno del server.';
            }
        });
    }
}
