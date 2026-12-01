<?php
declare(strict_types=1);

namespace App;

/** Coppie chiave/valore persistenti nella tabella settings. */
final class Settings
{
    public static function get(Database $db, string $key, ?string $default = null): ?string
    {
        try {
            $v = $db->value('SELECT v FROM settings WHERE k = ?', [$key]);
        } catch (\PDOException $e) {
            return $default;
        }
        return $v === null ? $default : (string) $v;
    }

    public static function set(Database $db, string $key, string $value): void
    {
        if ($db->driver() === 'sqlite') {
            $db->run('INSERT INTO settings (k, v) VALUES (?, ?) ON CONFLICT(k) DO UPDATE SET v = excluded.v', [$key, $value]);
        } else {
            $db->run('INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)', [$key, $value]);
        }
    }
}
