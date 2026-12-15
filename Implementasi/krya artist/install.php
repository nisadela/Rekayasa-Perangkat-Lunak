<?php
// Jalankan SEKALI setelah import database.sql: http://localhost/krya/install.php
// Lalu hapus file ini.
require 'config.php';
$hash = password_hash('password123', PASSWORD_DEFAULT);
$pdo->prepare("UPDATE users SET password=? WHERE email='anisa@krya.id'")->execute([$hash]);
if (!is_dir('uploads')) mkdir('uploads', 0775);
echo 'Selesai. Login: anisa@krya.id / password123 — <a href="login.php">ke halaman login</a>. Hapus file install.php setelah ini.';
