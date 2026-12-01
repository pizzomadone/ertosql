<?php
declare(strict_types=1);

namespace App;

final class Session
{
    public static function start(bool $secure): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $base = App::get()->basePath;
        session_name('ertosql_sid');
        $params = [
            'lifetime' => 0,
            'path' => $base === '' ? '/' : $base . '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ];
        session_set_cookie_params($params);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        // Pagine personali ma non "no-store": il browser può riaprirle subito con il tasto Indietro
        session_cache_limiter('');
        session_start();
        if (!headers_sent()) {
            header('Cache-Control: private, no-cache');
        }
    }

    public static function regenerate(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    /** Imposta un cookie dell'app con le opzioni corrette */
    public static function setCookie(string $name, string $value, int $expires): void
    {
        $base = App::get()->basePath;
        setcookie($name, $value, [
            'expires' => $expires,
            'path' => $base === '' ? '/' : $base . '/',
            'secure' => App::get()->isHttps(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        if ($expires > 0 && $expires < time()) {
            unset($_COOKIE[$name]);
        } else {
            $_COOKIE[$name] = $value;
        }
    }
}
