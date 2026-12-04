<?php
declare(strict_types=1);

namespace App;

/**
 * Conferma dell'email alla registrazione: il link mandato per posta contiene un
 * codice casuale; nel database c'è solo la sua impronta (SHA-256).
 */
final class EmailVerification
{
    public static function enabled(): bool
    {
        return (bool) config('signup.verify_email', true);
    }

    public static function hours(): int
    {
        return max(1, (int) config('signup.link_hours', 48));
    }

    /** Vero se l'utente deve ancora confermare l'email */
    public static function pending(array $user): bool
    {
        return self::enabled() && empty($user['email_verified_at']);
    }

    /** Nuovo link di conferma: lo salva (solo l'impronta) e lo manda per email */
    public static function send(int $userId): bool
    {
        $user = db()->one('SELECT id, name, email, lang FROM users WHERE id = ?', [$userId]);
        if (!$user) {
            return false;
        }
        $token = bin2hex(random_bytes(32));
        db()->update('users', ['verify_token' => hash('sha256', $token), 'verify_sent_at' => now()], 'id = :id', ['id' => $userId]);
        $link = absolute_url('/verify-email/' . $token);
        return Mailer::send(
            (string) $user['email'],
            t('auth.verify_mail_subject'),
            t('auth.verify_mail_body', ['name' => (string) $user['name'], 'link' => $link, 'hours' => (string) self::hours()])
        );
    }

    /** @return array<string,mixed>|null l'utente del link, se il link è valido e non scaduto */
    public static function find(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        $user = db()->one('SELECT * FROM users WHERE verify_token = ?', [hash('sha256', $token)]);
        if (!$user || empty($user['verify_sent_at'])) {
            return null;
        }
        if (strtotime((string) $user['verify_sent_at']) + self::hours() * 3600 < time()) {
            return null;
        }
        return $user;
    }

    public static function markVerified(int $userId): void
    {
        db()->update('users', ['email_verified_at' => now(), 'verify_token' => null, 'verify_sent_at' => null], 'id = :id', ['id' => $userId]);
    }

    /** Cancella gli account mai confermati dopo signup.delete_unverified_days giorni */
    public static function purgeUnverified(): int
    {
        if (!self::enabled()) {
            return 0;
        }
        $days = max(1, (int) config('signup.delete_unverified_days', 7));
        $limit = date('Y-m-d H:i:s', time() - $days * 86400);
        $ids = array_map('intval', array_column(db()->all('SELECT id FROM users WHERE email_verified_at IS NULL AND created_at < ?', [$limit]), 'id'));
        foreach ($ids as $id) {
            db()->run('DELETE FROM projects WHERE user_id = ?', [$id]);
            db()->run('DELETE FROM users WHERE id = ?', [$id]);
        }
        return count($ids);
    }
}
