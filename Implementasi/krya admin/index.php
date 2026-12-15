<?php
require __DIR__ . '/includes/init.php';
try_remember();
header('Location: ' . (is_logged_in() ? 'dashboard.php' : 'login.php'));
exit;
