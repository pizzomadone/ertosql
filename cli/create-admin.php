<?php
/**
 * Crea un amministratore o recupera l'accesso a uno esistente (dal Terminale di cPanel):
 *
 *   php ~/ertosql.com/cli/create-admin.php email@esempio.it
 *   php ~/ertosql.com/cli/create-admin.php email@esempio.it --name="Mario" --surname="Rossi" --password="..."
 *
 * - se l'email non esiste, crea un nuovo utente amministratore;
 * - se esiste, lo rende amministratore e (se indichi una password) la sostituisce.
 * Senza --password la password viene chiesta senza mostrarla sullo schermo.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
define('ERTOSQL_CLI', true);
define('ERTOSQL_ROOT', dirname(__DIR__));
require ERTOSQL_ROOT . '/app/bootstrap.php';

use App\Auth;

$app = App\App::get();
if (!$app->installed) {
    fwrite(STDERR, "ERtoSQL is not installed yet: open the site in the browser to run the installer.\n");
    exit(1);
}

$email = null;
$opts = ['name' => null, 'surname' => null, 'password' => null];
foreach (array_slice($argv, 1) as $arg) {
    if (preg_match('/^--(name|surname|password)=(.*)$/s', $arg, $m)) {
        $opts[$m[1]] = $m[2];
    } elseif ($arg === '--help' || $arg === '-h') {
        $email = null;
        break;
    } elseif ($email === null) {
        $email = strtolower(trim($arg));
    }
}
if ($email === null || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage: php cli/create-admin.php EMAIL [--name=\"First name\"] [--surname=\"Last name\"] [--password=\"...\"]\n");
    exit(1);
}

/** Legge una riga dal terminale, nascondendo i caratteri se richiesto */
$ask = function (string $prompt, bool $hidden = false): string {
    fwrite(STDOUT, $prompt);
    $tty = $hidden && DIRECTORY_SEPARATOR === '/' && function_exists('shell_exec') && @shell_exec('stty -g 2>/dev/null');
    if ($tty) {
        @shell_exec('stty -echo 2>/dev/null');
    }
    $line = fgets(STDIN);
    if ($tty) {
        @shell_exec('stty echo 2>/dev/null');
        fwrite(STDOUT, PHP_EOL);
    }
    return $line === false ? '' : rtrim($line, "\r\n");
};

$db = $app->db();
$user = $db->one('SELECT id, name, role, email_verified_at FROM users WHERE LOWER(email) = ?', [$email]);
$password = $opts['password'];
$minLength = 8;

if ($password === null) {
    $prompt = $user ? 'New password (leave empty to keep the current one): ' : 'Password (at least ' . $minLength . ' characters): ';
    $password = $ask($prompt, true);
    if ($password !== '') {
        $again = $ask('Repeat the password: ', true);
        if ($again !== $password) {
            fwrite(STDERR, "The two passwords do not match.\n");
            exit(1);
        }
    }
}
if ($password !== '' && mb_strlen($password) < $minLength) {
    fwrite(STDERR, "The password must be at least {$minLength} characters long.\n");
    exit(1);
}

if ($user) {
    // l'amministratore creato da qui non deve confermare l'email
    $fields = ['role' => 'admin', 'email_verified_at' => !empty($user['email_verified_at']) ? $user['email_verified_at'] : now()];
    if ($password !== '') {
        $fields['password_hash'] = Auth::hashPassword($password);
    }
    if ($opts['name'] !== null && trim($opts['name']) !== '') {
        $fields['name'] = trim($opts['name']);
    }
    if ($opts['surname'] !== null && trim($opts['surname']) !== '') {
        $fields['surname'] = mb_substr(trim($opts['surname']), 0, 100);
    }
    $db->update('users', $fields, 'id = :id', ['id' => (int) $user['id']]);
    if ($password !== '') {
        // Chiude le sessioni "ricordami" aperte con la vecchia password
        $db->run('DELETE FROM auth_tokens WHERE user_id = ?', [(int) $user['id']]);
    }
    echo ($user['role'] === 'admin' ? 'Admin updated: ' : 'User promoted to admin: ') . $email . PHP_EOL;
    echo $password !== '' ? "Password changed.\n" : "Password unchanged.\n";
    exit(0);
}

if ($password === '') {
    fwrite(STDERR, "A password is required to create a new account.\n");
    exit(1);
}
$name = $opts['name'] !== null ? trim($opts['name']) : '';
if ($name === '') {
    $name = trim($ask('Name: '));
}
if ($name === '') {
    $name = strstr($email, '@', true) ?: 'Admin';
}
$surname = $opts['surname'] !== null ? trim($opts['surname']) : '';
if ($surname === '') {
    $surname = trim($ask('Last name: '));
}
$db->insert('users', [
    'name' => mb_substr($name, 0, 80),
    'surname' => $surname !== '' ? mb_substr($surname, 0, 100) : null,
    'email' => $email,
    'email_verified_at' => now(),
    'password_hash' => Auth::hashPassword($password),
    'role' => 'admin',
    'lang' => (string) config('default_lang', 'en'),
    'created_at' => now(),
    'last_login_at' => null,
]);
echo "Admin created: {$email}\nSign in at " . rtrim((string) config('app_url', ''), '/') . "/login\n";
