<?php
require 'config.php';
$user = require_login();
$st = $pdo->prepare('SELECT * FROM jasa WHERE user_id=? ORDER BY id');
$st->execute([$user['id']]);
$list = $st->fetchAll();
$page = 'jasa'; $title = 'Jasa Saya';
include 'includes/header.php';
?>
<div class="head">
  <div><h1>Jasa Saya</h1><p class="sub">Kelola layanan komisi yang kamu tawarkan kepada pemesan.</p></div>
  <a class="btn pri" href="jasa_form.php"><?= ico('plus', 16) ?> Tambah Jasa Baru</a>
</div>
<?php if (isset($_GET['ok'])): ?><div class="alert ok">Jasa berhasil disimpan.</div><?php endif; ?>
<div class="head" style="margin:0">
  <span class="tab on" style="cursor:default">Semua <b><?= count($list) ?></b></span>
  <input class="in" id="cariJasa" style="max-width:260px;background:#fff" type="search" placeholder="Cari nama jasa...">
</div>
<div class="cards">
  <?php foreach ($list as $j): $h = ($j['id'] * 67) % 360; ?>
  <article class="jc" data-nama="<?= e(mb_strtolower($j['nama'])) ?>">
    <span class="badge"><?= e($j['status']) ?></span>
    <div class="img" style="background-image:linear-gradient(135deg,hsl(<?= $h ?>,70%,78%),hsl(<?= ($h + 60) % 360 ?>,75%,84%))">
      <?php if ($j['gambar']): ?><img src="uploads/<?= e($j['gambar']) ?>" alt="<?= e($j['nama']) ?>"><?php else: ?><?= e(mb_strtoupper(mb_substr($j['nama'], 0, 1))) ?><?php endif; ?>
    </div>
    <div class="bd">
      <h3><?= e($j['nama']) ?></h3>
      <p class="m"><b>Mulai <?= rupiah($j['harga']) ?></b> • <?= (int)$j['durasi'] ?> hari pengerjaan</p>
      <p class="m"><?= (int)$j['jumlah_pesanan'] ?> pesanan &nbsp; <span style="color:#f59e0b">★</span> <?= $j['rating'] !== null ? e($j['rating']) : '—' ?></p>
      <a class="btn sm" href="jasa_form.php?id=<?= (int)$j['id'] ?>">✎ Edit Jasa</a>
    </div>
  </article>
  <?php endforeach; ?>
</div>
<?php if (!$list): ?><p class="empty">Belum ada jasa. Klik “Tambah Jasa Baru” untuk mulai menawarkan komisi.</p><?php endif; ?>
<?php include 'includes/footer.php'; ?>
