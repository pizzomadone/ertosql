<?php
declare(strict_types=1);

namespace App\Controllers;

use App\App;
use App\Auth;
use App\Csrf;
use App\Database;
use App\Migrator;
use App\Settings;

/**
 * Installazione guidata: verifica i requisiti, prova la connessione al
 * database, crea le tabelle e l'amministratore, scrive config/config.php.
 */
final class InstallController
{
    public function show(): void
    {
        if (App::get()->installed) {
            redirect('/');
        }
        echo view('install', [
            'checks' => $this->checks(),
            'detectedUrl' => $this->detectedUrl(),
            'errors' => $_SESSION['_install_errors'] ?? [],
            'configText' => $_SESSION['_install_config'] ?? null,
        ]);
        unset($_SESSION['_install_errors']);
    }

    public function run(): void
    {
        if (App::get()->installed) {
            redirect('/');
        }
        Csrf::check();

        $in = [
            'app_url' => rtrim(trim((string) ($_POST['app_url'] ?? '')), '/'),
            'driver' => ($_POST['driver'] ?? 'mysql') === 'sqlite' ? 'sqlite' : 'mysql',
            'host' => trim((string) ($_POST['db_host'] ?? 'localhost')),
            'port' => (int) ($_POST['db_port'] ?? 3306),
            'database' => trim((string) ($_POST['db_name'] ?? '')),
            'username' => trim((string) ($_POST['db_user'] ?? '')),
            'password' => (string) ($_POST['db_pass'] ?? ''),
            'admin_name' => trim((string) ($_POST['admin_name'] ?? '')),
            'admin_surname' => trim((string) ($_POST['admin_surname'] ?? '')),
            'admin_email' => mb_strtolower(trim((string) ($_POST['admin_email'] ?? ''))),
            'admin_password' => (string) ($_POST['admin_password'] ?? ''),
            'mail_from' => trim((string) ($_POST['mail_from'] ?? '')),
        ];
        remember_old(array_diff_key($in, ['password' => 1, 'admin_password' => 1]));

        $errors = [];
        if ($in['app_url'] !== '' && !preg_match('#^https?://#', $in['app_url'])) {
            $errors[] = t('install.err_url');
        }
        if ($in['driver'] === 'mysql' && ($in['database'] === '' || $in['username'] === '')) {
            $errors[] = t('install.err_db_fields');
        }
        if (mb_strlen($in['admin_name']) < 2) {
            $errors[] = t('auth.err_name');
        }
        if ($in['admin_surname'] === '' || mb_strlen($in['admin_surname']) > 100) {
            $errors[] = t('auth.err_surname');
        }
        if (!filter_var($in['admin_email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = t('auth.err_email');
        }
        if (mb_strlen($in['admin_password']) < 8) {
            $errors[] = t('auth.err_password_short');
        }
        if ($errors) {
            $this->fail($errors);
        }

        $dbConfig = [
            'driver' => $in['driver'],
            'host' => $in['host'] !== '' ? $in['host'] : 'localhost',
            'port' => $in['port'] > 0 ? $in['port'] : 3306,
            'database' => $in['database'],
            'username' => $in['username'],
            'password' => $in['password'],
            'charset' => 'utf8mb4',
            'sqlite_path' => 'storage/database.sqlite',
        ];

        try {
            if ($in['driver'] === 'sqlite') {
                $dir = ERTOSQL_ROOT . '/storage';
                if (!is_writable($dir)) {
                    $this->fail([t('install.err_storage')]);
                }
            }
            $db = Database::connect($dbConfig);
            Migrator::migrate($db, Migrator::currentVersion($db));
        } catch (\Throwable $e) {
            $this->fail([t('install.err_db_connect') . ' ' . $e->getMessage()]);
        }

        // Amministratore
        $existing = $db->one('SELECT id FROM users WHERE email = ?', [$in['admin_email']]);
        if ($existing) {
            $db->update('users', [
                'name' => $in['admin_name'],
                'surname' => $in['admin_surname'],
                'password_hash' => Auth::hashPassword($in['admin_password']),
                'role' => 'admin',
                'email_verified_at' => now(),
            ], 'id = :id', ['id' => (int) $existing['id']]);
        } else {
            $db->insert('users', [
                'name' => $in['admin_name'],
                'surname' => $in['admin_surname'],
                'email' => $in['admin_email'],
                'email_verified_at' => now(),
                'password_hash' => Auth::hashPassword($in['admin_password']),
                'role' => 'admin',
                'lang' => \App\I18n::lang(),
                'created_at' => now(),
                'last_login_at' => null,
            ]);
        }
        Settings::set($db, 'installed_at', now());

        $config = [
            'app_url' => $in['app_url'],
            'app_key' => bin2hex(random_bytes(32)),
            'debug' => false,
            'db' => $dbConfig,
            'mail_from' => $in['mail_from'],
        ];
        $php = "<?php\n// Configurazione di ERtoSQL generata il " . date('Y-m-d H:i') . "\n"
            . "// Le opzioni disponibili sono descritte in config/defaults.php\n"
            . 'return ' . var_export($config, true) . ";\n";

        $file = ERTOSQL_ROOT . '/config/config.php';
        if (@file_put_contents($file, $php, LOCK_EX) === false) {
            // Cartella non scrivibile: mostriamo il contenuto da copiare a mano
            $_SESSION['_install_config'] = $php;
            $this->fail([t('install.err_write_config')]);
        }
        @chmod($file, 0640);
        clear_old();
        unset($_SESSION['_install_config']);
        flash('success', t('install.done'));
        redirect('/login');
    }

    /** @return never */
    private function fail(array $errors)
    {
        $_SESSION['_install_errors'] = $errors;
        redirect('/install');
    }

    private function detectedUrl(): string
    {
        $app = App::get();
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return ($app->isHttps() ? 'https' : 'http') . '://' . $host . $app->basePath;
    }

    /** @return array<int,array{label:string,ok:bool,hint:string}> */
    private function checks(): array
    {
        $root = ERTOSQL_ROOT;
        return [
            ['label' => 'PHP ' . PHP_VERSION . ' (min. 7.4)', 'ok' => PHP_VERSION_ID >= 70400, 'hint' => t('install.hint_php')],
            ['label' => 'PDO MySQL', 'ok' => extension_loaded('pdo_mysql'), 'hint' => t('install.hint_ext')],
            ['label' => 'PDO SQLite', 'ok' => extension_loaded('pdo_sqlite'), 'hint' => t('install.hint_sqlite')],
            ['label' => 'mbstring', 'ok' => extension_loaded('mbstring'), 'hint' => t('install.hint_ext')],
            ['label' => 'DOM / XML', 'ok' => extension_loaded('dom'), 'hint' => t('install.hint_ext')],
            ['label' => t('install.check_config'), 'ok' => is_writable($root . '/config'), 'hint' => t('install.hint_config')],
            ['label' => t('install.check_storage'), 'ok' => is_writable($root . '/storage'), 'hint' => t('install.hint_storage')],
        ];
    }
}
