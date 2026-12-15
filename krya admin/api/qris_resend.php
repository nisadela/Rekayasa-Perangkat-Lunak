<?php
require __DIR__ . '/../includes/init.php';
require_login(true);
need_post();
$id = (int)($_POST['id'] ?? 0);
$t = db_row("SELECT * FROM transaksi WHERE id=?", [$id]);
if (!$t) json_out(['ok' => false, 'msg' => 'Transaksi tidak ditemukan.'], 404);
if ($t['status'] !== 'gagal') json_out(['ok' => false, 'msg' => 'QRIS baru hanya bisa dikirim untuk pembayaran yang gagal.']);
do {
    $ref = 'QRIS-' . date('Ymd') . '-' . str_pad((string)random_int(1, 999), 3, '0', STR_PAD_LEFT);
} while (db_val("SELECT COUNT(*) FROM transaksi WHERE referensi=?", [$ref]));
db_exec("UPDATE transaksi SET status='menunggu', referensi=?, alasan=NULL, tanggal=? WHERE id=?", [$ref, date('Y-m-d H:i:s'), $id]);
log_aktivitas('QRIS baru dikirim ke **' . $t['pelanggan_nama'] . '** (' . $t['trx_kode'] . ')');
$t = db_row("SELECT * FROM transaksi WHERE id=?", [$id]);
json_out(['ok' => true, 'msg' => 'QRIS baru berhasil dikirim ke ' . $t['pelanggan_nama'] . '.', 'html' => payment_modal_html($t, false)]);
