<?php
declare(strict_types=1);

namespace App;

/**
 * Traduzioni. Ogni lingua è un file lang/<codice>.php che restituisce un array
 * annidato di stringhe. Le sezioni elencate in JS_SECTIONS vengono passate
 * anche al JavaScript dell'editor.
 *
 * La lingua dipende dall'URL: /it/..., /es/... ; senza prefisso è la lingua
 * predefinita (inglese). App::languageRedirect porta il visitatore alla sua lingua.
 */
final class I18n
{
    public const JS_SECTIONS = ['common', 'editor', 'model', 'sql', 'reading', 'warnings', 'share', 'formats', 'sqlimport'];

    /** @var string */
    private static $lang = 'en';
    /** @var array<string,mixed> */
    private static $strings = [];
    /** @var array<string,mixed> */
    private static $fallback = [];

    public static function init(App $app): void
    {
        $default = (string) $app->config('default_lang', 'en');
        $available = self::available();
        $lang = $default;
        if ($app->urlLang !== null && isset($available[$app->urlLang])) {
            $lang = $app->urlLang;
        } elseif (strpos($app->path, '/api/') === 0) {
            // le chiamate API indicano la lingua della pagina
            $h = (string) ($_SERVER['HTTP_X_LANG'] ?? '');
            if (isset($available[$h])) {
                $lang = $h;
            }
        } elseif (strpos($app->path, '/install') === 0) {
            $pref = self::fromAcceptLanguage();
            if ($pref !== null) {
                $lang = $pref;
            }
        }
        self::setLang($lang);
    }

    /** Lingua preferita dal visitatore: cookie, account, browser. null se nessuna */
    public static function preferredLanguage(): ?string
    {
        $available = self::available();
        $cookie = (string) ($_COOKIE['ertosql_lang'] ?? '');
        if (isset($available[$cookie])) {
            return $cookie;
        }
        $user = Auth::user();
        if ($user && !empty($user['lang']) && isset($available[(string) $user['lang']])) {
            return (string) $user['lang'];
        }
        return self::fromAcceptLanguage();
    }

    /** Prima lingua disponibile tra quelle indicate dal browser (Accept-Language) */
    public static function fromAcceptLanguage(): ?string
    {
        $header = (string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '');
        if ($header === '') {
            return null;
        }
        $available = self::available();
        $items = [];
        foreach (explode(',', $header) as $i => $part) {
            $bits = explode(';', trim($part));
            $q = 1.0;
            foreach (array_slice($bits, 1) as $b) {
                if (strpos(trim($b), 'q=') === 0) {
                    $q = (float) substr(trim($b), 2);
                }
            }
            $items[] = [strtolower(substr(trim($bits[0]), 0, 2)), $q, $i];
        }
        usort($items, function ($a, $b) {
            return $a[1] === $b[1] ? $a[2] <=> $b[2] : ($b[1] <=> $a[1]);
        });
        foreach ($items as [$code]) {
            if (isset($available[$code])) {
                return $code;
            }
        }
        return null;
    }

    /** @return array<string,string> lingue configurate che hanno un file di traduzione */
    public static function available(): array
    {
        $out = [];
        $configured = (array) App::get()->config('languages', ['en' => 'English']);
        foreach ($configured as $code => $label) {
            if (is_file(ERTOSQL_ROOT . '/lang/' . $code . '.php')) {
                $out[(string) $code] = (string) $label;
            }
        }
        if (!$out) {
            $out['en'] = 'English';
        }
        return $out;
    }

    public static function setLang(string $lang): void
    {
        $default = (string) App::get()->config('default_lang', 'en');
        self::$lang = $lang;
        self::$strings = self::load($lang);
        self::$fallback = $lang === $default ? [] : self::load($default);
    }

    /** @return array<string,mixed> */
    private static function load(string $lang): array
    {
        $file = ERTOSQL_ROOT . '/lang/' . preg_replace('/[^a-z_-]/i', '', $lang) . '.php';
        if (!is_file($file)) {
            return [];
        }
        $data = require $file;
        return is_array($data) ? $data : [];
    }

    public static function lang(): string
    {
        return self::$lang;
    }

    public static function t(string $key, array $params = []): string
    {
        $value = self::lookup(self::$strings, $key);
        if ($value === null) {
            $value = self::lookup(self::$fallback, $key);
        }
        if ($value === null) {
            return $key;
        }
        foreach ($params as $k => $v) {
            $value = str_replace('{' . $k . '}', (string) $v, $value);
        }
        return $value;
    }

    /** @param array<string,mixed> $arr */
    private static function lookup(array $arr, string $key): ?string
    {
        $node = $arr;
        foreach (explode('.', $key) as $p) {
            if (!is_array($node) || !array_key_exists($p, $node)) {
                return null;
            }
            $node = $node[$p];
        }
        return is_string($node) ? $node : null;
    }

    /** @return array<string,mixed> stringhe per il JavaScript */
    public static function jsStrings(array $extraSections = []): array
    {
        $out = [];
        foreach (array_merge(self::JS_SECTIONS, $extraSections) as $section) {
            $base = self::$fallback[$section] ?? [];
            $cur = self::$strings[$section] ?? [];
            $out[$section] = array_replace_recursive(is_array($base) ? $base : [], is_array($cur) ? $cur : []);
        }
        return $out;
    }
}
