<?php
require __DIR__ . '/includes/init.php';
if (is_logged_in() && admin()) { header('Location: dashboard.php'); exit; }
$error = '';
$v = ['nama' => '', 'email' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $v['nama'] = trim($_POST['nama'] ?? '');
    $v['email'] = strtolower(trim($_POST['email'] ?? ''));
    $pw = $_POST['password'] ?? '';
    if (!csrf_ok()) $error = 'Sesi formulir kedaluwarsa. Muat ulang halaman.';
    elseif (strlen($v['nama']) < 3) $error = 'Nama minimal 3 karakter.';
    elseif (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $error = 'Format email tidak valid.';
    elseif (!strong_password($pw)) $error = 'Password minimal 8 karakter dengan kombinasi huruf besar, angka, dan simbol.';
    elseif ($pw !== ($_POST['password2'] ?? '')) $error = 'Konfirmasi password tidak sama.';
    elseif (!hash_equals(REG_CODE, trim($_POST['kode'] ?? ''))) $error = 'Kode registrasi admin salah.';
    elseif (db_val("SELECT COUNT(*) FROM admins WHERE email=?", [$v['email']])) $error = 'Email sudah terdaftar.';
    else {
        $un = preg_replace('/[^a-z0-9]/', '', strtolower(strstr($v['email'], '@', true)));
        $base = $un ?: 'admin';
        $i = 0;
        while (db_val("SELECT COUNT(*) FROM admins WHERE username=?", [$un])) { $i++; $un = $base . $i; }
        db_insert("INSERT INTO admins (nama, username, email, password, role, password_changed_at, created_at) VALUES (?,?,?,?,?,?,?)",
            [$v['nama'], $un, $v['email'], password_hash($pw, PASSWORD_BCRYPT), 'Administrator', date('Y-m-d H:i:s'), date('Y-m-d H:i:s')]);
        flash_set('info', 'Pendaftaran berhasil. Silakan masuk dengan email atau username "' . $un . '".');
        header('Location: login.php');
        exit;
    }
}
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Daftar — KRYA Admin</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login" data-csrf="<?= e(csrf()) ?>">
<a class="lg-logo" href="login.php" aria-label="KRYA"><img src="assets/img/logo.png" alt="KRYA"></a>
<div class="lg-wrap">
  <div class="lg-card">
    <div class="lg-ico"><?= ic('user-cog') ?></div>
    <h1>Daftar Admin KRYA</h1>
    <p class="sub">Buat akun admin baru. Kode registrasi didapat dari Super Admin.</p>
    <?php if ($error): ?><div class="alert alert-bad"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
      <div class="lg-f"><label>Nama Lengkap</label><div class="lg-in"><?= ic('user') ?><input name="nama" required value="<?= e($v['nama']) ?>"></div></div>
      <div class="lg-f"><label>Email</label><div class="lg-in"><?= ic('at-sign') ?><input name="email" type="email" required value="<?= e($v['email']) ?>"></div></div>
      <div class="lg-f"><label>Kata Sandi</label><div class="lg-in"><?= ic('lock') ?><input name="password" type="password" required><button type="button" class="eye"><?= ic('eye') ?></button></div></div>
      <div class="lg-f"><label>Ulangi Kata Sandi</label><div class="lg-in"><?= ic('lock') ?><input name="password2" type="password" required><button type="button" class="eye"><?= ic('eye') ?></button></div></div>
      <div class="lg-f"><label>Kode Registrasi Admin</label><div class="lg-in"><?= ic('shield-check') ?><input name="kode" required placeholder="KRYA-XXXX"></div></div>
      <button class="lg-go" type="submit">Daftar Sekarang</button>
    </form>
    <div class="lg-foot">Sudah punya akun? <a href="login.php">Masuk</a></div>
  </div>
</div>
<script>window.ICONS = <?= json_encode(ic_map(['eye', 'eye-off', 'x'])) ?>;</script>
<script src="assets/js/app.js"></script>
</body>
</html>
