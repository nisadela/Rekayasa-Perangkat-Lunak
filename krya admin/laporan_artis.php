<?php
require __DIR__ . '/includes/init.php';
require_login();

list($dari, $sampai) = get_range();
$kat = isset($_GET['kategori']) ? trim($_GET['kategori']) : '';
$st = isset($_GET['status']) && in_array($_GET['status'], ['Aktif', 'Pending', 'Suspended'], true) ? $_GET['status'] : '';
$page = max(1, (int)(isset($_GET['page']) ? $_GET['page'] : 1));
$per = 6;
$cats = array_column(db_all("SELECT DISTINCT kategori FROM artists ORDER BY kategori"), 'kategori');
if (!in_array($kat, $cats, true)) $kat = '';

$p = [];
$w = artis_filter($dari, $sampai, $kat, $st, $p);
$J = "FROM artists a JOIN users u ON u.id=a.user_id";
$total = (int)db_val("SELECT COUNT(*) $J WHERE $w", $p);
$aktif = (int)db_val("SELECT COUNT(*) $J WHERE $w AND a.status='Aktif'", $p);
$nonaktif = $total - $aktif;
$komisi = (int)db_val("SELECT COALESCE(SUM(a.total_komisi),0) $J WHERE $w", $p);
$dist = db_all("SELECT a.kategori_jasa k, COUNT(*) c $J WHERE $w GROUP BY a.kategori_jasa ORDER BY c DESC, k", $p);
$pages = max(1, (int)ceil($total / $per));
if ($page > $pages) $page = $pages;
$rows = db_all("SELECT a.*, u.nama, u.username $J WHERE $w ORDER BY a.updated_at DESC, a.id DESC LIMIT ? OFFSET ?", array_merge($p, [$per, ($page - 1) * $per]));
$from = $total ? ($page - 1) * $per + 1 : 0;
$to = ($page - 1) * $per + count($rows);
$set = [];
foreach (db_all("SELECT k, v FROM pengaturan WHERE k LIKE 'artis_tren_%'") as $r) $set[$r['k']] = $r['v'];
$cetak = 'cetak.php?' . http_build_query(['jenis' => 'artis', 'dari' => $dari, 'sampai' => $sampai, 'kategori' => $kat, 'status' => $st]);

