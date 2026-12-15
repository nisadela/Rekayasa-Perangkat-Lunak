<?php
require 'config.php';
if (!empty($_SESSION['uid'])) redirect('dashboard.php');
$err = ''; $role = $_POST['role'] ?? 'kreator'; $v = ['nama' => '', 'email' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $v = ['nama' => trim($_POST['nama'] ?? ''), 'email' => trim($_POST['email'] ?? '')];
    $pw = $_POST['password'] ?? '';
    $cek = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email=?'); $cek->execute([$v['email']]);
    if ($v['nama'] === '') $err = 'Nama lengkap wajib diisi.';
    elseif (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $err = 'Format email tidak valid.';
    elseif (strlen($pw) < 8) $err = 'Kata sandi minimal 8 karakter.';
    elseif ($pw !== ($_POST['password2'] ?? '')) $err = 'Konfirmasi kata sandi tidak sama.';
    elseif (empty($_POST['setuju'])) $err = 'Setujui Syarat & Ketentuan terlebih dahulu.';
    elseif ($cek->fetchColumn() > 0) $err = 'Email sudah terdaftar.';
    else {
        $uname = preg_replace('/[^a-z0-9._]/', '', strtolower(explode('@', $v['email'])[0])) ?: 'kreator';
        $c = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username=?'); $c->execute([$uname]);
        if ($c->fetchColumn() > 0) $uname .= random_int(100, 999);
        $role = $role === 'pemesan' ? 'pemesan' : 'kreator';
        $pdo->prepare('INSERT INTO users (nama,username,email,password,role) VALUES (?,?,?,?,?)')
            ->execute([$v['nama'], $uname, $v['email'], password_hash($pw, PASSWORD_DEFAULT), $role]);
        redirect('login.php?daftar=1');
    }
}
?><!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Daftar — KRYA</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Caveat:wght@700&display=swap" rel="stylesheet">
<link rel="icon" href="assets/img/logo.png">
<link rel="stylesheet" href="assets/css/style.css?v=<?= @filemtime(__DIR__ . '/assets/css/style.css') ?>"></head>
<body class="auth">
<div class="auth-top"><a class="logo" href="index.php"><img src="assets/img/logo.png" alt="Krya"></a></div>
<div class="auth-wrap"><div class="auth-card">
  <h1>Daftar Akun Baru</h1>
  <p class="sub">Mulai komisi karya impian atau buka jasa seni Anda</p>
  <div class="seg">
    <button type="button" data-role="pemesan" class="<?= $role === 'pemesan' ? 'on' : '' ?>"><b>Pemesan</b> (Pesan Karya)</button>
    <button type="button" data-role="kreator" class="<?= $role !== 'pemesan' ? 'on' : '' ?>"><b>Kreator / Artist</b> (Buka Jasa)</button>
  </div>
  <button type="button" class="gbtn"><b style="color:#4285f4">G</b> Daftar dengan Google</button>
  <div class="or">ATAU DAFTAR DENGAN EMAIL</div>
  <?php if ($err): ?><div class="alert err"><?= e($err) ?></div><?php endif; ?>
  <form method="post" id="formRegister">
    <?= csrf() ?><input type="hidden" name="role" value="<?= e($role) ?>">
    <label class="l" for="nama">Nama Lengkap</label>
    <input class="in" id="nama" name="nama" placeholder="Misal: Rian Arta" value="<?= e($v['nama']) ?>" required>
    <label class="l" for="email">Email</label>
    <input class="in" id="email" type="email" name="email" placeholder="nama@gmail.com" value="<?= e($v['email']) ?>" required>
    <div class="grid2">
      <div><label class="l" for="pw">Kata Sandi</label><div class="pw"><input class="in" id="pw" type="password" name="password" placeholder="••••••••" minlength="8" required><button type="button" aria-label="Tampilkan">👁</button></div></div>
      <div><label class="l" for="pw2">Konfirmasi Kata Sandi</label><div class="pw"><input class="in" id="pw2" type="password" name="password2" placeholder="••••••••" required><button type="button" aria-label="Tampilkan">👁</button></div></div>
    </div>
    <div class="chk" style="justify-content:flex-start"><label><input type="checkbox" name="setuju"> <span>Saya menyetujui <a href="#">Syarat &amp; Ketentuan</a> serta <a href="#">Kebijakan Privasi KRYA</a>.</span></label></div>
    <button class="btn pri block" type="submit">Daftar Sekarang →</button>
  </form>
  <div class="alt">Sudah punya akun? <a href="login.php">Masuk di sini</a></div>
</div></div>
<script src="assets/js/app.js"></script>
</body></html>
