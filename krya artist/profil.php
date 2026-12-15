<?php
require 'config.php';
$user = require_login();
$uid = (int)$user['id'];
$err = ''; $ok = isset($_GET['ok']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $nama = trim($_POST['nama'] ?? '');
    $uname = strtolower(trim($_POST['username'] ?? ''));
    $bio = trim($_POST['bio'] ?? '');
    $foto = upload_image('foto', 2);
    $cek = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username=? AND id<>?');
    $cek->execute([$uname, $uid]);
    if ($nama === '') $err = 'Nama lengkap wajib diisi.';
    elseif (!preg_match('/^[a-z0-9._]{3,30}$/', $uname)) $err = 'Username 3–30 karakter: huruf kecil, angka, titik, atau garis bawah.';
    elseif ($cek->fetchColumn() > 0) $err = 'Username sudah dipakai.';
    elseif (mb_strlen($bio) > 300) $err = 'Bio maksimal 300 karakter.';
    elseif (is_string($foto) && substr($foto, 0, 4) === 'ERR:') $err = substr($foto, 4);
    else {
        $f = $user['foto'];
        if (($_POST['hapus_foto'] ?? '0') === '1') $f = null;
        if ($foto) $f = $foto;
        $pdo->prepare('UPDATE users SET nama=?, username=?, bio=?, foto=? WHERE id=?')->execute([$nama, $uname, $bio, $f, $uid]);
        redirect('profil.php?ok=1');
    }
    $user['nama'] = $nama; $user['username'] = $uname; $user['bio'] = $bio;
}
$page = 'profil'; $title = 'Profil Akun';
include 'includes/header.php';
?>
<div class="narrow" style="max-width:820px">
  <h1>Profil Akun</h1><p class="sub" style="margin-bottom:18px">Kelola informasi dasar profil dan identitas kreator kamu.</p>
  <form class="card" method="post" enctype="multipart/form-data">
    <?= csrf() ?><input type="hidden" name="hapus_foto" id="hapusFoto" value="0">
    <?php if ($ok): ?><div class="alert ok">Perubahan profil berhasil disimpan.</div><?php endif; ?>
    <?php if ($err): ?><div class="alert err"><?= e($err) ?></div><?php endif; ?>
    <div class="photo-box">
      <span class="av" id="avPv"><?php if ($user['foto']): ?><img src="uploads/<?= e($user['foto']) ?>" alt=""><?php else: ?><?= e(initials($user['nama'])) ?><?php endif; ?></span>
      <div class="t"><b>Foto Profil Kreator</b><small>Format JPG, PNG atau GIF (Maks. 2MB). Rekomendasi 400×400 px.</small></div>
      <input type="file" id="foto" name="foto" accept="image/png,image/jpeg,image/gif" data-preview="#avPv" data-max="2" hidden>
      <button type="button" class="btn sm" data-pick="#foto">📷 Ganti Foto</button>
      <button type="button" class="btn danger sm" id="btnHapusFoto">🗑 Hapus</button>
    </div>
    <label class="l" for="nama">Nama Lengkap</label>
    <input class="in" id="nama" name="nama" value="<?= e($user['nama']) ?>" maxlength="100" required>
    <label class="l" for="username">Username</label>
    <div class="prefix"><span>@</span><input class="in" id="username" name="username" value="<?= e($user['username']) ?>" maxlength="30" required></div>
    <p class="hint">Username unik untuk tautan profil kreator Anda: krya.id/<?= e($user['username']) ?></p>
    <div class="row-l"><label class="l" for="bio">Bio</label><span class="hint" id="cBio"></span></div>
    <textarea class="in" id="bio" name="bio" maxlength="300" data-counter="#cBio" style="min-height:110px"><?= e($user['bio']) ?></textarea>
    <p class="hint">Ringkasan singkat tentang diri Anda, keahlian visual, atau layanan yang disediakan.</p>
    <div class="actions"><a class="btn" href="dashboard.php">Batal</a><button class="btn pri" type="submit">💾 Simpan Perubahan</button></div>
  </form>
  <div class="head" style="margin-top:16px;font-size:12px;color:var(--mut)">
    <span><i style="display:inline-block;width:8px;height:8px;border-radius:50%;background:var(--ok);margin-right:6px"></i>Terakhir diperbarui: <?= e(tgl_id($user['updated_at'] ?? 'now')) ?></span>
    <a class="link" href="#">Lihat Profil Publik Saya ↗</a>
  </div>
</div>
<script>document.getElementById('btnHapusFoto').addEventListener('click',function(){document.getElementById('hapusFoto').value=1;document.getElementById('avPv').textContent='<?= e(initials($user['nama'])) ?>';document.getElementById('foto').value='';});</script>
<?php include 'includes/footer.php'; ?>
