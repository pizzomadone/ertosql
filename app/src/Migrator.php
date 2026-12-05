<?php
declare(strict_types=1);

namespace App;

/**
 * Crea e aggiorna le tabelle. Ogni versione dello schema è in
 * app/migrations.php; quella installata è salvata in settings.schema_version.
 * Dopo un "git pull" le nuove migrazioni partono da sole alla prima richiesta.
 * Ogni versione è un elenco di istruzioni SQL; una voce può anche essere una
 * funzione che riceve il database (per inserire dati, come la guida nella v10).
 */
final class Migrator
{
    public static function latestVersion(): int
    {
        $migrations = require ERTOSQL_ROOT . '/app/migrations.php';
        return (int) max(array_keys($migrations));
    }

    public static function currentVersion(Database $db): int
    {
        try {
            return (int) $db->value("SELECT v FROM settings WHERE k = 'schema_version'");
        } catch (\PDOException $e) {
            return 0;
        }
    }

    public static function ensure(Database $db): void
    {
        $current = self::currentVersion($db);
        if ($current >= self::latestVersion()) {
            return;
        }
        self::migrate($db, $current);
    }

    public static function migrate(Database $db, int $from = 0): void
    {
        $migrations = require ERTOSQL_ROOT . '/app/migrations.php';
        ksort($migrations);
        $driver = $db->driver();
        foreach ($migrations as $version => $byDriver) {
            if ($version <= $from) {
                continue;
            }
            $statements = $byDriver[$driver] ?? [];
            foreach ($statements as $sql) {
                // una voce può essere anche una funzione: per i dati da inserire (es. la guida)
                if ($sql instanceof \Closure) {
                    $sql($db);
                } else {
                    $db->exec($sql);
                }
            }
            Settings::set($db, 'schema_version', (string) $version);
        }
    }
}
