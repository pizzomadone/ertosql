<?php
declare(strict_types=1);

namespace App;

/**
 * Traduzioni. Ogni lingua è un file lang/<codice>.php che restituisce un array
 * annidato di stringhe. Le sezioni elencate in JS_SECTIONS vengono passate
 * anche al JavaScript dell'editor.
 *
 * Ordine di scelta della lingua: ?lang=xx → cookie → preferenza utente →
 * intestazione Accept-Language del browser → lingua predefinita.
 */
final class I18n
{
    public const JS_SECTIONS = ['common', 'editor', 'model', 'sql', 'reading', 'warnings', 'share'];

    /** @var string */
    private static $lang = 'it';
    /** @var array<string,mixed> */
    private static $strings = [];
    /** @var array<string,mixed> */
    private static $fallback = [];

    public static function init(App $app): void
    {
        $default = (string) $app->config('default_lang', 'it');
        $available = self::available();
        $lang = $default;

        $requested = isset($_GET['lang']) ? (string) $_GET['lang'] : '';
        if ($requested !== '' && isset($available[$requested])) {
            $lang = $requested;
            if (PHP_SAPI !== 'cli') {
                Session::setCookie('ertosql_lang', $lang, time() + 365 * 86400);
            }
        } elseif (!empty($_COOKIE['ertosql_lang']) && isset($available[(string) $_COOKIE['ertosql_lang']])) {
            $lang = (string) $_COOKIE['ertosql_lang'];
        } elseif (!empty($_SERVER['HTTP_ACCEPT_LANGUAGE'])) {
            foreach (explode(',', (string) $_SERVER['HTTP_ACCEPT_LANGUAGE']) as $part) {
                $code = strtolower(substr(trim($part), 0, 2));
                if (isset($available[$code])) {
                    $lang = $code;
                    break;
                }
            }
        }
        self::setLang($lang);
    }

    /** @return array<string,string> lingue configurate che hanno un file di traduzione */
    public static function available(): array
    {
        $out = [];
        $configured = (array) App::get()->config('languages', ['it' => 'Italiano']);
        foreach ($configured as $code => $label) {
            if (is_file(ERTOSQL_ROOT . '/lang/' . $code . '.php')) {
                $out[(string) $code] = (string) $label;
            }
        }
        if (!$out) {
            $out['it'] = 'Italiano';
        }
        return $out;
    }

    public static function setLang(string $lang): void
    {
        $default = (string) App::get()->config('default_lang', 'it');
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
