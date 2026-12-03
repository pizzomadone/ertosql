<?php
declare(strict_types=1);

namespace App;

/** Limita il numero di azioni per chiave (es. "login:IP") in una finestra di tempo. */
final class RateLimiter
{
    /**
     * Registra un tentativo e restituisce false se il limite è superato.
     */
    public static function hit(string $key, int $max, int $windowSeconds): bool
    {
        $db = db();
        $key = self::storedKey($key);
        $now = time();
        $row = $db->one('SELECT hits, window_start FROM rate_limits WHERE rl_key = ?', [$key]);
        if (!$row || ($now - (int) $row['window_start']) >= $windowSeconds) {
            if ($row) {
                $db->run('UPDATE rate_limits SET hits = 1, window_start = ? WHERE rl_key = ?', [$now, $key]);
            } else {
                try {
                    $db->run('INSERT INTO rate_limits (rl_key, hits, window_start) VALUES (?, 1, ?)', [$key, $now]);
                } catch (\PDOException $e) {
                    $db->run('UPDATE rate_limits SET hits = hits + 1 WHERE rl_key = ?', [$key]);
                }
            }
            return true;
        }
        if ((int) $row['hits'] >= $max) {
            return false;
        }
        $db->run('UPDATE rate_limits SET hits = hits + 1 WHERE rl_key = ?', [$key]);
        return true;
    }

    public static function tooMany(string $key, int $max, int $windowSeconds): bool
    {
        $row = db()->one('SELECT hits, window_start FROM rate_limits WHERE rl_key = ?', [self::storedKey($key)]);
        if (!$row || (time() - (int) $row['window_start']) >= $windowSeconds) {
            return false;
        }
        return (int) $row['hits'] >= $max;
    }

    public static function clear(string $key): void
    {
        db()->run('DELETE FROM rate_limits WHERE rl_key = ?', [substr($key, 0, 191)]);
    }

    /**
     * La chiave contiene indirizzi IP o email: nel database finisce solo un
     * codice non reversibile (HMAC con la chiave segreta del sito).
     */
    private static function storedKey(string $key): string
    {
        $prefix = strstr($key, ':', true);
        return ($prefix !== false ? substr($prefix, 0, 20) . ':' : '') . hash_hmac('sha256', $key, (string) config('app_key', 'ertosql'));
    }
}
