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
        session_save_path(self::directory());
        // Nella cartella dell'app nessun cron di sistema pulisce le sessioni: lo fa PHP
        ini_set('session.gc_probability', '1');
        ini_set('session.gc_divisor', '100');
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        // Pagine personali ma non "no-store": il browser può riaprirle subito con il tasto Indietro
        session_cache_limiter('');
        session_start();
        if (!headers_sent()) {
            header('Cache-Control: private, no-cache');
        }
    }

    /**
     * Le sessioni stanno in storage/sessions, dentro la cartella dell'app,
     * mai nella cartella condivisa del server.
     */
    public static function directory(): string
    {
        $dir = ERTOSQL_ROOT . '/storage/sessions';
        if (!is_dir($dir)) {
            @mkdir($dir, 0700, true);
        }
        if (!is_dir($dir) || !is_writable($dir)) {
            throw new \RuntimeException('storage/sessions is not writable: give write permission to the storage folder');
        }
        return $dir;
    }

    /** Cancella i file di sessione abbandonati (oltre la durata massima di PHP, almeno un giorno) */
    public static function purgeFiles(): int
    {
        $dir = ERTOSQL_ROOT . '/storage/sessions';
        if (!is_dir($dir)) {
            return 0;
        }
        $limit = time() - max(86400, (int) ini_get('session.gc_maxlifetime'));
        $n = 0;
        foreach (glob($dir . '/sess_*') ?: [] as $file) {
            $mtime = @filemtime($file);
            if ($mtime !== false && $mtime < $limit && @unlink($file)) {
                $n++;
            }
        }
        return $n;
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
