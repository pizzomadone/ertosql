<?php
/**
 * ERtoSQL — front controller.
 *
 * Il codice dell'applicazione è SOLO nella cartella padre di public/, cioè
 * nella cartella del repository (es. ~/ertosql.com). L'app non legge e non
 * scrive mai fuori da quella cartella.
 */
// Server di sviluppo di PHP (php -S): i file statici vengono serviti direttamente
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if ($file !== __DIR__ . '/' && is_file($file)) {
        return false;
    }
}

$appRoot = dirname(__DIR__);

if (!is_file($appRoot . '/app/bootstrap.php')) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo "ERtoSQL: application folder not found. public/ must stay inside the repository folder (see README).";
    exit;
}

define('ERTOSQL_ROOT', $appRoot);
define('ERTOSQL_PUBLIC', __DIR__);

require ERTOSQL_ROOT . '/app/bootstrap.php';
