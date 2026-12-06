<?php
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');
header('Cache-Control: no-store');
if (!current_user()) { http_response_code(401); echo json_encode(['error' => 'auth']); exit; }
$pdo = db();
$rooms = $pdo->query("SELECT r.id, r.room_number, r.floor, r.status, r.notes, rt.name AS type_name, rt.base_rate,
    s.id AS stay_id, s.check_in, s.expected_checkout, g.full_name AS guest
  FROM rooms r JOIN room_types rt ON rt.id = r.type_id
  LEFT JOIN stays s ON s.room_id = r.id AND s.status = 'active'
  LEFT JOIN guests g ON g.id = s.guest_id
  ORDER BY r.floor, r.room_number")->fetchAll();
$now = time();
$stats = ['total' => 0, 'available' => 0, 'occupied' => 0, 'cleaning' => 0, 'maintenance' => 0, 'reserved' => 0, 'overdue' => 0];
foreach ($rooms as &$r) {
    $r['id'] = (int)$r['id'];
    $r['overdue'] = $r['stay_id'] && strtotime($r['expected_checkout']) < $now;
    $r['checkin_fmt'] = $r['check_in'] ? date('M j, g:i A', strtotime($r['check_in'])) : null;
    $r['due_fmt'] = $r['expected_checkout'] ? date('M j, g:i A', strtotime($r['expected_checkout'])) : null;
    $stats['total']++; $stats[$r['status']]++;
    if ($r['overdue']) $stats['overdue']++;
}
unset($r);
$stats['occupancy'] = $stats['total'] ? round($stats['occupied'] / $stats['total'] * 100) : 0;
$today = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE DATE(created_at) = CURDATE()")->fetchColumn();
$feed = $pdo->query("SELECT a.action, a.details, a.created_at, u.full_name FROM activity_log a LEFT JOIN users u ON u.id = a.user_id WHERE a.action <> 'login_failed' ORDER BY a.id DESC LIMIT 12")->fetchAll();
foreach ($feed as &$f) $f['time'] = date('g:i:s A', strtotime($f['created_at']));
unset($f);
echo json_encode(['rooms' => $rooms, 'stats' => $stats, 'today_revenue' => (float)$today, 'feed' => $feed, 'server_time' => date('g:i:s A')]);
