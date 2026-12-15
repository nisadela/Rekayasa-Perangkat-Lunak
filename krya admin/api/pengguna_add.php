<?php
require __DIR__ . '/../includes/init.php';
require_login(true);
need_post();
$nama = trim($_POST['nama'] ?? '');
$email = strtolower(trim($_POST['email'] ?? ''));
$role = ($_POST['role'] ?? '') === 'Artist' ? 'Artist' : 'Customer';
$status = ($_POST['status'] ?? '') === 'Tidak Aktif' ? 'Tidak Aktif' : 'Aktif';
if (strlen($nama) < 3) json_out(['ok' => false, 'msg' => 'Nama pengguna minimal 3 karakter.']);
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) json_out(['ok' => false, 'msg' => 'Format email tidak valid.']);
if (db_val("SELECT COUNT(*) FROM users WHERE email=?", [$email])) json_out(['ok' => false, 'msg' => 'Email sudah terdaftar.']);
$base = preg_replace('/[^a-z0-9]/', '', strtolower($nama)) ?: 'user';
$un = $base; $i = 0;
while (db_val("SELECT COUNT(*) FROM users WHERE username=?", [$un])) { $i++; $un = $base . $i; }
$now = date('Y-m-d H:i:s');
$id = db_insert("INSERT INTO users (nama,username,email,role,status,created_at) VALUES (?,?,?,?,?,?)", [$nama, $un, $email, $role, $status, $now]);
if ($role === 'Artist') {
    db_insert("INSERT INTO artists (user_id,kategori,kategori_jasa,spesialisasi,bio,status,joined_at,updated_at) VALUES (?,?,?,?,?,?,?,?)",
        [$id, 'Digital Art', 'Gambar Digital', 'Illustration', 'Profil artis baru.', 'Pending', $now, $now]);
}
log_aktivitas('Pengguna baru **' . $nama . '** ditambahkan');
json_out(['ok' => true, 'id' => $id, 'nama' => $nama, 'email' => $email]);
