<?php
require __DIR__ . '/includes/init.php';
require_login();
$A = admin();
$PAGE = ['title' => 'Profil Saya', 'nav' => '', 'key' => 'profil', 'bg' => 'gray', 'account' => true];
include __DIR__ . '/includes/header.php';
?>
<div class="narrow">
  <div class="page-h"><h1>Profil Saya</h1><a class="btn btn-ghost btn-dash" href="dashboard.php"><?= ic('arrow-left') ?> Kembali ke Dashboard</a></div>
  <section class="pcard"><div class="id-card">
    <span class="id-av"><?= $A['avatar'] ? '<img src="' . e($A['avatar']) . '" alt="">' : ic('user') ?></span>
    <div><h2><?= e($A['nama']) ?></h2><span class="pill pill-role" style="background:var(--p);color:#fff"><?= ic('shield') ?> <?= e($A['role']) ?></span><br><small><?= e($A['email']) ?></small></div>
    <span class="pill pill-ok st"><i></i>Status Aktif</span></div></section>
  <section class="pcard">
    <div class="pcard-h" style="justify-content:space-between"><b>Identitas Akun</b><a href="pengaturan.php" class="link">Edit di Pengaturan</a></div>
    <div class="kv-row" style="border-top:0"><span>Nama</span><b><?= e($A['nama']) ?></b></div>
    <div class="kv-row"><span>Email</span><b><?= e($A['email']) ?></b></div>
    <div class="kv-row"><span>Role</span><b class="pu"><?= e($A['role']) ?></b></div>
    <div class="kv-row"><span>Bergabung Sejak</span><b><?= e(tgl($A['created_at'], 'full')) ?></b></div>
  </section>
  <section class="pcard">
    <div class="pcard-h"><b>Keamanan &amp; Pengaturan Cepat</b></div>
    <div class="qrow" style="border-top:0"><span class="sq"><?= ic('lock') ?></span><div><b>Kata Sandi &amp; 2FA</b><small>Autentikasi 2 langkah <?= $A['twofa'] ? 'aktif' : 'nonaktif' ?> · Terakhir diubah <?= e(hari_lalu($A['password_changed_at'])) ?></small></div><a class="btn btn-primary btn-sm" href="password.php">Ubah Password</a></div>
    <div class="qrow"><span class="sq"><?= ic('settings') ?></span><div><b>Pengaturan Akun</b><small>Notifikasi sistem <?= $A['notif_aktif'] ? 'aktif' : 'nonaktif' ?> · Zona waktu Asia/Jakarta (WIB)</small></div><a class="btn btn-ghost btn-sm" href="pengaturan.php">Buka Pengaturan</a></div>
  </section>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
