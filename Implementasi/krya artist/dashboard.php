<?php
require 'config.php';
$user = require_login();
$uid = (int)$user['id'];

$cnt = ['Baru' => 0, 'Sedang Dikerjakan' => 0, 'Diterima' => 0, 'Selesai' => 0, 'Ditolak' => 0];
foreach ($pdo->query("SELECT status, COUNT(*) c FROM pesanan WHERE kreator_id=$uid GROUP BY status") as $r) $cnt[$r['status']] = (int)$r['c'];
$recent = $pdo->query("SELECT * FROM pesanan WHERE kreator_id=$uid ORDER BY created_at DESC, id DESC LIMIT 6")->fetchAll();
$totalAktif = (int)$pdo->query("SELECT COALESCE(SUM(total_harga),0) FROM pesanan WHERE kreator_id=$uid AND status<>'Ditolak'")->fetchColumn();
$jmlAktif = array_sum($cnt) - $cnt['Ditolak'];
$total = max(1, array_sum($cnt));

// Grafik pendapatan 6 bulan terakhir
$bln = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
$mulai = new DateTime('first day of this month'); $mulai->modify('-5 month');
$st = $pdo->prepare("SELECT DATE_FORMAT(created_at,'%Y-%m') ym, SUM(total_harga) t FROM pesanan WHERE kreator_id=? AND status<>'Ditolak' AND created_at>=? GROUP BY ym");
$st->execute([$uid, $mulai->format('Y-m-d')]);
$sum = []; foreach ($st as $r) $sum[$r['ym']] = (int)$r['t'];
$chart = []; $d = clone $mulai;
for ($i = 0; $i < 6; $i++) { $chart[] = ['l' => $bln[(int)$d->format('n') - 1], 'v' => $sum[$d->format('Y-m')] ?? 0]; $d->modify('+1 month'); }
$max = max(1, max(array_column($chart, 'v')));
$now = $chart[5]['v']; $prev = $chart[4]['v'];
$growth = $prev > 0 ? round(($now - $prev) / $prev * 100, 1) : null;
$warna = ['#fde7d8:#ea7a2f', '#e0e7ff:#4f46e5', '#fce7f3:#db2777', '#dcfce7:#16a34a', '#fef3c7:#d97706', '#e0f2fe:#0284c7'];

$page = 'dashboard'; $title = 'Dashboard';
include 'includes/header.php';
?>
<section class="hero">
  <h2>Selamat datang kembali, <?= e($user['nama']) ?></h2>
  <p><?= $cnt['Baru'] ?> pesanan masuk baru menunggu untuk kamu tinjau hari ini.</p>
  <a class="btn" href="pesanan.php">Lihat Pesanan Masuk</a>
</section>

<section class="stats">
  <?php foreach ([
    ['inbox', 'Pesanan Masuk Baru', $cnt['Baru'], 'menunggu untuk ditinjau', '#efeaff', '#5b4bf5', '#5b4bf5'],
    ['clock', 'Sedang Dikerjakan', $cnt['Sedang Dikerjakan'], 'status pengerjaan aktif', '#eaf0ff', '#2563eb', '#10b981'],
    ['check', 'Pesanan Selesai', $cnt['Selesai'], 'total pesanan tuntas', '#e6f9f1', '#10b981', '#10b981'],
    ['x', 'Pesanan Ditolak', $cnt['Ditolak'], 'total ditolak', '#fee9ea', '#ef4444', '#6b7090'],
  ] as [$ic, $lb, $n, $ket, $bg, $fg, $kc]): ?>
  <div class="card stat">
    <span class="ic" style="background:<?= $bg ?>;color:<?= $fg ?>"><?= ico($ic) ?></span>
    <div><small><?= $lb ?></small><b><?= $n ?></b><em style="color:<?= $kc ?>"><?= $ket ?></em></div>
  </div>
  <?php endforeach; ?>
</section>

