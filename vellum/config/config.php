<?php
/**
 * VELLUM — Bio-data Studio
 * Global configuration.
 *
 * For XAMPP (default): keep DB_DRIVER = 'mysql' and the credentials below.
 * The sandbox/test build can use 'sqlite' to run with zero setup.
 */

// ---------- Database ----------
define('DB_DRIVER', 'mysql');          // 'mysql'  (XAMPP)  |  'sqlite' (portable demo)
define('DB_HOST',   '127.0.0.1');
define('DB_PORT',   '3306');
define('DB_NAME',   'vellum_biodata');
define('DB_USER',   'root');
define('DB_PASS',   '');               // XAMPP default is an empty password
define('DB_SQLITE',  __DIR__ . '/../storage/vellum.sqlite');

// ---------- Application ----------
define('APP_NAME',  'Vellum');
define('APP_TAG',   'Bio-data Studio');
define('APP_SUB',   'Online Bio-data Creation, Customization &amp; Management System');
define('BASE_URL',  rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/'));

// ---------- Uploads ----------
define('PHOTO_DIR',      __DIR__ . '/../uploads/photos');
define('PHOTO_URL',      'uploads/photos');
define('PHOTO_MAX_BYTES', 2 * 1024 * 1024);   // 2 MB
define('PHOTO_MAX_W', 520);                   // stored photo is re-encoded to this width

// ---------- Session ----------
define('SESSION_NAME', 'VELLUMSESSID');
define('SESSION_TTL',  60 * 60 * 4);          // 4 hours of inactivity

// ---------- Errors (set false before submission/demo) ----------
define('DEV_MODE', true);

date_default_timezone_set('Asia/Kolkata');

if (DEV_MODE) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(0);
}
