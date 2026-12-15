<?php
require __DIR__ . '/includes/init.php';
require_login();

list($dari, $sampai) = get_range();
$st = isset($_GET['status']) ? $_GET['status'] : '';
if (!in_array($st, ['berhasil', 'menunggu', 'gagal', 'dibatalkan'], true)) $st = '';
$page = max(1, (int)(isset($_GET['page']) ? $_GET['page'] : 1));
$per = 6;
$A0 = $dari . ' 00:00:00'; $A1 = $sampai . ' 23:59:59';
list($pd, $ps) = range_prev($dari, $sampai);

// KPI periode (tidak terpengaruh filter status)
$total = (int)db_val("SELECT COUNT(*) FROM transaksi WHERE tanggal BETWEEN ? AND ?", [$A0, $A1]);
$totalP = (int)db_val("SELECT COUNT(*) FROM transaksi WHERE tanggal BETWEEN ? AND ?", [$pd . ' 00:00:00', $ps . ' 23:59:59']);
$rev = (int)db_val("SELECT COALESCE(SUM(nominal),0) FROM transaksi WHERE status='berhasil' AND tanggal BETWEEN ? AND ?", [$A0, $A1]);
$revP = (int)db_val("SELECT COALESCE(SUM(nominal),0) FROM transaksi WHERE status='berhasil' AND tanggal BETWEEN ? AND ?", [$pd . ' 00:00:00', $ps . ' 23:59:59']);
$ok = (int)db_val("SELECT COUNT(*) FROM transaksi WHERE status='berhasil' AND tanggal BETWEEN ? AND ?", [$A0, $A1]);

// tabel
$w = "t.tanggal BETWEEN ? AND ?"; $p = [$A0, $A1];
if ($st) { $w .= " AND t.status=?"; $p[] = $st; }
$cnt = (int)db_val("SELECT COUNT(*) FROM transaksi t WHERE $w", $p);
$pages = max(1, (int)ceil($cnt / $per));
if ($page > $pages) $page = $pages;
$rows = db_all("SELECT t.* FROM transaksi t WHERE $w ORDER BY t.tanggal DESC, t.id DESC LIMIT ? OFFSET ?", array_merge($p, [$per, ($page - 1) * $per]));
$from = $cnt ? ($page - 1) * $per + 1 : 0;
$to = ($page - 1) * $per + count($rows);
$tPeriode = (substr($dari, 0, 7) === substr($sampai, 0, 7)) ? 'Periode ' . tgl($dari, 'bulan') . '.' : 'Periode ' . tgl($dari) . ' – ' . tgl($sampai) . '.';
$tT = trend($total, $totalP); $tR = trend($rev, $revP);
$cetak = 'cetak.php?' . http_build_query(['jenis' => 'transaksi', 'dari' => $dari, 'sampai' => $sampai, 'status' => $st]);

