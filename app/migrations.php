<?php
/**
 * Migrazioni dello schema. Per modificare il database in futuro aggiungere
 * una nuova versione (2, 3, ...) con le istruzioni per MySQL e SQLite.
 * Non modificare le versioni già pubblicate.
 */
$mysqlTable = ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

/**
 * v10: la guida, che era una pagina fissa del programma (app/views/pages/guide.xx.php),
 * diventa una pagina a sé modificabile dal pannello, con lo stesso indirizzo (/guide)
 * e gli stessi testi in tutte le lingue (app/data/guide.json).
 * L'HTML si prepara alla prima visita (render_version = 0).
 * Se l'indirizzo "guide" è già usato da un articolo, non si inserisce nulla.
 */
$importGuide = function (\App\Database $db): void {
    $file = __DIR__ . '/data/guide.json';
    $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
    if (!is_array($data) || empty($data['texts']) || !is_array($data['texts'])) {
        return;
    }
    foreach ($data['texts'] as $lang => $t) {
        if ($db->value('SELECT id FROM article_texts WHERE lang = ? AND slug = ?', [(string) $lang, (string) $t['slug']])) {
            return;
        }
    }
    $now = date('Y-m-d H:i:s');
    // tutto o niente; un errore qui non deve bloccare l'aggiornamento del sito
    try {
        $db->transaction(function () use ($db, $data, $now): void {
            $articleId = $db->insert('articles', ['category_id' => null, 'position' => 0, 'created_by' => null, 'created_at' => $now, 'updated_at' => $now]);
            foreach ($data['texts'] as $lang => $t) {
                $db->insert('article_texts', [
                    'article_id' => $articleId,
                    'lang' => (string) $lang,
                    'slug' => (string) $t['slug'],
                    'title' => (string) $t['title'],
                    'description' => (string) ($t['description'] ?? ''),
                    'seo_title' => (string) ($t['seo_title'] ?? ''),
                    'seo_description' => (string) ($t['seo_description'] ?? ''),
                    'excerpt' => '',
                    'blocks' => (string) json_encode($t['blocks'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'html' => '',
                    'toc' => '[]',
                    'media_ids' => '',
                    'cover_media' => null,
                    'cover_alt' => '',
                    'render_version' => 0,
                    'status' => 'published',
                    'published_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        });
    } catch (\Throwable $e) {
        error_log('[migrations] guida non importata: ' . $e->getMessage());
    }
};

return [
    1 => [
        'mysql' => [
            "CREATE TABLE IF NOT EXISTS settings (
                k VARCHAR(64) NOT NULL PRIMARY KEY,
                v TEXT NULL
            )" . $mysqlTable,

            "CREATE TABLE IF NOT EXISTS users (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100) NOT NULL,
                email VARCHAR(191) NOT NULL,
                password_hash VARCHAR(255) NOT NULL,
                role VARCHAR(10) NOT NULL DEFAULT 'user',
                lang VARCHAR(10) NULL,
                created_at DATETIME NOT NULL,
                last_login_at DATETIME NULL,
                UNIQUE KEY uq_users_email (email)
            )" . $mysqlTable,

            "CREATE TABLE IF NOT EXISTS auth_tokens (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                user_id INT UNSIGNED NOT NULL,
                selector CHAR(24) NOT NULL,
                validator_hash CHAR(64) NOT NULL,
                expires_at DATETIME NOT NULL,
                created_at DATETIME NOT NULL,
                UNIQUE KEY uq_auth_selector (selector),
                KEY ix_auth_user (user_id),
                CONSTRAINT fk_auth_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            )" . $mysqlTable,

            "CREATE TABLE IF NOT EXISTS password_resets (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                user_id INT UNSIGNED NOT NULL,
                token_hash CHAR(64) NOT NULL,
                expires_at DATETIME NOT NULL,
                created_at DATETIME NOT NULL,
                UNIQUE KEY uq_reset_token (token_hash),
                CONSTRAINT fk_reset_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            )" . $mysqlTable,

            "CREATE TABLE IF NOT EXISTS projects (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                user_id INT UNSIGNED NULL,
                guest_id CHAR(32) NULL,
                title VARCHAR(150) NOT NULL,
                notation VARCHAR(10) NOT NULL DEFAULT 'box',
                data MEDIUMTEXT NOT NULL,
                thumb MEDIUMTEXT NULL,
                share_token VARCHAR(24) NOT NULL,
                share_enabled TINYINT(1) NOT NULL DEFAULT 1,
                views INT UNSIGNED NOT NULL DEFAULT 0,
                forked_from INT UNSIGNED NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                expires_at DATETIME NULL,
                UNIQUE KEY uq_projects_share (share_token),
                KEY ix_projects_user (user_id),
                KEY ix_projects_guest (guest_id),
                KEY ix_projects_expires (expires_at),
                CONSTRAINT fk_projects_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            )" . $mysqlTable,

            "CREATE TABLE IF NOT EXISTS rate_limits (
                rl_key VARCHAR(191) NOT NULL PRIMARY KEY,
                hits INT UNSIGNED NOT NULL DEFAULT 0,
                window_start INT UNSIGNED NOT NULL
            )" . $mysqlTable,

            "CREATE TABLE IF NOT EXISTS visits (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                created_at DATETIME NOT NULL,
                visit_date DATE NOT NULL,
                visit_hour TINYINT UNSIGNED NOT NULL,
                route VARCHAR(40) NOT NULL,
                path VARCHAR(191) NOT NULL,
                visitor CHAR(16) NOT NULL,
                referrer VARCHAR(191) NULL,
                device VARCHAR(10) NOT NULL,
                browser VARCHAR(30) NOT NULL,
                os VARCHAR(30) NOT NULL,
                lang VARCHAR(10) NOT NULL,
                user_id INT UNSIGNED NULL,
                KEY ix_visits_date (visit_date),
                KEY ix_visits_date_visitor (visit_date, visitor),
                KEY ix_visits_created (created_at)
            )" . $mysqlTable,

            "CREATE TABLE IF NOT EXISTS stat_events (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                created_at DATETIME NOT NULL,
                event_date DATE NOT NULL,
                name VARCHAR(40) NOT NULL,
                visitor CHAR(16) NOT NULL,
                meta VARCHAR(100) NULL,
                KEY ix_events_date_name (event_date, name)
            )" . $mysqlTable,
        ],

        'sqlite' => [
            "CREATE TABLE IF NOT EXISTS settings (
                k TEXT NOT NULL PRIMARY KEY,
                v TEXT NULL
            )",
            "CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE COLLATE NOCASE,
                password_hash TEXT NOT NULL,
                role TEXT NOT NULL DEFAULT 'user',
                lang TEXT NULL,
                created_at TEXT NOT NULL,
                last_login_at TEXT NULL
            )",
            "CREATE TABLE IF NOT EXISTS auth_tokens (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
                selector TEXT NOT NULL UNIQUE,
                validator_hash TEXT NOT NULL,
                expires_at TEXT NOT NULL,
                created_at TEXT NOT NULL
            )",
            "CREATE INDEX IF NOT EXISTS ix_auth_user ON auth_tokens(user_id)",
            "CREATE TABLE IF NOT EXISTS password_resets (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
                token_hash TEXT NOT NULL UNIQUE,
                expires_at TEXT NOT NULL,
                created_at TEXT NOT NULL
            )",
            "CREATE TABLE IF NOT EXISTS projects (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NULL REFERENCES users(id) ON DELETE CASCADE,
                guest_id TEXT NULL,
                title TEXT NOT NULL,
                notation TEXT NOT NULL DEFAULT 'box',
                data TEXT NOT NULL,
                thumb TEXT NULL,
                share_token TEXT NOT NULL UNIQUE,
                share_enabled INTEGER NOT NULL DEFAULT 1,
                views INTEGER NOT NULL DEFAULT 0,
                forked_from INTEGER NULL,
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL,
                expires_at TEXT NULL
            )",
            "CREATE INDEX IF NOT EXISTS ix_projects_user ON projects(user_id)",
            "CREATE INDEX IF NOT EXISTS ix_projects_guest ON projects(guest_id)",
            "CREATE INDEX IF NOT EXISTS ix_projects_expires ON projects(expires_at)",
            "CREATE TABLE IF NOT EXISTS rate_limits (
                rl_key TEXT NOT NULL PRIMARY KEY,
                hits INTEGER NOT NULL DEFAULT 0,
                window_start INTEGER NOT NULL
            )",
            "CREATE TABLE IF NOT EXISTS visits (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                created_at TEXT NOT NULL,
                visit_date TEXT NOT NULL,
                visit_hour INTEGER NOT NULL,
                route TEXT NOT NULL,
                path TEXT NOT NULL,
                visitor TEXT NOT NULL,
                referrer TEXT NULL,
                device TEXT NOT NULL,
                browser TEXT NOT NULL,
                os TEXT NOT NULL,
                lang TEXT NOT NULL,
                user_id INTEGER NULL
            )",
            "CREATE INDEX IF NOT EXISTS ix_visits_date ON visits(visit_date)",
            "CREATE INDEX IF NOT EXISTS ix_visits_date_visitor ON visits(visit_date, visitor)",
            "CREATE INDEX IF NOT EXISTS ix_visits_created ON visits(created_at)",
            "CREATE TABLE IF NOT EXISTS stat_events (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                created_at TEXT NOT NULL,
                event_date TEXT NOT NULL,
                name TEXT NOT NULL,
                visitor TEXT NOT NULL,
                meta TEXT NULL
            )",
            "CREATE INDEX IF NOT EXISTS ix_events_date_name ON stat_events(event_date, name)",
        ],
    ],

    // v2: statistiche dettagliate (paese, versioni, dispositivo, dati del browser) e bot
    2 => [
        'mysql' => [
            "ALTER TABLE visits
                ADD COLUMN view_token CHAR(16) NULL,
                ADD COLUMN page_lang VARCHAR(5) NULL,
                ADD COLUMN country CHAR(2) NULL,
                ADD COLUMN country_src VARCHAR(6) NULL,
                ADD COLUMN browser_ver VARCHAR(12) NULL,
                ADD COLUMN os_ver VARCHAR(16) NULL,
                ADD COLUMN device_brand VARCHAR(30) NULL,
                ADD COLUMN device_model VARCHAR(40) NULL,
                ADD COLUMN in_app VARCHAR(30) NULL,
                ADD COLUMN ref_page VARCHAR(191) NULL,
                ADD COLUMN utm_source VARCHAR(60) NULL,
                ADD COLUMN utm_medium VARCHAR(60) NULL,
                ADD COLUMN utm_campaign VARCHAR(80) NULL,
                ADD COLUMN screen VARCHAR(11) NULL,
                ADD COLUMN viewport_w SMALLINT UNSIGNED NULL,
                ADD COLUMN dpr VARCHAR(4) NULL,
                ADD COLUMN timezone VARCHAR(40) NULL,
                ADD COLUMN dark TINYINT(1) NULL,
                ADD COLUMN touch TINYINT(1) NULL,
                ADD COLUMN connection VARCHAR(8) NULL,
                ADD COLUMN load_ms INT UNSIGNED NULL,
                ADD COLUMN engaged_s INT UNSIGNED NULL,
                ADD COLUMN scroll_pct TINYINT UNSIGNED NULL,
                ADD KEY ix_visits_token (view_token)",
            "CREATE TABLE IF NOT EXISTS bot_hits (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                created_at DATETIME NOT NULL,
                visit_date DATE NOT NULL,
                bot VARCHAR(40) NOT NULL,
                category VARCHAR(10) NOT NULL,
                path VARCHAR(191) NOT NULL,
                KEY ix_bot_date (visit_date)
            )" . $mysqlTable,
        ],
        'sqlite' => array_merge(
            array_map(function ($col) {
                return 'ALTER TABLE visits ADD COLUMN ' . $col;
            }, [
                'view_token TEXT NULL', 'page_lang TEXT NULL', 'country TEXT NULL', 'country_src TEXT NULL',
                'browser_ver TEXT NULL', 'os_ver TEXT NULL', 'device_brand TEXT NULL', 'device_model TEXT NULL',
                'in_app TEXT NULL', 'ref_page TEXT NULL', 'utm_source TEXT NULL', 'utm_medium TEXT NULL',
                'utm_campaign TEXT NULL', 'screen TEXT NULL', 'viewport_w INTEGER NULL', 'dpr TEXT NULL',
                'timezone TEXT NULL', 'dark INTEGER NULL', 'touch INTEGER NULL', 'connection TEXT NULL',
                'load_ms INTEGER NULL', 'engaged_s INTEGER NULL', 'scroll_pct INTEGER NULL',
            ]),
            [
                "CREATE INDEX IF NOT EXISTS ix_visits_token ON visits(view_token)",
                "CREATE TABLE IF NOT EXISTS bot_hits (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    created_at TEXT NOT NULL,
                    visit_date TEXT NOT NULL,
                    bot TEXT NOT NULL,
                    category TEXT NOT NULL,
                    path TEXT NOT NULL
                )",
                "CREATE INDEX IF NOT EXISTS ix_bot_date ON bot_hits(visit_date)",
            ]
        ),
    ],

    // v3: statistiche compatte. Le visite dettagliate restano pochi giorni e ogni
    // notte vengono riassunte in totali giornalieri (stats_day) e conteggi per
    // dimensione (stats_daily: paese, browser, pagina...). Bot ed eventi
    // dell'editor diventano contatori giornalieri invece di una riga per richiesta.
    3 => [
        'mysql' => [
            "CREATE TABLE IF NOT EXISTS stats_day (
                day DATE NOT NULL PRIMARY KEY,
                views INT UNSIGNED NOT NULL DEFAULT 0,
                visitors INT UNSIGNED NOT NULL DEFAULT 0,
                bounces INT UNSIGNED NOT NULL DEFAULT 0,
                editor_visitors INT UNSIGNED NOT NULL DEFAULT 0,
                users INT UNSIGNED NOT NULL DEFAULT 0,
                measured INT UNSIGNED NOT NULL DEFAULT 0,
                dark INT UNSIGNED NOT NULL DEFAULT 0,
                touch INT UNSIGNED NOT NULL DEFAULT 0,
                scroll_n INT UNSIGNED NOT NULL DEFAULT 0,
                scroll_sum BIGINT UNSIGNED NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL
            )" . $mysqlTable,
            "CREATE TABLE IF NOT EXISTS stats_daily (
                day DATE NOT NULL,
                dim VARCHAR(16) NOT NULL,
                value VARCHAR(191) NOT NULL,
                views INT UNSIGNED NOT NULL DEFAULT 0,
                visitors INT UNSIGNED NOT NULL DEFAULT 0,
                total BIGINT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (dim, day, value),
                KEY ix_stats_daily_day (day)
            )" . $mysqlTable,
            "INSERT INTO stats_daily (day, dim, value, views, visitors, total)
                SELECT event_date, 'event', name, COUNT(*), COUNT(DISTINCT visitor), 0 FROM stat_events GROUP BY event_date, name",
            "INSERT INTO stats_daily (day, dim, value, views, visitors, total)
                SELECT visit_date, 'bot', bot, COUNT(*), 0, 0 FROM bot_hits GROUP BY visit_date, bot",
            "INSERT INTO stats_daily (day, dim, value, views, visitors, total)
                SELECT visit_date, 'botcat', category, COUNT(*), 0, 0 FROM bot_hits GROUP BY visit_date, category",
            "DROP TABLE IF EXISTS stat_events",
            "DROP TABLE IF EXISTS bot_hits",
        ],
        'sqlite' => [
            "CREATE TABLE IF NOT EXISTS stats_day (
                day TEXT NOT NULL PRIMARY KEY,
                views INTEGER NOT NULL DEFAULT 0,
                visitors INTEGER NOT NULL DEFAULT 0,
                bounces INTEGER NOT NULL DEFAULT 0,
                editor_visitors INTEGER NOT NULL DEFAULT 0,
                users INTEGER NOT NULL DEFAULT 0,
                measured INTEGER NOT NULL DEFAULT 0,
                dark INTEGER NOT NULL DEFAULT 0,
                touch INTEGER NOT NULL DEFAULT 0,
                scroll_n INTEGER NOT NULL DEFAULT 0,
                scroll_sum INTEGER NOT NULL DEFAULT 0,
                created_at TEXT NOT NULL
            )",
            "CREATE TABLE IF NOT EXISTS stats_daily (
                day TEXT NOT NULL,
                dim TEXT NOT NULL,
                value TEXT NOT NULL,
                views INTEGER NOT NULL DEFAULT 0,
                visitors INTEGER NOT NULL DEFAULT 0,
                total INTEGER NOT NULL DEFAULT 0,
                PRIMARY KEY (dim, day, value)
            )",
            "CREATE INDEX IF NOT EXISTS ix_stats_daily_day ON stats_daily(day)",
            "INSERT INTO stats_daily (day, dim, value, views, visitors, total)
                SELECT event_date, 'event', name, COUNT(*), COUNT(DISTINCT visitor), 0 FROM stat_events GROUP BY event_date, name",
            "INSERT INTO stats_daily (day, dim, value, views, visitors, total)
                SELECT visit_date, 'bot', bot, COUNT(*), 0, 0 FROM bot_hits GROUP BY visit_date, bot",
            "INSERT INTO stats_daily (day, dim, value, views, visitors, total)
                SELECT visit_date, 'botcat', category, COUNT(*), 0, 0 FROM bot_hits GROUP BY visit_date, category",
            "DROP TABLE IF EXISTS stat_events",
            "DROP TABLE IF EXISTS bot_hits",
        ],
    ],

    // v4: visite raggruppate in sessioni, visitatori di ritorno (dal browser,
    // senza identificativi) e azioni dell'editor collegate alla visita.
    // Il dettaglio resta stats.raw_days giorni (30), poi solo i totali.
    4 => [
        'mysql' => [
            "ALTER TABLE visits
                ADD COLUMN session CHAR(16) NULL,
                ADD COLUMN ret_gap SMALLINT UNSIGNED NULL,
                ADD COLUMN visit_n INT UNSIGNED NULL,
                ADD COLUMN first_src VARCHAR(100) NULL,
                ADD COLUMN first_age SMALLINT UNSIGNED NULL,
                ADD KEY ix_visits_date_session (visit_date, session)",
            "CREATE TABLE IF NOT EXISTS stats_events (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                created_at DATETIME NOT NULL,
                visit_date DATE NOT NULL,
                visitor CHAR(16) NOT NULL,
                session CHAR(16) NULL,
                name VARCHAR(40) NOT NULL,
                meta VARCHAR(60) NULL,
                KEY ix_stats_events_date (visit_date, session)
            )" . $mysqlTable,
            "ALTER TABLE stats_day
                ADD COLUMN sessions INT UNSIGNED NOT NULL DEFAULT 0,
                ADD COLUMN new_visitors INT UNSIGNED NOT NULL DEFAULT 0,
                ADD COLUMN ret_visitors INT UNSIGNED NOT NULL DEFAULT 0,
                ADD COLUMN act_sessions INT UNSIGNED NOT NULL DEFAULT 0",
        ],
        'sqlite' => [
            "ALTER TABLE visits ADD COLUMN session TEXT NULL",
            "ALTER TABLE visits ADD COLUMN ret_gap INTEGER NULL",
            "ALTER TABLE visits ADD COLUMN visit_n INTEGER NULL",
            "ALTER TABLE visits ADD COLUMN first_src TEXT NULL",
            "ALTER TABLE visits ADD COLUMN first_age INTEGER NULL",
            "CREATE INDEX IF NOT EXISTS ix_visits_date_session ON visits(visit_date, session)",
            "CREATE TABLE IF NOT EXISTS stats_events (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                created_at TEXT NOT NULL,
                visit_date TEXT NOT NULL,
                visitor TEXT NOT NULL,
                session TEXT NULL,
                name TEXT NOT NULL,
                meta TEXT NULL
            )",
            "CREATE INDEX IF NOT EXISTS ix_stats_events_date ON stats_events(visit_date, session)",
            "ALTER TABLE stats_day ADD COLUMN sessions INTEGER NOT NULL DEFAULT 0",
            "ALTER TABLE stats_day ADD COLUMN new_visitors INTEGER NOT NULL DEFAULT 0",
            "ALTER TABLE stats_day ADD COLUMN ret_visitors INTEGER NOT NULL DEFAULT 0",
            "ALTER TABLE stats_day ADD COLUMN act_sessions INTEGER NOT NULL DEFAULT 0",
        ],
    ],

    // v5: cognome nella registrazione (vuoto per gli utenti già iscritti)
    5 => [
        'mysql' => [
            "ALTER TABLE users ADD COLUMN surname VARCHAR(100) NULL AFTER name",
        ],
        'sqlite' => [
            "ALTER TABLE users ADD COLUMN surname TEXT NULL",
        ],
    ],

    // v6: nazionalità nella registrazione (codice ISO 3166-1; vuota per chi si è iscritto prima)
    6 => [
        'mysql' => [
            "ALTER TABLE users ADD COLUMN nationality CHAR(2) NULL AFTER surname",
        ],
        'sqlite' => [
            "ALTER TABLE users ADD COLUMN nationality TEXT NULL",
        ],
    ],

    // v7: conferma dell'email alla registrazione. Chi era già iscritto è
    // considerato confermato; verify_token è l'impronta del link mandato per email.
    7 => [
        'mysql' => [
            "ALTER TABLE users
                ADD COLUMN email_verified_at DATETIME NULL AFTER email,
                ADD COLUMN verify_token CHAR(64) NULL,
                ADD COLUMN verify_sent_at DATETIME NULL,
                ADD KEY ix_users_verify_token (verify_token)",
            "UPDATE users SET email_verified_at = created_at WHERE email_verified_at IS NULL",
        ],
        'sqlite' => [
            "ALTER TABLE users ADD COLUMN email_verified_at TEXT NULL",
            "ALTER TABLE users ADD COLUMN verify_token TEXT NULL",
            "ALTER TABLE users ADD COLUMN verify_sent_at TEXT NULL",
            "CREATE INDEX IF NOT EXISTS ix_users_verify_token ON users(verify_token)",
            "UPDATE users SET email_verified_at = created_at WHERE email_verified_at IS NULL",
        ],
    ],
    // Articoli: categorie, articoli con una versione per lingua, immagini caricate
    8 => [
        'mysql' => [
            "CREATE TABLE IF NOT EXISTS article_categories (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                position INT NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL
            )" . $mysqlTable,
            "CREATE TABLE IF NOT EXISTS article_category_texts (
                category_id INT UNSIGNED NOT NULL,
                lang VARCHAR(5) NOT NULL,
                name VARCHAR(120) NOT NULL,
                slug VARCHAR(140) NOT NULL,
                description VARCHAR(300) NOT NULL DEFAULT '',
                PRIMARY KEY (category_id, lang),
                UNIQUE KEY uq_article_cat_slug (lang, slug),
                CONSTRAINT fk_article_cat_texts FOREIGN KEY (category_id) REFERENCES article_categories(id) ON DELETE CASCADE
            )" . $mysqlTable,
            "CREATE TABLE IF NOT EXISTS articles (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                category_id INT UNSIGNED NULL,
                position INT NOT NULL DEFAULT 0,
                created_by INT UNSIGNED NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                KEY ix_articles_category (category_id),
                CONSTRAINT fk_articles_category FOREIGN KEY (category_id) REFERENCES article_categories(id) ON DELETE SET NULL
            )" . $mysqlTable,
            "CREATE TABLE IF NOT EXISTS article_texts (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                article_id INT UNSIGNED NOT NULL,
                lang VARCHAR(5) NOT NULL,
                slug VARCHAR(160) NOT NULL,
                title VARCHAR(200) NOT NULL,
                description VARCHAR(300) NOT NULL DEFAULT '',
                blocks MEDIUMTEXT NOT NULL,
                html MEDIUMTEXT NOT NULL,
                toc TEXT NOT NULL,
                media_ids VARCHAR(2000) NOT NULL DEFAULT '',
                cover_media INT UNSIGNED NULL,
                render_version INT NOT NULL DEFAULT 0,
                status VARCHAR(10) NOT NULL DEFAULT 'draft',
                published_at DATETIME NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                UNIQUE KEY uq_article_texts_lang (article_id, lang),
                UNIQUE KEY uq_article_texts_slug (lang, slug),
                KEY ix_article_texts_status (lang, status),
                CONSTRAINT fk_article_texts_article FOREIGN KEY (article_id) REFERENCES articles(id) ON DELETE CASCADE
            )" . $mysqlTable,
            "CREATE TABLE IF NOT EXISTS media (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                file VARCHAR(100) NOT NULL,
                small VARCHAR(100) NULL,
                mime VARCHAR(30) NOT NULL,
                width INT UNSIGNED NOT NULL,
                height INT UNSIGNED NOT NULL,
                bytes INT UNSIGNED NOT NULL,
                name VARCHAR(190) NOT NULL,
                created_by INT UNSIGNED NULL,
                created_at DATETIME NOT NULL,
                KEY ix_media_created (created_at)
            )" . $mysqlTable,
        ],
        'sqlite' => [
            "CREATE TABLE IF NOT EXISTS article_categories (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                position INTEGER NOT NULL DEFAULT 0,
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL
            )",
            "CREATE TABLE IF NOT EXISTS article_category_texts (
                category_id INTEGER NOT NULL REFERENCES article_categories(id) ON DELETE CASCADE,
                lang TEXT NOT NULL,
                name TEXT NOT NULL,
                slug TEXT NOT NULL,
                description TEXT NOT NULL DEFAULT '',
                PRIMARY KEY (category_id, lang),
                UNIQUE (lang, slug)
            )",
            "CREATE TABLE IF NOT EXISTS articles (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                category_id INTEGER NULL REFERENCES article_categories(id) ON DELETE SET NULL,
                position INTEGER NOT NULL DEFAULT 0,
                created_by INTEGER NULL,
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL
            )",
            "CREATE INDEX IF NOT EXISTS ix_articles_category ON articles(category_id)",
            "CREATE TABLE IF NOT EXISTS article_texts (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                article_id INTEGER NOT NULL REFERENCES articles(id) ON DELETE CASCADE,
                lang TEXT NOT NULL,
                slug TEXT NOT NULL,
                title TEXT NOT NULL,
                description TEXT NOT NULL DEFAULT '',
                blocks TEXT NOT NULL,
                html TEXT NOT NULL,
                toc TEXT NOT NULL,
                media_ids TEXT NOT NULL DEFAULT '',
                cover_media INTEGER NULL,
                render_version INTEGER NOT NULL DEFAULT 0,
                status TEXT NOT NULL DEFAULT 'draft',
                published_at TEXT NULL,
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL,
                UNIQUE (article_id, lang),
                UNIQUE (lang, slug)
            )",
            "CREATE INDEX IF NOT EXISTS ix_article_texts_status ON article_texts(lang, status)",
            "CREATE TABLE IF NOT EXISTS media (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                file TEXT NOT NULL,
                small TEXT NULL,
                mime TEXT NOT NULL,
                width INTEGER NOT NULL,
                height INTEGER NOT NULL,
                bytes INTEGER NOT NULL,
                name TEXT NOT NULL,
                created_by INTEGER NULL,
                created_at TEXT NOT NULL
            )",
            "CREATE INDEX IF NOT EXISTS ix_media_created ON media(created_at)",
        ],
    ],
    // Articoli: riassunto automatico (descrizione di riserva) e testo alternativo della copertina
    9 => [
        'mysql' => [
            "ALTER TABLE article_texts
                ADD COLUMN excerpt VARCHAR(300) NOT NULL DEFAULT '' AFTER description,
                ADD COLUMN cover_alt VARCHAR(300) NOT NULL DEFAULT '' AFTER cover_media",
        ],
        'sqlite' => [
            "ALTER TABLE article_texts ADD COLUMN excerpt TEXT NOT NULL DEFAULT ''",
            "ALTER TABLE article_texts ADD COLUMN cover_alt TEXT NOT NULL DEFAULT ''",
        ],
    ],
    // Pagine a sé (articoli senza categoria, indirizzo /pagina), titolo e descrizione
    // per Google separati da quelli mostrati nella pagina, e la guida come pagina a sé
    10 => [
        'mysql' => [
            "ALTER TABLE article_texts
                ADD COLUMN seo_title VARCHAR(200) NOT NULL DEFAULT '' AFTER description,
                ADD COLUMN seo_description VARCHAR(300) NOT NULL DEFAULT '' AFTER seo_title",
            $importGuide,
        ],
        'sqlite' => [
            "ALTER TABLE article_texts ADD COLUMN seo_title TEXT NOT NULL DEFAULT ''",
            "ALTER TABLE article_texts ADD COLUMN seo_description TEXT NOT NULL DEFAULT ''",
            $importGuide,
        ],
    ],
];
