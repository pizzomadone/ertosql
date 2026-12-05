<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Csrf;
use App\Mailer;
use App\RateLimiter;

final class AuthController
{
    public function showLogin(): void
    {
        if (Auth::check()) {
            redirect('/projects');
        }
        page('auth/login', ['title' => t('auth.login_title'), 'noindex' => true]);
    }

    public function login(): void
    {
        Csrf::check();
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $remember = !empty($_POST['remember']);
        remember_old(['email' => $email]);

        $ipKey = 'login:' . client_ip();
        $mailKey = 'login:' . $email;
        if (RateLimiter::tooMany($ipKey, 20, 900) || RateLimiter::tooMany($mailKey, 8, 900)) {
            flash('error', t('auth.too_many_attempts'));
            redirect('/login');
        }
        if (!Auth::attempt($email, $password, $remember)) {
            if (Auth::$unverified) {
                $_SESSION['_verify_email'] = $email;
                flash('error', t('auth.not_verified'));
                redirect('/verify-email');
            }
            RateLimiter::hit($ipKey, 20, 900);
            RateLimiter::hit($mailKey, 8, 900);
            flash('error', t('auth.invalid_credentials'));
            redirect('/login');
        }
        RateLimiter::clear($mailKey);
        clear_old();
        $intended = (string) ($_SESSION['_intended'] ?? '/projects');
        unset($_SESSION['_intended']);
        flash('success', t('auth.welcome_back', ['name' => (string) (Auth::user()['name'] ?? '')]));
        redirect($this->safePath($intended));
    }

    public function showRegister(): void
    {
        if (Auth::check()) {
            redirect('/projects');
        }
        page('auth/register', ['title' => t('auth.register_title'), 'open' => (bool) config('registration_open', true), 'noindex' => true]);
    }

    public function register(): void
    {
        Csrf::check();
        if (!config('registration_open', true)) {
            abort(403, t('auth.registration_closed'));
        }
        $name = trim((string) ($_POST['name'] ?? ''));
        $surname = trim((string) ($_POST['surname'] ?? ''));
        $nationality = strtoupper(trim((string) ($_POST['nationality'] ?? '')));
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirm'] ?? '');
        remember_old(['name' => $name, 'surname' => $surname, 'nationality' => $nationality, 'email' => $email]);

        // Campo trappola per i bot: deve restare vuoto
        if (!empty($_POST['website'])) {
            redirect('/');
        }
        // Verifica anti-bot (calcolo fatto dal browser, tempo minimo): prima del
        // limite per indirizzo, così i bot non consumano i tentativi delle persone
        if (!\App\AntiBot::verify($_POST)) {
            flash('error', t('auth.err_antibot'));
            redirect('/register');
        }
        // 40 l'ora: un'intera classe si registra dallo stesso indirizzo della scuola
        if (!RateLimiter::hit('register:' . client_ip(), 40, 3600)) {
            flash('error', t('auth.too_many_attempts'));
            redirect('/register');
        }

        $errors = [];
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            $errors[] = t('auth.err_name');
        }
        if ($surname === '' || mb_strlen($surname) > 100) {
            $errors[] = t('auth.err_surname');
        }
        if (!isset(countries()[$nationality])) {
            $errors[] = t('auth.err_nationality');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 191) {
            $errors[] = t('auth.err_email');
        }
        if (mb_strlen($password) < 8) {
            $errors[] = t('auth.err_password_short');
        }
        if ($password !== $confirm) {
            $errors[] = t('auth.err_password_match');
        }
        if (empty($_POST['privacy'])) {
            $errors[] = t('auth.err_privacy');
        }
        $existing = $errors ? null : db()->one('SELECT id, email_verified_at FROM users WHERE email = ?', [$email]);
        // un account mai confermato con la stessa email si sovrascrive: chi ha davvero
        // quella casella conferma con i propri dati (e nessuno può "occuparla" prima)
        if ($existing && !\App\EmailVerification::pending($existing)) {
            $errors[] = t('auth.err_email_taken');
        }
        if ($errors) {
            foreach ($errors as $err) {
                flash('error', $err);
            }
            redirect('/register');
        }

