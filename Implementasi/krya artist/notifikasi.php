<?php
require 'config.php';
$user = require_login();
$uid = (int)$user['id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $pdo->prepare('UPDATE notifikasi SET dibaca=1 WHERE user_id=?')->execute([$uid]);
    redirect('notifikasi.php');
}
$st = $pdo->prepare('SELECT * FROM notifikasi WHERE user_id=? ORDER BY created_at DESC, id DESC');
$st->execute([$uid]);
$list = $st->fetchAll();
$ikon = ['pesanan' => ['bell', '#efeaff', '#5b4bf5'], 'bayar' => ['card', '#e6f9f1', '#10b981'], 'pesan' => ['chat', '#e0ecff', '#2563eb'], 'selesai' => ['check', '#ccfbf1', '#0d9488'], 'tips' => ['bulb', '#fef3c7', '#d97706']];
$page = 'notif'; $title = 'Notifikasi';
include 'includes/header.php';
?>
<div class="mid">
  <div class="head">
    <div><h1>Notifikasi</h1><p class="sub">Pantau pesanan masuk dan aktivitas akun komisi kamu.</p></div>
    <form method="post"><?= csrf() ?><button class="link" style="background:none;border:0;cursor:pointer;font-size:13px" type="submit">✓✓ Tandai semua sudah dibaca</button></form>
  </div>
  <?php foreach ($list as $n): [$ic, $bg, $fg] = $ikon[$n['tipe']]; ?>
    <div class="nt <?= $n['dibaca'] ? '' : 'new' ?>">
      <span class="ic" style="background:<?= $bg ?>;color:<?= $fg ?>"><?= ico($ic) ?></span>
      <div class="bd">
        <h3><?= e($n['judul']) ?> <?php if (!$n['dibaca']): ?><span class="tag">Baru</span><?php endif; ?></h3>
        <p><?= e($n['isi']) ?></p>
        <?php if ($n['tipe'] === 'pesanan' && !$n['dibaca']): ?><a class="btn pri sm" style="margin-top:12px" href="pesanan.php">Tinjau Pesanan →</a><?php endif; ?>
      </div>
      <time><?= e(waktu_lalu($n['created_at'])) ?></time>
    </div>
  <?php endforeach; if (!$list): ?><p class="empty">Belum ada notifikasi.</p><?php endif; ?>
</div>
<?php include 'includes/footer.php'; ?>
