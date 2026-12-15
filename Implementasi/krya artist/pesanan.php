<?php
require 'config.php';
$user = require_login();
$uid = (int)$user['id'];
$statusOk = ['Baru', 'Sedang Dikerjakan', 'Diterima', 'Selesai', 'Ditolak'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $up = $pdo->prepare('UPDATE pesanan SET status=? WHERE id=? AND kreator_id=?');
    $n = 0;
    foreach (($_POST['status'] ?? []) as $pid => $s) {
        if (in_array($s, $statusOk, true)) { $up->execute([$s, (int)$pid, $uid]); $n += $up->rowCount(); }
    }
    redirect('pesanan.php?ok=' . $n);
}

$st = $pdo->prepare('SELECT * FROM pesanan WHERE kreator_id=? ORDER BY created_at DESC, id DESC');
$st->execute([$uid]);
$list = $st->fetchAll();
$cnt = array_fill_keys($statusOk, 0);
foreach ($list as $p) $cnt[$p['status']]++;
$layanan = array_unique(array_column($list, 'layanan'));
$warna = ['#fde7d8:#ea7a2f', '#e0e7ff:#4f46e5', '#fce7f3:#db2777', '#dcfce7:#16a34a', '#fef3c7:#d97706', '#e0f2fe:#0284c7'];
$page = 'pesanan'; $title = 'Pesanan Masuk';
include 'includes/header.php';
?>
<div class="head" style="margin-bottom:0">
  <div><h1>Pesanan Masuk</h1><p class="sub">Kelola dan perbarui progres komisi karya seni Anda secara langsung.</p></div>
  <div class="tools">
    <input class="in" id="cari" type="search" placeholder="Cari nama klien atau jasa...">
    <select class="in" id="layanan" style="min-width:170px;background:#fff"><option value="">Semua Layanan</option><?php foreach ($layanan as $l): ?><option value="<?= e($l) ?>"><?= e($l) ?></option><?php endforeach; ?></select>
  </div>
</div>
<?php if (isset($_GET['ok'])): ?><div class="alert ok" style="margin-top:14px"><?= (int)$_GET['ok'] ?> perubahan status berhasil disimpan.</div><?php endif; ?>
<div class="tabs">
  <button type="button" class="tab on" data-tab="Semua">Semua <b><?= count($list) ?></b></button>
  <?php foreach (['Baru', 'Sedang Dikerjakan', 'Diterima', 'Selesai'] as $t): ?><button type="button" class="tab" data-tab="<?= $t ?>"><?= $t ?> <b><?= $cnt[$t] ?></b></button><?php endforeach; ?>
</div>

<form method="post">
  <?= csrf() ?>
  <div class="tbl-wrap"><table>
    <thead><tr><th>Pemesan</th><th>Layanan Jasa</th><th>Nama Karakter</th><th>Deskripsi Singkat</th><th>Referensi Gambar</th><th>Catatan Tambahan</th><th>Status Pengerjaan</th><th>Total Harga</th><th>Aksi Status</th></tr></thead>
    <tbody>
    <?php foreach ($list as $i => $p): [$bg, $fg] = explode(':', $warna[$i % 6]); ?>
      <tr data-status="<?= e($p['status']) ?>" data-layanan="<?= e($p['layanan']) ?>" data-cari="<?= e(mb_strtolower($p['pemesan'] . ' ' . $p['pemesan_username'] . ' ' . $p['layanan'] . ' ' . $p['nama_karakter'])) ?>">
        <td><div class="cust"><span class="av" style="background:<?= $bg ?>;color:<?= $fg ?>"><?= e(initials($p['pemesan'])) ?></span><div><b><?= e($p['pemesan']) ?></b><small>@<?= e($p['pemesan_username']) ?></small></div></div></td>
        <td><span class="svc"><?= e($p['layanan']) ?></span></td>
        <td><b><?= e($p['nama_karakter']) ?></b></td>
        <td class="muted"><?= e($p['deskripsi']) ?></td>
        <td><button type="button" class="refbtn" data-n="<?= (int)$p['jumlah_referensi'] ?>" data-nama="<?= e($p['nama_karakter']) ?>">Lihat (<?= (int)$p['jumlah_referensi'] ?>)</button></td>
        <td class="muted"><?= e($p['catatan']) ?></td>
        <td><select class="st" name="status[<?= (int)$p['id'] ?>]" aria-label="Status pengerjaan"><?php foreach ($statusOk as $s): ?><option value="<?= $s ?>" <?= $p['status'] === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></td>
        <td class="price"><?= rupiah($p['total_harga']) ?></td>
        <td style="white-space:nowrap"><button type="button" class="btn pri sm" data-set="Diterima">Terima</button> <button type="button" class="btn sm" data-set="Ditolak">Tolak</button></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <p class="empty" id="kosong" style="display:<?= $list ? 'none' : 'block' ?>">Tidak ada pesanan yang cocok.</p></div>

  <div class="bulk">
    <div><b>Update Progres Komisi Massal</b><small>Simpan seluruh perubahan status dan kirimkan notifikasi progres ke klien secara bersamaan.</small></div>
    <div style="display:flex;gap:10px"><button type="button" class="btn" id="batal">Batal</button><button type="submit" class="btn pri">⟳ Update Progres</button></div>
  </div>
</form>

<div class="modal" id="modalRef"><div class="card"><h3 id="refTitle"></h3><p id="refText"></p><button type="button" class="btn pri" data-close>Tutup</button></div></div>
<?php include 'includes/footer.php'; ?>
