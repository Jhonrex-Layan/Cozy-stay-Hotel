<?php
require_once __DIR__ . '/includes/auth.php';
require_login(['front_desk']);
$q = trim($_GET['q'] ?? '');
$st = db()->prepare("SELECT g.*, COUNT(s.id) AS visits, MAX(s.check_in) AS last_visit FROM guests g LEFT JOIN stays s ON s.guest_id = g.id
  WHERE (? = '' OR g.full_name LIKE CONCAT('%', ?, '%') OR g.phone LIKE CONCAT('%', ?, '%')) GROUP BY g.id ORDER BY g.full_name LIMIT 200");
$st->execute([$q, $q, $q]);
$title = 'Guest Directory';
$subtitle = 'Returning-guest records and visit history.';
include __DIR__ . '/includes/header.php';
?>
<form class="toolbar"><input name="q" placeholder="Search name or phone" value="<?= e($q) ?>" style="max-width:320px"><button>Search</button></form>
<div class="card"><table><tr><th>Name</th><th>Phone</th><th>Email</th><th>ID</th><th class="r">Visits</th><th>Last visit</th></tr>
<?php foreach ($st->fetchAll() as $g): ?><tr><td><?= e($g['full_name']) ?></td><td><?= e($g['phone']) ?></td><td><?= e($g['email']) ?></td><td><?= e($g['id_type'] . ' ' . $g['id_number']) ?></td><td class="r"><?= $g['visits'] ?></td><td><?= dt($g['last_visit'], 'M j, Y') ?></td></tr><?php endforeach; ?></table></div>
<?php include __DIR__ . '/includes/footer.php'; ?>
