<?php
declare(strict_types=1);

namespace App;

final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['_csrf'];
    }

    public static function valid(?string $token): bool
    {
        return is_string($token) && $token !== '' && !empty($_SESSION['_csrf'])
            && hash_equals((string) $_SESSION['_csrf'], $token);
    }

    /** Verifica il token di un form o dell'header X-CSRF-Token (API) */
    public static function check(): void
    {
        $token = $_POST['_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
        if (!self::valid(is_string($token) ? $token : null)) {
            if (is_api_request()) {
                json_response(['ok' => false, 'error' => t('errors.csrf'), 'code' => 'csrf'], 419);
            }
            flash('error', t('errors.csrf'));
            $back = $_SERVER['HTTP_REFERER'] ?? '';
            $host = (string) parse_url($back, PHP_URL_HOST);
            $ownHost = explode(':', (string) ($_SERVER['HTTP_HOST'] ?? ''))[0];
            if ($back !== '' && $host === $ownHost) {
                header('Location: ' . $back, true, 303);
                exit;
            }
            redirect('/');
        }
    }
}
