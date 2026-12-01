<?php
declare(strict_types=1);

use App\App;
use App\Auth;
use App\Csrf;
use App\I18n;

function app(): App
{
    return App::get();
}

/**
 * @param mixed $default
 * @return mixed
 */
function config(string $key, $default = null)
{
    return App::get()->config($key, $default);
}

function db(): \App\Database
{
    return App::get()->db();
}

/** Traduzione: t('editor.save'), t('auth.welcome', ['name' => 'Vito']) */
function t(string $key, array $params = []): string
{
    return I18n::t($key, $params);
}

/** Escape HTML */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** URL interno: url('/editor') → '/sottocartella/editor' */
function url(string $path = '/', array $query = []): string
{
    $base = App::get()->basePath;
    $path = '/' . ltrim($path, '/');
    $u = $base . ($path === '/' ? '/' : $path);
    if ($query) {
        $u .= '?' . http_build_query($query);
    }
    return $u;
}

/** URL assoluto */
function absolute_url(string $path = '/'): string
{
    // baseUrl() include già l'eventuale sottocartella
    return App::get()->baseUrl() . '/' . ltrim($path, '/');
}

/** URL di un file statico con versione per l'invalidazione della cache */
function asset(string $path): string
{
    $path = ltrim($path, '/');
    $file = ERTOSQL_PUBLIC . '/assets/' . $path;
    $v = is_file($file) ? (string) filemtime($file) : ERTOSQL_VERSION;
    return url('/assets/' . $path) . '?v=' . $v;
}

/** Rende una vista dentro app/views */
function view(string $name, array $data = []): string
{
    $file = ERTOSQL_ROOT . '/app/views/' . $name . '.php';
    // Testi lunghi (guida, privacy) possono avere una versione per lingua: pagina.it.php
    $localized = ERTOSQL_ROOT . '/app/views/' . $name . '.' . I18n::lang() . '.php';
    if (is_file($localized)) {
        $file = $localized;
    } elseif (!is_file($file)) {
        $fallback = ERTOSQL_ROOT . '/app/views/' . $name . '.' . config('default_lang', 'it') . '.php';
        if (is_file($fallback)) {
            $file = $fallback;
        }
    }
    if (!is_file($file)) {
        throw new RuntimeException('Vista non trovata: ' . $name);
    }
    extract($data, EXTR_SKIP);
    ob_start();
    try {
        include $file;
    } catch (Throwable $e) {
        ob_end_clean();
        throw $e;
    }
    return (string) ob_get_clean();
}

/** Rende una vista dentro il layout del sito */
function page(string $name, array $data = [], string $layout = 'layout'): void
{
    $content = view($name, $data);
    echo view($layout, array_merge($data, ['content' => $content]));
}

/** @return never */
function redirect(string $path, int $status = 302)
{
    $target = preg_match('#^https?://#', $path) ? $path : url($path);
    header('Location: ' . $target, true, $status);
    exit;
}

/** @return never */
function json_response($data, int $status = 200)
{
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
    }
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** @return never */
function abort(int $status, string $message = '')
{
    http_response_code($status);
    if (is_api_request()) {
        json_response(['ok' => false, 'error' => $message !== '' ? $message : t('errors.http_' . $status)], $status);
    }
    if (in_array($status, [403, 404, 410], true)) {
        page('errors/' . $status, ['title' => t('errors.http_' . $status), 'message' => $message, 'noindex' => true]);
    } else {
        echo view('errors/500', ['debug' => null]);
    }
    exit;
}

function is_api_request(): bool
{
    try {
        $path = App::get()->path;
    } catch (Throwable $e) {
        return false;
    }
    return strpos($path, '/api/') === 0;
}

function csrf_token(): string
{
    return Csrf::token();
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(Csrf::token()) . '">';
}

function current_user(): ?array
{
    return Auth::user();
}

function is_admin(): bool
{
    $u = Auth::user();
    return $u !== null && ($u['role'] ?? '') === 'admin';
}

/** Messaggi "flash" mostrati alla richiesta successiva */
function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

/** @return array<int,array{type:string,message:string}> */
function take_flashes(): array
{
    $f = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return is_array($f) ? $f : [];
}

/** Valore precedente di un campo di form (dopo errore di validazione) */
function old(string $key, string $default = ''): string
{
    return (string) ($_SESSION['_old'][$key] ?? $default);
}

function remember_old(array $fields): void
{
    $_SESSION['_old'] = $fields;
}

function clear_old(): void
{
    unset($_SESSION['_old']);
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function client_ip(): string
{
    return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

/** Token casuale alfanumerico (base62) */
function random_token(int $length = 16): string
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
    $max = strlen($alphabet) - 1;
    $out = '';
    for ($i = 0; $i < $length; $i++) {
        $out .= $alphabet[random_int(0, $max)];
    }
    return $out;
}

/** Legge il corpo JSON di una richiesta API */
function json_input(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $raw = file_get_contents('php://input');
    $data = json_decode($raw === false ? '' : $raw, true);
    $cache = is_array($data) ? $data : [];
    return $cache;
}

/** Data leggibile in base alla lingua */
function format_date(?string $datetime, bool $withTime = false): string
{
    if (!$datetime) {
        return '';
    }
    $ts = strtotime($datetime);
    if ($ts === false) {
        return '';
    }
    return $withTime ? date(t('format.datetime'), $ts) : date(t('format.date'), $ts);
}

/** "3 giorni fa", "tra 5 giorni" */
function relative_days(string $datetime): int
{
    $diff = strtotime($datetime) - time();
    return (int) ceil($diff / 86400);
}

/** Le viste registrano qui i moduli JavaScript da caricare in fondo alla pagina */
function push_script(string $path): void
{
    $GLOBALS['__ertosql_scripts'][] = $path;
}

/** @return string[] */
function pushed_scripts(): array
{
    return array_values(array_unique($GLOBALS['__ertosql_scripts'] ?? []));
}
