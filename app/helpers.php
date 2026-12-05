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

/** Nome e cognome di un utente (il cognome manca per chi si è iscritto prima che venisse chiesto) */
function full_name(array $user, string $nameKey = 'name', string $surnameKey = 'surname'): string
{
    return trim((string) ($user[$nameKey] ?? '') . ' ' . (string) ($user[$surnameKey] ?? ''));
}

/** Escape HTML */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * URL interno nella lingua corrente: url('/editor') → '/it/editor' quando la pagina è in italiano.
 * $lang: codice di lingua da usare, '' per un URL senza prefisso (API, file, link neutri).
 */
function url(string $path = '/', array $query = [], ?string $lang = null): string
{
    $app = App::get();
    $base = $app->basePath;
    if ($lang === null) {
        $lang = I18n::lang();
    }
    $prefix = '';
    if ($lang !== '' && $lang !== (string) $app->config('default_lang', 'en')) {
        $prefix = '/' . $lang;
    }
    $path = '/' . ltrim($path, '/');
    $u = $base . $prefix . ($path === '/' ? ($prefix === '' ? '/' : '/') : $path);
    if ($query) {
        $u .= '?' . http_build_query($query);
    }
    return $u;
}

/** URL assoluto (stesse regole di url()) */
function absolute_url(string $path = '/', ?string $lang = null): string
{
    $app = App::get();
    $configured = rtrim((string) $app->config('app_url', ''), '/');
    $rel = url($path, [], $lang);
    if ($configured !== '') {
        // app_url include già l'eventuale sottocartella
        return $configured . substr($rel, strlen($app->basePath));
    }
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return ($app->isHttps() ? 'https' : 'http') . '://' . $host . $rel;
}

