<?php
declare(strict_types=1);

namespace App;

/**
 * Verifica anti-bot per la registrazione e il recupero password, senza servizi
 * esterni, senza cookie e senza quiz da risolvere.
 *
 *  - Prova di lavoro: il server propone un calcolo (trovare il numero n per cui
 *    SHA-256(salt + n) dà il valore indicato). Il browser lo risolve da solo
 *    mentre la persona compila il modulo, in un secondo o poco più. Chi manda
 *    moduli in serie senza eseguire JavaScript non lo risolve; chi lo esegue
 *    deve ripetere il calcolo per ogni invio.
 *  - Tempo minimo: un modulo inviato meno di MIN_SECONDS dopo l'apertura della
 *    pagina viene da un programma, non da una persona.
 *  - Ogni calcolo vale una volta sola e scade dopo TTL secondi.
 *
 * Il calcolo è firmato con la chiave dell'app: non si può inventare né modificare.
 */
final class AntiBot
{
    private const MIN_SECONDS = 3;
    private const TTL = 7200;

    public static function enabled(): bool
    {
        return (bool) config('antibot.enabled', true);
    }

    /** Campi nascosti da mettere nel modulo (il numero lo trova il browser) */
    public static function fields(): string
    {
        if (!self::enabled()) {
            return '';
        }
        $max = max(1000, (int) config('antibot.max_number', 500000));
        $now = time();
        $salt = bin2hex(random_bytes(12)) . '.' . $now . '.' . ($now + self::TTL) . '.';
        $challenge = hash('sha256', $salt . random_int(0, $max));
        return '<div class="antibot" hidden data-antibot data-max="' . $max . '" data-waiting="' . e(t('auth.antibot_waiting')) . '">'
            . '<input type="hidden" name="ab_salt" value="' . e($salt) . '">'
            . '<input type="hidden" name="ab_challenge" value="' . e($challenge) . '">'
            . '<input type="hidden" name="ab_signature" value="' . e(self::sign($challenge)) . '">'
            . '<input type="hidden" name="ab_number" value="">'
            . '</div>'
            . '<noscript><p class="notice">' . e(t('auth.antibot_noscript')) . '</p></noscript>';
    }

    /** Vero se il modulo arriva da una persona (calcolo giusto, firmato, non riusato, non troppo veloce) */
    public static function verify(array $post): bool
    {
        if (!self::enabled()) {
            return true;
        }
        $salt = (string) ($post['ab_salt'] ?? '');
        $challenge = (string) ($post['ab_challenge'] ?? '');
        $signature = (string) ($post['ab_signature'] ?? '');
        $number = (string) ($post['ab_number'] ?? '');
        if (!preg_match('/^[a-f0-9]{24}\.(\d{9,11})\.(\d{9,11})\.$/', $salt, $m)
            || !preg_match('/^[a-f0-9]{64}$/', $challenge)
            || !preg_match('/^\d{1,9}$/', $number)) {
            return false;
        }
        if (!hash_equals(self::sign($challenge), $signature)) {
            return false;
        }
        if (!hash_equals($challenge, hash('sha256', $salt . $number))) {
            return false;
        }
        $now = time();
        if ($now < (int) $m[1] + self::MIN_SECONDS || $now > (int) $m[2]) {
            return false;
        }
        // lo stesso calcolo non si può usare due volte
        return RateLimiter::hit('antibot:' . $challenge, 1, self::TTL);
    }

    private static function sign(string $challenge): string
    {
        return hash_hmac('sha256', 'antibot|' . $challenge, self::secret());
    }

    /** Chiave dell'app; se manca (installazioni vecchie) una chiave casuale salvata una volta */
    private static function secret(): string
    {
        $key = (string) config('app_key', '');
        if ($key !== '') {
            return $key;
        }
        $db = db();
        $stored = Settings::get($db, 'antibot_secret');
        if ($stored === null || $stored === '') {
            $stored = bin2hex(random_bytes(32));
            Settings::set($db, 'antibot_secret', $stored);
        }
        return $stored;
    }
}
