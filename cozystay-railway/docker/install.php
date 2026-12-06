<?php
// CLI installer run at container start. Safe to run on every deploy: it only creates what is missing.
if (PHP_SAPI !== 'cli') { exit(1); }
require '/var/www/html/config.php';

$tries = 30; $pdo = null;
while ($tries-- > 0) {
    try {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        break;
    } catch (Throwable $e) { fwrite(STDERR, "Waiting for database... (" . $e->getMessage() . ")\n"); sleep(2); }
}
if (!$pdo) { fwrite(STDERR, "Could not connect to the database. Check the MySQL variables.\n"); exit(1); }

// Schema (skip the CREATE DATABASE / USE lines: Railway already provides the database)
$sql = file_get_contents('/var/www/html/database.sql');
foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
    $first = strtoupper(substr(ltrim(preg_replace('/^(--[^\n]*\n)+/', '', $stmt)), 0, 6));
    if ($first === 'CREATE' && stripos($stmt, 'CREATE DATABASE') !== false) continue;
    if (stripos(ltrim($stmt), 'USE ') === 0) continue;
    if ($stmt === '') continue;
    $pdo->exec($stmt);
}
echo "Schema ready.\n";

if (!$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn()) {
    $accounts = [
        ['admin',        'ADMIN_PASSWORD',        'Administrator',      'admin'],
        ['frontdesk',    'FRONTDESK_PASSWORD',    'Front Desk Staff',   'front_desk'],
        ['housekeeping', 'HOUSEKEEPING_PASSWORD', 'Housekeeping Staff', 'housekeeping'],
    ];
    $ins = $pdo->prepare('INSERT INTO users (username,password_hash,full_name,role) VALUES (?,?,?,?)');
    foreach ($accounts as [$user, $envKey, $name, $role]) {
        $pw = getenv($envKey);
        $generated = false;
        if ($pw === false || strlen($pw) < 8) { $pw = bin2hex(random_bytes(6)); $generated = true; }
        $ins->execute([$user, password_hash($pw, PASSWORD_DEFAULT), $name, $role]);
        echo $generated ? "Created $user with generated password: $pw   (change it in Staff Users)\n" : "Created $user with the password from $envKey.\n";
    }
}
if (!$pdo->query('SELECT COUNT(*) FROM settings')->fetchColumn())
    $pdo->exec("INSERT INTO settings (k,v) VALUES ('tax_rate','12'),('checkout_time','12:00')");
if (!$pdo->query('SELECT COUNT(*) FROM room_types')->fetchColumn()) {
    $pdo->exec("INSERT INTO room_types (name,base_rate,capacity,description) VALUES
      ('Standard Single',1200,1,'Single bed, fan/AC, private bath'),
      ('Standard Double',1800,2,'Double bed, AC, TV, private bath'),
      ('Deluxe Twin',2500,3,'Two beds, AC, TV, mini fridge'),
      ('Family Suite',3800,5,'Two rooms, AC, TV, kitchenette')");
    $types = $pdo->query('SELECT id FROM room_types ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
    $room = $pdo->prepare('INSERT INTO rooms (room_number,floor,type_id) VALUES (?,?,?)');
    for ($f = 1; $f <= 3; $f++) for ($n = 1; $n <= 6; $n++)
        $room->execute([$f . '0' . $n, $f, $types[min(3, intdiv($n - 1, 2) + ($f > 2 ? 1 : 0))]]);
    echo "18 sample rooms created.\n";
}
echo "Install check complete.\n";
