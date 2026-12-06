<?php
require_once __DIR__ . '/includes/auth.php';
require_login(['front_desk']);
$pdo = db();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$bill = stay_bill($id);
if (!$bill) { http_response_code(404); exit('Stay not found.'); }
$stay = $bill['stay'];
$active = $stay['status'] === 'active';
$uid = $_SESSION['user']['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = $_POST['action'] ?? '';
    try {
        if (!$active) throw new Exception('This stay is already checked out.');
        if ($act === 'charge') {
            $desc = trim($_POST['description']); $qty = max(1, (int)$_POST['qty']); $price = (float)$_POST['unit_price'];
            if ($desc === '' || $price <= 0) throw new Exception('Description and a positive price are required.');
            $pdo->prepare('INSERT INTO charges (stay_id, category, description, qty, unit_price, created_by) VALUES (?,?,?,?,?,?)')
                ->execute([$id, isset(CHARGE_CATEGORIES[$_POST['category']]) ? $_POST['category'] : 'other', $desc, $qty, $price, $uid]);
            log_activity('charge', "Room {$stay['room_number']}: $desc x$qty " . money($price));
            flash('Charge added.');
        } elseif ($act === 'void') {
            $pdo->prepare('UPDATE charges SET voided = 1 WHERE id = ? AND stay_id = ?')->execute([(int)$_POST['charge_id'], $id]);
            log_activity('void_charge', "Room {$stay['room_number']}: charge voided");
            flash('Charge voided.');
        } elseif ($act === 'payment') {
            $amt = (float)$_POST['amount'];
            if ($amt <= 0) throw new Exception('Payment must be greater than zero.');
            $pdo->prepare('INSERT INTO payments (stay_id, amount, method, reference, note, created_by) VALUES (?,?,?,?,?,?)')
                ->execute([$id, $amt, isset(PAY_METHODS[$_POST['method']]) ? $_POST['method'] : 'cash', trim($_POST['reference']), trim($_POST['note']), $uid]);
            log_activity('payment', "Room {$stay['room_number']}: " . money($amt) . ' received');
            flash('Payment recorded.');
        } elseif ($act === 'discount') {
            $pdo->prepare('UPDATE stays SET discount = ? WHERE id = ?')->execute([max(0, (float)$_POST['discount']), $id]);
            log_activity('discount', "Room {$stay['room_number']}: discount updated");
            flash('Discount updated.');
        } elseif ($act === 'extend') {
            $new = date('Y-m-d H:i:s', strtotime($_POST['expected_checkout']));
            if (strtotime($new) <= strtotime($stay['check_in'])) throw new Exception('New check-out must be after check-in.');
            $pdo->prepare('UPDATE stays SET expected_checkout = ? WHERE id = ?')->execute([$new, $id]);
            log_activity('extend', "Room {$stay['room_number']}: check-out moved to " . dt($new));
            flash('Stay updated.');
        } elseif ($act === 'checkout') {
            $pdo->beginTransaction();
            $pdo->prepare('SELECT id FROM stays WHERE id = ? FOR UPDATE')->execute([$id]);
            $b = stay_bill($id);
            if ($b['stay']['status'] !== 'active') throw new Exception('Already checked out.');
            if ($b['balance'] > 0.004) {
                $pdo->prepare('INSERT INTO payments (stay_id, amount, method, reference, note, created_by) VALUES (?,?,?,?,?,?)')
                    ->execute([$id, $b['balance'], isset(PAY_METHODS[$_POST['method']]) ? $_POST['method'] : 'cash', trim($_POST['reference'] ?? ''), 'Final settlement at check-out', $uid]);
            }
            $pdo->prepare("UPDATE stays SET status = 'checked_out', actual_checkout = NOW(), nights_billed = ?, checkout_by = ? WHERE id = ?")->execute([$b['nights'], $uid, $id]);
            $pdo->prepare("UPDATE rooms SET status = 'cleaning' WHERE id = ?")->execute([$stay['room_id']]);
            $pdo->commit();
            log_activity('check_out', "{$stay['full_name']} checked out of Room {$stay['room_number']} (" . money($b['total']) . ')');
            flash('Checked out. Room moved to Cleaning.');
            redirect('invoice.php?id=' . $id);
        }
    } catch (Throwable $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); flash($ex->getMessage(), 'err'); }
    $tabMap = ['charge' => 'charge', 'void' => 'charge', 'payment' => 'payment', 'discount' => 'stay', 'extend' => 'stay', 'checkout' => 'checkout'];
    redirect('stay.php?id=' . $id . '&tab=' . ($tabMap[$act] ?? 'charge'));
}
$title = 'Stay · Room ' . $stay['room_number'];
$subtitle = $stay['full_name'] . ' — ' . ($active ? 'in-house' : 'checked out');
include __DIR__ . '/includes/header.php';
$b = $bill;
?>
<?php $hid = fn($a) => csrf_field() . '<input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="action" value="' . $a . '">'; ?>
<div class="cols2">
  <div>
    <div class="card"><h3>Guest &amp; room</h3>
      <div class="row2">
        <div><b><?= e($stay['full_name']) ?></b><br><span class="muted"><?= e($stay['phone']) ?> <?= e($stay['email']) ?></span><br>
          Room <b><?= e($stay['room_number']) ?></b> · <?= e($stay['type_name']) ?><br><span class="muted"><?= money($stay['rate']) ?>/night · <?= (int)$stay['adults'] ?>A <?= (int)$stay['children'] ?>C</span></div>
        <div>In: <b><?= dt($stay['check_in'], 'M j, g:i A') ?></b><br>Out: <b><?= dt($stay['expected_checkout'], 'M j, g:i A') ?></b>
          <?php if ($active && strtotime($stay['expected_checkout']) < time()): ?> <span class="badge s-occupied">Overdue</span><?php endif; ?>
          <?php if (!$active): ?><br>Left: <b><?= dt($stay['actual_checkout'], 'M j, g:i A') ?></b><?php endif; ?></div>
      </div>
      <?php if ($stay['notes']): ?><p class="muted" style="margin:6px 0 0">Notes: <?= e($stay['notes']) ?></p><?php endif; ?>
    </div>

    <?php if ($active): ?>
    <div class="card">
      <div class="tabs"><button type="button" data-tab="charge">Add charge</button><button type="button" data-tab="payment">Payment</button><button type="button" data-tab="stay">Stay &amp; discount</button><button type="button" data-tab="checkout">Check-out</button></div>

      <div class="pane" data-pane="charge"><form method="post"><?= $hid('charge') ?>
        <div class="row2"><div><label>Category</label><select name="category"><?php foreach (CHARGE_CATEGORIES as $k => $l): ?><option value="<?= $k ?>"><?= $l ?></option><?php endforeach; ?></select></div>
        <div><label>Description</label><input name="description" required></div></div>
        <div class="row2"><div><label>Qty</label><input type="number" min="1" name="qty" value="1"></div><div><label>Unit price (₱)</label><input type="number" step="0.01" min="0.01" name="unit_price" required></div></div>
        <p style="margin:12px 0 0"><button>Add to bill</button></p></form></div>

      <div class="pane" data-pane="payment"><form method="post"><?= $hid('payment') ?>
        <div class="row2"><div><label>Amount (₱)</label><input type="number" step="0.01" min="0.01" name="amount" value="<?= max(0, $b['balance']) ?>"></div>
        <div><label>Method</label><select name="method"><?php foreach (PAY_METHODS as $k => $l): ?><option value="<?= $k ?>"><?= $l ?></option><?php endforeach; ?></select></div></div>
        <div class="row2"><div><label>Reference</label><input name="reference"></div><div><label>Note</label><input name="note"></div></div>
        <p style="margin:12px 0 0"><button>Record payment</button></p></form></div>

      <div class="pane" data-pane="stay">
        <form method="post"><?= $hid('extend') ?><label>Change check-out</label>
          <div class="row2"><input type="datetime-local" name="expected_checkout" value="<?= date('Y-m-d\TH:i', strtotime($stay['expected_checkout'])) ?>"><div><button class="ghost">Update date</button></div></div></form>
        <form method="post"><?= $hid('discount') ?><label>Discount on whole bill (₱)</label>
          <div class="row2"><input type="number" step="0.01" min="0" name="discount" value="<?= $stay['discount'] ?>"><div><button class="ghost">Apply discount</button></div></div></form></div>

      <div class="pane" data-pane="checkout"><form method="post" data-confirm="Finalize bill and check out this guest?"><?= $hid('checkout') ?>
        <p style="margin-top:0">Balance due now: <b><?= money(max(0, $b['balance'])) ?></b>. It is collected as the final payment, then the room moves to Cleaning.</p>
        <div class="row2"><div><label>Settlement method</label><select name="method"><?php foreach (PAY_METHODS as $k => $l): ?><option value="<?= $k ?>"><?= $l ?></option><?php endforeach; ?></select></div><div><label>Reference</label><input name="reference"></div></div>
        <p style="margin:12px 0 0"><button class="gold" style="padding:10px 22px">Settle &amp; Check Out</button></p></form></div>
    </div>
    <?php endif; ?>
  </div>

  <div class="card"><h3>Bill <?= $active ? '(running)' : '(final)' ?></h3>
    <table class="compact"><tr><th>Item</th><th class="r">Qty</th><th class="r">Price</th><th class="r">Amount</th><th></th></tr>
      <tr><td>Room <?= e($stay['room_number']) ?> accommodation</td><td class="r"><?= $b['nights'] ?> night(s)</td><td class="r"><?= money($stay['rate']) ?></td><td class="r"><?= money($b['roomTotal']) ?></td><td></td></tr>
      <?php foreach ($b['charges'] as $c): ?><tr><td><?= e($c['description']) ?> <small class="muted">(<?= e(CHARGE_CATEGORIES[$c['category']] ?? $c['category']) ?>)</small></td>
        <td class="r"><?= $c['qty'] ?></td><td class="r"><?= money($c['unit_price']) ?></td><td class="r"><?= money($c['qty'] * $c['unit_price']) ?></td>
        <td><?php if ($active): ?><form method="post" data-confirm="Void this charge?"><?= $hid('void') ?><input type="hidden" name="charge_id" value="<?= $c['id'] ?>"><button class="btn sm red">✕</button></form><?php endif; ?></td></tr>
      <?php endforeach; ?></table>
    <div class="total-box">
      <div><span>Subtotal</span><span><?= money($b['roomTotal'] + $b['chargesTotal']) ?></span></div>
      <?php if ($b['discount'] > 0): ?><div><span>Discount</span><span>− <?= money($b['discount']) ?></span></div><?php endif; ?>
      <div><span>Tax (<?= $b['taxRate'] ?>%)</span><span><?= money($b['tax']) ?></span></div>
      <div class="grand"><span>Total</span><span><?= money($b['total']) ?></span></div>
      <div><span>Paid</span><span><?= money($b['paid']) ?></span></div>
      <div class="grand" style="color:<?= $b['balance'] > 0 ? 'var(--busy)' : 'var(--ok)' ?>"><span>Balance</span><span><?= money($b['balance']) ?></span></div>
    </div>
    <?php if ($b['payments']): ?><h3 style="margin-top:12px">Payments</h3><div class="scroll-y"><table class="compact">
      <?php foreach ($b['payments'] as $p): ?><tr><td><?= dt($p['created_at'], 'M j, g:i A') ?></td><td><?= e(PAY_METHODS[$p['method']] ?? $p['method']) ?> <?= e($p['reference']) ?></td><td class="r"><?= money($p['amount']) ?></td></tr><?php endforeach; ?></table></div><?php endif; ?>
    <p class="noprint" style="margin:10px 0 0"><a class="btn ghost sm" target="_blank" href="invoice.php?id=<?= $id ?>">View / Print invoice</a></p>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
