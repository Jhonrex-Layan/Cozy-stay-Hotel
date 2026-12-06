<?php
require_once __DIR__ . '/includes/auth.php';
require_login(['admin']);
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        $a = $_POST['action'] ?? '';
        if ($a === 'add') {
            if (strlen($_POST['password'] ?? '') < 6) throw new Exception('Password must be at least 6 characters.');
            if (trim($_POST['username'] ?? '') === '') throw new Exception('Username is required.');
            if (!in_array($_POST['role'] ?? '', ['admin', 'front_desk', 'housekeeping'], true)) throw new Exception('Invalid role.');
            $pdo->prepare('INSERT INTO users (username, password_hash, full_name, role) VALUES (?,?,?,?)')
                ->execute([trim($_POST['username']), password_hash($_POST['password'], PASSWORD_DEFAULT), trim($_POST['full_name']), $_POST['role']]);
            flash('User created.');
        } elseif ($a === 'toggle' && (int)$_POST['id'] !== (int)$_SESSION['user']['id']) {
            $pdo->prepare('UPDATE users SET active = 1 - active WHERE id = ?')->execute([(int)$_POST['id']]);
            flash('User updated.');
        } elseif ($a === 'password') {
            if (strlen($_POST['password'] ?? '') < 6) throw new Exception('Password must be at least 6 characters.');
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($_POST['password'], PASSWORD_DEFAULT), (int)$_POST['id']]);
            flash('Password changed.');
        }
    } catch (Throwable $ex) { flash(strpos($ex->getMessage(), 'Duplicate') !== false ? 'Username already taken.' : $ex->getMessage(), 'err'); }
    redirect('users.php');
}
$users = $pdo->query('SELECT * FROM users ORDER BY id')->fetchAll();
$title = 'Staff Users';
$subtitle = 'Manage staff accounts and roles.';
include __DIR__ . '/includes/header.php';
?>
<div class="card"><table><tr><th>Username</th><th>Name</th><th>Role</th><th>Status</th><th>New password</th><th></th></tr>
<?php foreach ($users as $u): ?><tr><td><?= e($u['username']) ?></td><td><?= e($u['full_name']) ?></td><td><?= e($u['role']) ?></td><td><?= $u['active'] ? 'Active' : 'Disabled' ?></td>
<td><form method="post" style="display:flex;gap:6px"><?= csrf_field() ?><input type="hidden" name="action" value="password"><input type="hidden" name="id" value="<?= $u['id'] ?>"><input type="password" name="password" placeholder="min 6 chars"><button class="btn sm">Set</button></form></td>
<td><?php if ($u['id'] != $_SESSION['user']['id']): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= $u['id'] ?>"><button class="btn sm ghost"><?= $u['active'] ? 'Disable' : 'Enable' ?></button></form><?php endif; ?></td></tr><?php endforeach; ?></table></div>
<form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="action" value="add"><h3 style="margin-top:0">Add staff</h3>
<div class="row"><div><label>Username</label><input name="username" required></div><div><label>Full name</label><input name="full_name" required></div><div><label>Password</label><input type="password" name="password" required></div>
<div><label>Role</label><select name="role"><option value="front_desk">Front desk</option><option value="housekeeping">Housekeeping</option><option value="admin">Admin</option></select></div></div><p><button>Create user</button></p></form>
<?php include __DIR__ . '/includes/footer.php'; ?>
