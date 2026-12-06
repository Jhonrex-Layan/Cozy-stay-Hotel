<?php
require_once __DIR__ . '/functions.php';

/**
 * Returns the signed-in user, or null.
 * The account is re-checked against the database at most once a minute, so a
 * disabled account (or a changed role) takes effect without waiting for logout.
 */
function current_user(): ?array {
    $u = $_SESSION['user'] ?? null;
    if (!$u) return null;
    if (time() - (int)($_SESSION['user_checked'] ?? 0) >= 60) {
        try {
            $st = db()->prepare('SELECT id, username, full_name, role FROM users WHERE id = ? AND active = 1');
            $st->execute([$u['id']]);
            $fresh = $st->fetch();
        } catch (Throwable $e) {
            return $u; // database hiccup: keep the current session rather than logging everyone out
        }
        if (!$fresh) {
            unset($_SESSION['user'], $_SESSION['user_checked']);
            return null;
        }
        $u = $_SESSION['user'] = $fresh;
        $_SESSION['user_checked'] = time();
    }
    return $u;
}
function require_login(array $roles = []): void {
    $u = current_user();
    if (!$u) redirect('login.php');
    if ($roles && !in_array($u['role'], $roles, true) && $u['role'] !== 'admin') {
        http_response_code(403);
        exit('Access denied for your role.');
    }
}
function is_role(string ...$roles): bool { $u = current_user(); return $u && (in_array($u['role'], $roles, true) || $u['role'] === 'admin'); }
