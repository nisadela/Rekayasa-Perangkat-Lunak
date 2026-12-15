<?php
require __DIR__ . '/includes/init.php';
require_login();
$A = admin();
$PAGE = ['title' => 'Ubah Password', 'nav' => '', 'key' => 'password', 'bg' => 'gray', 'account' => true];
include __DIR__ . '/includes/header.php';
?>
<div class="narrow">
  <div class="page-h"><div><a class="bk" href="profil.php"><?= ic('arrow-left') ?> Kembali ke Profil Saya</a><h1>Ubah Password</h1></div><a class="btn btn-ghost btn-dash" href="dashboard.php"><?= ic('layout-grid') ?> Kembali ke Dashboard</a></div>
  <section class="pcard">
    <div class="pcard-h"><span class="sq"><?= ic('lock') ?></span><div><b>Perbarui Kata Sandi Akun</b><small>Masukkan password lama dan password baru untuk mengubah password akun Anda.</small></div></div>
    <form class="pcard-b" id="fPw" novalidate autocomplete="off">
      <div class="pw-f"><label for="pl">Password Lama</label><input class="inp" id="pl" name="lama" type="password" placeholder="Masukkan password lama" autocomplete="current-password"><button type="button" class="eye" aria-label="Tampilkan"><?= ic('eye') ?></button></div>
      <div class="pw-f"><label for="pb">Password Baru</label><input class="inp" id="pb" name="baru" type="password" placeholder="Masukkan password baru" autocomplete="new-password"><button type="button" class="eye" aria-label="Tampilkan"><?= ic('eye') ?></button></div>
      <p class="hint">Minimal 8 karakter dengan kombinasi huruf besar, angka, dan simbol.</p>
      <div class="pw-f"><label for="pk">Konfirmasi Password Baru</label><input class="inp" id="pk" name="konfirmasi" type="password" placeholder="Ulangi password baru" autocomplete="new-password"><button type="button" class="eye" aria-label="Tampilkan"><?= ic('eye') ?></button></div>
      <div class="err" hidden></div>
      <div class="form-act"><button type="button" class="btn btn-lav" id="pwCancel">Batal</button><button type="submit" class="btn btn-primary">Simpan Password</button></div>
    </form>
  </section>
  <section class="pcard"><div class="pcard-b sec-row"><span class="sq"><?= ic('shield-check') ?></span><div><b>Autentikasi 2 Langkah (2FA) <?= $A['twofa'] ? 'Aktif' : 'Nonaktif' ?></b><small>Password akun <?= e($A['nama']) ?> terakhir diperbarui <?= e(str_replace('hari ini', 'hari ini', $A['password_changed_at'] ? (floor((time() - strtotime($A['password_changed_at'])) / 86400) <= 0 ? 'hari ini' : floor((time() - strtotime($A['password_changed_at'])) / 86400) . ' hari yang lalu') : '-')) ?>.</small></div><span class="tag tag-green">Aman</span></div></section>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
