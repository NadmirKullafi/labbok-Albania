<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/helpers.php';

/**
 * Append an audit row. Call this from every staff write (create/update/delete)
 * so "who changed what" is answerable. $changes is an associative array, e.g.
 *   ['price' => ['old' => 1800, 'new' => 1900]]
 */
function audit_log(string $action, string $entityType, ?string $entityId = null, ?array $changes = null): void
{
    $actor = $_SESSION['user_id'] ?? null;
    $role  = null;
    if ($actor) {
        $s = db()->prepare('SELECT role FROM ' . tbl('users') . ' WHERE id = ?');
        $s->execute([$actor]);
        $role = $s->fetchColumn() ?: null;
    }
    $stmt = db()->prepare(
        'INSERT INTO ' . tbl('audit_log') .
        ' (id, actor_id, actor_role, action, entity_type, entity_id, changes, ip)' .
        ' VALUES (?,?,?,?,?,?,?,?)'
    );
    $stmt->execute([
        uuid(), $actor, $role, $action, $entityType, $entityId,
        $changes !== null ? json_encode($changes, JSON_UNESCAPED_UNICODE) : null,
        $_SERVER['REMOTE_ADDR'] ?? null,
    ]);
}

/** Record a login-activity event (login / logout / failed / 2fa_challenge). */
function log_login(?string $userId, string $email, string $event): void
{
    $stmt = db()->prepare(
        'INSERT INTO ' . tbl('login_activity') .
        ' (id, user_id, email, event, ip, user_agent) VALUES (?,?,?,?,?,?)'
    );
    $stmt->execute([
        uuid(), $userId, $email, $event,
        $_SERVER['REMOTE_ADDR'] ?? null,
        substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
    ]);
}