$PAGE = ['title' => 'Laporan Transaksi', 'nav' => 'laporan', 'key' => 'laporan_transaksi', 'crumb' => 'Laporan Transaksi'];
$side = 'transaksi';
include __DIR__ . '/includes/header.php';
?>
<div class="with-side">
<?php include __DIR__ . '/includes/side.php'; ?>
<div class="wrap">
  <section class="hero">
    <div><h1>Laporan Transaksi</h1><p>Lihat dan unduh laporan transaksi secara detail.</p></div>
    <span class="hero-pill"><i class="dot"></i><?= num($total) ?> Total Transaksi</span>
  </section>

  <form method="get" class="card filters auto">
    <span class="fi"><?= ic('calendar') ?></span>
    <div class="f">Rentang Tanggal
      <div class="daterange"><button type="button" class="dr-btn"><span class="dr-text"><?= e(tgl($dari, 'dmy')) ?> - <?= e(tgl($sampai, 'dmy')) ?></span><?= ic('calendar') ?></button>
        <div class="dr-pop"><label class="f">Dari<input class="ctrl" type="date" name="dari" value="<?= e($dari) ?>"></label><label class="f">Sampai<input class="ctrl" type="date" name="sampai" value="<?= e($sampai) ?>"></label><button class="btn btn-primary btn-sm" type="submit">Terapkan</button></div></div></div>
    <label class="f">Status Transaksi
      <select class="ctrl" name="status" style="min-width:170px"><option value="">Semua Status</option>
        <?php foreach (['berhasil' => 'Berhasil', 'menunggu' => 'Menunggu', 'gagal' => 'Gagal', 'dibatalkan' => 'Dibatalkan'] as $k => $v): ?><option value="<?= $k ?>" <?= $st === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></label>
    <span class="sp"></span>
    <a class="btn btn-ghost" href="laporan_transaksi.php"><?= ic('rotate-cw') ?> Reset</a>
    <a class="btn btn-primary" href="<?= e($cetak) ?>"><?= ic('download') ?> Unduh Laporan</a>
  </form>

  <div class="stats">
    <div class="stat"><div class="stat-top"><div><span class="lbl">Total Transaksi</span><div class="val"><?= num($total) ?> <em class="d <?= trend_cls($tT) ?>"><?= e($tT) ?></em></div></div><span class="stat-ic c-purple"><?= ic('shopping-cart') ?></span></div>
      <div class="stat-bot"><span><?= e($tPeriode) ?></span><span class="tag tag-purple">Aktif</span></div></div>
    <div class="stat"><div class="stat-top"><div><span class="lbl">Total Pendapatan</span><div class="val sm"><?= rp($rev) ?> <em class="d <?= trend_cls($tR) ?>"><?= e($tR) ?></em></div></div><span class="stat-ic c-purple"><?= ic('wallet') ?></span></div>
      <div class="stat-bot"><span>Akumulasi bersih.</span><span class="tag tag-green">Meningkat</span></div></div>
    <div class="stat"><div class="stat-top"><div><span class="lbl">Jumlah Pesanan</span><div class="val"><?= num($total) ?> <em class="d <?= trend_cls($tT) ?>"><?= e($tT) ?></em></div></div><span class="stat-ic c-purple"><?= ic('shopping-bag') ?></span></div>
      <div class="stat-bot"><span>Pesanan terdata.</span><span class="tag tag-purple">Terverifikasi</span></div></div>
    <div class="stat"><div class="stat-top"><div><span class="lbl">Transaksi Berhasil</span><div class="val"><?= num($ok) ?> <em class="d pos"><?= pct($ok, $total) ?>%</em></div></div><span class="stat-ic c-purple"><?= ic('circle-check') ?></span></div>
      <div class="stat-bot"><span>Tingkat penyelesaian.</span><span class="tag tag-green">Optimal</span></div></div>
  </div>

  <section class="card">
    <div class="card-h"><span class="sq"><?= ic('receipt') ?></span><div><h3>Riwayat Transaksi</h3><small>Daftar lengkap transaksi komisi dan jasa kreatif</small></div>
      <div class="legend"><span class="l1">Berhasil</span><span class="l2">Menunggu</span><span class="l3">Dibatalkan</span><span class="l4">Gagal</span></div></div>
    <div class="tbl-wrap"><table class="tbl">
      <thead><tr><th>No.</th><th>Tanggal</th><th>Nama Pengguna</th><th>Jenis Pesanan</th><th>Total Pembayaran</th><th>Status</th><th class="r">Aksi</th></tr></thead>
      <tbody>
      <?php $no = ($page - 1) * $per; foreach ($rows as $t): $no++; ?>
        <tr><td><?= $no ?></td><td class="mut"><?= e(tgl($t['tanggal'], 'dt')) ?></td><td><b><?= e($t['pelanggan_nama']) ?></b></td><td class="mut"><?= e($t['jenis_pesanan']) ?></td><td><b><?= rp($t['nominal']) ?></b></td>
          <td><?= status_pill($t['status'], 'laporan') ?></td><td class="r"><button class="btn-view js-pay" data-id="<?= (int)$t['id'] ?>" data-ro="1"><?= ic('eye') ?> Lihat</button></td></tr>
      <?php endforeach; if (!$rows): ?><tr><td colspan="7" class="empty">Tidak ada transaksi pada periode dan status ini.</td></tr><?php endif; ?>
      </tbody></table></div>
    <div class="tfoot"><span>Menampilkan <b><?= $from ?>–<?= $to ?></b> dari <b><?= num($cnt) ?></b> transaksi</span><?= pager($page, $pages, 'icons') ?></div>
  </section>
</div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
