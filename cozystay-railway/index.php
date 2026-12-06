<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$title = 'Live Room Monitor';
$subtitle = 'Real-time status of every room, updated automatically.';
include __DIR__ . '/includes/header.php';
?>
<div class="toolbar">
  <?php foreach (['all' => 'All', 'available' => 'Available', 'occupied' => 'Occupied', 'cleaning' => 'Cleaning', 'maintenance' => 'Maintenance', 'reserved' => 'Reserved', 'overdue' => 'Overdue'] as $k => $l): ?>
    <button class="chip <?= $k === 'all' ? 'on' : '' ?>" data-filter="<?= $k ?>"><?= $l ?></button>
  <?php endforeach; ?>
  <span class="live"><span id="dot" class="dot"></span><span id="conn">Connecting…</span> · <span id="clock">--</span></span>
</div>
<div id="stats" class="stats" style="margin-bottom:10px"></div>
<div class="monitor-grid">
  <div id="board"></div>
  <div class="card" style="margin:0"><h3>Live activity</h3><div id="feed" class="feed"></div></div>
</div>
<script>window.POLL_SECONDS=<?= POLL_SECONDS ?>;window.CAN_DESK=<?= is_role('front_desk') ? 'true' : 'false' ?>;window.CAN_CLEAN=<?= is_role('front_desk', 'housekeeping') ? 'true' : 'false' ?>;</script>
<script src="assets/js/monitor.js"></script>
<?php include __DIR__ . '/includes/footer.php'; ?>
