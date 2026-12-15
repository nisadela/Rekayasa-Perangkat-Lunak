<?php
require __DIR__ . '/../includes/init.php';
require_login(true);
$id = (int)($_GET['id'] ?? 0);
$t = db_row("SELECT * FROM transaksi WHERE id=?", [$id]);
if (!$t) json_out(['ok' => false, 'msg' => 'Transaksi tidak ditemukan.'], 404);
$ro = !empty($_GET['ro']);
json_out(['ok' => true, 'status' => $t['status'], 'label' => trx_label($t['status'], 'verif'), 'html' => payment_modal_html($t, $ro)]);
