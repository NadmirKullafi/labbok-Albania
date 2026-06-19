<?php
// ─────────────────────────────────────────────────────────────
//  LABBOK — application configuration
//  Edit the database credentials to match your phpMyAdmin / MySQL.
//  XAMPP defaults are user "root" with an empty password.
// ─────────────────────────────────────────────────────────────
declare(strict_types=1);

// Database
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'labbok');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// All tables are prefixed with this. Use tbl('users') -> "labbok_users".
define('TBL_PREFIX', 'labbok_');
function tbl(string $name): string { return TBL_PREFIX . $name; }

// Site
define('SITE_NAME', 'LABBOK');

// Base URL path the app is served from. If you put this folder at
// http://localhost/labbok-store/ leave it as "/labbok-store".
// If it is the web root, set it to "".
define('BASE_URL', '/labbok-store');

// Sessions
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Europe/Tirane');
