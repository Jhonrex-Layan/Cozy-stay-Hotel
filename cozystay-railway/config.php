<?php
// Cozy Stay Hotel - configuration
// Reads Railway's MySQL variables (MYSQLHOST, MYSQLPORT, ...) when present; falls back to XAMPP defaults locally.
function env_or(string $key, $default) { $v = getenv($key); return ($v === false || $v === '') ? $default : $v; }

define('DB_HOST', env_or('DB_HOST', env_or('MYSQLHOST', 'localhost')));
define('DB_PORT', (int) env_or('DB_PORT', env_or('MYSQLPORT', 3306)));
define('DB_NAME', env_or('DB_NAME', env_or('MYSQLDATABASE', 'cozystay_db')));
define('DB_USER', env_or('DB_USER', env_or('MYSQLUSER', 'root')));
define('DB_PASS', env_or('DB_PASS', env_or('MYSQLPASSWORD', '')));
define('APP_NAME', 'Cozy Stay Hotel');
define('APP_TAGLINE', 'Relax. Unwind. Feel at Home.');
define('POLL_SECONDS', 5);          // real-time monitor refresh interval
date_default_timezone_set('Asia/Manila');

// Behind Railway's proxy REMOTE_ADDR is the proxy, so use the address the proxy appended to X-Forwarded-For.
function client_ip(): string {
    if (getenv('RAILWAY_ENVIRONMENT') || getenv('TRUST_PROXY')) {
        $xff = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
        if ($xff !== '') { $parts = array_map('trim', explode(',', $xff)); $ip = end($parts); if (filter_var($ip, FILTER_VALIDATE_IP)) return $ip; }
    }
    return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
}
function is_https(): bool {
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}