/** URL di un file statico con versione per l'invalidazione della cache */
function asset(string $path): string
{
    $path = ltrim($path, '/');
    $file = ERTOSQL_PUBLIC . '/assets/' . $path;
    $v = is_file($file) ? (string) filemtime($file) : ERTOSQL_VERSION;
    return url('/assets/' . $path, [], '') . '?v=' . $v;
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
        $fallback = ERTOSQL_ROOT . '/app/views/' . $name . '.' . config('default_lang', 'en') . '.php';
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

/** Numero con i separatori della lingua corrente (1,234.5 oppure 1.234,5) */
function format_number($value, int $decimals = 0): string
{
    return number_format((float) $value, $decimals, t('format.decimal'), t('format.thousands'));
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

/**
 * Configurazione comune passata al JavaScript delle pagine.
 * base = radice del sito (per le API), home = radice nella lingua corrente.
 */
function js_config(array $extra = [], array $extraSections = []): array
{
    return array_merge([
        'lang' => I18n::lang(),
        'i18n' => I18n::jsStrings($extraSections),
        'base' => url('/', [], ''),
        'home' => url('/'),
        'siteUrl' => absolute_url('/'),
        'signature' => (bool) config('branding.signature', true),
        'csrf' => csrf_token(),
    ], $extra);
}

/** Indirizzi della pagina corrente in tutte le lingue (per hreflang e selettore lingua) */
function language_alternates(): array
{
    $app = App::get();
    $out = [];
    $query = $_GET;
    unset($query['lang']);
    foreach (I18n::available() as $code => $label) {
        // pagine con indirizzi diversi per lingua (articoli): solo le traduzioni esistenti
        // vanno a Google (hreflang); il menu delle lingue porta altrove per le altre
        $exists = $app->alternates === null || isset($app->alternates[$code]);
        $path = $app->alternates === null ? $app->path : ($app->alternates[$code] ?? $app->alternatesFallback);
        $q = $exists ? $query : [];
        $out[$code] = [
            'label' => $label,
            'path' => $path,
            'hreflang' => $exists,
            'url' => url($path, $q, $code),
            'absolute' => absolute_url($path, $code) . ($q ? '?' . http_build_query($q) : ''),
        ];
    }
    return $out;
}

/** Tag dello script delle statistiche, solo se la visita è stata registrata */
function stats_beacon_tag(): string
{
    $token = \App\Stats::$viewToken;
    if ($token === null) {
        return '';
    }
    return '<script src="' . e(asset('js/beacon.js')) . '" defer data-t="' . e($token) . '" data-u="' . e(url('/api/hit', [], '')) . '"'
        . ' data-s="' . (int) config('stats.seen_days', 395) . '"></script>';
}

/**
 * Paesi nella lingua dell'interfaccia, in ordine alfabetico: codice ISO → nome
 * (app/data/countries.php, generato dai dati ICU).
 * @return array<string,string>
 */
function countries(): array
{
    static $all = null;
    if ($all === null) {
        $all = require ERTOSQL_ROOT . '/app/data/countries.php';
    }
    return $all[\App\I18n::lang()] ?? $all['en'];
}

/** Nome del paese nella lingua dell'interfaccia (il codice, se sconosciuto) */
function country_name(string $code): string
{
    $code = strtoupper($code);
    $list = countries();
    if (isset($list[$code])) {
        return $list[$code];
    }
    if (preg_match('/^[A-Z]{2}$/', $code) && class_exists('Locale')) {
        $n = \Locale::getDisplayRegion('-' . $code, \App\I18n::lang());
        if (is_string($n) && $n !== '' && $n !== $code) {
            return $n;
        }
    }
    return $code;
}

/** Nome del paese nella lingua dell'interfaccia, con la bandierina */
function country_label(string $code): string
{
    $code = strtoupper($code);
    if (!preg_match('/^[A-Z]{2}$/', $code)) {
        return $code;
    }
    $name = country_name($code);
    $flag = '';
    foreach (str_split($code) as $ch) {
        $flag .= mb_chr(0x1F1E6 + ord($ch) - 65, 'UTF-8');
    }
    return $flag . ' ' . $name;
}


// ---------------------------------------------------------------------------
// SEO: dati strutturati (schema.org) e immagine di anteprima
// ---------------------------------------------------------------------------

/** Indirizzo assoluto di un file in public/assets (senza versione, per i social) */
function absolute_asset(string $path): string
{
    return absolute_url('/assets/' . ltrim($path, '/'), '');
}

/** Immagine per le anteprime dei link (Facebook, WhatsApp, LinkedIn, X...) nella lingua corrente */
function og_image(): string
{
    $lang = \App\I18n::lang();
    $file = 'img/og/og-' . $lang . '.png';
    if (!is_file(ERTOSQL_ROOT . '/public/assets/' . $file)) {
        $file = 'img/og/og-en.png';
    }
    return absolute_asset($file);
}

/** Chi pubblica il sito, per i dati strutturati */
function schema_publisher(): array
{
    return [
        '@type' => 'Organization',
        '@id' => absolute_url('/', '') . '#organization',
        'name' => 'ERtoSQL',
        'url' => absolute_url('/', ''),
        'logo' => ['@type' => 'ImageObject', 'url' => absolute_asset('img/icon-512.png'), 'width' => 512, 'height' => 512],
    ];
}

/** L'applicazione, descritta per i motori di ricerca */
function schema_app(): array
{
    return [
        '@type' => 'WebApplication',
        '@id' => absolute_url('/editor', '') . '#app',
        'name' => 'ERtoSQL',
        'url' => absolute_url('/editor'),
        'description' => t('home.meta_description'),
        'applicationCategory' => 'EducationalApplication',
        'applicationSubCategory' => 'Database design',
        'operatingSystem' => 'Any (web browser)',
        'browserRequirements' => 'Requires JavaScript',
        'inLanguage' => array_keys(\App\I18n::available()),
        'isAccessibleForFree' => true,
        'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'USD'],
        'featureList' => [
            t('editor.notation_box'), t('editor.notation_chen'), t('editor.notation_crow'),
            t('home.feature_relattrs'), t('home.feature_weak'), t('home.feature_dialects'), t('home.feature_share'), t('home.feature_export'),
        ],
        'image' => og_image(),
        'publisher' => ['@id' => absolute_url('/', '') . '#organization'],
    ];
}

/**
 * Percorso di navigazione (BreadcrumbList).
 * @param array<int,array{0:string,1:string}> $items [nome, percorso]
 */
function schema_breadcrumb(array $items): array
{
    $list = [];
    foreach (array_values($items) as $i => [$name, $path]) {
        $list[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $name, 'item' => absolute_url($path)];
    }
    return ['@type' => 'BreadcrumbList', 'itemListElement' => $list];
}

/** Blocco JSON-LD da mettere nell'head */
function json_ld(array $graph): string
{
    $json = json_encode(['@context' => 'https://schema.org', '@graph' => array_values($graph)],
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
    return '<script type="application/ld+json">' . $json . '</script>';
}

/**
 * Valori usati nei testi delle pagine legali (giorni di conservazione, durata
 * dei cookie, fornitore di hosting...), così i testi seguono la configurazione.
 */
function legal_vars(): array
{
    $legal = \App\Legal::all();
    $guestDays = (int) config('guest_retention_days', 15);
    return [
        'updated' => format_date(\App\Legal::updated()),
        'guestDays' => (string) $guestDays,
        'guestCookieDays' => (string) ($guestDays + 30),
        'rememberDays' => '60',
        'rawDays' => (string) config('stats.raw_days', 30),
        'seenMonths' => (string) max(1, (int) round((int) config('stats.seen_days', 395) / 30.4)),
        'statsYears' => (string) max(1, (int) round((int) config('stats.retention_days', 1825) / 365)),
        'logDays' => (string) max(7, (int) config('logs_retention_days', 90)),
        'minAge' => (string) config('legal.min_age', 14),
        'hosting' => $legal['hosting'],
        'country' => $legal['country'],
        'region' => $legal['region'],
        'optedOut' => \App\Stats::optedOut(),
    ];
}
