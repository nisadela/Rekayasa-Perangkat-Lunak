<?php
require __DIR__ . '/includes/init.php';
require_login();

$q = trim(isset($_GET['q']) ? $_GET['q'] : '');
$role = isset($_GET['role']) && in_array($_GET['role'], ['Customer', 'Artist'], true) ? $_GET['role'] : '';
$page = max(1, (int)(isset($_GET['page']) ? $_GET['page'] : 1));
$per = 5;

$w = '1=1'; $p = [];
if ($q !== '') {
    $w .= " AND (nama LIKE ? OR email LIKE ? OR username LIKE ? OR CONCAT('USR-', LPAD(id,3,'0')) LIKE ?)";
    $like = '%' . ltrim($q, '#') . '%';
    array_push($p, $like, $like, $like, $like);
}
if ($role) { $w .= " AND role=?"; $p[] = $role; }
$total = (int)db_val("SELECT COUNT(*) FROM users WHERE $w", $p);
$pages = max(1, (int)ceil($total / $per));
if ($page > $pages) $page = $pages;
$rows = db_all("SELECT * FROM users WHERE $w ORDER BY id ASC LIMIT ? OFFSET ?", array_merge($p, [$per, ($page - 1) * $per]));

$totU = (int)db_val("SELECT COUNT(*) FROM users");
$cust = (int)db_val("SELECT COUNT(*) FROM users WHERE role='Customer'");
$art = (int)db_val("SELECT COUNT(*) FROM users WHERE role='Artist'");
$uref = db_val("SELECT MAX(created_at) FROM users") ?: date('Y-m-d H:i:s');
$week = (int)db_val("SELECT COUNT(*) FROM users WHERE created_at > DATE_SUB(?, INTERVAL 7 DAY)", [$uref]);

$PAGE = ['title' => 'Data Pengguna', 'nav' => 'pengguna', 'key' => 'pengguna'];
include __DIR__ . '/includes/header.php';
?>
<div class="wrap">
  <section class="hero">
    <div><h1>Data Pengguna</h1><p>Kelola data pengguna KRYA, termasuk informasi pelanggan dan artist yang terdaftar secara aman dan cepat.</p></div>
    <span class="hero-pill"><i class="dot"></i><?= num($totU) ?> Pengguna Terdaftar</span>
  </section>

  <div class="stats c3">
    <div class="stat"><div class="stat-top"><div><span class="lbl">Total Pengguna</span><div class="val sm"><?= num($totU) ?> <em class="d warn">+<?= $week ?> Minggu ini</em></div></div><span class="stat-ic c-orange"><?= ic('users') ?></span></div>
      <div class="stat-bot"><span>Total akun terdaftar di sistem.</span><span class="tag tag-orange">Kelola Akun</span></div></div>
    <div class="stat"><div class="stat-top"><div><span class="lbl">Total Customer</span><div class="val sm"><?= num($cust) ?> <em class="d pos"><?= pct($cust, $totU) ?>%</em></div></div><span class="stat-ic c-green"><?= ic('shopping-bag') ?></span></div>
      <div class="stat-bot"><span>Pengguna aktif pemesan karya seni.</span><span class="tag tag-green">Aktif Belanja</span></div></div>
    <div class="stat"><div class="stat-top"><div><span class="lbl">Total Artist</span><div class="val sm"><?= num($art) ?> <em class="d pur"><?= pct($art, $totU) ?>%</em></div></div><span class="stat-ic c-purple"><?= ic('palette') ?></span></div>
      <div class="stat-bot"><span>Kreator komisi seni visual.</span><span class="tag tag-purple">Kreator Aktif</span></div></div>
  </div>

  <section class="card">
    <div class="card-h"><div style="flex:1"><h3>Daftar Pengguna KRYA</h3><small>Kelola, cari, dan ubah status akun pelanggan maupun artist.</small></div>
      <form class="r auto" method="get">
        <label class="search" style="background:#f5f3ff;width:230px"><?= ic('search') ?><input name="q" value="<?= e($q) ?>" placeholder="Cari nama atau email pengguna"></label>
        <select class="ctrl" name="role" aria-label="Filter role"><option value="">Semua Role</option><option <?= $role === 'Customer' ? 'selected' : '' ?>>Customer</option><option <?= $role === 'Artist' ? 'selected' : '' ?>>Artist</option></select>
        <a class="icon-btn" href="pengguna.php" title="Muat ulang / reset filter" aria-label="Reset"><?= ic('rotate-cw') ?></a>
        <button type="button" class="btn btn-primary js-add-user"><?= ic('plus') ?> Tambah Pengguna</button>
      </form></div>
    <div class="tbl-wrap"><table class="tbl">
      <thead><tr><th>No.</th><th>Avatar</th><th>Nama Pengguna</th><th>Email</th><th class="c">Role</th><th>Tanggal Daftar</th><th class="c">Status</th><th class="c">Aksi</th></tr></thead>
      <tbody>
      <?php $no = ($page - 1) * $per; foreach ($rows as $u): $no++;
        $sc = $u['status'] === 'Aktif' ? 'ok' : ($u['status'] === 'Diblokir' ? 'dark' : 'bad'); ?>
        <tr data-u="<?= e(json_encode(['id' => (int)$u['id'], 'nama' => $u['nama'], 'email' => $u['email'], 'role' => $u['role'], 'status' => $u['status']])) ?>">
          <td><?= $no ?></td>
          <td><span class="av <?= av($u['nama']) ?>"><?= e(initials($u['nama'])) ?></span></td>
          <td><b><?= e($u['nama']) ?></b><span class="uid">#USR-<?= str_pad((string)$u['id'], 3, '0', STR_PAD_LEFT) ?></span></td>
          <td class="mut"><?= e($u['email']) ?></td>
          <td class="c"><span class="pill pill-role"><?= e($u['role']) ?></span></td>
          <td><?= e(tgl($u['created_at'])) ?><small><?= e(tgl($u['created_at'], 'wib')) ?></small></td>
          <td class="c"><span class="pill pill-<?= $sc ?>"><i></i><?= e($u['status']) ?></span></td>
          <td class="c"><button class="btn btn-primary btn-sm js-edit">Edit</button> <button class="btn-del js-del">Hapus</button></td>
        </tr>
      <?php endforeach; if (!$rows): ?><tr><td colspan="8" class="empty">Tidak ada pengguna yang cocok dengan pencarian.</td></tr><?php endif; ?>
      </tbody></table></div>
    <div class="tfoot"><span>Menampilkan <b><?= count($rows) ?></b> dari <b><?= num($total) ?></b> pengguna</span><?= pager($page, $pages, 'text') ?></div>
  </section>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
