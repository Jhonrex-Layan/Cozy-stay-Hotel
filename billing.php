<?php
require_once __DIR__ . '/includes/auth.php';
require_login(['front_desk']);
$title = 'Billing & Stay History';
$subtitle = 'Every stay, invoice and balance.';
$q = trim($_GET['q'] ?? '');
$st = db()->prepare("SELECT s.id FROM stays s JOIN guests g ON g.id = s.guest_id JOIN rooms r ON r.id = s.room_id
  WHERE (? = '' OR g.full_name LIKE CONCAT('%', ?, '%') OR r.room_number = ?) ORDER BY s.id DESC LIMIT 100");
$st->execute([$q, $q, $q]);
include __DIR__ . '/includes/header.php';
?>
<form class="toolbar"><input name="q" placeholder="Search guest name or room number" value="<?= e($q) ?>" style="max-width:320px"><button>Search</button></form>
<div class="card"><table><tr><th>#</th><th>Guest</th><th>Room</th><th>Check-in</th><th>Check-out</th><th>Status</th><th class="r">Total</th><th class="r">Balance</th><th></th></tr>
<?php foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $sid): $b = stay_bill((int)$sid); $s = $b['stay']; ?>
<tr><td><?= $s['id'] ?></td><td><?= e($s['full_name']) ?></td><td><?= e($s['room_number']) ?></td><td><?= dt($s['check_in']) ?></td><td><?= dt($s['actual_checkout']) ?></td>
<td><?= $s['status'] === 'active' ? '<span class="badge s-occupied">In-house</span>' : '<span class="badge s-available">Checked out</span>' ?></td>
<td class="r"><?= money($b['total']) ?></td><td class="r"><?= money($b['balance']) ?></td><td><a class="btn sm ghost" href="stay.php?id=<?= $s['id'] ?>">Open</a> <a class="btn sm ghost" target="_blank" href="invoice.php?id=<?= $s['id'] ?>">Invoice</a></td></tr>
<?php endforeach; ?></table></div>
<?php include __DIR__ . '/includes/footer.php'; ?>
