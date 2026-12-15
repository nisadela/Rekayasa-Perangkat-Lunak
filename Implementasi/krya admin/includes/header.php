<?php
$A = admin();
$pend = count_pending();
$nav = isset($PAGE['nav']) ? $PAGE['nav'] : '';
$acc = !empty($PAGE['account']);
$notifs = db_all("SELECT * FROM aktivitas ORDER BY waktu DESC, id DESC LIMIT 6");
$dot = false;
if ($A['notif_aktif']) {
    $dot = (int)db_val("SELECT COUNT(*) FROM aktivitas WHERE waktu > ?", [$A['notif_seen_at'] ?: '1970-01-01 00:00:00']) > 0;
}
$roleChip = $acc ? $A['role'] : 'Super Admin';
$av = $A['avatar'] ? '<img src="' . e($A['avatar']) . '" alt="">' : e(strtoupper(substr($A['nama'], 0, 2)));
$crumb = isset($PAGE['crumb']) ? $PAGE['crumb'] : 'Sistem Berjalan Normal';
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(isset($PAGE['title']) ? $PAGE['title'] : 'Dashboard') ?> — KRYA Admin</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="<?= e(isset($PAGE['bg']) ? $PAGE['bg'] : '') ?>" data-page="<?= e(isset($PAGE['key']) ? $PAGE['key'] : '') ?>" data-csrf="<?= e(csrf()) ?>" data-admin-name="<?= e($A['nama']) ?>" data-admin-email="<?= e($A['email']) ?>">
<header class="topbar">
  <div class="tb">
    <a class="logo" href="dashboard.php" aria-label="KRYA"><img src="assets/img/logo.png" alt="KRYA"></a>
    <nav class="nav">
      <a href="dashboard.php" class="<?= $nav === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
      <a href="verifikasi.php" class="<?= $nav === 'verifikasi' ? 'active' : '' ?>">Verifikasi Pembayaran <span class="nb"><?= $pend ?></span></a>
      <a href="pengguna.php" class="<?= $nav === 'pengguna' ? 'active' : '' ?>">Data Pengguna</a>
      <a href="laporan_transaksi.php" class="<?= $nav === 'laporan' ? 'active' : '' ?>">Laporan Transaksi</a>
    </nav>
    <form class="search" action="search.php" method="get">
      <?= ic('search') ?>
      <input type="search" name="q" placeholder="Cari transaksi / pengguna" value="<?= e(isset($_GET['q']) && ($PAGE['key'] ?? '') === 'search' ? $_GET['q'] : '') ?>" aria-label="Cari">
    </form>
    <div class="dd">
      <button type="button" class="icon-btn" data-dd="dd-bell" aria-label="Notifikasi"><?= ic('bell') ?><?php if ($dot): ?><i class="reddot"></i><?php endif; ?></button>
      <div class="dd-menu dd-bell" id="dd-bell">
        <div class="dd-top"><b>Notifikasi</b><button type="button" class="link" id="btnReadAll">Tandai dibaca</button></div>
        <?php if (!$A['notif_aktif']): ?>
          <p class="dd-empty">Notifikasi dimatikan di Pengaturan Akun.</p>
        <?php elseif (!$notifs): ?>
          <p class="dd-empty">Belum ada aktivitas.</p>
        <?php else: foreach ($notifs as $n): ?>
          <a class="dd-note" href="dashboard.php"><span class="nd"></span><span><?= akt_html($n['teks']) ?><small><?= e(tgl($n['waktu'], 'dt')) ?> WIB</small></span></a>
        <?php endforeach; endif; ?>
        <?php if ($pend > 0): ?><a class="dd-foot" href="verifikasi.php?status=menunggu"><?= $pend ?> pembayaran menunggu verifikasi</a><?php endif; ?>
      </div>
    </div>
    <div class="dd">
      <button type="button" class="chip <?= $acc ? 'on' : '' ?>" data-dd="dd-prof" aria-label="Menu akun">
        <span class="chip-av"><?= $av ?></span>
        <span class="chip-t"><b>ADMIN</b><small><?= e($roleChip) ?></small></span>
        <?= ic('chevron-down') ?>
      </button>
      <div class="dd-menu dd-prof" id="dd-prof">
        <div class="prof-top"><span class="prof-av"><?= $A['avatar'] ? '<img src="' . e($A['avatar']) . '" alt="">' : ic('user') ?></span>
          <div><b><?= e($A['nama']) ?></b><small><?= e($A['email']) ?></small><span class="pill pill-role"><?= ic('shield') ?> <?= e($A['role']) ?></span></div></div>
        <a href="profil.php" class="<?= ($PAGE['key'] ?? '') === 'profil' ? 'cur' : '' ?>"><?= ic('user') ?> Profil Saya</a>
        <a href="password.php" class="<?= ($PAGE['key'] ?? '') === 'password' ? 'cur' : '' ?>"><?= ic('lock') ?> Ubah Password</a>
        <a href="pengaturan.php" class="<?= ($PAGE['key'] ?? '') === 'pengaturan' ? 'cur' : '' ?>"><?= ic('settings') ?> Pengaturan Akun</a>
      </div>
    </div>
    <button type="button" class="btn-out js-logout"><?= ic('log-out') ?> Keluar</button>
  </div>
</header>
<div class="subbar">
  <div><i class="dot"></i><b>Selamat Datang, Admin!</b><span class="sep">·</span><span class="crumb"><?= e($crumb) ?></span><span class="sep">·</span><span class="today"><?= e(tgl(time(), 'long')) ?></span></div>
  <div class="tz">Zona Waktu: Asia/Jakarta (WIB)</div>
</div>
<main class="main">
