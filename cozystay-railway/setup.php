<?php
// One-time installer (local/XAMPP use). On Railway the schema is installed automatically at startup,
// so this page is disabled there unless ALLOW_SETUP=1 is set.
if (getenv('RAILWAY_ENVIRONMENT') && getenv('ALLOW_SETUP') !== '1') { http_response_code(404); exit('Not found'); }
// One-time installer: creates database, tables, default users, room types and sample rooms.
require_once __DIR__ . '/config.php';
$log = [];
$created = false;
try {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $sql = file_get_contents(__DIR__ . '/database.sql');
    $sql = str_replace('cozystay_db', DB_NAME, $sql);
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) $pdo->exec($stmt);
    $log[] = 'Database and tables ready.';
    $pdo->exec('USE `' . DB_NAME . '`');

    if (!$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn()) {
        $ins = $pdo->prepare('INSERT INTO users (username,password_hash,full_name,role) VALUES (?,?,?,?)');
        $ins->execute(['admin', password_hash('admin123', PASSWORD_DEFAULT), 'Administrator', 'admin']);
        $ins->execute(['frontdesk', password_hash('desk123', PASSWORD_DEFAULT), 'Front Desk Staff', 'front_desk']);
        $ins->execute(['housekeeping', password_hash('clean123', PASSWORD_DEFAULT), 'Housekeeping Staff', 'housekeeping']);
        $log[] = 'Default users created.';
        $created = true;
    }
    if (!$pdo->query('SELECT COUNT(*) FROM settings')->fetchColumn()) {
        $pdo->exec("INSERT INTO settings (k,v) VALUES ('tax_rate','12'),('checkout_time','12:00')");
    }
    if (!$pdo->query('SELECT COUNT(*) FROM room_types')->fetchColumn()) {
        $pdo->exec("INSERT INTO room_types (name,base_rate,capacity,description) VALUES
          ('Standard Single',1200,1,'Single bed, fan/AC, private bath'),
          ('Standard Double',1800,2,'Double bed, AC, TV, private bath'),
          ('Deluxe Twin',2500,3,'Two beds, AC, TV, mini fridge'),
          ('Family Suite',3800,5,'Two rooms, AC, TV, kitchenette')");
        $types = $pdo->query('SELECT id FROM room_types ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
        $room = $pdo->prepare('INSERT INTO rooms (room_number,floor,type_id) VALUES (?,?,?)');
        for ($f = 1; $f <= 3; $f++) for ($n = 1; $n <= 6; $n++) $room->execute([$f . '0' . $n, $f, $types[min(3, intdiv($n - 1, 2) + ($f > 2 ? 1 : 0))]]);
        $log[] = '18 sample rooms created.';
    }
    if (!$created) $log[] = 'Already installed - existing users were left untouched. Delete setup.php from the server.';
    $ok = true;
} catch (Throwable $ex) { $ok = false; $log[] = 'Error: ' . $ex->getMessage(); }
?><!doctype html><html><head><meta charset="utf-8"><title>Setup</title><link rel="icon" type="image/png" href="assets/img/favicon.png"><link rel="stylesheet" href="assets/css/style.css"></head>
<body class="login-body"><div class="login-card">
<div style="text-align:center"><img src="assets/img/logo.png" style="width:260px" alt=""></div><h2>System Setup</h2>
<?php foreach ($log as $l): ?><p class="<?= $ok ? 'ok' : 'err' ?>"><?= htmlspecialchars($l) ?></p><?php endforeach; ?>
<?php if ($ok && $created): ?><p><b>Logins:</b> admin / admin123 &middot; frontdesk / desk123 &middot; housekeeping / clean123</p>
<p class="muted">Change these passwords in Users, then delete setup.php.</p><?php endif; ?>
<?php if ($ok): ?>
<a class="btn" href="login.php">Go to login</a><?php endif; ?>
</div></body></html>
