<?php
/* Pemasang database otomatis: buka http://localhost/krya%20admin/setup.php */
require_once __DIR__ . '/includes/config.php';
mysqli_report(MYSQLI_REPORT_OFF);
$msg = ''; $ok = false;
$c = @new mysqli(DB_HOST, DB_USER, DB_PASS);
if ($c->connect_errno) {
    $msg = 'Tidak bisa terhubung ke MySQL: ' . $c->connect_error . '. Pastikan MySQL di XAMPP sudah Start dan cek DB_USER/DB_PASS di includes/config.php.';
} else {
    $exists = false;
    if ($c->select_db(DB_NAME)) {
        $r = $c->query("SHOW TABLES LIKE 'admins'");
        $exists = $r && $r->num_rows > 0;
    }
    if ($exists && !isset($_GET['reset'])) {
        $ok = true;
        $msg = 'Database sudah terpasang. Kalau ingin memasang ulang (data kembali ke awal), buka setup.php?reset=1';
    } else {
        $c->set_charset('utf8mb4');
        $sql = file_get_contents(__DIR__ . '/database/krya_admin.sql');
        $parts = preg_split('/;\s*[\r\n]+/', $sql);
        $err = '';
        foreach ($parts as $p) {
            $p = trim($p);
            if ($p === '' || strpos($p, '--') === 0 && strpos($p, "\n") === false) continue;
            if (!$c->query($p)) { $err = $c->error; break; }
        }
        $ok = $err === '';
        $msg = $ok ? 'Database krya_admin berhasil dipasang.' : 'Gagal memasang database: ' . $err;
    }
}
?><!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Setup — KRYA Admin</title>
<style>body{font-family:system-ui,sans-serif;background:#f3f3fd;display:grid;place-items:center;min-height:100vh;margin:0}.b{background:#fff;border-radius:18px;padding:32px;max-width:480px;box-shadow:0 10px 40px rgba(90,63,232,.12)}h2{margin:0 0 10px;color:#1b1b3b}p{color:#555a78;line-height:1.6}a.btn{display:inline-block;background:#5a3fe8;color:#fff;border-radius:99px;padding:10px 22px;text-decoration:none;font-weight:700}</style></head>
<body><div class="b"><h2><?= $ok ? 'Setup selesai' : 'Setup gagal' ?></h2><p><?= htmlspecialchars($msg) ?></p>
<?php if ($ok): ?><p>Login dengan <b>admin</b> atau <b>admin@krya.com</b> / <b>Admin@KRYA2026</b></p><a class="btn" href="login.php">Ke halaman login</a><?php endif; ?></div></body></html>
