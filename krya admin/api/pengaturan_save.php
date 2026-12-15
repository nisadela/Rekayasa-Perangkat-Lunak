<?php
require __DIR__ . '/../includes/init.php';
require_login(true);
need_post();
$a = admin();
$nama = trim($_POST['nama'] ?? '');
$role = ($_POST['role'] ?? '') === 'Super Admin' ? 'Super Admin' : 'Administrator';
$notif = !empty($_POST['notif']) ? 1 : 0;
if (strlen($nama) < 3) json_out(['ok' => false, 'msg' => 'Nama minimal 3 karakter.']);
$avatar = $a['avatar'];
if (!empty($_FILES['foto']['name'])) {
    $f = $_FILES['foto'];
    if ($f['error'] !== UPLOAD_ERR_OK) json_out(['ok' => false, 'msg' => 'Gagal mengunggah foto.']);
    if ($f['size'] > 2 * 1024 * 1024) json_out(['ok' => false, 'msg' => 'Ukuran foto maksimal 2 MB.']);
    $info = @getimagesize($f['tmp_name']);
    $ext = $info ? ([IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2]] ?? null) : null;
    if (!$ext) json_out(['ok' => false, 'msg' => 'Format foto harus JPG, PNG, atau WEBP.']);
    $dir = __DIR__ . '/../uploads/avatars';
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $name = 'admin' . (int)$a['id'] . '_' . time() . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) json_out(['ok' => false, 'msg' => 'Foto tidak dapat disimpan di folder uploads.']);
    if ($avatar && is_file(__DIR__ . '/../' . $avatar)) @unlink(__DIR__ . '/../' . $avatar);
    $avatar = 'uploads/avatars/' . $name;
}
db_exec("UPDATE admins SET nama=?, role=?, notif_aktif=?, avatar=? WHERE id=?", [$nama, $role, $notif, $avatar, (int)$a['id']]);
json_out(['ok' => true, 'waktu' => tgl(time(), 'dot')]);
