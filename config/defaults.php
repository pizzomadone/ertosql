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

    'mail_from' => '',               // es. noreply@ertosql.com (vuoto = utente SMTP, oppure noreply@dominio)
    // Invio delle email con una casella vera del dominio (consigliato). Si imposta anche
    // dal pannello, Amministrazione → Email, che prevale su questi valori.
    // host vuoto = funzione mail() di PHP
    // Articoli: dimensione massima di un'immagine caricata dal pannello (MB);
    // vale anche il limite del server (upload_max_filesize / post_max_size)
    'articles' => [
        'max_upload_mb' => 10,
    ],
    'smtp' => [
        'host' => '',                 // es. mail.tuodominio.com
        'port' => 465,
        'secure' => 'ssl',            // ssl (porta 465) | tls (STARTTLS, porta 587) | none
        'user' => '',                 // di solito l'indirizzo completo della casella
        'pass' => '',
        'timeout' => 20,              // secondi
    ],
    'registration_open' => true,
    // Conferma dell'email: l'account si attiva solo aprendo il link mandato per posta
    // (serve che il server sappia spedire email, come per il recupero password)
    'signup' => [
        'verify_email' => true,
        'link_hours' => 48,            // validità del link di conferma
        'delete_unverified_days' => 7, // account mai confermati cancellati dopo questi giorni
    ],
    'canonical_redirect' => true,    // www/non-www e http → https verso l'indirizzo di app_url (SEO)
    'guest_retention_days' => 15,    // giorni di vita dei progetti creati senza account
    'max_project_bytes' => 2000000,  // dimensione massima di un progetto salvato
    'logs_retention_days' => 90,     // il registro degli errori (storage/logs) viene cancellato dopo questi giorni

    'legal' => [
        // Età minima per creare un account senza l'autorizzazione di un genitore
        // (in Italia 14 anni: art. 2-quinquies del Codice privacy)
        'min_age' => 14,
    ],

    // Verifica anti-bot su registrazione e recupero password: il browser risolve un
    // calcolo (in media max_number/2 tentativi SHA-256, un secondo o poco più)
    'antibot' => [
        'enabled' => true,
        'max_number' => 500000,
    ],

    // Firma "Creato con ERtoSQL.com" sulle immagini esportate e diagrammi incorporabili in altri siti
    'branding' => [
        'signature' => true,
        'embed' => true,
    ],

    'stats' => [
        'enabled' => true,
        'raw_days' => 30,             // giorni di dettaglio visita per visita (pagina Visite); poi restano solo i totali giornalieri
        'session_gap_minutes' => 30,  // pausa oltre la quale le pagine viste dallo stesso visitatore formano una nuova visita
        'seen_days' => 395,           // dopo quanti giorni dalla prima visita il browser dimentica le date delle visite (13 mesi)
        'retention_days' => 1825,     // giorni di conservazione dei totali giornalieri (5 anni)
        'top_values' => 100,          // valori conservati per voce e per giorno (gli altri finiscono in "altro")
        'max_views_per_visitor' => 300, // oltre questo numero di pagine al giorno lo stesso visitatore non viene più registrato
        'exclude_admins' => true,     // non conteggiare le visite degli amministratori
    ],
];
