<?php
declare(strict_types=1);

namespace App;

/**
 * Pulizia periodica: progetti ospite scaduti, token vecchi, riassunto
 * giornaliero delle statistiche e cancellazione del dettaglio delle visite.
 * Parte da sola al massimo una volta l'ora, dopo aver risposto a una normale
 * richiesta; in alternativa si può pianificare cli/cleanup.php con un cron
 * job di cPanel.
 */
final class Maintenance
{
    public static function maybeRun(Database $db): void
    {
        try {
            $last = (int) Settings::get($db, 'last_cleanup', '0');
            if (time() - $last < 3600) {
                return;
            }
            Settings::set($db, 'last_cleanup', (string) time());
        } catch (\Throwable $e) {
            Log::error('Maintenance: ' . $e->getMessage());
            return;
        }
        // Il lavoro parte dopo aver inviato la pagina al visitatore, così non la rallenta
        register_shutdown_function(function () use ($db) {
            try {
                if (PHP_SAPI !== 'cli') {
                    if (function_exists('fastcgi_finish_request')) {
                        fastcgi_finish_request();
                    } elseif (function_exists('litespeed_finish_request')) {
                        litespeed_finish_request();
                    }
                }
                ignore_user_abort(true);
                self::run($db);
            } catch (\Throwable $e) {
                Log::error('Maintenance: ' . $e->getMessage());
            }
        });
    }

    /** @return array<string,int> righe eliminate per tipo */
    public static function run(Database $db): array
    {
        $now = date('Y-m-d H:i:s');
        $out = [];
        $out['expired_projects'] = $db->run('DELETE FROM projects WHERE expires_at IS NOT NULL AND expires_at < ?', [$now])->rowCount();
        $out['auth_tokens'] = $db->run('DELETE FROM auth_tokens WHERE expires_at < ?', [$now])->rowCount();
        $out['password_resets'] = $db->run('DELETE FROM password_resets WHERE expires_at < ?', [$now])->rowCount();
        $out['rate_limits'] = $db->run('DELETE FROM rate_limits WHERE window_start < ?', [time() - 86400])->rowCount();

        // Statistiche: riassume i giorni conclusi e cancella il dettaglio vecchio
        $out['stats_days_rolled'] = StatsRollup::catchUp(20.0);
        foreach (StatsRollup::purge() as $what => $n) {
            $out['stats_deleted_' . $what] = $n;
        }
        return $out;
    }
}
