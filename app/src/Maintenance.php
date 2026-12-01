<?php
declare(strict_types=1);

namespace App;

/**
 * Pulizia periodica: progetti ospite scaduti, token vecchi, statistiche oltre
 * il periodo di conservazione. Parte da sola al massimo una volta l'ora
 * durante una normale richiesta; in alternativa si può pianificare
 * cli/cleanup.php con un cron job di cPanel.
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
            self::run($db);
        } catch (\Throwable $e) {
            Log::error('Maintenance: ' . $e->getMessage());
        }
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

        $days = (int) App::get()->config('stats.retention_days', 730);
        if ($days > 0) {
            $limit = date('Y-m-d', strtotime('-' . $days . ' days'));
            $out['visits'] = $db->run('DELETE FROM visits WHERE visit_date < ?', [$limit])->rowCount();
            $out['events'] = $db->run('DELETE FROM stat_events WHERE event_date < ?', [$limit])->rowCount();
            $out['bots'] = $db->run('DELETE FROM bot_hits WHERE visit_date < ?', [$limit])->rowCount();
        }
        return $out;
    }
}
