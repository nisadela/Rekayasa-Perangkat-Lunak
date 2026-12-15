<?php
require __DIR__ . '/includes/init.php';
require_login();
$A = admin();

$jenis = isset($_GET['jenis']) && in_array($_GET['jenis'], ['transaksi', 'artis', 'artis_detail'], true) ? $_GET['jenis'] : 'transaksi';
$format = isset($_GET['format']) ? $_GET['format'] : '';
list($dari, $sampai) = get_range();
$now = date('Y-m-d H:i:s');
$periode = tgl($dari, 'full') . ' s/d ' . tgl($sampai, 'full');
$title = ''; $sub = ''; $nomor = ''; $fname = '';
$sum = []; $rows = []; $extra = ''; $csvHead = []; $csvRows = [];

if ($jenis === 'transaksi') {
    $st = isset($_GET['status']) && in_array($_GET['status'], ['berhasil', 'menunggu', 'gagal', 'dibatalkan'], true) ? $_GET['status'] : '';
    $w = "tanggal BETWEEN ? AND ?"; $p = [$dari . ' 00:00:00', $sampai . ' 23:59:59'];
    if ($st) { $w .= " AND status=?"; $p[] = $st; }
    $rows = db_all("SELECT * FROM transaksi WHERE $w ORDER BY tanggal DESC, id DESC LIMIT 3000", $p);
    $cnt = ['berhasil' => 0, 'menunggu' => 0, 'gagal' => 0, 'dibatalkan' => 0]; $rev = 0;
    foreach ($rows as $r) { $cnt[$r['status']]++; if ($r['status'] === 'berhasil') $rev += $r['nominal']; }
    $title = 'LAPORAN TRANSAKSI';
    $sub = 'Periode ' . $periode . ($st ? ' · Status: ' . ucfirst($st) : ' · Semua status');
    $nomor = 'LAP/TRX/' . date('Ymd', strtotime($now)) . '/' . date('His', strtotime($now));
    $sum = [['Total Transaksi', num(count($rows))], ['Total Pendapatan', rp($rev)], ['Transaksi Berhasil', num($cnt['berhasil'])], ['Menunggu / Gagal / Batal', $cnt['menunggu'] . ' / ' . $cnt['gagal'] . ' / ' . $cnt['dibatalkan']]];
    $fname = 'Laporan-Transaksi_' . $dari . '_sd_' . $sampai;
    $csvHead = ['No', 'Tanggal', 'ID Transaksi', 'Invoice', 'Nama Pengguna', 'Jenis Pesanan', 'Metode', 'Total Pembayaran', 'Status'];
    foreach ($rows as $i => $r) $csvRows[] = [$i + 1, tgl($r['tanggal'], 'dt'), $r['trx_kode'], $r['invoice'], $r['pelanggan_nama'], $r['jenis_pesanan'], $r['metode'], $r['nominal'], trx_label($r['status'])];
} elseif ($jenis === 'artis') {
    $kat = isset($_GET['kategori']) ? trim($_GET['kategori']) : '';
    $st = isset($_GET['status']) && in_array($_GET['status'], ['Aktif', 'Pending', 'Suspended'], true) ? $_GET['status'] : '';
    $p = [];
    $w = artis_filter($dari, $sampai, $kat, $st, $p);
    $J = "FROM artists a JOIN users u ON u.id=a.user_id";
    $rows = db_all("SELECT a.*, u.nama, u.username $J WHERE $w ORDER BY a.updated_at DESC, a.id DESC LIMIT 3000", $p);
    $aktif = 0; $kom = 0; $dist = [];
    foreach ($rows as $r) { if ($r['status'] === 'Aktif') $aktif++; $kom += $r['total_komisi']; $dist[$r['kategori_jasa']] = (isset($dist[$r['kategori_jasa']]) ? $dist[$r['kategori_jasa']] : 0) + 1; }
    arsort($dist);
    $title = 'LAPORAN ARTIS';
    $sub = 'Periode ' . $periode . ($kat ? ' · Kategori: ' . $kat : '') . ($st ? ' · Status: ' . $st : '');
    $nomor = 'LAP/ART/' . date('Ymd', strtotime($now)) . '/' . date('His', strtotime($now));
    $sum = [['Total Artis', num(count($rows))], ['Artis Aktif', num($aktif)], ['Artis Nonaktif', num(count($rows) - $aktif)], ['Total Komisi', rp($kom)]];
    $extra = '<h3 class="rp-h3">Distribusi Kategori Jasa</h3><table class="rp-t"><thead><tr><th>No.</th><th>Kategori Jasa</th><th class="r">Jumlah Artis</th><th class="r">Persentase</th></tr></thead><tbody>';
    $i = 0;
    foreach ($dist as $k => $c) { $i++; $extra .= '<tr><td>' . $i . '</td><td>' . e($k) . '</td><td class="r">' . $c . '</td><td class="r">' . pct($c, count($rows), 2) . '%</td></tr>'; }
    $extra .= '</tbody></table>';
    $fname = 'Laporan-Artis_' . $dari . '_sd_' . $sampai;
    $csvHead = ['No', 'Nama Artis', 'Username', 'Kategori', 'Spesialisasi', 'Kategori Jasa', 'Status', 'Total Pesanan', 'Total Komisi', 'Terakhir Update'];
    foreach ($rows as $i => $r) $csvRows[] = [$i + 1, $r['nama'], $r['username'], $r['kategori'], $r['spesialisasi'], $r['kategori_jasa'], $r['status'], $r['total_pesanan'], $r['total_komisi'], tgl($r['updated_at'], 'dt')];
} else {
    $id = (int)(isset($_GET['id']) ? $_GET['id'] : 0);
    $a = db_row("SELECT a.*, u.nama, u.username, u.email FROM artists a JOIN users u ON u.id=a.user_id WHERE a.id=?", [$id]);
    if (!$a) { header('Location: laporan_artis.php'); exit; }
    $lay = db_all("SELECT * FROM artist_layanan WHERE artist_id=? ORDER BY id", [$id]);
    $akt = db_all("SELECT * FROM artist_aktivitas WHERE artist_id=? ORDER BY waktu DESC, id DESC LIMIT 50", [$id]);
    $fee = (int)$a['fee_persen']; $bersih = (int)$a['total_komisi'];
    $gross = $fee < 100 ? $bersih / (1 - $fee / 100) : $bersih;
    $feeRp = (int)round($gross * $fee / 100, -2);
    $title = 'DETAIL ARTIS & RINCIAN KOMISI';
    $sub = $a['nama'] . ' (@' . $a['username'] . ')';
    $nomor = 'LAP/DTL/' . str_pad((string)$id, 4, '0', STR_PAD_LEFT) . '/' . date('Ymd', strtotime($now));
    $sum = [['Total Pesanan', num($a['total_pesanan'])], ['Selesai / Proses', max(0, $a['total_pesanan'] - $a['proses']) . ' / ' . $a['proses']], ['Fee Platform (' . $fee . '%)', rp($feeRp)], ['Total Komisi Bersih', rp($bersih)]];
    $extra = '<h3 class="rp-h3">Informasi Akun</h3><table class="rp-kv"><tr><td>Nama Lengkap</td><td>' . e($a['nama']) . '</td><td>Status Akun</td><td>' . e($a['status']) . '</td></tr>'
        . '<tr><td>Username</td><td>' . e($a['username']) . '</td><td>Rating Artis</td><td>' . number_format((float)$a['rating'], 1) . ' / 5</td></tr>'
        . '<tr><td>Email</td><td>' . e($a['email']) . '</td><td>Jumlah Jasa</td><td>' . (int)$a['jumlah_jasa'] . '</td></tr>'
        . '<tr><td>Kategori &amp; Spesialisasi</td><td>' . e($a['kategori'] . ' · ' . $a['spesialisasi']) . '</td><td>Bergabung Sejak</td><td>' . e(tgl($a['joined_at'], 'dt')) . ' WIB</td></tr>'
        . '<tr><td>Bio Singkat</td><td colspan="3">' . e($a['bio']) . '</td></tr></table>';
    $extra .= '<h3 class="rp-h3">Rincian per Kategori Layanan</h3><table class="rp-t"><thead><tr><th>Kategori Layanan</th><th class="r">Tarif Dasar</th><th class="r">Pesanan</th><th class="r">Komisi Bersih</th></tr></thead><tbody>';
    foreach ($lay as $l) $extra .= '<tr><td>' . e($l['nama']) . '</td><td class="r">' . rp($l['tarif_dasar']) . '</td><td class="r">' . (int)$l['pesanan'] . '</td><td class="r">' . rp($l['komisi_bersih']) . '</td></tr>';
    $extra .= '<tr class="tot"><td>Total Keseluruhan (Bersih setelah fee ' . $fee . '%)</td><td></td><td class="r">' . array_sum(array_column($lay, 'pesanan')) . '</td><td class="r">' . rp(array_sum(array_column($lay, 'komisi_bersih'))) . '</td></tr></tbody></table>';
    $extra .= '<h3 class="rp-h3">Riwayat Aktivitas Terakhir</h3><table class="rp-t"><thead><tr><th>Tanggal</th><th>Aktivitas</th><th>Detail</th></tr></thead><tbody>';
    foreach ($akt as $r) $extra .= '<tr><td>' . e(tgl($r['waktu'], 'dt')) . '</td><td>' . e($r['aktivitas']) . '</td><td>' . e($r['detail']) . '</td></tr>';
    $extra .= '</tbody></table>';
    $fname = 'Detail-Artis_' . preg_replace('/[^A-Za-z0-9]+/', '-', $a['nama']);
    $csvHead = ['Kategori Layanan', 'Tarif Dasar', 'Pesanan', 'Komisi Bersih'];
    foreach ($lay as $l) $csvRows[] = [$l['nama'], $l['tarif_dasar'], $l['pesanan'], $l['komisi_bersih']];
}

