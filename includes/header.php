<?php
require_once __DIR__ . '/auth.php';
require_login();
$u = current_user();
$page = basename($_SERVER['PHP_SELF'], '.php');
$ICON = [
  'index' => 'M3 3h7v7H3zM14 3h7v7h-7zM14 14h7v7h-7zM3 14h7v7H3z',
  'checkin' => 'M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3',
  'stays' => 'M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75',
  'billing' => 'M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6M16 13H8M16 17H8',
  'reports' => 'M18 20V10M12 20V4M6 20v-6',
  'rooms' => 'M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2zM9 22V12h6v10',
  'guests' => 'M4 19.5A2.5 2.5 0 0 1 6.5 17H20M4 19.5A2.5 2.5 0 0 0 6.5 22H20V2H6.5A2.5 2.5 0 0 0 4 4.5z',
  'users' => 'M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8',
];
$nav = [
  'Operations' => ['index' => ['Live Room Monitor', 'admin,front_desk,housekeeping'], 'checkin' => ['Guest Check-In', 'front_desk'], 'stays' => ['Guests In-House', 'front_desk']],
  'Finance' => ['billing' => ['Billing & History', 'front_desk'], 'reports' => ['Reports', 'front_desk']],
  'Property' => ['rooms' => ['Rooms & Rates', 'front_desk,housekeeping'], 'guests' => ['Guest Directory', 'front_desk']],
  'Administration' => ['users' => ['Staff Users', 'admin']],
];
$initials = preg_match('/^./u', $u['full_name'], $ini) ? mb_strtoupper($ini[0]) : '?';
?><!doctype html><html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf" content="<?= csrf_token() ?>">
<title><?= e($title ?? 'Dashboard') ?> · <?= APP_NAME ?></title>
<link rel="icon" type="image/png" href="assets/img/favicon.png">
<script>try{var d=document.documentElement,l=localStorage;d.dataset.theme=l.getItem("cs-theme")||"light";d.dataset.size=l.getItem("cs-size")||"m";if(l.getItem("cs-side")==="1")d.classList.add("collapsed")}catch(e){}</script>
<link rel="stylesheet" href="assets/css/style.css"></head>
<body><div class="layout">
<aside class="sidebar">
  <a class="brand" href="index.php" title="<?= APP_NAME ?>"><img class="full" src="assets/img/logo.png" alt="<?= APP_NAME ?>"><img class="mini" src="assets/img/favicon.png" alt=""></a>
  <nav><?php foreach ($nav as $group => $items):
      $vis = array_filter($items, fn($i) => $u['role'] === 'admin' || in_array($u['role'], explode(',', $i[1]), true));
      if (!$vis) continue; ?>
    <div class="nav-group"><?= $group ?></div>
    <?php foreach ($vis as $file => [$label]): ?>
      <a href="<?= $file ?>.php" class="<?= $page === $file || ($file === 'billing' && $page === 'stay') ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="<?= $ICON[$file] ?>"/></svg><span class="lbl"><?= $label ?></span></a>
    <?php endforeach; endforeach; ?></nav>
  <div class="who"><div class="avatar"><?= e($initials) ?></div><div class="info"><b><?= e($u['full_name']) ?></b><small><?= e(str_replace('_', ' ', $u['role'])) ?></small></div></div>
  <a class="signout" href="logout.php" title="Sign out"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg><span class="lbl">Sign out</span></a>
</aside>
<main class="content">
<header class="topbar"><div class="tb-left"><button class="burger" id="burger" title="Collapse menu" aria-label="Toggle menu">☰</button><div><h1><?= e($title ?? '') ?></h1><?php if (!empty($subtitle)): ?><p class="sub"><?= e($subtitle) ?></p><?php endif; ?></div></div>
<div class="tb-right"><span class="topmeta"><?= date('D, M j, Y') ?></span>
<div class="seg" id="themeSeg" title="Display mode"><button data-theme-set="light" title="Light">☀</button><button data-theme-set="comfort" title="Eye comfort (warm, low glare)">☕</button><button data-theme-set="dark" title="Dark">☾</button></div>
<div class="seg" title="Text size"><button id="sizeBtn">Aa</button></div></div></header>
<?php foreach ($_SESSION['flash'] ?? [] as [$t, $m]): ?><div class="alert <?= $t ?>"><?= e($m) ?></div><?php endforeach; unset($_SESSION['flash']); ?>
