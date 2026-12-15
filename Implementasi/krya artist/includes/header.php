<?php
// Variabel: $user, $page (dashboard|jasa|pesanan|notif|profil|keluar), $title
$unread = (int)$pdo->query('SELECT COUNT(*) FROM notifikasi WHERE dibaca=0 AND user_id=' . (int)$user['id'])->fetchColumn();
$nav = ['dashboard' => ['Dashboard', 'dashboard.php'], 'jasa' => ['Jasa Saya', 'jasa.php'], 'pesanan' => ['Pesanan Masuk', 'pesanan.php']];
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> — Krya Creator Studio</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Caveat:wght@700&display=swap" rel="stylesheet">
<link rel="icon" href="assets/img/logo.png">
<link rel="stylesheet" href="assets/css/style.css?v=<?= @filemtime(__DIR__ . '/assets/css/style.css') ?>">
</head>
<body>
<header class="nav">
  <div class="nav-in">
    <a class="logo" href="dashboard.php"><img src="assets/img/logo.png" alt="Krya"></a>
    <nav class="links">
      <?php foreach ($nav as $k => [$label, $href]): ?>
        <a href="<?= $href ?>" class="<?= $page === $k ? 'active' : '' ?>"><?= $label ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="nav-right">
      <a href="notifikasi.php" class="bell <?= $page === 'notif' ? 'active' : '' ?>" title="Notifikasi">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8a6 6 0 10-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 01-3.4 0"/></svg>
        <?php if ($unread): ?><i class="dot"></i><?php endif; ?>
      </a>
      <a href="profil.php" class="me <?= $page === 'profil' ? 'active' : '' ?>">
        <span class="av"><?php if ($user['foto']): ?><img src="uploads/<?= e($user['foto']) ?>" alt=""><?php else: ?><?= e(initials($user['nama'])) ?><?php endif; ?></span>
        <span><b><?= e($user['nama']) ?></b><small>Kreator / Artist</small></span>
      </a>
      <a href="logout.php" class="out <?= $page === 'keluar' ? 'active' : '' ?>">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9"/></svg> Keluar
      </a>
    </div>
  </div>
</header>
<main class="main">
