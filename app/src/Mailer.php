<?php
declare(strict_types=1);

namespace App;

/**
 * Invio delle email del sito (conferma dell'account, recupero password).
 *
 * Due modi:
 * - SMTP con utente e password di una casella vera del dominio (consigliato:
 *   la posta parte firmata dal server di posta del dominio e non finisce nello spam);
 * - la funzione mail() di PHP, se il server SMTP non è impostato.
 *
 * Le impostazioni si inseriscono dal pannello (Amministrazione → Email) e restano
 * nella tabella settings, con la password cifrata; in mancanza valgono quelle di
 * config.php (mail_from e il gruppo smtp).
 */
final class Mailer
{
    /** Campi salvati nella tabella settings, con il prefisso "mail." */
    public const FIELDS = ['from', 'host', 'port', 'secure', 'user', 'pass'];

    /** @var string */
    private static $lastError = '';
    /** @var array<string,string>|null */
    private static $settings = null;
    /** @var resource|null */
    private static $socket = null;
    /** @var string[] avvisi di PHP raccolti durante la connessione */
    private static $warnings = [];

    public static function send(string $to, string $subject, string $body): bool
    {
        self::$lastError = '';
        $to = trim(str_replace(["\r", "\n"], '', $to));
        $subject = str_replace(["\r", "\n"], ' ', $subject);
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return self::fail(t('admin.mail_err_address', ['email' => $to]), $to, $subject);
        }
        $s = self::settings();
        $ok = $s['host'] !== '' ? self::smtp($s, $to, $subject, $body) : self::phpMail($s, $to, $subject, $body);
        return $ok ? true : self::fail(self::$lastError, $to, $subject);
    }

    /** Motivo dell'ultimo invio non riuscito (vuoto se è andato bene) */
    public static function lastError(): string
    {
        return self::$lastError;
    }

    /** @return array<string,string> impostazioni in uso: from, host, port, secure, user, pass (in chiaro) */
    public static function settings(): array
    {
        if (self::$settings !== null) {
            return self::$settings;
        }
        $s = [
            'from' => (string) config('mail_from', ''),
            'host' => (string) config('smtp.host', ''),
            'port' => (string) config('smtp.port', 465),
            'secure' => (string) config('smtp.secure', 'ssl'),
            'user' => (string) config('smtp.user', ''),
            'pass' => (string) config('smtp.pass', ''),
        ];
        try {
            if (App::get()->hasDb()) {
                $stored = [];
                foreach (db()->all("SELECT k, v FROM settings WHERE k LIKE 'mail.%'") as $row) {
                    $stored[substr((string) $row['k'], 5)] = (string) $row['v'];
                }
                // le impostazioni salvate dal pannello prevalgono su config.php
                if (isset($stored['saved'])) {
                    foreach (self::FIELDS as $f) {
                        $s[$f] = $stored[$f] ?? '';
                    }
                    $s['pass'] = self::decrypt($s['pass']);
                }
            }
        } catch (\Throwable $e) {
            // tabella settings non ancora creata: restano i valori di config.php
        }
        $s['host'] = trim($s['host']);
        $s['secure'] = in_array($s['secure'], ['ssl', 'tls', 'none'], true) ? $s['secure'] : 'ssl';
        $port = (int) $s['port'];
        $s['port'] = (string) ($port > 0 && $port < 65536 ? $port : ($s['secure'] === 'ssl' ? 465 : 587));
        return self::$settings = $s;
    }

    /** Salva le impostazioni dal pannello. $pass null = lascia la password attuale */
    public static function save(array $values, ?string $pass): void
    {
        $db = db();
        foreach (['from', 'host', 'port', 'secure', 'user'] as $f) {
            Settings::set($db, 'mail.' . $f, (string) ($values[$f] ?? ''));
        }
        if ($pass !== null) {
            Settings::set($db, 'mail.pass', $pass === '' ? '' : self::encrypt($pass));
        } elseif (Settings::get($db, 'mail.saved') === null) {
            // primo salvataggio dal pannello: tiene l'eventuale password di config.php
            $old = (string) config('smtp.pass', '');
            Settings::set($db, 'mail.pass', $old === '' ? '' : self::encrypt($old));
        }
        Settings::set($db, 'mail.saved', now());
        self::$settings = null;
    }

    /** Mittente: quello impostato, altrimenti l'utente SMTP (se è un indirizzo), altrimenti noreply@dominio */
    public static function fromAddress(): string
    {
        $s = self::settings();
        if ($s['from'] !== '') {
            return $s['from'];
        }
        if ($s['host'] !== '' && filter_var($s['user'], FILTER_VALIDATE_EMAIL)) {
            return $s['user'];
        }
        $host = (string) parse_url((string) config('app_url', ''), PHP_URL_HOST);
        if ($host === '') {
            $host = explode(':', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'))[0];
        }
        return 'noreply@' . preg_replace('/^www\./', '', $host);
    }

    // ------------------------------------------------------------------
    // Funzione mail() di PHP
    // ------------------------------------------------------------------
    private static function phpMail(array $s, string $to, string $subject, string $body): bool
    {
        if (!function_exists('mail')) {
            self::$lastError = t('admin.mail_err_php_off');
            return false;
        }
        $from = self::fromAddress();
        $headers = [
            'From: ' . self::encode((string) config('app_name', 'ERtoSQL')) . ' <' . $from . '>',
            'Reply-To: ' . $from,
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
            'X-Mailer: ERtoSQL',
        ];
        $ok = @mail($to, self::encode($subject), $body, implode("\r\n", $headers), '-f' . $from);
        if (!$ok) {
            self::$lastError = t('admin.mail_err_php');
        }
        return $ok;
    }

    // ------------------------------------------------------------------
    // SMTP con autenticazione
    // ------------------------------------------------------------------
    private static function smtp(array $s, string $to, string $subject, string $body): bool
    {
        $from = self::fromAddress();
        $host = $s['host'];
        $port = (int) $s['port'];
        $timeout = max(5, (int) config('smtp.timeout', 20));
        $server = $host . ':' . $port;
        $context = stream_context_create(['ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
            'peer_name' => $host,
            'SNI_enabled' => true,
        ]]);
        $errno = 0;
        $errstr = '';
        $fp = self::quiet(function () use ($s, $server, &$errno, &$errstr, $timeout, $context) {
            return stream_socket_client(($s['secure'] === 'ssl' ? 'ssl://' : 'tcp://') . $server, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $context);
        });
        if (!$fp) {
            if (self::certProblem()) {
                self::$lastError = t('admin.mail_err_cert', ['server' => $host, 'error' => self::$warnings[0]]);
            } else {
                $reason = trim($errstr) !== '' && stripos($errstr, 'unknown error') === false ? trim($errstr) : (self::$warnings[0] ?? '');
                self::$lastError = t('admin.mail_err_connect', ['server' => $server, 'error' => $reason !== '' ? $reason : 'timeout']);
            }
            return false;
        }
        self::$socket = $fp;
        stream_set_timeout($fp, $timeout);
        try {
            self::expect([220], 'admin.mail_err_greeting');
            $caps = self::ehlo();
            if ($s['secure'] === 'tls') {
                if (!isset($caps['STARTTLS'])) {
                    throw new \RuntimeException(t('admin.mail_err_starttls', ['reply' => 'STARTTLS?']));
                }
                self::command('STARTTLS', [220], 'admin.mail_err_starttls');
                $method = STREAM_CRYPTO_METHOD_TLS_CLIENT;
                if (defined('STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT')) {
                    $method |= STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
                }
                if (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT')) {
                    $method |= STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;
                }
                $ok = self::quiet(function () use ($fp, $method) {
                    return stream_socket_enable_crypto($fp, true, $method);
                });
                if ($ok !== true) {
                    throw new \RuntimeException(self::certProblem()
                        ? t('admin.mail_err_cert', ['server' => $host, 'error' => self::$warnings[0]])
                        : t('admin.mail_err_starttls', ['reply' => self::$warnings[0] ?? 'TLS']));
                }
                $caps = self::ehlo();
            }
            if ($s['user'] !== '') {
                $auth = strtoupper($caps['AUTH'] ?? '');
                if (preg_match('/\bPLAIN\b/', $auth) || !preg_match('/\bLOGIN\b/', $auth)) {
                    self::command('AUTH PLAIN ' . base64_encode("\0" . $s['user'] . "\0" . $s['pass']), [235], 'admin.mail_err_auth');
                } else {
                    self::command('AUTH LOGIN', [334], 'admin.mail_err_auth');
                    self::command(base64_encode($s['user']), [334], 'admin.mail_err_auth');
                    self::command(base64_encode($s['pass']), [235], 'admin.mail_err_auth');
                }
            }
            self::command('MAIL FROM:<' . $from . '>', [250], 'admin.mail_err_from');
            self::command('RCPT TO:<' . $to . '>', [250, 251], 'admin.mail_err_to');
            self::command('DATA', [354], 'admin.mail_err_data');
            $message = self::message($from, $to, $subject, $body);
            // righe che iniziano con un punto: si raddoppia (RFC 5321, 4.5.2)
            $message = preg_replace('/^\./m', '..', $message);
            self::write($message . "\r\n.\r\n");
            self::expect([250], 'admin.mail_err_data');
            try {
                self::command('QUIT', [221], 'admin.mail_err_data');
            } catch (\RuntimeException $e) {
                // il messaggio è già stato accettato
            }
            return true;
        } catch (\RuntimeException $e) {
            self::$lastError = $e->getMessage();
            @fwrite($fp, "QUIT\r\n");
            return false;
        } finally {
            @fclose($fp);
            self::$socket = null;
        }
    }

    /** @return array<string,string> estensioni annunciate dal server (STARTTLS, AUTH, ...) */
    private static function ehlo(): array
    {
        $name = (string) parse_url((string) config('app_url', ''), PHP_URL_HOST);
        if ($name === '') {
            $name = explode(':', (string) ($_SERVER['HTTP_HOST'] ?? ''))[0] ?: 'localhost';
        }
        self::write('EHLO ' . $name . "\r\n");
        try {
            $lines = self::expect([250], 'admin.mail_err_greeting');
        } catch (\RuntimeException $e) {
            self::write('HELO ' . $name . "\r\n");
            self::expect([250], 'admin.mail_err_greeting');
            return [];
        }
        $caps = [];
        foreach (array_slice($lines, 1) as $line) {
            $parts = explode(' ', substr($line, 4), 2);
            $caps[strtoupper($parts[0])] = $parts[1] ?? '';
        }
        return $caps;
    }

    /** Manda un comando e controlla la risposta (negli errori compare solo la risposta, mai il comando) */
    private static function command(string $line, array $codes, string $errorKey): array
    {
        self::write($line . "\r\n");
        return self::expect($codes, $errorKey);
    }

    /** @return string[] righe della risposta */
    private static function expect(array $codes, string $errorKey): array
    {
        $lines = [];
        while (true) {
            $line = fgets(self::$socket, 1024);
            if ($line === false) {
                $meta = stream_get_meta_data(self::$socket);
                throw new \RuntimeException(t($errorKey, ['reply' => !empty($meta['timed_out']) ? 'timeout' : t('admin.mail_err_closed')]));
            }
            $line = rtrim($line, "\r\n");
            $lines[] = $line;
            if (strlen($line) < 4 || $line[3] !== '-') {
                break;
            }
        }
        $code = (int) substr($lines[count($lines) - 1], 0, 3);
        if (!in_array($code, $codes, true)) {
            $reply = trim(implode(' ', array_map(function (string $l): string {
                return trim(substr($l, 4));
            }, $lines)));
            throw new \RuntimeException(t($errorKey, ['reply' => $code . ' ' . mb_substr($reply, 0, 300)]));
        }
        return $lines;
    }

    private static function write(string $data): void
    {
        $len = strlen($data);
        for ($done = 0; $done < $len;) {
            $n = @fwrite(self::$socket, substr($data, $done));
            if ($n === false || $n === 0) {
                throw new \RuntimeException(t('admin.mail_err_data', ['reply' => t('admin.mail_err_closed')]));
            }
            $done += $n;
        }
    }

    /** Messaggio completo (intestazioni + testo) per il comando DATA */
    private static function message(string $from, string $to, string $subject, string $body): string
    {
        $domain = substr(strrchr($from, '@') ?: '@localhost', 1);
        $headers = [
            'Date: ' . date('r'),
            'From: ' . self::encode((string) config('app_name', 'ERtoSQL')) . ' <' . $from . '>',
            'To: <' . $to . '>',
            'Subject: ' . self::encode($subject),
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $domain . '>',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: quoted-printable',
            'X-Mailer: ERtoSQL',
        ];
        $body = str_replace(["\r\n", "\r"], "\n", $body);
        $body = quoted_printable_encode(str_replace("\n", "\r\n", $body));
        return implode("\r\n", $headers) . "\r\n\r\n" . $body;
    }

    // ------------------------------------------------------------------
    // Password cifrata con la chiave dell'app
    // ------------------------------------------------------------------
    private static function encrypt(string $plain): string
    {
        if (!function_exists('openssl_encrypt')) {
            return 'p:' . base64_encode($plain);
        }
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($plain, 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $iv, $tag);
        return 'g:' . base64_encode($iv . $tag . (string) $cipher);
    }

    private static function decrypt(string $stored): string
    {
        if (strncmp($stored, 'p:', 2) === 0) {
            return (string) base64_decode(substr($stored, 2), true);
        }
        if (strncmp($stored, 'g:', 2) !== 0 || !function_exists('openssl_decrypt')) {
            return '';
        }
        $raw = (string) base64_decode(substr($stored, 2), true);
        if (strlen($raw) < 29) {
            return '';
        }
        $plain = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
        return $plain === false ? '' : $plain;
    }

    private static function key(): string
    {
        $key = (string) config('app_key', '');
        if ($key === '') {
            $db = db();
            $key = (string) Settings::get($db, 'mail_secret', '');
            if ($key === '') {
                $key = bin2hex(random_bytes(32));
                Settings::set($db, 'mail_secret', $key);
            }
        }
        return hash('sha256', 'mail|' . $key, true);
    }

    // ------------------------------------------------------------------
    private static function fail(string $reason, string $to, string $subject): bool
    {
        self::$lastError = $reason;
        Log::error('[mail] ' . $to . ' (' . $subject . '): ' . $reason);
        return false;
    }

    /** Esegue $fn raccogliendo gli avvisi di PHP in self::$warnings (il più utile per primo) */
    private static function quiet(callable $fn)
    {
        $found = [];
        set_error_handler(function (int $no, string $msg) use (&$found): bool {
            $msg = trim(preg_replace('/^[a-z_]+\(\)\s*:\s*/i', '', $msg) ?? '');
            if ($msg !== '') {
                $found[] = $msg;
            }
            return true;
        });
        try {
            return $fn();
        } finally {
            restore_error_handler();
            // i messaggi generici ("Unable to connect", "Failed to enable crypto") vanno in fondo
            usort($found, function (string $a, string $b): int {
                $ga = (int) (bool) preg_match('/unable to connect|failed to enable crypto/i', $a);
                $gb = (int) (bool) preg_match('/unable to connect|failed to enable crypto/i', $b);
                return $ga <=> $gb;
            });
            self::$warnings = $found;
        }
    }

    private static function certProblem(): bool
    {
        return isset(self::$warnings[0]) && preg_match('/certificate|CN=|verify failed/i', self::$warnings[0]) === 1;
    }

    private static function encode(string $text): string
    {
        return preg_match('/[^\x20-\x7e]/', $text) ? '=?UTF-8?B?' . base64_encode($text) . '?=' : $text;
    }
}
