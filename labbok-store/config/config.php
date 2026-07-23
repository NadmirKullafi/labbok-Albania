<?php
// ─────────────────────────────────────────────────────────────
//  LABBOK — application configuration
//  Edit the database credentials to match your phpMyAdmin / MySQL.
//  XAMPP defaults are user "root" with an empty password.
// ─────────────────────────────────────────────────────────────
declare(strict_types=1);

// Error handling. php.ini ships display_errors=On, which would print stack traces —
// file paths, SQL, the DB structure — straight to visitors on any uncaught error.
// Always log; only display to a local developer. Flip DEV off (or unset) in production.
$__local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
ini_set('display_errors', $__local ? '1' : '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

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

// ── Contact / physical location ──
define('CONTACT_PHONE', '+355 69 2750 364');
define('CONTACT_EMAIL', 'hello@labbok.al');
define('CONTACT_ADDRESS', 'Liqeni i Thatë, Tiranë, Shqipëri');
define('CONTACT_MAPS_URL', 'https://maps.google.com/?q=' . rawurlencode('Liqeni i Thatë, Tiranë, Shqipëri'));
define('INSTAGRAM_HANDLE', '@labbok.al');
define('INSTAGRAM_URL', 'https://instagram.com/labbok.al');

// ── Integrations (leave blank to disable that feature gracefully) ──
// tawk.to live chat: from your tawk.to dashboard → Administration → Channels →
// Chat Widget → "Direct Chat Link" (the two IDs in the embed src).
define('TAWK_PROPERTY_ID', '');   // e.g. '5f1a2b3c4d5e6f7a8b9c0d1e'
define('TAWK_WIDGET_ID', 'default');

// Google reCAPTCHA v3 (https://www.google.com/recaptcha/admin)
define('RECAPTCHA_SITE_KEY', '');
define('RECAPTCHA_SECRET', '');

// Anthropic (Claude) AI shopping assistant. Key stays server-side only.
// Prefer the ANTHROPIC_API_KEY environment variable over hard-coding.
define('ANTHROPIC_API_KEY', getenv('ANTHROPIC_API_KEY') ?: '');
define('ANTHROPIC_MODEL', 'claude-opus-4-8');

// Base URL path the app is served from. If you put this folder at
// http://localhost/labbok-store/ leave it as "/labbok-store".
// If it is the web root, set it to "".
define('BASE_URL', '/labbok-store');

// Sessions.
// Harden the cookie BEFORE session_start(): without HttpOnly a page script (or a bad
// CDN response — Tailwind and, on the 2FA page, a jsDelivr script both load third-party
// JS) can read document.cookie and steal the session, including staff sessions. SameSite=Lax
// blunts CSRF; Secure is derived from the request so the XAMPP HTTP dev box keeps working
// while production over HTTPS gets the flag automatically. use_strict_mode=1 stops PHP from
// adopting a session id the client invented — the precondition for session fixation.
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    $secure = (($_SERVER['HTTPS'] ?? '') !== '' && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => BASE_URL !== '' ? BASE_URL : '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => $secure,
    ]);
    session_start();
}

date_default_timezone_set('Europe/Tirane');
