<?php
declare(strict_types=1);

if (!defined('ERTOSQL_ROOT')) {
    define('ERTOSQL_ROOT', dirname(__DIR__));
}
if (!defined('ERTOSQL_PUBLIC')) {
    define('ERTOSQL_PUBLIC', ERTOSQL_ROOT . '/public');
}
define('ERTOSQL_VERSION', '1.0.0');

if (PHP_VERSION_ID < 70400) {
    http_response_code(500);
    exit('ERtoSQL richiede PHP 7.4 o superiore. Versione attuale: ' . PHP_VERSION);
}

spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $file = ERTOSQL_ROOT . '/app/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require ERTOSQL_ROOT . '/app/helpers.php';

use App\App;

$app = App::boot();

// Esecuzione da riga di comando (cli/*.php): nessun routing HTTP
if (PHP_SAPI === 'cli' && defined('ERTOSQL_CLI')) {
    return;
}

$app->handle();