if ($format === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $fname . '.csv"');
    echo "\xEF\xBB\xBF";
    $o = fopen('php://output', 'w');
    fputcsv($o, [$title]); fputcsv($o, [$sub]); fputcsv($o, ['Dicetak', tgl($now, 'dt') . ' WIB', 'Oleh', $A['nama']]); fputcsv($o, []);
    foreach ($sum as $s) fputcsv($o, [$s[0], $s[1]]);
    fputcsv($o, []);
    fputcsv($o, $csvHead);
    foreach ($csvRows as $r) fputcsv($o, $r);
    fclose($o);
    exit;
}
$q = $_GET; unset($q['auto'], $q['format']);
$back = $jenis === 'transaksi' ? 'laporan_transaksi.php' : ($jenis === 'artis' ? 'laporan_artis.php' : 'artis_detail.php?id=' . (int)(isset($_GET['id']) ? $_GET['id'] : 0));
if ($jenis !== 'artis_detail') $back .= '?' . http_build_query(array_diff_key($q, ['jenis' => 1]));
$csvUrl = 'cetak.php?' . http_build_query(array_merge($q, ['format' => 'csv']));
$auto = isset($_GET['auto']) && $_GET['auto'] === 'pdf';
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> — KRYA</title>
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/print.css">
</head>
<body class="print-page" data-csrf="<?= e(csrf()) ?>">
<div class="tools no-print">
  <a class="btn btn-ghost" href="<?= e($back) ?>"><?= ic('arrow-left') ?> Kembali</a>
  <div class="tt"><b><?= e($title) ?></b><small>Pratinjau laporan — siap dicetak atau diunduh</small></div>
  <button class="btn btn-ghost" id="btnPrint"><?= ic('printer') ?> Cetak</button>
  <a class="btn btn-ghost" href="<?= e($csvUrl) ?>"><?= ic('file-spreadsheet') ?> Download Excel (CSV)</a>
  <button class="btn btn-primary" id="btnPdf"><?= ic('download') ?> Download PDF</button>
