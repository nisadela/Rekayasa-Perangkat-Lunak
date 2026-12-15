<?php
require __DIR__ . '/../includes/init.php';
require_login(true);
need_post();
$id = (int)($_POST['id'] ?? 0);
$u = db_row("SELECT * FROM users WHERE id=?", [$id]);
if (!$u) json_out(['ok' => false, 'msg' => 'Pengguna tidak ditemukan (mungkin sudah dihapus).']);
db_exec("DELETE FROM users WHERE id=?", [$id]);
log_aktivitas('Akun **' . $u['nama'] . '** dihapus dari sistem');
json_out(['ok' => true]);
