<?php
require 'config.php';
$user = require_login();
$uid = (int)$user['id'];
$id = (int)($_GET['id'] ?? 0);
$jasa = null;
if ($id) {
    $s = $pdo->prepare('SELECT * FROM jasa WHERE id=? AND user_id=?');
    $s->execute([$id, $uid]);
    $jasa = $s->fetch();
    if (!$jasa) redirect('jasa.php');
}
$f = ['nama' => $jasa['nama'] ?? '', 'deskripsi' => $jasa['deskripsi'] ?? '', 'harga' => $jasa['harga'] ?? '', 'durasi' => $jasa['durasi'] ?? 3];
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $f['nama'] = trim($_POST['nama'] ?? '');
    $f['deskripsi'] = trim($_POST['deskripsi'] ?? '');
    $f['harga'] = (int)preg_replace('/\D/', '', $_POST['harga'] ?? '');
    $f['durasi'] = max(1, (int)($_POST['durasi'] ?? 3));
    $img = upload_image('gambar');
    if ($f['nama'] === '') $err = 'Nama jasa wajib diisi.';
    elseif (mb_strlen($f['deskripsi']) > 1000) $err = 'Deskripsi maksimal 1000 karakter.';
    elseif ($f['harga'] <= 0) $err = 'Harga harus lebih dari 0.';
    elseif (is_string($img) && substr($img, 0, 4) === 'ERR:') $err = substr($img, 4);
    else {
        $gambar = $jasa['gambar'] ?? null;
        if (($_POST['hapus_gambar'] ?? '0') === '1') $gambar = null;
        if ($img) $gambar = $img;
        if ($jasa) {
            $pdo->prepare('UPDATE jasa SET nama=?,deskripsi=?,harga=?,durasi=?,gambar=? WHERE id=? AND user_id=?')
                ->execute([$f['nama'], $f['deskripsi'], $f['harga'], $f['durasi'], $gambar, $id, $uid]);
        } else {
            $pdo->prepare('INSERT INTO jasa (user_id,nama,deskripsi,harga,durasi,gambar) VALUES (?,?,?,?,?,?)')
                ->execute([$uid, $f['nama'], $f['deskripsi'], $f['harga'], $f['durasi'], $gambar]);
        }
        redirect('jasa.php?ok=1');
    }
}
$gambarNow = $jasa['gambar'] ?? null;
$page = 'jasa'; $title = $jasa ? 'Edit Jasa' : 'Tambah Jasa Baru';
include 'includes/header.php';
?>
<div class="narrow">
  <a class="sub" href="jasa.php">← Kembali ke Jasa Saya</a>
  <h1 style="margin:8px 0 18px"><?= e($title) ?></h1>
  <form class="card" method="post" enctype="multipart/form-data">
    <?= csrf() ?><input type="hidden" name="hapus_gambar" value="0">
    <?php if ($err): ?><div class="alert err"><?= e($err) ?></div><?php endif; ?>
    <div class="row-l"><label class="l" style="margin-top:0"><?= $jasa ? 'Gambar Karya' : 'Gambar Sampul Jasa' ?></label><span class="hint">Maks. 5MB</span></div>
    <div class="thumb" id="pv"><?php if ($gambarNow): ?><img src="uploads/<?= e($gambarNow) ?>" alt="Gambar jasa"><?php else: ?><span style="display:grid;place-items:center;height:100%;color:#8a86b0;font-size:12px">Belum ada gambar</span><?php endif; ?></div>
    <input type="file" id="gambar" name="gambar" accept="image/png,image/jpeg,image/webp,image/gif" data-preview="#pv" hidden>
    <div style="display:flex;gap:10px;margin-top:12px">
      <button type="button" class="btn soft sm" data-pick="#gambar">⟳ Ganti Gambar</button>
      <button type="button" class="btn danger sm" data-remove-img="#pv" data-input="#gambar">🗑 Hapus</button>
    </div>
    <p class="hint">Format PNG/JPG rasio 16:9 (376.67 x 192 px), ukuran file maksimal 5MB.</p>

    <label class="l" for="nama">Nama Jasa</label>
    <input class="in" id="nama" name="nama" maxlength="120" value="<?= e($f['nama']) ?>" placeholder="Misal: Ilustrasi Karakter Chibi" required>

    <div class="row-l"><label class="l" for="desk">Deskripsi Jasa</label><span class="hint" id="cDesk"></span></div>
    <textarea class="in" id="desk" name="deskripsi" maxlength="1000" data-counter="#cDesk"><?= e($f['deskripsi']) ?></textarea>

    <div class="grid2">
      <div><label class="l" for="harga">Harga (Rp)</label><div class="prefix"><span>Rp</span><input class="in" id="harga" name="harga" inputmode="numeric" value="<?= e($f['harga']) ?>" required></div></div>
      <div><label class="l" for="durasi">Lama Pengerjaan (hari)</label><input class="in" id="durasi" name="durasi" type="number" min="1" value="<?= (int)$f['durasi'] ?>"></div>
    </div>
    <div class="actions">
      <a class="btn" style="border:0" href="jasa.php">Batal</a>
      <button class="btn pri" type="submit"><?= $jasa ? 'Simpan Perubahan' : '✓ Simpan &amp; Publikasikan Jasa' ?></button>
    </div>
  </form>
</div>
<?php include 'includes/footer.php'; ?>
