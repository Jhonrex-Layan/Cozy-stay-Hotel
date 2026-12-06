<?php
require_once __DIR__ . '/includes/auth.php';
require_login(['front_desk', 'housekeeping']);
$pdo = db();
$desk = is_role('front_desk');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        $a = $_POST['action'] ?? '';
        if (!$desk) throw new Exception('Only front desk or admin can edit rooms.');
        if ($a === 'add_room') {
            if (trim($_POST['room_number'] ?? '') === '') throw new Exception('Room number is required.');
            $pdo->prepare('INSERT INTO rooms (room_number, floor, type_id, notes) VALUES (?,?,?,?)')->execute([trim($_POST['room_number']), (int)$_POST['floor'], (int)$_POST['type_id'], trim($_POST['notes'])]);
            log_activity('room_added', 'Room ' . trim($_POST['room_number']) . ' added'); flash('Room added.');
        } elseif ($a === 'edit_room') {
            $pdo->prepare('UPDATE rooms SET floor = ?, type_id = ?, notes = ? WHERE id = ?')->execute([(int)$_POST['floor'], (int)$_POST['type_id'], trim($_POST['notes']), (int)$_POST['id']]);
            flash('Room updated.');
        } elseif ($a === 'add_type') {
            if (!is_role('admin')) throw new Exception('Admin only.');
            $pdo->prepare('INSERT INTO room_types (name, base_rate, capacity, description) VALUES (?,?,?,?)')->execute([trim($_POST['name']), (float)$_POST['base_rate'], (int)$_POST['capacity'], trim($_POST['description'])]);
            flash('Room type added.');
        } elseif ($a === 'edit_type') {
            if (!is_role('admin')) throw new Exception('Admin only.');
            $pdo->prepare('UPDATE room_types SET name = ?, base_rate = ?, capacity = ? WHERE id = ?')->execute([trim($_POST['name']), (float)$_POST['base_rate'], (int)$_POST['capacity'], (int)$_POST['id']]);
            flash('Room type updated.');
        }
    } catch (Throwable $ex) { flash(strpos($ex->getMessage(), 'Duplicate') !== false ? 'Room number already exists.' : $ex->getMessage(), 'err'); }
    redirect('rooms.php');
}
$types = $pdo->query('SELECT * FROM room_types ORDER BY base_rate')->fetchAll();
$rooms = $pdo->query('SELECT r.*, rt.name AS type_name FROM rooms r JOIN room_types rt ON rt.id = r.type_id ORDER BY r.room_number')->fetchAll();
$title = 'Rooms & Rates';
$subtitle = 'Room inventory, types and nightly rates.';
include __DIR__ . '/includes/header.php';
?>
<div class="card"><h3 style="margin-top:0">Rooms</h3><table><tr><th>Room</th><th>Floor</th><th>Type</th><th>Status</th><th>Notes</th><?php if ($desk): ?><th></th><?php endif; ?></tr>
<?php foreach ($rooms as $r): $fid = 'rf' . (int)$r['id']; ?><tr>
<td><b><?= e($r['room_number']) ?></b><?php if ($desk): ?><form id="<?= $fid ?>" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="edit_room"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"></form><?php endif; ?></td>
<?php if ($desk): ?><td><input form="<?= $fid ?>" type="number" name="floor" value="<?= (int)$r['floor'] ?>" style="width:70px"></td>
<td><select form="<?= $fid ?>" name="type_id"><?php foreach ($types as $t): ?><option value="<?= $t['id'] ?>" <?= $t['id'] == $r['type_id'] ? 'selected' : '' ?>><?= e($t['name']) ?></option><?php endforeach; ?></select></td>
<td><span class="badge s-<?= e($r['status']) ?>"><?= e(ROOM_STATUSES[$r['status']] ?? $r['status']) ?></span></td><td><input form="<?= $fid ?>" name="notes" value="<?= e($r['notes']) ?>"></td><td><button form="<?= $fid ?>" class="btn sm">Save</button></td>
<?php else: ?><td><?= (int)$r['floor'] ?></td><td><?= e($r['type_name']) ?></td><td><span class="badge s-<?= e($r['status']) ?>"><?= e(ROOM_STATUSES[$r['status']] ?? $r['status']) ?></span></td><td><?= e($r['notes']) ?></td><?php endif; ?>
</tr><?php endforeach; ?></table>
<p class="muted">Change live status (cleaning, maintenance, available) from the Live Monitor.</p></div>
<?php if ($desk): ?>
<div class="grid g2">
<form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="action" value="add_room"><h3 style="margin-top:0">Add room</h3>
<div class="row"><div><label>Room number</label><input name="room_number" required></div><div><label>Floor</label><input type="number" name="floor" value="1"></div>
<div><label>Type</label><select name="type_id"><?php foreach ($types as $t): ?><option value="<?= $t['id'] ?>"><?= e($t['name']) ?></option><?php endforeach; ?></select></div><div><label>Notes</label><input name="notes"></div></div><p><button>Add room</button></p></form>
<div class="card"><h3 style="margin-top:0">Room types & rates</h3>
<?php foreach ($types as $t): ?><form method="post" class="row" style="align-items:end;margin-bottom:8px"><?= csrf_field() ?><input type="hidden" name="action" value="edit_type"><input type="hidden" name="id" value="<?= $t['id'] ?>">
<div><input name="name" value="<?= e($t['name']) ?>" <?= is_role('admin') ? '' : 'readonly' ?>></div><div><input type="number" step="0.01" name="base_rate" value="<?= $t['base_rate'] ?>" <?= is_role('admin') ? '' : 'readonly' ?>></div><div><input type="number" name="capacity" value="<?= $t['capacity'] ?>" <?= is_role('admin') ? '' : 'readonly' ?>></div><?php if (is_role('admin')): ?><div><button class="btn sm">Save</button></div><?php endif; ?></form><?php endforeach; ?>
<?php if (is_role('admin')): ?><form method="post" class="row" style="align-items:end"><?= csrf_field() ?><input type="hidden" name="action" value="add_type"><div><label>New type</label><input name="name" required></div><div><label>Rate</label><input type="number" step="0.01" name="base_rate" required></div><div><label>Capacity</label><input type="number" name="capacity" value="2"></div><input type="hidden" name="description" value=""><div><button class="btn sm gold">Add type</button></div></form><?php endif; ?>
<p class="muted">Columns: name · nightly rate · capacity. Rate changes only affect future check-ins.</p></div></div>
<?php endif; include __DIR__ . '/includes/footer.php'; ?>
