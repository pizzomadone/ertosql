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
        $out['old_logs'] = self::purgeLogs();
        $out['old_sessions'] = Session::purgeFiles();
        $out['unverified_users'] = EmailVerification::purgeUnverified();

        // Statistiche: riassume i giorni conclusi e cancella il dettaglio vecchio
        $out['stats_days_rolled'] = StatsRollup::catchUp(20.0);
        $out['stats_self_referrals'] = Stats::forgetSelfReferrals();
        foreach (StatsRollup::purge() as $what => $n) {
            $out['stats_deleted_' . $what] = $n;
        }
        return $out;
    }

    /**
     * Il registro degli errori può contenere indirizzi email (invii non riusciti):
     * i file più vecchi del periodo di conservazione vengono cancellati.
     */
    private static function purgeLogs(): int
    {
        $days = max(7, (int) config('logs_retention_days', 90));
        $limit = time() - $days * 86400;
        $n = 0;
        foreach (glob(ERTOSQL_ROOT . '/storage/logs/app-*.log') ?: [] as $file) {
            // app-AAAA-MM.log: si cancella quando anche l'ultimo giorno del mese è troppo vecchio
            if (!preg_match('/app-(\d{4})-(\d{2})\.log$/', $file, $m)) {
                continue;
            }
            $monthEnd = strtotime(sprintf('%04d-%02d-01 +1 month', (int) $m[1], (int) $m[2]));
            if ($monthEnd !== false && $monthEnd < $limit && @unlink($file)) {
                $n++;
            }
        }
        return $n;
    }
}
