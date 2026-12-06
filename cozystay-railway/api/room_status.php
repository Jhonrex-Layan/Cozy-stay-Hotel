<?php
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');
if (!current_user()) { http_response_code(401); echo json_encode(['ok' => false, 'error' => 'auth']); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }
csrf_check();
$id = (int)($_POST['room_id'] ?? 0);
$status = $_POST['status'] ?? '';
if (!isset(ROOM_STATUSES[$status]) || $status === 'occupied') { echo json_encode(['ok' => false, 'error' => 'Invalid status']); exit; }
$pdo = db();
$chk = $pdo->prepare("SELECT r.room_number, (SELECT COUNT(*) FROM stays s WHERE s.room_id = r.id AND s.status = 'active') AS busy FROM rooms r WHERE r.id = ?");
$chk->execute([$id]);
$r = $chk->fetch();
if (!$r) { echo json_encode(['ok' => false, 'error' => 'Room not found']); exit; }
if ($r['busy']) { echo json_encode(['ok' => false, 'error' => 'Room has an active guest. Check out first.']); exit; }
$pdo->prepare('UPDATE rooms SET status = ? WHERE id = ?')->execute([$status, $id]);
log_activity('room_status', 'Room ' . $r['room_number'] . ' set to ' . ROOM_STATUSES[$status]);
echo json_encode(['ok' => true]);
