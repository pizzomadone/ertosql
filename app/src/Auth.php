<?php
declare(strict_types=1);

namespace App;

/**
 * Autenticazione: sessione, cookie "ricordami", identificativo ospite.
 */
final class Auth
{
    private const REMEMBER_COOKIE = 'ertosql_remember';
    private const GUEST_COOKIE = 'ertosql_guest';
    private const REMEMBER_DAYS = 60;

    /** @var array<string,mixed>|null */
    private static $user;
    /** @var bool */
    private static $loaded = false;

    public static function init(): void
    {
        self::$loaded = true;
        $id = (int) ($_SESSION['user_id'] ?? 0);
        if ($id > 0) {
            self::$user = db()->one('SELECT id, name, surname, nationality, email, role, lang, created_at FROM users WHERE id = ?', [$id]);
            if (!self::$user) {
                unset($_SESSION['user_id']);
            }
            return;
        }
        if (!empty($_COOKIE[self::REMEMBER_COOKIE])) {
            self::loginFromRememberCookie((string) $_COOKIE[self::REMEMBER_COOKIE]);
        }
    }

    /** @return array<string,mixed>|null */
    public static function user(): ?array
    {
        return self::$user;
    }

    public static function id(): ?int
    {
        return self::$user ? (int) self::$user['id'] : null;
    }

    public static function check(): bool
    {
        return self::$user !== null;
    }

    public static function attempt(string $email, string $password, bool $remember): bool
    {
        $row = db()->one('SELECT * FROM users WHERE email = ?', [mb_strtolower(trim($email))]);
        if (!$row || !password_verify($password, (string) $row['password_hash'])) {
            // tempo costante approssimato anche quando l'utente non esiste
            if (!$row) {
                password_verify($password, '$2y$10$usesomesillystringforsaltuVQ1.W2l5x0F3f7c4pHz2iY0F6rSq');
            }
            return false;
        }
        if (password_needs_rehash((string) $row['password_hash'], PASSWORD_DEFAULT)) {
            db()->update('users', ['password_hash' => password_hash($password, PASSWORD_DEFAULT)], 'id = :id', ['id' => (int) $row['id']]);
        }
        // Password giusta ma email mai confermata: niente accesso finché non apre il link
        if (EmailVerification::pending($row)) {
            self::$unverified = $row;
            return false;
        }
        self::login($row, $remember);
        return true;
    }

    /** @var array<string,mixed>|null utente con la password giusta ma l'email da confermare (ultimo tentativo) */
    public static $unverified = null;

    /** @param array<string,mixed> $row */
    public static function login(array $row, bool $remember = false): void
    {
        Session::regenerate();
        $_SESSION['user_id'] = (int) $row['id'];
        db()->update('users', ['last_login_at' => now()], 'id = :id', ['id' => (int) $row['id']]);
        self::$user = db()->one('SELECT id, name, surname, nationality, email, role, lang, created_at FROM users WHERE id = ?', [(int) $row['id']]);
        if ($remember) {
            self::issueRememberToken((int) $row['id']);
        }
        self::claimGuestProjects((int) $row['id']);
    }

    public static function logout(): void
    {
        if (!empty($_COOKIE[self::REMEMBER_COOKIE])) {
            $parts = explode(':', (string) $_COOKIE[self::REMEMBER_COOKIE]);
            if (count($parts) === 2) {
                db()->run('DELETE FROM auth_tokens WHERE selector = ?', [$parts[0]]);
            }
            Session::setCookie(self::REMEMBER_COOKIE, '', time() - 3600);
        }
        self::$user = null;
        $_SESSION = [];
        Session::regenerate();
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            if (is_api_request()) {
                json_response(['ok' => false, 'error' => t('errors.login_required')], 401);
            }
            $_SESSION['_intended'] = App::get()->path;
            flash('info', t('auth.login_required'));
            redirect('/login');
        }
    }

    public static function requireAdmin(): void
    {
        self::requireLogin();
        if ((self::$user['role'] ?? '') !== 'admin') {
            abort(403);
        }
    }

    /** Identificativo anonimo del browser per i progetti creati senza account */
    public static function guestId(bool $create = false): ?string
    {
        $g = (string) ($_COOKIE[self::GUEST_COOKIE] ?? '');
        if (preg_match('/^[a-f0-9]{32}$/', $g)) {
            return $g;
        }
        if (!$create) {
            return null;
        }
        $g = bin2hex(random_bytes(16));
        $days = (int) config('guest_retention_days', 15) + 30;
        Session::setCookie(self::GUEST_COOKIE, $g, time() + $days * 86400);
        return $g;
    }

    /** Sposta nell'account i progetti creati come ospite da questo browser */
    public static function claimGuestProjects(int $userId): int
    {
        $guest = self::guestId(false);
        if ($guest === null) {
            return 0;
        }
        $n = db()->run(
            'UPDATE projects SET user_id = ?, guest_id = NULL, expires_at = NULL WHERE guest_id = ? AND user_id IS NULL AND (expires_at IS NULL OR expires_at > ?)',
            [$userId, $guest, now()]
        )->rowCount();
        if ($n > 0) {
            flash('success', t('auth.claimed_projects', ['count' => $n]));
        }
        return $n;
    }

    private static function issueRememberToken(int $userId): void
    {
        $selector = bin2hex(random_bytes(12));
        $validator = bin2hex(random_bytes(32));
        $expires = time() + self::REMEMBER_DAYS * 86400;
        db()->insert('auth_tokens', [
            'user_id' => $userId,
            'selector' => $selector,
            'validator_hash' => hash('sha256', $validator),
            'expires_at' => date('Y-m-d H:i:s', $expires),
            'created_at' => now(),
        ]);
        Session::setCookie(self::REMEMBER_COOKIE, $selector . ':' . $validator, $expires);
    }

    private static function loginFromRememberCookie(string $cookie): void
    {
        $parts = explode(':', $cookie);
        if (count($parts) !== 2 || !ctype_xdigit($parts[0]) || !ctype_xdigit($parts[1])) {
            Session::setCookie(self::REMEMBER_COOKIE, '', time() - 3600);
            return;
        }
        [$selector, $validator] = $parts;
        $tok = db()->one('SELECT * FROM auth_tokens WHERE selector = ?', [$selector]);
        if (!$tok || $tok['expires_at'] < now() || !hash_equals((string) $tok['validator_hash'], hash('sha256', $validator))) {
            if ($tok) {
                db()->run('DELETE FROM auth_tokens WHERE id = ?', [(int) $tok['id']]);
            }
            Session::setCookie(self::REMEMBER_COOKIE, '', time() - 3600);
            return;
        }
        // Rotazione del token a ogni utilizzo
        db()->run('DELETE FROM auth_tokens WHERE id = ?', [(int) $tok['id']]);
        $row = db()->one('SELECT * FROM users WHERE id = ?', [(int) $tok['user_id']]);
        if ($row) {
            self::login($row, true);
        }
    }

    public static function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }
}
