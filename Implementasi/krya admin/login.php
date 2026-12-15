<?php
require __DIR__ . '/includes/init.php';
try_remember();
if (is_logged_in() && admin()) { header('Location: dashboard.php'); exit; }

$error = '';
$info = flash_get('info');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        $error = 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    } elseif (!empty($_SESSION['lock_until']) && $_SESSION['lock_until'] > time()) {
        $error = 'Terlalu banyak percobaan. Coba lagi dalam ' . ($_SESSION['lock_until'] - time()) . ' detik.';
    } else {
        $aksi = isset($_POST['aksi']) ? $_POST['aksi'] : 'login';
        $ident = trim(isset($_POST['email']) ? $_POST['email'] : '');
        $a = null;
        if ($aksi === 'google') {
            // Simulasi: OAuth Google asli butuh Client ID dari Google Cloud Console.
            $a = db_row("SELECT * FROM admins WHERE email=? AND status='Aktif'", [$ident]);
            if (!$a) $error = 'Akun Google ini belum terdaftar sebagai admin KRYA.';
        } else {
            $pass = isset($_POST['password']) ? $_POST['password'] : '';
            $a = db_row("SELECT * FROM admins WHERE (email=? OR username=?) AND status='Aktif'", [$ident, $ident]);
            if (!$a || !password_verify($pass, $a['password'])) {
                $a = null;
                $error = 'Email/username atau kata sandi salah.';
            }
        }
        if ($a) {
            login_admin($a, !empty($_POST['ingat']));
            header('Location: dashboard.php');
            exit;
        }
        $_SESSION['fail'] = (isset($_SESSION['fail']) ? $_SESSION['fail'] : 0) + 1;
        if ($_SESSION['fail'] >= 5) {
            $_SESSION['lock_until'] = time() + 60;
            $_SESSION['fail'] = 0;
            $error = 'Terlalu banyak percobaan gagal. Coba lagi dalam 60 detik.';
        }
    }
}
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk — KRYA Admin</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login" data-csrf="<?= e(csrf()) ?>">
<a class="lg-logo" href="login.php" aria-label="KRYA"><img src="assets/img/logo.png" alt="KRYA"></a>
<div class="lg-wrap">
  <div class="lg-card">
    <div class="lg-ico"><?= ic('pen-tool') ?></div>
    <h1>Selamat Datang Kembali</h1>
    <p class="sub">Masuk ke akun KRYA dan wujudkan ide kreatif Anda.</p>
    <?php if ($error): ?><div class="alert alert-bad"><?= e($error) ?></div><?php endif; ?>
    <?php if ($info): ?><div class="alert alert-ok"><?= e($info) ?></div><?php endif; ?>
    <button type="button" class="g-btn js-google">
      <svg width="16" height="16" viewBox="0 0 48 48"><path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9.1 3.6l6.8-6.8C35.8 2.4 30.3 0 24 0 14.6 0 6.5 5.4 2.6 13.2l7.9 6.1C12.4 13.5 17.7 9.5 24 9.5z"/><path fill="#4285F4" d="M46.5 24.5c0-1.6-.1-3.1-.4-4.5H24v9h12.7c-.6 3-2.3 5.5-4.8 7.2l7.5 5.8c4.4-4.1 7.1-10.1 7.1-17.5z"/><path fill="#FBBC05" d="M10.5 28.7a14.5 14.5 0 0 1 0-9.4l-7.9-6.1a24 24 0 0 0 0 21.6l7.9-6.1z"/><path fill="#34A853" d="M24 48c6.5 0 11.9-2.1 15.9-5.8l-7.5-5.8c-2.1 1.4-4.9 2.3-8.4 2.3-6.3 0-11.6-4-13.5-9.8l-7.9 6.1C6.5 42.6 14.6 48 24 48z"/></svg>
      Lanjutkan dengan Google
    </button>
    <div class="or">ATAU MASUK DENGAN EMAIL</div>
    <form method="post" action="login.php" autocomplete="on">
      <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
      <div class="lg-f"><label for="em">Email</label>
        <div class="lg-in"><?= ic('at-sign') ?><input id="em" name="email" type="text" placeholder="nama@gmail.com" required autocomplete="username" value="<?= e(isset($_POST['email']) && ($_POST['aksi'] ?? 'login') === 'login' ? $_POST['email'] : '') ?>"></div></div>
      <div class="lg-f"><label for="pw">Kata Sandi</label>
        <div class="lg-in"><?= ic('lock') ?><input id="pw" name="password" type="password" placeholder="••••••••" required autocomplete="current-password"><button type="button" class="eye" aria-label="Tampilkan password"><?= ic('eye') ?></button></div></div>
      <div class="lg-row"><label><input type="checkbox" name="ingat" value="1"> Ingat Saya</label><a href="forgot.php">Lupa Kata Sandi?</a></div>
      <button class="lg-go" type="submit">Masuk ke KRYA →</button>
    </form>
    <div class="lg-foot">Belum memiliki akun KRYA? <a href="register.php">Daftar sekarang</a></div>
  </div>
</div>
<script>window.ICONS = <?= json_encode(ic_map(['eye', 'eye-off', 'x'])) ?>;</script>
<script src="assets/js/app.js"></script>
</body>
</html>