        $fields = [
            'name' => $name,
            'surname' => $surname,
            'nationality' => $nationality,
            'password_hash' => Auth::hashPassword($password),
            'lang' => \App\I18n::lang(),
        ];
        $verify = \App\EmailVerification::enabled();
        if ($existing) {
            $id = (int) $existing['id'];
            db()->update('users', $fields + ['created_at' => now()], 'id = :id', ['id' => $id]);
        } else {
            $id = db()->insert('users', $fields + [
                'email' => $email,
                'email_verified_at' => $verify ? null : now(),
                'role' => 'user',
                'created_at' => now(),
                'last_login_at' => null,
            ]);
        }
        clear_old();
        if ($verify) {
            // l'account si attiva con il link mandato per email
            if (!\App\EmailVerification::send((int) $id)) {
                // l'indirizzo l'ha appena scritto chi si registra: dirlo non rivela nulla
                flash('error', t('auth.verify_send_failed'));
            }
            $_SESSION['_verify_email'] = $email;
            redirect('/verify-email');
        }
        $user = db()->one('SELECT * FROM users WHERE id = ?', [$id]);
        Auth::login((array) $user, true);
        \App\Stats::recordEvent('signup', null, true);
        flash('success', t('auth.registered', ['name' => $name]));
        redirect('/projects');
    }

    public function logout(): void
    {
        Csrf::check();
        Auth::logout();
        flash('success', t('auth.logged_out'));
        redirect('/');
    }

    public function showForgot(): void
    {
        page('auth/forgot', ['title' => t('auth.forgot_title'), 'noindex' => true]);
    }

    public function forgot(): void
    {
        Csrf::check();
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        // niente email di recupero mandate in serie dai bot a indirizzi altrui
        if (!\App\AntiBot::verify($_POST)) {
            flash('error', t('auth.err_antibot'));
            redirect('/forgot-password');
        }
        if (!RateLimiter::hit('forgot:' . client_ip(), 5, 3600) || !RateLimiter::hit('forgot:' . $email, 3, 3600)) {
            flash('error', t('auth.too_many_attempts'));
            redirect('/forgot-password');
        }
        $user = db()->one('SELECT id, name, email FROM users WHERE email = ?', [$email]);
        if ($user) {
            $token = bin2hex(random_bytes(32));
            db()->run('DELETE FROM password_resets WHERE user_id = ?', [(int) $user['id']]);
            db()->insert('password_resets', [
                'user_id' => (int) $user['id'],
                'token_hash' => hash('sha256', $token),
                'expires_at' => date('Y-m-d H:i:s', time() + 3600),
                'created_at' => now(),
            ]);
            $link = absolute_url('/reset-password/' . $token);
            Mailer::send(
                (string) $user['email'],
                t('auth.reset_mail_subject'),
                t('auth.reset_mail_body', ['name' => (string) $user['name'], 'link' => $link])
            );
        }
        // Stesso messaggio in ogni caso, per non rivelare quali email sono registrate
        flash('success', t('auth.reset_sent'));
        redirect('/login');
    }

    public function showReset(string $token): void
    {
        if (!$this->findReset($token)) {
            flash('error', t('auth.reset_invalid'));
            redirect('/forgot-password');
        }
        page('auth/reset', ['title' => t('auth.reset_title'), 'token' => $token, 'noindex' => true]);
    }

    public function reset(string $token): void
    {
        Csrf::check();
        $row = $this->findReset($token);
        if (!$row) {
            flash('error', t('auth.reset_invalid'));
            redirect('/forgot-password');
        }
        $password = (string) ($_POST['password'] ?? '');
        if (mb_strlen($password) < 8) {
            flash('error', t('auth.err_password_short'));
            redirect('/reset-password/' . $token);
        }
        if ($password !== (string) ($_POST['password_confirm'] ?? '')) {
            flash('error', t('auth.err_password_match'));
            redirect('/reset-password/' . $token);
        }
        db()->update('users', ['password_hash' => Auth::hashPassword($password)], 'id = :id', ['id' => (int) $row['user_id']]);
        // il link è arrivato a quella casella: l'email è confermata
        db()->run('UPDATE users SET email_verified_at = ? WHERE id = ? AND email_verified_at IS NULL', [now(), (int) $row['user_id']]);
        db()->run('DELETE FROM password_resets WHERE user_id = ?', [(int) $row['user_id']]);
        db()->run('DELETE FROM auth_tokens WHERE user_id = ?', [(int) $row['user_id']]);
        flash('success', t('auth.reset_done'));
        redirect('/login');
    }

    // -----------------------------------------------------------------
    // Conferma dell'email
    // -----------------------------------------------------------------

    /** "Controlla la tua email", con il modulo per farla rimandare */
    public function showVerifySent(): void
    {
        if (Auth::check()) {
            redirect('/projects');
        }
        page('auth/verify_sent', [
            'title' => t('auth.verify_sent_title'),
            'email' => (string) ($_SESSION['_verify_email'] ?? ''),
            'noindex' => true,
        ]);
    }

    public function resendVerification(): void
    {
        Csrf::check();
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $_SESSION['_verify_email'] = $email;
        if (!\App\AntiBot::verify($_POST)) {
            flash('error', t('auth.err_antibot'));
            redirect('/verify-email');
        }
        if (!RateLimiter::hit('verify:' . client_ip(), 10, 3600) || !RateLimiter::hit('verify:' . $email, 3, 3600)) {
            flash('error', t('auth.too_many_attempts'));
            redirect('/verify-email');
        }
        $user = db()->one('SELECT id, email_verified_at FROM users WHERE email = ?', [$email]);
        if ($user && \App\EmailVerification::pending($user)) {
            \App\EmailVerification::send((int) $user['id']);
        }
        // stesso messaggio in ogni caso, per non rivelare quali email sono registrate
        flash('success', t('auth.verify_resent'));
        redirect('/verify-email');
    }

    /** Pagina del link: un pulsante conferma (i programmi che aprono i link delle email non lo premono) */
    public function showVerify(string $token): void
    {
        $user = \App\EmailVerification::find($token);
        page('auth/verify', [
            'title' => $user ? t('auth.verify_title') : t('auth.verify_invalid_title'),
            'user' => $user,
            'token' => $token,
            'email' => (string) ($_SESSION['_verify_email'] ?? ''),
            'noindex' => true,
        ]);
    }

    public function verify(string $token): void
    {
        Csrf::check();
        $user = \App\EmailVerification::find($token);
        if (!$user) {
            redirect('/verify-email/' . $token);
        }
        \App\EmailVerification::markVerified((int) $user['id']);
        unset($_SESSION['_verify_email']);
        Auth::login((array) db()->one('SELECT * FROM users WHERE id = ?', [(int) $user['id']]), true);
        \App\Stats::recordEvent('signup', null, true);
        flash('success', t('auth.verified_welcome', ['name' => (string) $user['name']]));
        redirect('/projects');
    }

    /** @return array<string,mixed>|null */
    private function findReset(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        $row = db()->one('SELECT * FROM password_resets WHERE token_hash = ?', [hash('sha256', $token)]);
        if (!$row || (string) $row['expires_at'] < now()) {
            return null;
        }
        return $row;
    }

    private function safePath(string $path): string
    {
        if ($path === '' || $path[0] !== '/' || strpos($path, '//') === 0) {
            return '/projects';
        }
        return $path;
    }
}