<section class="card">
  <div class="head" style="margin-bottom:14px"><div><h2 style="font-size:18px">Pesanan Terbaru</h2><p class="sub">Pantau komisi yang sedang masuk dan dikerjakan</p></div><a class="link" href="pesanan.php">Lihat semua →</a></div>
  <div class="tbl-wrap"><table>
    <thead><tr><th>Pemesan</th><th>Layanan Jasa</th><th>Nama Karakter</th><th>Deskripsi Singkat</th><th>Referensi Gambar</th><th>Catatan Tambahan</th><th>Total Harga</th></tr></thead>
    <tbody>
    <?php foreach ($recent as $i => $p): [$bg, $fg] = explode(':', $warna[$i % 6]); ?>
      <tr>
        <td><div class="cust"><span class="av" style="background:<?= $bg ?>;color:<?= $fg ?>"><?= e(initials($p['pemesan'])) ?></span><div><b><?= e($p['pemesan']) ?></b><small>@<?= e($p['pemesan_username']) ?></small></div></div></td>
        <td><span class="svc"><?= e($p['layanan']) ?></span></td>
        <td><b><?= e($p['nama_karakter']) ?></b></td>
        <td class="muted"><?= e($p['deskripsi']) ?></td>
        <td><a class="refbtn" href="pesanan.php">Lihat (<?= (int)$p['jumlah_referensi'] ?>)</a></td>
        <td class="muted"><?= e($p['catatan']) ?></td>
        <td class="price"><?= rupiah($p['total_harga']) ?></td>
      </tr>
    <?php endforeach; if (!$recent): ?><tr><td colspan="7" class="empty">Belum ada pesanan masuk.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</section>

<section class="two">
  <div class="card">
    <h2 style="font-size:18px">Status Pesanan</h2><p class="sub">Ringkasan seluruh pesanan masuk</p>
    <?php foreach (['Baru' => ['Baru', '#5b4bf5'], 'Sedang Dikerjakan' => ['Dikerjakan', '#f59e0b'], 'Selesai' => ['Selesai', '#10b981'], 'Ditolak' => ['Ditolak', '#ef4444']] as $k => [$lb, $c]): ?>
      <div class="bar-row"><div><span><?= $lb ?></span><span><?= $cnt[$k] ?> pesanan</span></div><div class="track"><i style="width:<?= round($cnt[$k] / $total * 100) ?>%;background:<?= $c ?>"></i></div></div>
    <?php endforeach; ?>
  </div>
  <div class="card">
    <div class="head" style="margin:0"><div><h2 style="font-size:18px">Pendapatan Komisi</h2><p class="sub">Ringkasan total pemasukan &amp; tren bulanan</p></div>
      <?php if ($growth !== null): ?><span class="pill"><?= ($growth >= 0 ? '+' : '') . $growth ?>% dari bulan lalu</span><?php endif; ?></div>
    <p class="sub" style="margin-top:16px">Total Komisi Aktif</p>
    <p style="font-size:32px;font-weight:800"><?= rupiah($totalAktif) ?> <small style="font-size:13px;color:var(--mut);font-weight:500">dari <?= $jmlAktif ?> pesanan</small></p>
    <div class="chart"><?php foreach ($chart as $i => $c): ?><div class="<?= $i === 5 ? 'cur' : '' ?>" style="height:<?= max(6, round($c['v'] / $max * 100)) ?>%" title="<?= rupiah($c['v']) ?>"></div><?php endforeach; ?></div>
    <div class="months"><?php foreach ($chart as $c): ?><span><?= $c['l'] ?></span><?php endforeach; ?></div>
    <div style="display:flex;justify-content:space-between;font-weight:600"><span><i style="display:inline-block;width:9px;height:9px;border-radius:50%;background:var(--p);margin-right:8px"></i>Bulan Berjalan (<?= $chart[5]['l'] ?>)</span><span><?= rupiah($now) ?></span></div>
  </div>
</section>
<?php include 'includes/footer.php'; ?>
