<?php
require __DIR__ . '/includes/init.php';
require_login();

$ref = ref_dt();
list($m0, $m1) = month_range($ref);
$pend_end = date('Y-m-d', strtotime($m0 . ' -1 day'));
list($pm0, $pm1) = month_range($pend_end);
$rng = function ($a, $b) { return [$a . ' 00:00:00', $b . ' 23:59:59']; };

$totU = (int)db_val("SELECT COUNT(*) FROM users");
$cust = (int)db_val("SELECT COUNT(*) FROM users WHERE role='Customer'");
$art = (int)db_val("SELECT COUNT(*) FROM users WHERE role='Artist'");
$uref = db_val("SELECT MAX(created_at) FROM users") ?: date('Y-m-d H:i:s');
$new30 = (int)db_val("SELECT COUNT(*) FROM users WHERE created_at > DATE_SUB(?, INTERVAL 30 DAY)", [$uref]);
$tUsers = trend($totU, $totU - $new30);

$ordNow = (int)db_val("SELECT COUNT(*) FROM transaksi WHERE tanggal BETWEEN ? AND ?", $rng($m0, $m1));
$ordPrev = (int)db_val("SELECT COUNT(*) FROM transaksi WHERE tanggal BETWEEN ? AND ?", $rng($pm0, $pm1));
$okNow = (int)db_val("SELECT COUNT(*) FROM transaksi WHERE status='berhasil' AND tanggal BETWEEN ? AND ?", $rng($m0, $m1));
$okPrev = (int)db_val("SELECT COUNT(*) FROM transaksi WHERE status='berhasil' AND tanggal BETWEEN ? AND ?", $rng($pm0, $pm1));
$pend = count_pending();

$map = ['Commission Art' => 0, 'Jasa Lainnya' => 0];
foreach (db_all("SELECT kelompok, SUM(nominal) s FROM transaksi WHERE status='berhasil' AND tanggal BETWEEN ? AND ? GROUP BY kelompok", $rng($m0, $m1)) as $r) {
    $map[$r['kelompok']] = (int)$r['s'];
}
$revTot = array_sum($map);
$pCA = $revTot ? (int)round($map['Commission Art'] / $revTot * 100) : 0;
$pJL = $revTot ? 100 - $pCA : 0;

$latest = db_all("SELECT t.*, u.username FROM transaksi t LEFT JOIN users u ON u.id=t.user_id ORDER BY t.tanggal DESC, t.id DESC LIMIT 4");
$acts = db_all("SELECT * FROM aktivitas ORDER BY waktu DESC, id DESC LIMIT 4");
$chart = chart_data(7);

