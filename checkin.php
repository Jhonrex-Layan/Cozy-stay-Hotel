<?php
require_once __DIR__ . '/includes/auth.php';
require_login(['front_desk']);
$pdo = db();
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        $roomId = (int)($_POST['room_id'] ?? 0);
        $tIn = strtotime($_POST['check_in'] ?? ''); $tOut = strtotime($_POST['expected_checkout'] ?? '');
        if ($tIn === false || $tOut === false) throw new Exception('Please enter valid check-in and check-out dates.');
        $in = date('Y-m-d H:i:s', $tIn);
        $out = date('Y-m-d H:i:s', $tOut);
        $rate = (float)($_POST['rate'] ?? 0);
        $deposit = max(0, (float)($_POST['deposit'] ?? 0));
        $adults = max(1, (int)($_POST['adults'] ?? 1)); $children = max(0, (int)($_POST['children'] ?? 0));
        $existing = (int)($_POST['guest_id'] ?? 0);
        $name = trim($_POST['full_name'] ?? '');
        if (strtotime($out) <= strtotime($in)) throw new Exception('Check-out must be after check-in.');
        if ($rate <= 0) throw new Exception('Rate must be greater than zero.');
        if (!$existing && $name === '') throw new Exception('Guest name is required.');

        $pdo->beginTransaction();
        $r = $pdo->prepare('SELECT r.*, rt.capacity FROM rooms r JOIN room_types rt ON rt.id = r.type_id WHERE r.id = ? FOR UPDATE');
        $r->execute([$roomId]);
        $room = $r->fetch();
        if (!$room || !in_array($room['status'], ['available', 'reserved'], true)) throw new Exception('Room is not available for check-in.');
        if ($adults + $children > (int)$room['capacity']) throw new Exception('Guest count exceeds room capacity (' . $room['capacity'] . ').');

        if ($existing) {
            $gq = $pdo->prepare('SELECT full_name FROM guests WHERE id = ?');
            $gq->execute([$existing]);
            $gn = $gq->fetchColumn();
            if ($gn === false) throw new Exception('Selected guest record was not found.');
            $guestId = $existing;
        } else {
            $g = $pdo->prepare('INSERT INTO guests (full_name, phone, email, id_type, id_number, address) VALUES (?,?,?,?,?,?)');
            $g->execute([$name, trim($_POST['phone'] ?? ''), trim($_POST['email'] ?? ''), trim($_POST['id_type'] ?? ''), trim($_POST['id_number'] ?? ''), trim($_POST['address'] ?? '')]);
            $guestId = (int)$pdo->lastInsertId();
            $gn = $name;
        }
        $s = $pdo->prepare('INSERT INTO stays (guest_id, room_id, check_in, expected_checkout, adults, children, rate, notes, created_by) VALUES (?,?,?,?,?,?,?,?,?)');
        $s->execute([$guestId, $roomId, $in, $out, $adults, $children, $rate, trim($_POST['notes'] ?? ''), $_SESSION['user']['id']]);
        $stayId = (int)$pdo->lastInsertId();
        $pdo->prepare("UPDATE rooms SET status = 'occupied' WHERE id = ?")->execute([$roomId]);
        if ($deposit > 0) {
            $pdo->prepare('INSERT INTO payments (stay_id, amount, method, reference, note, created_by) VALUES (?,?,?,?,?,?)')
                ->execute([$stayId, $deposit, $_POST['method'] ?? 'cash', '', 'Deposit at check-in', $_SESSION['user']['id']]);
        }
        log_activity('check_in', $gn . ' checked in to Room ' . $room['room_number']);
        $pdo->commit();
        flash('Guest checked in to Room ' . $room['room_number'] . '.');
        redirect('stay.php?id=' . $stayId);
    } catch (Throwable $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); $err = $ex->getMessage(); }
}
$rooms = $pdo->query("SELECT r.id, r.room_number, r.floor, rt.name, rt.base_rate, rt.capacity FROM rooms r JOIN room_types rt ON rt.id = r.type_id WHERE r.status IN ('available','reserved') ORDER BY r.room_number")->fetchAll();
$guests = $pdo->query('SELECT id, full_name, phone FROM guests ORDER BY id DESC LIMIT 300')->fetchAll();
$sel = (int)($_POST['room_id'] ?? $_GET['room'] ?? 0);
$coTime = setting('checkout_time', '12:00');
$defRate = $rooms[0]['base_rate'] ?? 0;
foreach ($rooms as $rr) if ($sel === (int)$rr['id']) $defRate = $rr['base_rate'];
$v = fn($k, $d = '') => e($_POST[$k] ?? $d);
$title = 'Guest Check-In';
$subtitle = 'Register the guest, assign a room and take the deposit.';
include __DIR__ . '/includes/header.php';
?>
<?php if ($err): ?><div class="alert err"><?= e($err) ?></div><?php endif; ?>
<?php if (!$rooms): ?><div class="card">No rooms are currently available.</div><?php else: ?>
<form method="post"><?= csrf_field() ?>
<div class="cols3">
  <section class="card"><h3>1 · Room &amp; stay</h3>
    <label>Room</label><select name="room_id" id="room" required>
      <?php foreach ($rooms as $r): ?><option value="<?= $r['id'] ?>" data-rate="<?= $r['base_rate'] ?>" <?= $sel === (int)$r['id'] ? 'selected' : '' ?>><?= e($r['room_number']) ?> — <?= e($r['name']) ?> (<?= $r['capacity'] ?> pax)</option><?php endforeach; ?></select>
    <div class="row2"><div><label>Rate / night (₱)</label><input type="number" step="0.01" name="rate" id="rate" required value="<?= $v('rate', $defRate) ?>"></div>
    <div><label>Adults / Children</label><div class="row2"><input type="number" min="1" name="adults" value="<?= $v('adults', 1) ?>"><input type="number" min="0" name="children" value="<?= $v('children', 0) ?>"></div></div></div>
    <label>Check-in</label><input type="datetime-local" name="check_in" id="check_in" required value="<?= $v('check_in', date('Y-m-d\TH:i')) ?>">
    <label>Expected check-out</label><input type="datetime-local" name="expected_checkout" id="checkout" required value="<?= $v('expected_checkout', date('Y-m-d', strtotime('+1 day')) . 'T' . $coTime) ?>">
    <p style="margin:10px 0 0"><b id="ci-calc"></b><br><span class="muted">before tax; extras are added to the bill</span></p>
  </section>

  <section class="card"><h3>2 · Guest</h3>
    <label>Returning guest (optional)</label>
    <select name="guest_id" id="guest_id"><option value="0">— New guest —</option>
      <?php foreach ($guests as $g): ?><option value="<?= $g['id'] ?>" <?= (int)($_POST['guest_id'] ?? 0) === (int)$g['id'] ? 'selected' : '' ?>><?= e($g['full_name']) ?> <?= $g['phone'] ? '· ' . e($g['phone']) : '' ?></option><?php endforeach; ?></select>
    <div id="newguest" <?= (int)($_POST['guest_id'] ?? 0) ? 'style="display:none"' : '' ?>>
      <label>Full name</label><input name="full_name" value="<?= $v('full_name') ?>">
      <div class="row2"><div><label>Phone</label><input name="phone" value="<?= $v('phone') ?>"></div><div><label>Email</label><input type="email" name="email" value="<?= $v('email') ?>"></div></div>
      <div class="row2"><div><label>ID type</label><select name="id_type"><?php foreach (['Driver\'s License', 'Passport', 'National ID', 'Student ID', 'Other'] as $t): ?><option><?= e($t) ?></option><?php endforeach; ?></select></div>
      <div><label>ID number</label><input name="id_number" value="<?= $v('id_number') ?>"></div></div>
      <label>Address</label><input name="address" value="<?= $v('address') ?>">
    </div>
  </section>

  <section class="card"><h3>3 · Payment &amp; confirm</h3>
    <div class="row2"><div><label>Deposit (₱)</label><input type="number" step="0.01" min="0" name="deposit" value="<?= $v('deposit', 0) ?>"></div>
    <div><label>Method</label><select name="method"><?php foreach (PAY_METHODS as $k => $l): ?><option value="<?= $k ?>"><?= $l ?></option><?php endforeach; ?></select></div></div>
    <label>Notes</label><input name="notes" value="<?= $v('notes') ?>">
    <p style="margin:16px 0 0"><button class="gold" style="width:100%;padding:11px">Complete Check-In</button></p>
  </section>
</div></form>
<script>
document.getElementById('room').addEventListener('change', e => { document.getElementById('rate').value = e.target.selectedOptions[0].dataset.rate; document.getElementById('rate').dispatchEvent(new Event('input')); });
document.getElementById('guest_id').addEventListener('change', e => { document.getElementById('newguest').style.display = e.target.value === '0' ? '' : 'none'; });
</script>
<?php endif; include __DIR__ . '/includes/footer.php'; ?>
