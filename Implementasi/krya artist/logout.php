<?php
require 'config.php';
$user = require_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $_SESSION = [];
    setcookie(session_name(), '', time() - 3600, '/');
    session_destroy();
    redirect('login.php');
}
$page = 'keluar'; $title = 'Konfirmasi Keluar';
include 'includes/header.php';
?>
<div class="confirm">
  <h1>Konfirmasi Keluar</h1>
  <p class="sub">Apakah kamu yakin ingin keluar dari akun Krya Creator Studio?</p>
  <form method="post" class="card box">
    <?= csrf() ?>
    <div class="big"><?= ico('out', 22) ?></div>
    <h3>Keluar dari Akun?</h3>
    <p>Kamu harus masuk kembali dengan username atau email untuk mengakses Krya Creator Studio dan mengelola pesanan komisi kamu.</p>
    <div class="actions">
      <a class="btn" href="dashboard.php">Batal</a>
      <button class="btn pri" type="submit"><?= ico('out', 15) ?> Ya, Keluar Akun</button>
    </div>
  </form>
  <p class="secure"><span style="color:var(--ok)"><?= ico('lock', 14) ?></span> Sesi akun kamu terlindungi dengan enkripsi aman Krya.</p>
</div>
<?php include 'includes/footer.php'; ?>
