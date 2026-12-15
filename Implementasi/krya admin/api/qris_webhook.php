<?php
/*
 * Simulasi callback Payment Gateway (QRIS).
 * Contoh uji (ganti REF dengan referensi pembayaran yang statusnya Menunggu):
 *   http://localhost/krya%20admin/api/qris_webhook.php?secret=krya-webhook-2026&ref=QRIS-20261208-002&status=berhasil
 * status: berhasil | gagal
 */
require __DIR__ . '/../includes/init.php';
$secret = $_REQUEST['secret'] ?? '';
if (!hash_equals(WEBHOOK_SECRET, $secret)) json_out(['ok' => false, 'msg' => 'Secret tidak valid.'], 403);
$ref = $_REQUEST['ref'] ?? '';
$st = ($_REQUEST['status'] ?? 'berhasil') === 'gagal' ? 'gagal' : 'berhasil';
$t = db_row("SELECT * FROM transaksi WHERE referensi=? AND status='menunggu'", [$ref]);
if (!$t) json_out(['ok' => false, 'msg' => 'Transaksi menunggu dengan referensi itu tidak ditemukan.'], 404);
if ($st === 'berhasil') {
    db_exec("UPDATE transaksi SET status='berhasil', konfirmasi_at=? WHERE id=?", [date('Y-m-d H:i:s'), (int)$t['id']]);
    log_aktivitas('Pembayaran berhasil dari **' . $t['pelanggan_nama'] . '**');
} else {
    db_exec("UPDATE transaksi SET status='gagal', alasan=? WHERE id=?", ['Pembayaran tidak berhasil atau melewati batas waktu.', (int)$t['id']]);
    log_aktivitas('Pembayaran gagal dari **' . $t['pelanggan_nama'] . '**');
}
json_out(['ok' => true, 'trx' => $t['trx_kode'], 'status' => $st]);
