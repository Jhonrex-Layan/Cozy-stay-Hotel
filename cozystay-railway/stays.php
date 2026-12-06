<?php
require_once __DIR__ . '/includes/auth.php';
require_login(['front_desk']);
$title = 'Guests In-House';
$subtitle = 'Current guests with running bills.';
include __DIR__ . '/includes/header.php';
$rows = db()->query("SELECT s.id FROM stays s JOIN rooms r ON r.id = s.room_id WHERE s.status = 'active' ORDER BY r.room_number")->fetchAll(PDO::FETCH_COLUMN);
?>
<div class="card"><table><tr><th>Room</th><th>Guest</th><th>Check-in</th><th>Expected out</th><th class="r">Total</th><th class="r">Balance</th><th></th></tr>
<?php foreach ($rows as $sid): $b = stay_bill((int)$sid); $s = $b['stay']; $od = strtotime($s['expected_checkout']) < time(); ?>
<tr><td><b><?= e($s['room_number']) ?></b></td><td><?= e($s['full_name']) ?></td><td><?= dt($s['check_in']) ?></td>
<td><?= dt($s['expected_checkout']) ?> <?= $od ? '<span class="badge s-occupied">Overdue</span>' : '' ?></td>
<td class="r"><?= money($b['total']) ?></td><td class="r" style="color:<?= $b['balance'] > 0 ? 'var(--busy)' : 'var(--ok)' ?>"><?= money($b['balance']) ?></td>
<td><a class="btn sm" href="stay.php?id=<?= $s['id'] ?>">Bill / Check-out</a></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="7" class="muted">No guests in-house.</td></tr><?php endif; ?></table></div>
<?php include __DIR__ . '/includes/footer.php'; ?>
