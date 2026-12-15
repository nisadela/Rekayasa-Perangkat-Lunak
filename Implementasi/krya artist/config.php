<?php
session_start();
date_default_timezone_set('Asia/Jakarta');

const DB_HOST = 'localhost';
const DB_NAME = 'krya';
const DB_USER = 'root';
const DB_PASS = '';

try {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $ex) {
    die('Koneksi database gagal. Pastikan MySQL di XAMPP aktif dan database "krya" sudah diimpor.');
}

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function rupiah($n) { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }
function redirect($url) { header('Location: ' . $url); exit; }
function csrf() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}
function check_csrf() {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) die('Token tidak valid. Muat ulang halaman.');
}
function require_login() {
    global $pdo;
    if (empty($_SESSION['uid'])) redirect('login.php');
    $st = $pdo->prepare('SELECT * FROM users WHERE id=?');
    $st->execute([$_SESSION['uid']]);
    $u = $st->fetch();
    if (!$u) { session_destroy(); redirect('login.php'); }
    return $u;
}
function initials($nama) {
    $p = preg_split('/\s+/', trim($nama));
    return strtoupper(mb_substr($p[0], 0, 1) . (isset($p[1]) ? mb_substr($p[1], 0, 1) : mb_substr($p[0], 1, 1)));
}
function waktu_lalu($dt) {
    $d = time() - strtotime($dt);
    if ($d < 3600) return max(1, floor($d / 60)) . ' menit yang lalu';
    if ($d < 86400) return floor($d / 3600) . ' jam yang lalu';
    if ($d < 172800) return 'Kemarin';
    return floor($d / 86400) . ' hari yang lalu';
}
// Simpan gambar upload (maks 5MB). Return nama file, null jika tidak ada upload, atau string 'ERR:...'
function upload_image($field, $maxMb = 5) {
    if (empty($_FILES[$field]['name']) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) return null;
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > $maxMb * 1048576) return "ERR:Ukuran gambar maksimal {$maxMb}MB.";
    $info = @getimagesize($f['tmp_name']);
    $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'][$info[2] ?? 0] ?? null;
    if (!$ext) return 'ERR:Format harus JPG, PNG, GIF, atau WEBP.';
    $name = bin2hex(random_bytes(8)) . '.' . $ext;
    move_uploaded_file($f['tmp_name'], __DIR__ . '/uploads/' . $name);
    return $name;
}

function tgl_id($dt) {
    $b = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    $t = strtotime($dt);
    return date('j', $t) . ' ' . $b[(int)date('n', $t) - 1] . ' ' . date('Y, H:i', $t) . ' WIB';
}
function ico($n, $s = 20) {
    $p = [
        'inbox' => 'M22 12h-6l-2 3h-4l-2-3H2M5.5 5h13L22 12v6a2 2 0 01-2 2H4a2 2 0 01-2-2v-6z',
        'clock' => 'M12 22a10 10 0 100-20 10 10 0 000 20zM12 6v6l4 2',
        'check' => 'M22 11.1V12a10 10 0 11-5.9-9.1M22 4L12 14l-3-3',
        'x'     => 'M12 22a10 10 0 100-20 10 10 0 000 20zM15 9l-6 6M9 9l6 6',
        'bell'  => 'M18 8a6 6 0 10-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 01-3.4 0',
        'card'  => 'M2 5h20v14H2zM2 10h20',
        'chat'  => 'M21 12a8 8 0 01-11.6 7.1L3 21l1.9-6.4A8 8 0 1121 12z',
        'bulb'  => 'M9 18h6M10 22h4M12 2a7 7 0 00-4 12.7V17h8v-2.3A7 7 0 0012 2z',
        'out'   => 'M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9',
        'lock'  => 'M5 11h14v10H5zM8 11V7a4 4 0 018 0v4',
        'plus'  => 'M12 5v14M5 12h14',
    ];
    return '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="' . $p[$n] . '"/></svg>';
}
