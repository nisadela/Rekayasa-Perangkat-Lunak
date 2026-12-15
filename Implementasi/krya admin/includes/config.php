<?php
/*
 * KRYA Admin Portal - konfigurasi
 * Ubah DB_USER / DB_PASS bila MySQL kamu memakai password.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_name('KRYAADMINSESS');
    session_start();
}
date_default_timezone_set('Asia/Jakarta');

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'krya_admin');

define('APP_VERSION', 'v2.4.0-admin');
define('REG_CODE', 'KRYA-2026');               // kode rahasia untuk "Daftar sekarang" (admin baru)
define('WEBHOOK_SECRET', 'krya-webhook-2026'); // dipakai api/qris_webhook.php
