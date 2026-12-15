<?php
require __DIR__ . '/includes/init.php';
require_login();

$q = trim(isset($_GET['q']) ? $_GET['q'] : '');
$st = isset($_GET['status']) ? $_GET['status'] : '';
if (!in_array($st, ['menunggu', 'berhasil', 'gagal', 'dibatalkan'], true)) $st = '';
$page = max(1, (int)(isset($_GET['page']) ? $_GET['page'] : 1));
$per = 5;

$w = '1=1'; $p = [];
if ($q !== '') {
    $w .= " AND (t.trx_kode LIKE ? OR t.order_kode LIKE ? OR t.pelanggan_nama LIKE ? OR t.pelanggan_email LIKE ?)";
    $like = '%' . str_replace('#', '', $q) . '%';
    array_push($p, $like, $like, $like, $like);
}
if ($st !== '') { $w .= " AND t.status=?"; $p[] = $st; }
$total = (int)db_val("SELECT COUNT(*) FROM transaksi t WHERE $w", $p);
$pages = max(1, (int)ceil($total / $per));
if ($page > $pages) $page = $pages;
$rows = db_all("SELECT t.* FROM transaksi t WHERE $w ORDER BY t.id DESC LIMIT ? OFFSET ?", array_merge($p, [$per, ($page - 1) * $per]));

$cnt = ['menunggu' => 0, 'berhasil' => 0, 'gagal' => 0, 'dibatalkan' => 0];
foreach (db_all("SELECT status, COUNT(*) c FROM transaksi GROUP BY status") as $r) $cnt[$r['status']] = (int)$r['c'];
$all = array_sum($cnt);
$refDay = date('Y-m-d', strtotime(ref_dt()));
$today = (int)db_val("SELECT COUNT(*) FROM transaksi WHERE status='berhasil' AND konfirmasi_at BETWEEN ? AND ?", [$refDay . ' 00:00:00', $refDay . ' 23:59:59']);

$PAGE = ['title' => 'Verifikasi Pembayaran', 'nav' => 'verifikasi', 'key' => 'verifikasi'];
include __DIR__ . '/includes/header.php';
?>
<div class="wrap">
  <section class="hero">
    <div><h1>Verifikasi Pembayaran</h1><p>Periksa dan konfirmasi bukti pembayaran QRIS dari pelanggan untuk memastikan transaksi berhasil secara aman dan cepat.</p></div>
    <span class="hero-pill"><i class="dot"></i><?= $cnt['menunggu'] ?> Pembayaran Menunggu Konfirmasi</span>
  </section>

  <div class="stats c3">
    <div class="stat"><div class="stat-top"><div><span class="lbl" style="text-transform:none;font-size:12px">Menunggu Verifikasi</span><div class="val"><?= num($cnt['menunggu']) ?> <em class="d warn">Perlu Aksi</em></div></div><span class="stat-ic c-orange"><?= ic('clock') ?></span></div>
      <div class="stat-bot"><span>Pembayaran menunggu pemeriksaan Admin.</span><span class="tag tag-orange">Perlu Aksi Segera</span></div></div>
    <div class="stat"><div class="stat-top"><div><span class="lbl" style="text-transform:none;font-size:12px">Terverifikasi</span><div class="val"><?= num($cnt['berhasil']) ?> <em class="d pos">+<?= $today ?> Hari ini</em></div></div><span class="stat-ic c-green"><?= ic('circle-check') ?></span></div>
      <div class="stat-bot"><span>Pembayaran berhasil dikonfirmasi.</span><span class="tag tag-green">Bulan Ini</span></div></div>
    <div class="stat"><div class="stat-top"><div><span class="lbl" style="text-transform:none;font-size:12px">Pembayaran Gagal</span><div class="val"><?= num($cnt['gagal']) ?> <em class="d neg"><?= pct($cnt['gagal'], $all) ?>% total</em></div></div><span class="stat-ic c-red"><?= ic('circle-x') ?></span></div>
      <div class="stat-bot"><span>Customer belum menyelesaikan QRIS.</span><span class="tag tag-red">Perlu QRIS Baru</span></div></div>
  </div>

  <section class="card">
    <div class="card-h"><div style="flex:1"><h3>Daftar Verifikasi Pembayaran</h3><small>Kelola, periksa pembayaran QRIS, dan pantau status transaksi pemesan.</small></div>
      <form class="r auto" method="get">
        <label class="search" style="background:#f5f3ff;width:230px"><?= ic('search') ?><input name="q" value="<?= e($q) ?>" placeholder="Cari Order ID atau nama pelanggan"></label>
        <select class="ctrl" name="status" aria-label="Filter status">
          <option value="">Semua Status (<?= $all ?>)</option>
          <option value="menunggu" <?= $st === 'menunggu' ? 'selected' : '' ?>>Menunggu (<?= $cnt['menunggu'] ?>)</option>
          <option value="berhasil" <?= $st === 'berhasil' ? 'selected' : '' ?>>Terverifikasi (<?= $cnt['berhasil'] ?>)</option>
          <option value="gagal" <?= $st === 'gagal' ? 'selected' : '' ?>>Gagal (<?= $cnt['gagal'] ?>)</option>
          <option value="dibatalkan" <?= $st === 'dibatalkan' ? 'selected' : '' ?>>Dibatalkan (<?= $cnt['dibatalkan'] ?>)</option>
        </select>
        <a class="icon-btn" href="verifikasi.php" title="Muat ulang / reset filter" aria-label="Reset"><?= ic('rotate-cw') ?></a>
      </form></div>
    <div class="tbl-wrap"><table class="tbl">
      <thead><tr><th>No.</th><th>Pelanggan</th><th>Order ID</th><th>Tanggal</th><th>Jumlah</th><th class="c">Metode Pembayaran</th><th class="c">Status</th><th class="c">Aksi</th></tr></thead>
      <tbody>
      <?php $no = ($page - 1) * $per; foreach ($rows as $t): $no++; ?>
        <tr>
          <td><?= $no ?></td>
          <td><div class="cell-u"><span class="av <?= av($t['pelanggan_nama']) ?>"><?= e(initials($t['pelanggan_nama'])) ?></span><div><b><?= e($t['pelanggan_nama']) ?></b><small><?= e($t['pelanggan_email']) ?></small></div></div></td>
          <td><span class="mono" style="font-family:inherit">#<?= e($t['trx_kode']) ?></span><small><?= e($t['deskripsi']) ?></small></td>
          <td><?= e(tgl($t['tanggal'])) ?><small><?= e(tgl($t['tanggal'], 'wib')) ?></small></td>
          <td><b><?= rp($t['nominal']) ?></b></td>
          <td class="c"><span class="pill pill-role pill-sq"><?= ic('qr-code') ?> <?= e($t['metode']) ?></span></td>
          <td class="c"><?= status_pill($t['status'], 'verif') ?></td>
          <td class="c"><button class="btn-view js-pay" data-id="<?= (int)$t['id'] ?>"><?= ic('eye') ?> Detail</button></td>
        </tr>
      <?php endforeach; if (!$rows): ?><tr><td colspan="8" class="empty">Tidak ada pembayaran yang cocok dengan pencarian.</td></tr><?php endif; ?>
      </tbody></table></div>
    <div class="tfoot"><span>Menampilkan <b><?= count($rows) ?></b> dari <b><?= num($total) ?></b> transaksi</span><?= pager($page, $pages, 'text') ?></div>
  </section>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