$PAGE = ['title' => 'Dashboard', 'nav' => 'dashboard', 'key' => 'dashboard'];
include __DIR__ . '/includes/header.php';
$C = 2 * M_PI * 45;
?>
<div class="wrap">
  <section class="hero">
    <div><h1>Selamat datang kembali, admin!</h1><p>Berikut ringkasan aktivitas dan performa transaksi komisi di KRYA hari ini.</p></div>
    <a class="hero-pill" href="verifikasi.php?status=menunggu"><i class="dot"></i><?= $pend ?> Menunggu Verifikasi</a>
  </section>

  <div class="stats">
    <div class="stat"><div class="stat-top"><div><span class="lbl">Total Pengguna</span><div class="val"><?= num($totU) ?> <em class="d <?= trend_cls($tUsers) ?>"><?= e($tUsers) ?></em></div></div><span class="stat-ic c-purple"><?= ic('users') ?></span></div>
      <div class="stat-bot"><span>Customer: <?= num($cust) ?> · Artist: <?= num($art) ?></span><span class="tag tag-purple">Aktif</span></div></div>
    <div class="stat"><div class="stat-top"><div><span class="lbl">Total Pesanan</span><div class="val"><?= num($ordNow) ?> <em class="d <?= trend_cls(trend($ordNow, $ordPrev)) ?>"><?= e(trend($ordNow, $ordPrev)) ?></em></div></div><span class="stat-ic c-green"><?= ic('shopping-bag') ?></span></div>
      <div class="stat-bot"><span>Pesanan komisi bulan ini.</span><span class="tag tag-green">Meningkat</span></div></div>
    <div class="stat"><div class="stat-top"><div><span class="lbl">Menunggu Verifikasi</span><div class="val"><?= num($pend) ?> <em class="d warn">Perlu Cek</em></div></div><span class="stat-ic c-orange"><?= ic('wallet') ?></span></div>
      <div class="stat-bot"><span>Pembayaran baru masuk.</span><span class="tag tag-orange">Antrean</span></div></div>
    <div class="stat"><div class="stat-top"><div><span class="lbl">Total Transaksi</span><div class="val"><?= num($okNow) ?> <em class="d <?= trend_cls(trend($okNow, $okPrev)) ?>"><?= e(trend($okNow, $okPrev)) ?></em></div></div><span class="stat-ic c-purple"><?= ic('chart-column') ?></span></div>
      <div class="stat-bot"><span>Pendapatan bulan ini.</span><span class="tag tag-purple">Stabil</span></div></div>
  </div>

  <div class="grid-2">
    <section class="card">
      <div class="card-h"><span class="sq"><?= ic('activity') ?></span><div><h3>Grafik Transaksi</h3><small>Volume transaksi harian terverifikasi</small></div>
        <div class="r"><select class="ctrl" id="chartRange" aria-label="Rentang grafik"><option value="7">7 Hari Terakhir</option><option value="14">14 Hari Terakhir</option><option value="30">30 Hari Terakhir</option></select></div></div>
      <div class="chart" id="chart" data-init="<?= e(json_encode($chart)) ?>"></div>
    </section>
    <section class="card">
      <div class="card-h"><span class="sq"><?= ic('folder') ?></span><div><h3>Ringkasan Pendapatan</h3><small>Distribusi kategori layanan</small></div><div class="r"><span class="tag tag-purple"><?= e(tgl($ref, 'bulan')) ?></span></div></div>
      <div class="donut-w">
        <div class="donut">
          <svg viewBox="0 0 100 100"><circle cx="50" cy="50" r="45" fill="none" stroke="#e1defa" stroke-width="10"/>
            <circle cx="50" cy="50" r="45" fill="none" stroke="#5a3fe8" stroke-width="10" stroke-linecap="round" stroke-dasharray="<?= round($C * $pCA / 100, 2) ?> <?= round($C, 2) ?>"/></svg>
          <div class="ct"><span>Total<b><?= rp($revTot) ?></b></span></div>
        </div>
        <div class="leg">
          <div class="leg-i" style="--c:#5a3fe8"><b class="lg">Commission Art</b><em><?= $pCA ?>%</em><small><?= rp($map['Commission Art']) ?></small></div>
          <div class="leg-i" style="--c:#cfc8f7"><b class="lg">Jasa Lainnya</b><em><?= $pJL ?>%</em><small><?= rp($map['Jasa Lainnya']) ?></small></div>
        </div>
      </div>
    </section>
  </div>

  <div class="grid-3">
    <section class="card">
      <div class="card-h"><span class="sq"><?= ic('receipt') ?></span><div><h3>Transaksi Terbaru</h3><small>Menampilkan 4 transaksi terakhir masuk</small></div><div class="r"><a class="btn btn-ghost btn-sm" href="laporan_transaksi.php">Lihat Semua</a></div></div>
      <div class="tbl-wrap"><table class="tbl">
        <thead><tr><th>No. Invoice</th><th>Nama Pengguna</th><th>Jenis Jasa</th><th>Tanggal</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($latest as $t): ?>
          <tr><td><span class="mono"><?= e($t['invoice']) ?></span></td><td><?= e($t['username'] ?: $t['pelanggan_nama']) ?></td><td class="mut"><?= e($t['jenis_pesanan']) ?></td><td class="mut"><?= e(tgl($t['tanggal'])) ?></td><td><?= status_pill($t['status'], 'dash') ?></td></tr>
        <?php endforeach; if (!$latest): ?><tr><td colspan="5" class="empty">Belum ada transaksi.</td></tr><?php endif; ?>
        </tbody></table></div>
      <div style="height:14px"></div>
    </section>
    <section class="card">
      <div class="card-h"><span class="sq"><?= ic('bell') ?></span><div><h3>Aktivitas Terbaru</h3><small>Log sistem &amp; pesanan</small></div></div>
      <ul class="act">
        <?php foreach ($acts as $a): ?><li><?= akt_html($a['teks']) ?><small><?= e(tgl($a['waktu'], 'dt')) ?> WIB</small></li><?php endforeach; ?>
        <?php if (!$acts): ?><li>Belum ada aktivitas.</li><?php endif; ?>
      </ul>
    </section>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