</div>
<div class="sheet-wrap">
<div class="sheet" id="sheet">
  <div class="rp-bar"></div>
  <div class="rp-head">
    <div class="rp-brand"><img class="rp-logo" src="assets/img/logo.png" alt="KRYA"><div><b>KRYA Admin Portal</b><small>Sistem Manajemen Komisi Karya Visual Digital Indonesia</small></div></div>
    <div class="rp-meta"><div><span>No. Dokumen</span><b><?= e($nomor) ?></b></div><div><span>Tanggal Cetak</span><b><?= e(tgl($now, 'dt')) ?> WIB</b></div><div><span>Dicetak oleh</span><b><?= e($A['nama']) ?></b></div></div>
  </div>
  <div class="rp-title"><h1><?= e($title) ?></h1><p><?= e($sub) ?></p></div>
  <div class="rp-sum"><?php foreach ($sum as $s): ?><div><span><?= e($s[0]) ?></span><b><?= e($s[1]) ?></b></div><?php endforeach; ?></div>

  <?php if ($jenis === 'transaksi'): ?>
    <h3 class="rp-h3">Rincian Transaksi</h3>
    <table class="rp-t"><thead><tr><th>No.</th><th>Tanggal</th><th>ID Transaksi</th><th>Nama Pengguna</th><th>Jenis Pesanan</th><th class="r">Total</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($rows as $i => $r): ?><tr><td><?= $i + 1 ?></td><td><?= e(tgl($r['tanggal'], 'dt')) ?></td><td><?= e($r['trx_kode']) ?></td><td><?= e($r['pelanggan_nama']) ?></td><td><?= e($r['jenis_pesanan']) ?></td><td class="r"><?= rp($r['nominal']) ?></td><td><span class="st st-<?= e($r['status']) ?>"><?= e(trx_label($r['status'])) ?></span></td></tr><?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7" class="c">Tidak ada data pada periode ini.</td></tr><?php else: ?><tr class="tot"><td colspan="5">Total pendapatan (transaksi berhasil)</td><td class="r"><?= rp(array_sum(array_map(function ($r) { return $r['status'] === 'berhasil' ? $r['nominal'] : 0; }, $rows))) ?></td><td></td></tr><?php endif; ?>
    </tbody></table>
  <?php elseif ($jenis === 'artis'): ?>
    <?= $extra ?>
    <h3 class="rp-h3">Daftar Artis</h3>
    <table class="rp-t"><thead><tr><th>No.</th><th>Nama Artis</th><th>Username</th><th>Kategori</th><th>Spesialisasi</th><th>Status</th><th class="r">Total Komisi</th></tr></thead><tbody>
    <?php foreach ($rows as $i => $r): ?><tr><td><?= $i + 1 ?></td><td><?= e($r['nama']) ?></td><td><?= e($r['username']) ?></td><td><?= e($r['kategori']) ?></td><td><?= e($r['spesialisasi']) ?></td><td><span class="st st-<?= $r['status'] === 'Aktif' ? 'berhasil' : ($r['status'] === 'Pending' ? 'menunggu' : 'gagal') ?>"><?= e($r['status']) ?></span></td><td class="r"><?= rp($r['total_komisi']) ?></td></tr><?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7" class="c">Tidak ada data.</td></tr><?php else: ?><tr class="tot"><td colspan="6">Total komisi</td><td class="r"><?= rp(array_sum(array_column($rows, 'total_komisi'))) ?></td></tr><?php endif; ?>
    </tbody></table>
  <?php else: ?>
    <?= $extra ?>
  <?php endif; ?>

  <div class="rp-sign avoid">
    <div><span>Dicetak oleh,</span><div class="sg"></div><b><?= e($A['nama']) ?></b><small><?= e($A['role']) ?> · KRYA Admin</small></div>
    <div><span>Jakarta, <?= e(tgl($now, 'full')) ?><br>Mengetahui,</span><div class="sg"></div><b>Pimpinan KRYA</b><small>Manajemen Komisi Karya Visual</small></div>
  </div>
  <div class="rp-foot">Dokumen ini dibuat otomatis oleh KRYA Admin Portal <?= e(APP_VERSION) ?> pada <?= e(tgl($now, 'dt')) ?> WIB. Angka bersumber dari database sistem pada saat pencetakan.</div>
