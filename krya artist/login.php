<?php
require 'config.php';
if (!empty($_SESSION['uid'])) redirect('dashboard.php');
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $st = $pdo->prepare('SELECT * FROM users WHERE email=?');
    $st->execute([trim($_POST['email'] ?? '')]);
    $u = $st->fetch();
    if (!$u || !password_verify($_POST['password'] ?? '', $u['password'])) $err = 'Email atau kata sandi salah.';
    elseif ($u['role'] !== 'kreator') $err = 'Akun ini terdaftar sebagai Pemesan. Halaman ini khusus Kreator / Artist.';
    else {
        session_regenerate_id(true);
        $_SESSION['uid'] = $u['id'];
        if (!empty($_POST['ingat'])) setcookie(session_name(), session_id(), time() + 30 * 86400, '/');
        redirect('dashboard.php');
    }
}
?><!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk — KRYA</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="icon" href="assets/img/logo.png">
<link rel="stylesheet" href="assets/css/style.css?v=<?= @filemtime(__DIR__ . '/assets/css/style.css') ?>"><style>
/* Gaya halaman login (inline agar tetap tampil walau cache CSS lama) */
.lcard{width:100%;max-width:540px;min-height:700px;background:#fef7ff;border-radius:28px;padding:20px 30px 36px;text-align:center;box-shadow:0 22px 60px rgba(95,58,221,.13);display:flex;flex-direction:column}
.lcard .brush{color:#5f3add;display:flex;justify-content:center}
.lcard h1{font-size:31px;letter-spacing:-.8px;color:#221537;margin-top:2px}
.lcard .sub{font-size:14px;color:#4b4a63;margin:6px 0 22px}
.gbtn2{height:46px;width:100%;border:1px solid #e2e8f0;background:#fff;border-radius:12px;font-weight:600;font-size:15px;color:#334155;display:flex;align-items:center;justify-content:center;gap:10px;cursor:pointer}
.gbtn2:hover{border-color:#5f3add}
.or2{font-size:11px;font-weight:700;letter-spacing:.4px;color:#94a3b8;display:flex;align-items:center;gap:14px;margin:26px 0 6px}
.or2:before,.or2:after{content:"";flex:1;height:1px;background:#e8ebf3}
.lcard form{text-align:left}
.fl{display:block;font-size:12.5px;font-weight:700;color:#334155;margin:18px 0 8px}
.fi{position:relative}
.fi .in{height:46px;background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:0 44px}
.fi .lead{position:absolute;left:14px;top:50%;transform:translateY(-50%);color:#64748b;display:flex;pointer-events:none}
.fi.pw button{right:14px;color:#94a3b8;display:flex}
.rem{display:flex;justify-content:space-between;align-items:center;margin:18px 0 22px;font-size:14.5px;color:#475569}
.rem label{display:flex;align-items:center;gap:10px;cursor:pointer}
.rem input{width:18px;height:18px;accent-color:#5f3add}
.rem a{color:#5f3add;font-weight:700;font-size:13px}
.lbtn{width:100%;height:48px;border:0;border-radius:12px;background:#5f3add;color:#fff;font-weight:700;font-size:15px;cursor:pointer;box-shadow:0 10px 22px rgba(95,58,221,.3);display:flex;align-items:center;justify-content:center;gap:8px}
.lbtn:hover{background:#4f2ec4}
.lfoot{margin-top:auto;border-top:1px solid #e8ebf3;padding-top:18px;font-size:12.5px;color:#475569;text-align:center}
.lfoot a{color:#5f3add;font-weight:700}
@media(max-width:600px){.auth-top{padding:20px}.lcard{padding:20px;min-height:0}}

.fi .in{width:100%;outline:none;font:inherit;color:#1a1633}
.fi .in:focus{border-color:#5f3add;box-shadow:0 0 0 3px rgba(95,58,221,.12)}
.fi.pw button{position:absolute;right:14px;top:50%;transform:translateY(-50%);background:none;border:0;cursor:pointer}
.lcard .alert{text-align:left;margin:0 0 4px}
.auth-wrap{flex:1;display:grid;place-items:center;padding:10px 20px 50px}
body.auth{background:#fef7ff}
</style>
</head>
<body class="auth">
<div class="auth-top"><a class="logo" href="index.php"><img src="assets/img/logo.png" alt="Krya"></a></div>
<div class="auth-wrap"><div class="lcard">
  <div class="brush"><svg width="46" height="46" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="12" width="28" height="22" rx="4" transform="rotate(-12 19 23)"/><path d="M13 27l7-8 5 5"/><path d="M33 7l7 7-14 14-7 1 1-7z"/></svg></div>
  <h1>Selamat Datang Kembali</h1>
  <p class="sub">Masuk ke akun KRYA dan wujudkan ide kreatif Anda.</p>
  <button type="button" class="gbtn2">
    <svg width="18" height="18" viewBox="0 0 48 48"><path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9.1 3.6l6.8-6.8C35.9 2.4 30.4 0 24 0 14.6 0 6.5 5.4 2.6 13.2l7.9 6.1C12.4 13.6 17.7 9.5 24 9.5z"/><path fill="#4285F4" d="M46.5 24.5c0-1.6-.1-3.1-.4-4.5H24v9h12.7c-.6 3-2.3 5.5-4.8 7.2l7.5 5.8c4.4-4.1 7.1-10.1 7.1-17.5z"/><path fill="#FBBC05" d="M10.5 28.7c-1-3-1-6.3 0-9.3l-7.9-6.1C-.9 20.1-.9 27.9 2.6 34.8l7.9-6.1z"/><path fill="#34A853" d="M24 48c6.5 0 12-2.1 16-5.8l-7.5-5.8c-2.1 1.4-4.8 2.3-8.5 2.3-6.3 0-11.6-4.1-13.5-9.8l-7.9 6.1C6.5 42.6 14.6 48 24 48z"/></svg>
    Lanjutkan dengan Google
  </button>
  <div class="or2">ATAU MASUK DENGAN EMAIL</div>
  <?php if (isset($_GET['daftar'])): ?><div class="alert ok">Pendaftaran berhasil. Silakan masuk.</div><?php endif; ?>
  <?php if ($err): ?><div class="alert err"><?= e($err) ?></div><?php endif; ?>
  <form method="post" autocomplete="on">
    <?= csrf() ?>
    <label class="fl" for="email">Email</label>
    <div class="fi">
      <span class="lead"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M16 8v5a3 3 0 006 0v-1a10 10 0 10-3.9 7.9"/></svg></span>
      <input class="in" id="email" type="email" name="email" placeholder="nama@gmail.com" value="<?= e($_POST['email'] ?? '') ?>" required>
    </div>
    <label class="fl" for="pw">Kata Sandi</label>
    <div class="fi pw">
      <span class="lead"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg></span>
      <input class="in" id="pw" type="password" name="password" placeholder="••••••••" required>
      <button type="button" aria-label="Tampilkan kata sandi"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg></button>
    </div>
    <div class="rem"><label><input type="checkbox" name="ingat"> Ingat Saya</label><a href="#">Lupa Kata Sandi?</a></div>
    <button class="lbtn" type="submit">Masuk ke KRYA <span aria-hidden="true">&rarr;</span></button>
  </form>
  <div class="lfoot">Belum memiliki akun KRYA? <a href="register.php">Daftar sekarang</a></div>
</div></div>
<script src="assets/js/app.js"></script>
</body></html>
