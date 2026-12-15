<?php
require __DIR__ . '/includes/init.php';
require_login();

$id = (int)(isset($_GET['id']) ? $_GET['id'] : 0);
$a = db_row("SELECT a.*, u.nama, u.username, u.email FROM artists a JOIN users u ON u.id=a.user_id WHERE a.id=?", [$id]);
if (!$a) { http_response_code(404); flash_set('info', 'Artis tidak ditemukan.'); header('Location: laporan_artis.php'); exit; }
$lay = db_all("SELECT * FROM artist_layanan WHERE artist_id=? ORDER BY id", [$id]);
$ap = max(1, (int)(isset($_GET['ap']) ? $_GET['ap'] : 1));
$per = 5;
$totAkt = (int)db_val("SELECT COUNT(*) FROM artist_aktivitas WHERE artist_id=?", [$id]);
$apages = max(1, (int)ceil($totAkt / $per));
if ($ap > $apages) $ap = $apages;
$akt = db_all("SELECT * FROM artist_aktivitas WHERE artist_id=? ORDER BY waktu DESC, id DESC LIMIT ? OFFSET ?", [$id, $per, ($ap - 1) * $per]);

$fee = (int)$a['fee_persen'];
$bersih = (int)$a['total_komisi'];
$gross = $fee < 100 ? $bersih / (1 - $fee / 100) : $bersih;
$feeRp = (int)round($gross * $fee / 100, -2);
$selesai = max(0, (int)$a['total_pesanan'] - (int)$a['proses']);
$stInfo = [
    'Aktif' => ['Akun Terverifikasi', 'Akun dalam kondisi normal dan dapat menerima pesanan.'],
    'Pending' => ['Menunggu Verifikasi', 'Akun masih menunggu verifikasi dan belum dapat menerima pesanan.'],
    'Suspended' => ['Akun Disuspend', 'Akun sedang disuspend dan tidak dapat menerima pesanan.'],
][$a['status']];
$tp = (int)$a['tren_pesanan']; $tj = (int)$a['tren_jasa'];
$cetak = 'cetak.php?jenis=artis_detail&id=' . $id . '&auto=pdf';

