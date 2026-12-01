<?php
/**
 * ERtoSQL — front controller.
 *
 * Cerca il codice dell'applicazione in due posizioni:
 *  1) la cartella padre (document root impostata su .../ertosql/public)
 *  2) $HOME/ertosql_app (installazione tramite .cpanel.yml in public_html)
 */
// Server di sviluppo di PHP (php -S): i file statici vengono serviti direttamente
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if ($file !== __DIR__ . '/' && is_file($file)) {
        return false;
    }
}

$candidates = [
    dirname(__DIR__),
    dirname(__DIR__) . '/ertosql_app',
];

$appRoot = null;
foreach ($candidates as $dir) {
    if (is_file($dir . '/app/bootstrap.php')) {
        $appRoot = $dir;
        break;
    }
}

if ($appRoot === null) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo "ERtoSQL: cartella dell'applicazione non trovata. Controlla la configurazione del deploy (vedi README).";
    exit;
}

define('ERTOSQL_ROOT', $appRoot);
define('ERTOSQL_PUBLIC', __DIR__);

require ERTOSQL_ROOT . '/app/bootstrap.php';
