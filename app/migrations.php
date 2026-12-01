<?php
/**
 * Migrazioni dello schema. Per modificare il database in futuro aggiungere
 * una nuova versione (2, 3, ...) con le istruzioni per MySQL e SQLite.
 * Non modificare le versioni già pubblicate.
 */
$mysqlTable = ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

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
];