</div>
</div>
<script src="assets/js/html2pdf.bundle.min.js"></script>
<script>
(function () {
  var sheet = document.getElementById('sheet'), fname = <?= json_encode($fname) ?> + '.pdf', busy = false;
  document.getElementById('btnPrint').addEventListener('click', function () { window.print(); });
  function pdf() {
    if (busy) return; busy = true;
    var b = document.getElementById('btnPdf'), old = b.innerHTML; b.disabled = true; b.textContent = 'Menyiapkan PDF…';
    sheet.classList.add('pdf-mode');
    var run = window.html2pdf ? html2pdf().set({
      margin: [10, 10, 12, 10], filename: fname, image: { type: 'jpeg', quality: 0.96 },
      html2canvas: { scale: 1.6, useCORS: true, backgroundColor: '#ffffff' },
      jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' },
      pagebreak: { mode: ['css', 'legacy'], avoid: ['tr', '.avoid', '.rp-sum', '.rp-h3'] }
    }).from(sheet).save() : Promise.reject();
    run.catch(function () { alert('PDF gagal dibuat. Gunakan tombol Cetak lalu pilih "Simpan sebagai PDF".'); })
      .then(function () { sheet.classList.remove('pdf-mode'); b.disabled = false; b.innerHTML = old; busy = false; });
  }
  document.getElementById('btnPdf').addEventListener('click', pdf);
  <?php if ($auto): ?>window.addEventListener('load', function () { setTimeout(pdf, 400); });<?php endif; ?>
})();
</script>
</body>
</html>