$PAGE = ['title' => 'Detail Artis', 'nav' => 'laporan', 'key' => 'artis_detail', 'crumb' => 'Detail Artis'];
include __DIR__ . '/includes/header.php';
?>
<div class="wrap">
  <section class="hero sm">
    <div class="hl"><a class="back" href="laporan_artis.php" aria-label="Kembali"><?= ic('arrow-left') ?></a><div><h1>Detail Artis</h1><p>Informasi lengkap mengenai artis dan aktivitasnya di KRYA.</p></div></div>
    <span class="hero-ok"><i></i><?= e($stInfo[0]) ?></span>
  </section>

  <section class="card pf-card">
    <div class="pf-av"><?= ic('user') ?><i style="<?= $a['status'] === 'Aktif' ? '' : 'background:#f59e0b' ?>"></i></div>
    <div class="pf-info">
      <h2><?= e($a['nama']) ?> <?= artis_status_pill($a['status']) ?></h2>
      <span>@<?= e($a['username']) ?> · <?= e($a['email']) ?></span>
      <span><?= ic('pencil') ?> <?= e($a['kategori']) ?> · <?= e($a['spesialisasi']) ?></span>
      <span><?= ic('calendar') ?> Bergabung sejak <?= e(tgl($a['joined_at'])) ?></span>
      <span><?= ic('shield-check') ?> Status Terakhir: <?= e($stInfo[1]) ?></span>
    </div>
    <div class="mini">
      <div><div><small>Total Pesanan</small><b><?= num($a['total_pesanan']) ?></b><em class="<?= $tp < 0 ? 'neg' : 'pos' ?>" style="color:<?= $tp < 0 ? 'var(--bad)' : 'var(--ok)' ?>"><?= ($tp >= 0 ? '+' : '') . $tp ?>%</em></div><span class="mi c-purple"><?= ic('shopping-cart') ?></span></div>
      <div><div><small>Total Komisi</small><b style="font-size:15px"><?= rp($a['total_komisi']) ?></b></div><span class="mi c-orange"><?= ic('wallet') ?></span></div>
      <div><div><small>Jumlah Jasa</small><b><?= num($a['jumlah_jasa']) ?></b><em style="color:var(--ok)">+<?= $tj ?>%</em></div><span class="mi c-purple"><?= ic('briefcase') ?></span></div>
      <div><div><small>Rating Artis</small><b><?= number_format((float)$a['rating'], 1) ?> <small style="display:inline">/ 5</small></b></div><span class="mi c-purple"><?= ic('star') ?></span></div>
    </div>
  </section>

  <div class="dt-grid">
    <section class="card">
      <div class="card-h"><span class="sq"><?= ic('wallet') ?></span><div><h3>Rincian Komisi</h3><small>Rekapitulasi total pesanan dan komisi bersih artis</small></div></div>
      <div class="sum-box">
        <div>Total Pesanan<b><?= num($a['total_pesanan']) ?></b></div>
        <div>Selesai / Proses<b><?= $selesai ?> / <?= (int)$a['proses'] ?></b></div>
        <div>Fee Platform (<?= $fee ?>%)<b><?= rp($feeRp) ?></b></div>
        <div>Total Komisi Bersih<b class="pu"><?= rp($bersih) ?></b></div>
      </div>
      <div class="sub-t">Rincian per Kategori Layanan</div>
      <div class="tbl-wrap"><table class="tbl">
        <thead><tr><th>Kategori Layanan</th><th class="r">Tarif Dasar</th><th class="r">Pesanan</th><th class="r">Komisi Bersih</th></tr></thead>
        <tbody>
        <?php foreach ($lay as $l): ?><tr><td><b><?= e($l['nama']) ?></b></td><td class="r mut"><?= rp($l['tarif_dasar']) ?></td><td class="r"><?= (int)$l['pesanan'] ?></td><td class="r"><b><?= rp($l['komisi_bersih']) ?></b></td></tr><?php endforeach; ?>
        <?php if (!$lay): ?><tr><td colspan="4" class="empty">Belum ada layanan.</td></tr><?php endif; ?>
        <tr class="row-total"><td>Total Keseluruhan (Bersih setelah fee <?= $fee ?>%)</td><td></td><td class="r"><?= num(array_sum(array_column($lay, 'pesanan'))) ?></td><td class="r" style="color:var(--p)"><?= rp(array_sum(array_column($lay, 'komisi_bersih'))) ?></td></tr>
        </tbody></table></div>
      <div class="card-act" style="padding-top:14px"><a class="btn btn-ghost" href="laporan_artis.php"><?= ic('arrow-left') ?> Kembali</a><a class="btn btn-primary" href="<?= e($cetak) ?>"><?= ic('printer') ?> Cetak PDF</a></div>
    </section>

    <div>
      <section class="card" style="margin-bottom:18px">
        <div class="card-h"><span class="sq"><?= ic('user') ?></span><div><h3>Informasi Akun</h3></div><div class="r"><?= artis_status_pill($a['status']) ?></div></div>
        <div class="info-g">
          <div><span>Nama Lengkap</span><b><?= e($a['nama']) ?></b></div><div><span>Username</span><b><?= e($a['username']) ?></b></div>
          <div><span>Email</span><b><?= e($a['email']) ?></b></div><div><span>Spesialisasi &amp; Kategori</span><b><?= e($a['kategori']) ?> · <?= e($a['spesialisasi']) ?></b></div>
          <div><span>Tanggal Bergabung</span><b><?= e(tgl($a['joined_at'], 'dt')) ?></b></div><div><span>Bio Singkat</span><b><?= e('"' . $a['bio'] . '"') ?></b></div>
        </div>
      </section>
      <section class="card">
        <div class="card-h"><span class="sq"><?= ic('history') ?></span><div><h3>Riwayat Aktivitas</h3></div></div>
        <div class="tbl-wrap"><table class="tbl">
          <thead><tr><th>Tanggal</th><th>Aktivitas</th><th>Detail</th></tr></thead>
          <tbody>
          <?php foreach ($akt as $r): ?><tr><td class="mut" style="white-space:nowrap"><?= e(tgl($r['waktu'], 'dt')) ?></td><td><b><?= e($r['aktivitas']) ?></b></td><td class="mut"><?= e($r['detail']) ?></td></tr><?php endforeach; ?>
          <?php if (!$akt): ?><tr><td colspan="3" class="empty">Belum ada aktivitas.</td></tr><?php endif; ?>
          </tbody></table></div>
        <div class="tfoot"><span></span><?= pager($ap, $apages, 'icons', 'ap') ?></div>
      </section>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
