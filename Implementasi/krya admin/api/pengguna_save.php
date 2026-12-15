<?php
require __DIR__ . '/../includes/init.php';
require_login(true);
need_post();
$id = (int)($_POST['id'] ?? 0);
$nama = trim($_POST['nama'] ?? '');
$email = strtolower(trim($_POST['email'] ?? ''));
$role = ($_POST['role'] ?? '') === 'Artist' ? 'Artist' : 'Customer';
$status = ($_POST['status'] ?? '') === 'Tidak Aktif' ? 'Tidak Aktif' : 'Aktif';
if (!empty($_POST['blokir'])) $status = 'Diblokir';
$u = db_row("SELECT * FROM users WHERE id=?", [$id]);
if (!$u) json_out(['ok' => false, 'msg' => 'Pengguna tidak ditemukan (mungkin sudah dihapus).']);
if (strlen($nama) < 3) json_out(['ok' => false, 'msg' => 'Nama pengguna minimal 3 karakter.']);
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) json_out(['ok' => false, 'msg' => 'Format email tidak valid.']);
if (db_val("SELECT COUNT(*) FROM users WHERE email=? AND id<>?", [$email, $id])) json_out(['ok' => false, 'msg' => 'Email sudah dipakai pengguna lain.']);
db_exec("UPDATE users SET nama=?, email=?, role=?, status=? WHERE id=?", [$nama, $email, $role, $status, $id]);
if ($role === 'Artist' && !db_val("SELECT COUNT(*) FROM artists WHERE user_id=?", [$id])) {
    $now = date('Y-m-d H:i:s');
    db_insert("INSERT INTO artists (user_id,kategori,kategori_jasa,spesialisasi,bio,status,joined_at,updated_at) VALUES (?,?,?,?,?,?,?,?)",
        [$id, 'Digital Art', 'Gambar Digital', 'Illustration', 'Profil artis baru.', 'Pending', $now, $now]);
}
db_exec("UPDATE artists SET updated_at=? WHERE user_id=?", [date('Y-m-d H:i:s'), $id]);
log_aktivitas(($role === 'Artist' ? 'Akun artist ' : 'Akun customer ') . '**' . $nama . '** selesai diubah');
json_out(['ok' => true, 'nama' => $nama]);
