<?php
/**
 * VELLUM — database layer (PDO, prepared statements only).
 */
require_once __DIR__ . '/config.php';

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        if (DB_DRIVER === 'sqlite') {
            $dir = dirname(DB_SQLITE);
            if (!is_dir($dir)) {
                @mkdir($dir, 0777, true);
            }
            $fresh = !file_exists(DB_SQLITE);
            $pdo = new PDO('sqlite:' . DB_SQLITE, null, null, $options);
            $pdo->exec('PRAGMA foreign_keys = ON');
            if ($fresh) {
                vellum_install_sqlite($pdo);
            }
        } else {
            $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        }
    } catch (PDOException $e) {
        http_response_code(500);
        echo '<!doctype html><meta charset="utf-8"><title>Database error</title>'
           . '<div style="font-family:system-ui;max-width:640px;margin:12vh auto;line-height:1.6">'
           . '<h2 style="color:#BC5A31">Cannot reach the database</h2>'
           . '<p>' . htmlspecialchars($e->getMessage()) . '</p>'
           . '<p><strong>Checklist:</strong></p><ol>'
           . '<li>Start <b>MySQL</b> in the XAMPP Control Panel.</li>'
           . '<li>Import <code>database.sql</code> in phpMyAdmin (it creates <code>' . DB_NAME . '</code>).</li>'
           . '<li>Confirm the credentials in <code>config/config.php</code>.</li>'
           . '</ol></div>';
        exit;
    }

    return $pdo;
}

/** Creates the same schema as database.sql, but for SQLite (portable demo build). */
function vellum_install_sqlite(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE users (
            id            INTEGER PRIMARY KEY AUTOINCREMENT,
            full_name     TEXT NOT NULL,
            email         TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            created_at    TEXT NOT NULL,
            last_login    TEXT NULL,
            login_count   INTEGER NOT NULL DEFAULT 0
        );
        CREATE TABLE biodata (
            id               INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id          INTEGER NOT NULL UNIQUE REFERENCES users(id) ON DELETE CASCADE,
            full_name        TEXT NOT NULL,
            dob              TEXT NULL,
            gender           TEXT NULL,
            phone            TEXT NULL,
            email            TEXT NULL,
            address          TEXT NULL,
            career_objective TEXT NULL,
            hobbies          TEXT NULL,
            achievements     TEXT NULL,
            languages        TEXT NULL,
            photo_path       TEXT NULL,
            created_at       TEXT NOT NULL,
            updated_at       TEXT NOT NULL
        );
        CREATE TABLE education (
            id          INTEGER PRIMARY KEY AUTOINCREMENT,
            biodata_id  INTEGER NOT NULL REFERENCES biodata(id) ON DELETE CASCADE,
            level       TEXT NOT NULL,
            institution TEXT NOT NULL,
            board       TEXT NULL,
            year_from   TEXT NULL,
            year_to     TEXT NULL,
            score       TEXT NULL,
            sort_order  INTEGER NOT NULL DEFAULT 0
        );
        CREATE TABLE projects (
            id          INTEGER PRIMARY KEY AUTOINCREMENT,
            biodata_id  INTEGER NOT NULL REFERENCES biodata(id) ON DELETE CASCADE,
            title       TEXT NOT NULL,
            tech        TEXT NULL,
            description TEXT NULL,
            sort_order  INTEGER NOT NULL DEFAULT 0
        );
        CREATE TABLE skills (
            id         INTEGER PRIMARY KEY AUTOINCREMENT,
            biodata_id INTEGER NOT NULL REFERENCES biodata(id) ON DELETE CASCADE,
            name       TEXT NOT NULL,
            level      INTEGER NOT NULL DEFAULT 3,
            sort_order INTEGER NOT NULL DEFAULT 0
        );
        CREATE TABLE preferences (
            id            INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id       INTEGER NOT NULL UNIQUE REFERENCES users(id) ON DELETE CASCADE,
            template      TEXT NOT NULL DEFAULT 'classic',
            font_family   TEXT NOT NULL DEFAULT 'times',
            font_size     INTEGER NOT NULL DEFAULT 11,
            font_color    TEXT NOT NULL DEFAULT '#1B2430',
            accent_color  TEXT NOT NULL DEFAULT '#BC5A31',
            bg_color      TEXT NOT NULL DEFAULT '#FFFFFF',
            heading_style TEXT NOT NULL DEFAULT 'rule',
            text_align    TEXT NOT NULL DEFAULT 'left',
            updated_at    TEXT NOT NULL
        );
    ");
}
