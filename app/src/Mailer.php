<?php
declare(strict_types=1);

namespace App;

/** Invio email con la funzione mail() di PHP (disponibile su cPanel). */
final class Mailer
{
    public static function send(string $to, string $subject, string $body): bool
    {
        $from = (string) config('mail_from', '');
        if ($from === '') {
            $host = explode(':', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'))[0];
            $host = preg_replace('/^www\./', '', $host);
            $from = 'noreply@' . $host;
        }
        $name = (string) config('app_name', 'ERtoSQL');
        $headers = [
            'From: ' . self::encode($name) . ' <' . $from . '>',
            'Reply-To: ' . $from,
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
            'X-Mailer: ERtoSQL',
        ];
        $ok = @mail($to, self::encode($subject), $body, implode("\r\n", $headers), '-f' . $from);
        if (!$ok) {
            Log::error('Invio email non riuscito a ' . $to . ' (' . $subject . ')');
        }
        return $ok;
    }

    private static function encode(string $text): string
    {
        return preg_match('/[^\x20-\x7e]/', $text) ? '=?UTF-8?B?' . base64_encode($text) . '?=' : $text;
    }
}
