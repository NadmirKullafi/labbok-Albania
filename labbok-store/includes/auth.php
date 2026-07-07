<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/audit.php';

const ROLES = ['customer', 'sales', 'admin', 'superadmin'];

/** The logged-in user row, or null. Cached per request. */
function current_user(): ?array
{
    static $cache = false;
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    if ($cache !== false && is_array($cache) && $cache['id'] === $_SESSION['user_id']) {
        return $cache;
    }
    $stmt = db()->prepare('SELECT * FROM ' . tbl('users') . ' WHERE id = ? LIMIT 1');
    $stmt->execute([$_SESSION['user_id']]);
    $cache = $stmt->fetch() ?: null;
    return $cache;
}

function is_logged_in(): bool { return current_user() !== null; }

function user_role(): ?string { $u = current_user(); return $u['role'] ?? null; }

function is_staff(): bool { return in_array(user_role(), ['sales', 'admin', 'superadmin'], true); }

/** Require a signed-in user, else bounce to login. */
function require_login(): void
{
    if (!is_logged_in()) {
        flash('Please sign in to continue.', 'err');
        redirect('/auth/login.php');
    }
}

/** Require one of $roles, else 403. */
function require_role(array $roles): void
{
    require_login();
    if (!in_array(user_role(), $roles, true)) {
        http_response_code(403);
        die('403 — You do not have permission to view this page.');
    }
}

// ── Permission matrix (mirrors the approved design) ──────────────
function can_manage_catalog(): bool { return in_array(user_role(), ['admin', 'superadmin'], true); } // create/delete products & categories
function can_create_order(): bool   { return is_staff(); }
function can_delete_order(): bool   { return user_role() === 'superadmin'; }     // SA only
function can_view_audit(): bool     { return in_array(user_role(), ['admin', 'superadmin'], true); }
function can_manage_settings(): bool { return in_array(user_role(), ['admin', 'superadmin'], true); } // shipping/currency config
function can_view_superadmin_audit(): bool { return user_role() === 'superadmin'; }

/** Whether the current user may assign $targetRole to someone. */
function can_manage_role(string $targetRole): bool
{
    $r = user_role();
    if ($r === 'superadmin') return true;          // SA manages everyone
    if ($r === 'admin')      return $targetRole === 'sales'; // Admin manages Sales only
    return false;
}

/**
 * Register a new customer. Returns [bool ok, string idOrError].
 */
function register_user(string $email, string $password, string $fullName, ?string $phone = null): array
{
    $email = strtolower(trim($email));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return [false, 'Please enter a valid email address.'];
    }
    if (strlen($password) < 8) {
        return [false, 'Password must be at least 8 characters.'];
    }
    $exists = db()->prepare('SELECT id FROM ' . tbl('users') . ' WHERE email = ?');
    $exists->execute([$email]);
    if ($exists->fetch()) {
        return [false, 'An account with that email already exists.'];
    }
    $id   = uuid();
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = db()->prepare(
        'INSERT INTO ' . tbl('users') .
        ' (id, email, password_hash, full_name, phone, role) VALUES (?,?,?,?,?,?)'
    );
    $stmt->execute([$id, $email, $hash, trim($fullName), $phone ?: null, 'customer']);
    return [true, $id];
}

/**
 * Verify email + password WITHOUT starting a session (so callers can insert a
 * 2FA step). Returns [bool ok, array|string user-or-error]. Logs failures.
 */
function verify_credentials(string $email, string $password): array
{
    $email = strtolower(trim($email));
    $stmt  = db()->prepare('SELECT * FROM ' . tbl('users') . ' WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $u = $stmt->fetch();

    if (!$u || !password_verify($password, $u['password_hash'])) {
        log_login($u['id'] ?? null, $email, 'failed');
        return [false, 'Invalid email or password.'];
    }
    return [true, $u];
}

/** Finalize a login: rotate the session id, set the user, log the event. */
function complete_login(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    unset($_SESSION['2fa_pending']);
    log_login($user['id'], $user['email'], 'login');
}

/**
 * Convenience full login with no 2FA step (used after registration).
 * Returns [bool ok, array|string user-or-error].
 */
function login_user(string $email, string $password): array
{
    [$ok, $res] = verify_credentials($email, $password);
    if (!$ok) return [false, $res];
    complete_login($res);
    return [true, $res];
}

function logout_user(): void
{
    $u = current_user();
    if ($u) {
        log_login($u['id'], $u['email'], 'logout');
    }
    // Clear and rotate the session id, but keep the session alive so a
    // post-logout flash message can still be written and shown.
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
}
