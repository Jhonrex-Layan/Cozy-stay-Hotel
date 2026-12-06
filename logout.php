<?php
require_once __DIR__ . '/includes/auth.php';
try { if (!empty($_SESSION['user'])) log_activity('logout', $_SESSION['user']['full_name'] . ' signed out'); } catch (Throwable $e) {}
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();
header('Location: login.php');
exit;
