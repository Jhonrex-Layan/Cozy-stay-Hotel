<?php
require_once __DIR__ . '/includes/auth.php';
if (current_user()) redirect('index.php');

const LOGIN_MAX_FAILS = 8;      // failed attempts allowed per IP ...
const LOGIN_WINDOW_MIN = 15;    // ... within this many minutes

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        // stale tab / expired session: show a friendly message instead of a dead-end 419 page
        unset($_SESSION['csrf']);
        $error = 'Your session expired. Please try signing in again.';
    } else {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        try {
            $fails = db()->prepare("SELECT COUNT(*) FROM activity_log WHERE action = 'login_failed' AND details LIKE ? AND created_at > (NOW() - INTERVAL " . LOGIN_WINDOW_MIN . " MINUTE)");
            $fails->execute(['% from ' . $ip]);
            if ((int)$fails->fetchColumn() >= LOGIN_MAX_FAILS) {
                $error = 'Too many failed attempts. Please wait ' . LOGIN_WINDOW_MIN . ' minutes and try again.';
            } else {
                $st = db()->prepare('SELECT * FROM users WHERE username = ? AND active = 1');
                $st->execute([$username]);
                $u = $st->fetch();
                if ($u && password_verify($password, $u['password_hash'])) {
                    if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
                        db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $u['id']]);
                    }
                    session_regenerate_id(true);
                    $_SESSION['user'] = ['id' => (int)$u['id'], 'username' => $u['username'], 'full_name' => $u['full_name'], 'role' => $u['role']];
                    $_SESSION['user_checked'] = time();
                    unset($_SESSION['csrf']);
                    try { log_activity('login', $u['full_name'] . ' signed in'); } catch (Throwable $e) { /* never block a valid login on logging */ }
                    redirect('index.php');
                }
                try { log_activity('login_failed', mb_substr($username, 0, 50) . ' from ' . $ip); } catch (Throwable $e) {}
                $error = 'Invalid username or password.';
            }
        } catch (Throwable $ex) {
            $error = 'Cannot reach the database. Make sure MySQL is running and config.php is correct, then run setup.php if this is a new install.';
        }
    }
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Sign in · <?= APP_NAME ?></title>
<link rel="icon" type="image/png" href="assets/img/favicon.png">
<script>try{var d=document.documentElement,l=localStorage;d.dataset.theme=l.getItem("cs-theme")||"light";d.dataset.size=l.getItem("cs-size")||"m"}catch(e){}</script>
<link rel="stylesheet" href="assets/css/style.css"></head>
<body><div class="lg">
  <div class="orb o1"></div><div class="orb o2"></div>
  <div class="stars"><?php for ($i = 0; $i < 28; $i++): ?><i style="left:<?= mt_rand(0, 99) ?>%;top:<?= mt_rand(0, 99) ?>%;animation-delay:-<?= mt_rand(0, 30) / 10 ?>s"></i><?php endfor; ?></div>
  <div class="lg-theme"><div class="seg"><button data-theme-set="light" title="Light">☀</button><button data-theme-set="comfort" title="Eye comfort">☕</button><button data-theme-set="dark" title="Dark">☾</button></div></div>

  <section class="lg-copy">
    <div class="eyebrow"><?= APP_NAME ?></div>
    <h1><span id="greet">Welcome</span>,<br>your guests are <em>almost home.</em></h1>
    <p>Check-ins, billing and live room status — one calm place for the whole front-of-house team.</p>
    <div class="lg-clock"><b id="clock">--:--</b><span id="date"></span></div>
  </section>

  <section class="lg-stage"><form class="keycard" id="kc" method="post" autocomplete="on">
    <div class="kc-head"><img src="assets/img/logo.png" alt="<?= APP_NAME ?>"><div class="kc-chip"></div></div>
    <div class="kc-stripe"></div>
    <div class="kc-body">
      <h2>Staff sign-in</h2><p class="muted">Tap your credentials to unlock the front desk.</p>
      <?php if ($error): ?><div class="alert err"><?= e($error) ?></div><?php endif; ?>
      <?= csrf_field() ?>
      <label for="u">Username</label><input id="u" name="username" required autofocus autocomplete="username" value="<?= e($_POST['username'] ?? '') ?>">
      <label for="p">Password</label>
      <div class="pw"><input id="p" name="password" type="password" required autocomplete="current-password"><button type="button" id="eye" title="Show / hide password" aria-label="Show or hide password">👁</button></div>
      <button class="gold kc-btn">Unlock &amp; Enter →</button>
    </div>
  </form></section>
</div>
<script src="assets/js/theme.js"></script>
<script>
(function(){
  const g=document.getElementById('greet'),c=document.getElementById('clock'),dt=document.getElementById('date');
  const tick=()=>{const n=new Date(),h=n.getHours();g.textContent=h<12?'Good morning':h<18?'Good afternoon':'Good evening';
    c.textContent=n.toLocaleTimeString([], {hour:'2-digit',minute:'2-digit'});dt.textContent=n.toLocaleDateString([], {weekday:'long',month:'long',day:'numeric'});};
  tick();setInterval(tick,15000);
  const p=document.getElementById('p');document.getElementById('eye').addEventListener('click',()=>{p.type=p.type==='password'?'text':'password';});
  const kc=document.getElementById('kc'),stage=kc.parentElement;
  stage.addEventListener('mousemove',e=>{const r=stage.getBoundingClientRect(),x=(e.clientX-r.left)/r.width-.5,y=(e.clientY-r.top)/r.height-.5;kc.style.transform='rotateY('+x*8+'deg) rotateX('+(-y*8)+'deg)';});
  stage.addEventListener('mouseleave',()=>{kc.style.transform='';});
})();
</script></body></html>
