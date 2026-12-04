<?php
/**
 * Pulizia manuale o pianificata (cron job di cPanel), ad esempio ogni notte:
 *   php /home/UTENTE/ertosql.com/cli/cleanup.php
 * Elimina i progetti ospite scaduti, token vecchi e statistiche oltre il periodo
 * di conservazione. Non è obbligatorio: la stessa pulizia parte da sola
 * durante le normali visite al sito, al massimo una volta l'ora.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
define('ERTOSQL_CLI', true);
define('ERTOSQL_ROOT', dirname(__DIR__));
require ERTOSQL_ROOT . '/app/bootstrap.php';

$app = App\App::get();
if (!$app->installed) {
    fwrite(STDERR, "ERtoSQL non è ancora installato.\n");
    exit(1);
}
$result = App\Maintenance::run($app->db());
foreach ($result as $what => $count) {
    echo str_pad($what, 20) . $count . PHP_EOL;
}