$PAGE = ['title' => 'Laporan Artis', 'nav' => 'laporan', 'key' => 'laporan_artis', 'crumb' => 'Laporan Artis'];
$side = 'artis';
include __DIR__ . '/includes/header.php';
?>
<div class="with-side">
<?php include __DIR__ . '/includes/side.php'; ?>
<div class="wrap">
  <section class="hero">
    <div><h1>Laporan Artis</h1><p>Kelola dan pantau data artis, performa, serta status akun.</p></div>
    <span class="hero-pill"><i class="dot"></i><?= num($total) ?> Total Artis</span>
  </section>

  <div class="stats">
    <div class="stat"><div class="stat-top"><div><span class="lbl">Total Artis</span><div class="val"><?= num($total) ?> <em class="d pos"><?= e($set['artis_tren_total'] ?? '+0%') ?></em></div></div><span class="stat-ic c-purple"><?= ic('users') ?></span></div>
      <div class="stat-bot"><span>Kreator terdaftar.</span><span class="tag tag-purple">Terdata</span></div></div>
    <div class="stat"><div class="stat-top"><div><span class="lbl">Artis Aktif</span><div class="val"><?= num($aktif) ?> <em class="d pos"><?= e($set['artis_tren_aktif'] ?? '+0%') ?></em></div></div><span class="stat-ic c-green"><?= ic('circle-check') ?></span></div>
      <div class="stat-bot"><span>Menerima komisi.</span><span class="tag tag-green">Aktif</span></div></div>
    <div class="stat"><div class="stat-top"><div><span class="lbl">Artis Nonaktif</span><div class="val"><?= num($nonaktif) ?> <em class="d neg"><?= e($set['artis_tren_nonaktif'] ?? '0%') ?></em></div></div><span class="stat-ic c-red"><?= ic('circle-x') ?></span></div>
      <div class="stat-bot"><span>Pending &amp; suspended.</span><span class="tag tag-orange">Evaluasi</span></div></div>
    <div class="stat"><div class="stat-top"><div><span class="lbl">Total Komisi</span><div class="val sm"><?= rp($komisi) ?></div></div><span class="stat-ic c-orange"><?= ic('wallet') ?></span></div>
      <div class="stat-bot"><span><em class="d pos" style="font-style:normal"><?= e($set['artis_tren_komisi'] ?? '+0%') ?></em> Komisi bulan ini.</span><span class="tag tag-green">Meningkat</span></div></div>
  </div>

  <form method="get" class="card filters auto">
    <span class="fi"><?= ic('calendar') ?></span>
    <div class="f">Periode Laporan
      <div class="daterange"><button type="button" class="dr-btn"><span class="dr-text"><?= e(tgl($dari, 'dmy')) ?> - <?= e(tgl($sampai, 'dmy')) ?></span><?= ic('calendar') ?></button>
        <div class="dr-pop"><label class="f">Dari<input class="ctrl" type="date" name="dari" value="<?= e($dari) ?>"></label><label class="f">Sampai<input class="ctrl" type="date" name="sampai" value="<?= e($sampai) ?>"></label><button class="btn btn-primary btn-sm" type="submit">Terapkan</button></div></div></div>
    <label class="f">Kategori<select class="ctrl" name="kategori"><option value="">Semua Kategori</option><?php foreach ($cats as $c): ?><option <?= $kat === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></label>
    <label class="f">Status Akun<select class="ctrl" name="status"><option value="">Semua Status</option><?php foreach (['Aktif', 'Pending', 'Suspended'] as $s): ?><option <?= $st === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></label>
    <span class="sp"></span>
    <a class="btn btn-ghost" href="laporan_artis.php"><?= ic('rotate-cw') ?> Reset</a>
    <a class="btn btn-primary" href="<?= e($cetak) ?>"><?= ic('download') ?> Unduh Laporan</a>
  </form>

  <section class="card" style="margin-bottom:18px">
    <div class="card-h"><span class="sq"><?= ic('folder') ?></span><div><h3>Kategori Jasa</h3><small>Distribusi artis berdasarkan kategori layanan</small></div></div>
    <div class="tbl-wrap"><table class="tbl">
      <thead><tr><th>No.</th><th>Kategori Jasa</th><th class="r">Jumlah Artis</th><th class="r">Persentase</th></tr></thead>
      <tbody>
      <?php $i = 0; foreach ($dist as $d): $i++; ?>
        <tr><td><?= $i ?></td><td><b><?= e($d['k']) ?></b></td><td class="r"><?= num($d['c']) ?></td><td class="r" style="color:var(--p);font-weight:600"><?= pct($d['c'], $total, 2) ?>%</td></tr>
      <?php endforeach; if (!$dist): ?><tr><td colspan="4" class="empty">Tidak ada data untuk filter ini.</td></tr><?php endif; ?>
      </tbody></table></div><div style="height:14px"></div>
  </section>

  <section class="card">
    <div class="card-h"><span class="sq"><?= ic('palette') ?></span><div><h3>Daftar Artis</h3><small>Performa dan status akun kreator terdaftar</small></div></div>
    <div class="tbl-wrap"><table class="tbl">
      <thead><tr><th>No.</th><th>Nama Artis</th><th>Username</th><th>Kategori</th><th>Spesialisasi</th><th>Status</th><th>Total Komisi</th><th>Terakhir Update</th><th class="r">Aksi</th></tr></thead>
      <tbody>
      <?php $no = ($page - 1) * $per; foreach ($rows as $a): $no++; ?>
        <tr><td><?= $no ?></td>
          <td><div class="cell-u"><span class="av <?= av($a['nama']) ?>"><?= e(initials($a['nama'])) ?></span><b><?= e($a['nama']) ?></b></div></td>
          <td><code style="font-size:12px"><?= e($a['username']) ?></code></td><td class="mut"><?= e($a['kategori']) ?></td><td class="mut"><?= e($a['spesialisasi']) ?></td>
          <td><?= artis_status_pill($a['status']) ?></td><td><b><?= rp($a['total_komisi']) ?></b></td><td class="mut"><?= e(tgl($a['updated_at'], 'dt')) ?></td>
          <td class="r"><a class="btn-view" href="artis_detail.php?id=<?= (int)$a['id'] ?>"><?= ic('eye') ?> Lihat</a></td></tr>
      <?php endforeach; if (!$rows): ?><tr><td colspan="9" class="empty">Tidak ada artis untuk filter ini.</td></tr><?php endif; ?>
      </tbody></table></div>
    <div class="tfoot"><span>Menampilkan <b><?= $from ?>–<?= $to ?></b> dari <b><?= num($total) ?></b> artis</span><?= pager($page, $pages, 'icons') ?></div>
  </section>
</div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
