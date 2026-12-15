<?php
require __DIR__ . '/includes/init.php';
require_login();
$q = trim(isset($_GET['q']) ? $_GET['q'] : '');
$trx = $usr = [];
if ($q !== '') {
    $like = '%' . ltrim($q, '#') . '%';
    $trx = db_all("SELECT * FROM transaksi WHERE trx_kode LIKE ? OR order_kode LIKE ? OR invoice LIKE ? OR pelanggan_nama LIKE ? OR pelanggan_email LIKE ? OR jenis_pesanan LIKE ? ORDER BY id DESC LIMIT 10",
        [$like, $like, $like, $like, $like, $like]);
    $usr = db_all("SELECT * FROM users WHERE nama LIKE ? OR email LIKE ? OR username LIKE ? OR CONCAT('USR-', LPAD(id,3,'0')) LIKE ? ORDER BY id LIMIT 10", [$like, $like, $like, $like]);
}
$PAGE = ['title' => 'Hasil Pencarian', 'nav' => '', 'key' => 'search', 'crumb' => 'Pencarian'];
include __DIR__ . '/includes/header.php';
?>
<div class="wrap">
  <section class="hero sm"><div><h1>Hasil Pencarian</h1><p><?= $q === '' ? 'Ketik kata kunci pada kolom pencarian di atas.' : 'Kata kunci: “' . e($q) . '” — ' . (count($trx) + count($usr)) . ' hasil ditemukan.' ?></p></div></section>
  <?php if ($q !== ''): ?>
  <section class="card" style="margin-bottom:18px">
    <div class="card-h"><span class="sq"><?= ic('receipt') ?></span><div><h3>Transaksi</h3><small>Maksimal 10 hasil teratas</small></div><div class="r"><a class="btn btn-ghost btn-sm" href="verifikasi.php?q=<?= urlencode($q) ?>">Buka di Verifikasi</a></div></div>
    <div class="tbl-wrap"><table class="tbl"><thead><tr><th>ID</th><th>Pelanggan</th><th>Jenis Pesanan</th><th>Tanggal</th><th>Jumlah</th><th>Status</th><th class="r">Aksi</th></tr></thead><tbody>
    <?php foreach ($trx as $t): ?><tr><td><span class="mono"><?= e($t['trx_kode']) ?></span></td><td><b><?= e($t['pelanggan_nama']) ?></b></td><td class="mut"><?= e($t['jenis_pesanan']) ?></td><td class="mut"><?= e(tgl($t['tanggal'], 'dt')) ?></td><td><b><?= rp($t['nominal']) ?></b></td><td><?= status_pill($t['status'], 'laporan') ?></td><td class="r"><button class="btn-view js-pay" data-id="<?= (int)$t['id'] ?>"><?= ic('eye') ?> Detail</button></td></tr><?php endforeach; ?>
    <?php if (!$trx): ?><tr><td colspan="7" class="empty">Tidak ada transaksi yang cocok.</td></tr><?php endif; ?></tbody></table></div><div style="height:14px"></div>
  </section>
  <section class="card">
    <div class="card-h"><span class="sq"><?= ic('users') ?></span><div><h3>Pengguna</h3><small>Maksimal 10 hasil teratas</small></div><div class="r"><a class="btn btn-ghost btn-sm" href="pengguna.php?q=<?= urlencode($q) ?>">Buka di Data Pengguna</a></div></div>
    <div class="tbl-wrap"><table class="tbl"><thead><tr><th>Nama</th><th>Email</th><th>Role</th><th>Tanggal Daftar</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($usr as $u): ?><tr><td><div class="cell-u"><span class="av <?= av($u['nama']) ?>"><?= e(initials($u['nama'])) ?></span><div><b><?= e($u['nama']) ?></b><span class="uid">#USR-<?= str_pad((string)$u['id'], 3, '0', STR_PAD_LEFT) ?></span></div></div></td><td class="mut"><?= e($u['email']) ?></td><td><span class="pill pill-role"><?= e($u['role']) ?></span></td><td class="mut"><?= e(tgl($u['created_at'])) ?></td><td><span class="pill pill-<?= $u['status'] === 'Aktif' ? 'ok' : ($u['status'] === 'Diblokir' ? 'dark' : 'bad') ?>"><i></i><?= e($u['status']) ?></span></td></tr><?php endforeach; ?>
    <?php if (!$usr): ?><tr><td colspan="5" class="empty">Tidak ada pengguna yang cocok.</td></tr><?php endif; ?></tbody></table></div><div style="height:14px"></div>
  </section>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
