<?php
require __DIR__ . '/includes/init.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_ok()) {
    logout_admin();
    session_start();
    flash_set('info', 'Kamu berhasil keluar dari akun.');
}
header('Location: login.php');
exit;
