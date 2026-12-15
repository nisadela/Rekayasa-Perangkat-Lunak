<?php
require __DIR__ . '/includes/init.php';
require_login();
$A = admin();
$PAGE = ['title' => 'Pengaturan Akun', 'nav' => '', 'key' => 'pengaturan', 'bg' => 'gray', 'account' => true];
include __DIR__ . '/includes/header.php';
?>
<div class="narrow">
  <div class="page-h"><div><a class="bk" href="profil.php"><?= ic('arrow-left') ?> Kembali ke Profil Saya</a><h1>Pengaturan Akun</h1></div><a class="btn btn-ghost btn-dash" href="dashboard.php"><?= ic('layout-grid') ?> Kembali ke Dashboard</a></div>
  <section class="pcard">
    <div class="pcard-h"><span class="sq"><?= ic('settings') ?></span><div><b>Informasi Akun</b><small>Perbarui nama tampilan, foto profil, dan peran akun admin</small></div></div>
    <form class="pcard-b" id="fSet" enctype="multipart/form-data" novalidate>
      <div class="av-up">
        <div class="av-big" id="avBig"><?= $A['avatar'] ? '<img src="' . e($A['avatar']) . '" alt="">' : ic('user') ?><button type="button" id="avBtn" aria-label="Ganti foto"><?= ic('camera') ?></button></div>
        <input type="file" id="avFile" name="foto" accept="image/jpeg,image/png,image/webp" hidden>
        <div class="set-f">
          <label for="sn">Nama</label><input class="inp" id="sn" name="nama" value="<?= e($A['nama']) ?>">
          <label for="se">Email</label><input class="inp" id="se" value="<?= e($A['email']) ?>" disabled>
          <label for="sr">Role</label><select class="inp" id="sr" name="role"><option <?= $A['role'] === 'Administrator' ? 'selected' : '' ?>>Administrator</option><option <?= $A['role'] === 'Super Admin' ? 'selected' : '' ?>>Super Admin</option></select>
        </div>
      </div>
      <div class="notif-row"><span class="sq"><?= ic('bell') ?></span><div><b>Notifikasi</b><small>Terima notifikasi aktivitas penting dari sistem.</small></div><label class="sw"><input type="checkbox" name="notif" value="1" <?= $A['notif_aktif'] ? 'checked' : '' ?>><i></i></label></div>
      <div class="err" hidden></div>
      <div class="form-act" style="border-top:0;padding-top:0"><button type="button" class="btn btn-lav" id="setCancel">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
    </form>
  </section>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
