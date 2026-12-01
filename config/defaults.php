<?php
/**
 * Valori predefiniti. NON modificare questo file: le impostazioni del sito
 * vanno in config/config.php (creato dall'installazione guidata, escluso da git).
 */
return [
    'app_name' => 'ERtoSQL',
    // URL pubblico del sito, senza slash finale (es. https://ertosql.com).
    // Se vuoto viene ricavato dalla richiesta.
    'app_url' => '',
    // Chiave segreta casuale, generata in installazione.
    'app_key' => '',
    'debug' => false,
    'timezone' => 'Europe/Rome',  // fuso orario usato per date e statistiche

    'db' => [
        'driver' => 'mysql',          // mysql | sqlite
        'host' => 'localhost',
        'port' => 3306,
        'database' => '',
        'username' => '',
        'password' => '',
        'charset' => 'utf8mb4',
        'sqlite_path' => 'storage/database.sqlite',
    ],

    // Lingue: aggiungere un file in lang/ e la voce qui sotto (vedi lang/README.md).
    // La lingua predefinita non ha prefisso negli URL; le altre sì (/it/, /es/, ...).
    'default_lang' => 'en',
    'languages' => [
        'en' => 'English',
        'it' => 'Italiano',
        'es' => 'Español',
        'fr' => 'Français',
        'de' => 'Deutsch',
        'pt' => 'Português',
    ],

    'mail_from' => '',               // es. noreply@ertosql.com (vuoto = noreply@dominio)
    'registration_open' => true,
    'guest_retention_days' => 15,    // giorni di vita dei progetti creati senza account
    'max_project_bytes' => 2000000,  // dimensione massima di un progetto salvato

    'stats' => [
        'enabled' => true,
        'retention_days' => 730,      // le visite più vecchie vengono cancellate
        'exclude_admins' => true,     // non conteggiare le visite degli amministratori
    ],
];
