<?php
require __DIR__ . '/includes/init.php';
$error = '';
$link = '';
$token = isset($_GET['token']) ? preg_replace('/[^a-f0-9]/', '', $_GET['token']) : '';
$target = null;
if ($token) {
    $target = db_row("SELECT * FROM admins WHERE reset_token=? AND reset_expires > ?", [hash('sha256', $token), date('Y-m-d H:i:s')]);
    if (!$target) $error = 'Tautan reset tidak valid atau sudah kedaluwarsa.';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        $error = 'Sesi formulir kedaluwarsa. Muat ulang halaman.';
    } elseif ($target) {
        $pw = $_POST['password'] ?? '';
        if (!strong_password($pw)) $error = 'Password minimal 8 karakter dengan kombinasi huruf besar, angka, dan simbol.';
        elseif ($pw !== ($_POST['password2'] ?? '')) $error = 'Konfirmasi password tidak sama.';
        else {
            db_exec("UPDATE admins SET password=?, password_changed_at=?, reset_token=NULL, reset_expires=NULL WHERE id=?",
                [password_hash($pw, PASSWORD_BCRYPT), date('Y-m-d H:i:s'), (int)$target['id']]);
            flash_set('info', 'Password berhasil direset. Silakan masuk dengan password baru.');
            header('Location: login.php');
            exit;
        }
    } else {
        $ident = trim($_POST['email'] ?? '');
        $a = db_row("SELECT * FROM admins WHERE (email=? OR username=?) AND status='Aktif'", [$ident, $ident]);
        if (!$a) {
            $error = 'Akun dengan email/username tersebut tidak ditemukan.';
        } else {
            $tok = bin2hex(random_bytes(24));
            db_exec("UPDATE admins SET reset_token=?, reset_expires=? WHERE id=?", [hash('sha256', $tok), date('Y-m-d H:i:s', time() + 1800), (int)$a['id']]);
            $dir = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
            $link = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . str_replace(' ', '%20', $dir) . '/forgot.php?token=' . $tok;
        }
    }
}
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Lupa Kata Sandi — KRYA Admin</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login" data-csrf="<?= e(csrf()) ?>">
<a class="lg-logo" href="login.php" aria-label="KRYA"><img src="assets/img/logo.png" alt="KRYA"></a>
<div class="lg-wrap">
  <div class="lg-card">
    <div class="lg-ico"><?= ic('lock') ?></div>
    <h1><?= $target ? 'Buat Kata Sandi Baru' : 'Lupa Kata Sandi?' ?></h1>
    <p class="sub"><?= $target ? 'Masukkan kata sandi baru untuk akun ' . e($target['email']) . '.' : 'Masukkan email atau username admin untuk membuat tautan reset.' ?></p>
    <?php if ($error): ?><div class="alert alert-bad"><?= e($error) ?></div><?php endif; ?>
    <?php if ($link): ?>
      <div class="alert alert-ok">Tautan reset dibuat (berlaku 30 menit). Karena XAMPP tidak punya server email, tautan ditampilkan di sini:</div>
      <div class="alert alert-info"><a href="<?= e($link) ?>"><?= e($link) ?></a></div>
    <?php elseif ($target): ?>
      <form method="post">
        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
        <div class="lg-f"><label>Kata Sandi Baru</label><div class="lg-in"><?= ic('lock') ?><input name="password" type="password" required><button type="button" class="eye"><?= ic('eye') ?></button></div></div>
        <div class="lg-f"><label>Ulangi Kata Sandi Baru</label><div class="lg-in"><?= ic('lock') ?><input name="password2" type="password" required><button type="button" class="eye"><?= ic('eye') ?></button></div></div>
        <button class="lg-go" type="submit">Simpan Kata Sandi</button>
      </form>
    <?php elseif (!$token): ?>
      <form method="post">
        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
        <div class="lg-f"><label>Email atau Username</label><div class="lg-in"><?= ic('at-sign') ?><input name="email" required placeholder="admin@krya.com"></div></div>
        <button class="lg-go" type="submit">Buat Tautan Reset</button>
      </form>
    <?php endif; ?>
    <div class="lg-foot"><a href="login.php">← Kembali ke halaman masuk</a></div>
  </div>
</div>
<script>window.ICONS = <?= json_encode(ic_map(['eye', 'eye-off', 'x'])) ?>;</script>
<script src="assets/js/app.js"></script>
</body>
</html>
