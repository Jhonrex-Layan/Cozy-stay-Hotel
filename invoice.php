<?php
require_once __DIR__ . '/includes/auth.php';
require_login(['front_desk']);
$b = stay_bill((int)($_GET['id'] ?? 0));
if (!$b) { http_response_code(404); exit('Not found'); }
$s = $b['stay'];
?><!doctype html><html><head><meta charset="utf-8"><title>Invoice #<?= $s['id'] ?></title><link rel="stylesheet" href="assets/css/style.css">
<style>body{background:#fff;padding:30px;max-width:760px;margin:auto}.head{display:flex;align-items:center;gap:14px;border-bottom:3px solid var(--gold);padding-bottom:12px;margin-bottom:16px}.head img{height:78px;width:auto}</style></head><body>
<div class="head"><img src="assets/img/logo.png" alt="<?= APP_NAME ?>"><div></div><div style="margin-left:auto;text-align:right"><b>INVOICE #<?= str_pad($s['id'], 5, '0', STR_PAD_LEFT) ?></b><br><?= $s['status'] === 'checked_out' ? 'FINAL' : 'PROFORMA' ?><br><?= dt($s['actual_checkout'] ?: date('Y-m-d H:i:s')) ?></div></div>
<p><b>Guest:</b> <?= e($s['full_name']) ?> &nbsp; <b>Room:</b> <?= e($s['room_number']) ?> (<?= e($s['type_name']) ?>)<br>
<b>Check-in:</b> <?= dt($s['check_in']) ?> &nbsp; <b>Check-out:</b> <?= dt($s['actual_checkout'] ?: $s['expected_checkout']) ?></p>
<table><tr><th>Description</th><th class="r">Qty</th><th class="r">Price</th><th class="r">Amount</th></tr>
<tr><td>Accommodation</td><td class="r"><?= $b['nights'] ?></td><td class="r"><?= money($s['rate']) ?></td><td class="r"><?= money($b['roomTotal']) ?></td></tr>
<?php foreach ($b['charges'] as $c): ?><tr><td><?= e($c['description']) ?></td><td class="r"><?= $c['qty'] ?></td><td class="r"><?= money($c['unit_price']) ?></td><td class="r"><?= money($c['qty'] * $c['unit_price']) ?></td></tr><?php endforeach; ?></table>
<div class="total-box"><div><span>Subtotal</span><span><?= money($b['roomTotal'] + $b['chargesTotal']) ?></span></div>
<?php if ($b['discount'] > 0): ?><div><span>Discount</span><span>− <?= money($b['discount']) ?></span></div><?php endif; ?>
<div><span>Tax (<?= $b['taxRate'] ?>%)</span><span><?= money($b['tax']) ?></span></div><div class="grand"><span>Total</span><span><?= money($b['total']) ?></span></div>
<div><span>Paid</span><span><?= money($b['paid']) ?></span></div><div class="grand"><span>Balance</span><span><?= money($b['balance']) ?></span></div></div>
<h4>Payments</h4><table><?php foreach ($b['payments'] as $p): ?><tr><td><?= dt($p['created_at']) ?></td><td><?= e(PAY_METHODS[$p['method']] ?? $p['method']) ?></td><td class="r"><?= money($p['amount']) ?></td></tr><?php endforeach; ?></table>
<p class="muted" style="text-align:center;margin-top:30px">Thank you for staying with us!</p>
<p class="noprint" style="text-align:center"><button onclick="print()">Print</button> <a class="btn ghost" href="stay.php?id=<?= $s['id'] ?>">Back</a></p>
</body></html>
