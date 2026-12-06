<?php
require_once __DIR__ . '/includes/auth.php';
require_login(['front_desk']);
$pdo = db();
$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');
$p = $pdo->prepare('SELECT method, COUNT(*) n, SUM(amount) amt FROM payments WHERE DATE(created_at) BETWEEN ? AND ? GROUP BY method');
$p->execute([$from, $to]); $byMethod = $p->fetchAll();
$d = $pdo->prepare('SELECT DATE(created_at) d, SUM(amount) amt FROM payments WHERE DATE(created_at) BETWEEN ? AND ? GROUP BY DATE(created_at) ORDER BY d');
$d->execute([$from, $to]); $daily = $d->fetchAll();
$c = $pdo->prepare("SELECT category, SUM(qty*unit_price) amt FROM charges WHERE voided = 0 AND DATE(created_at) BETWEEN ? AND ? GROUP BY category");
$c->execute([$from, $to]); $cats = $c->fetchAll();
$o = $pdo->prepare("SELECT COUNT(*) n, COALESCE(SUM(nights_billed),0) nights FROM stays WHERE status = 'checked_out' AND DATE(actual_checkout) BETWEEN ? AND ?");
$o->execute([$from, $to]); $out = $o->fetch();
$totalRooms = (int)$pdo->query('SELECT COUNT(*) FROM rooms')->fetchColumn();
$days = max(1, (int)round((strtotime($to) - strtotime($from)) / 86400) + 1);
// Occupied room-nights that fall inside [from, to], counting in-house guests too (same-day stays count as 1).
$ov = $pdo->prepare('SELECT check_in, COALESCE(actual_checkout, NOW()) AS co FROM stays WHERE DATE(check_in) <= ? AND DATE(COALESCE(actual_checkout, NOW())) >= ?');
$ov->execute([$to, $from]);
$occNights = 0;
$endEx = date('Y-m-d', strtotime($to . ' +1 day'));
foreach ($ov->fetchAll() as $sv) {
    $a = max(date('Y-m-d', strtotime($sv['check_in'])), $from);
    $b = min(date('Y-m-d', strtotime($sv['co'])), $endEx);
    $n = (int)(new DateTime($a))->diff(new DateTime($b))->format('%r%a');
    if ($n > 0) $occNights += $n;
    elseif (date('Y-m-d', strtotime($sv['check_in'])) === date('Y-m-d', strtotime($sv['co'])) && $a <= $to) $occNights += 1;
}
$occ = $totalRooms ? min(100, round($occNights / ($totalRooms * $days) * 100, 1)) : 0;
$title = 'Reports';
$subtitle = 'Revenue, payments and occupancy for a date range.';
include __DIR__ . '/includes/header.php';
?>
<form class="toolbar noprint"><label>From <input type="date" name="from" value="<?= e($from) ?>"></label><label>To <input type="date" name="to" value="<?= e($to) ?>"></label><button>Apply</button><button type="button" class="btn ghost" onclick="print()">Print</button></form>
<div class="grid stats" style="margin-bottom:14px">
<div class="stat"><b><?= money(array_sum(array_column($byMethod, 'amt'))) ?></b><span>Payments received</span></div>
<div class="stat"><b><?= $out['n'] ?></b><span>Check-outs</span></div><div class="stat"><b><?= $out['nights'] ?></b><span>Room-nights sold</span></div><div class="stat"><b><?= $occ ?>%</b><span>Occupancy (period)</span></div></div>
<div class="grid g2">
<div class="card"><h3 style="margin-top:0">Daily payments</h3><table><?php foreach ($daily as $r): ?><tr><td><?= e($r['d']) ?></td><td class="r"><?= money($r['amt']) ?></td></tr><?php endforeach; ?></table></div>
<div class="card"><h3 style="margin-top:0">By payment method</h3><table><?php foreach ($byMethod as $r): ?><tr><td><?= e(PAY_METHODS[$r['method']] ?? $r['method']) ?> (<?= $r['n'] ?>)</td><td class="r"><?= money($r['amt']) ?></td></tr><?php endforeach; ?></table>
<h3>Extra charges by category</h3><table><?php foreach ($cats as $r): ?><tr><td><?= e(CHARGE_CATEGORIES[$r['category']] ?? $r['category']) ?></td><td class="r"><?= money($r['amt']) ?></td></tr><?php endforeach; ?></table></div></div>
<?php include __DIR__ . '/includes/footer.php'; ?>
