<?php
require __DIR__ . '/../includes/init.php';
require_login(true);
need_post();
$a = admin();
$old = $_POST['lama'] ?? '';
$new = $_POST['baru'] ?? '';
$conf = $_POST['konfirmasi'] ?? '';
if (!password_verify($old, $a['password'])) json_out(['ok' => false, 'msg' => 'Password lama tidak sesuai.']);
if (!strong_password($new)) json_out(['ok' => false, 'msg' => 'Password baru minimal 8 karakter dengan kombinasi huruf besar, angka, dan simbol.']);
if ($new !== $conf) json_out(['ok' => false, 'msg' => 'Konfirmasi password baru tidak sama.']);
if (password_verify($new, $a['password'])) json_out(['ok' => false, 'msg' => 'Password baru tidak boleh sama dengan password lama.']);
$now = date('Y-m-d H:i:s');
db_exec("UPDATE admins SET password=?, password_changed_at=? WHERE id=?", [password_hash($new, PASSWORD_BCRYPT), $now, (int)$a['id']]);
log_aktivitas('Password akun **' . $a['nama'] . '** diperbarui');
json_out(['ok' => true, 'waktu' => tgl($now, 'dot')]);
