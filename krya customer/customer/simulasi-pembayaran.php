<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';
if (!isset($_SESSION['login']) || ($_SESSION['role'] ?? '') !== 'customer') {
    header("Location: ../auth/login.php"); exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header("Location: pesanan.php"); exit; }
$idUser=(int)$_SESSION['id_user'];
$idPesanan=(int)($_POST['id_pesanan'] ?? 0);
$hasil=$_POST['hasil'] ?? '';
if($idPesanan<=0 || !in_array($hasil,['berhasil','gagal'],true)){http_response_code(400);exit('Pilihan simulasi tidak valid.');}
mysqli_begin_transaction($conn);
try {
    $sql="SELECT p.id_pembayaran,p.status AS status_pembayaran,o.status AS status_pesanan
          FROM payments p JOIN orders o ON o.id_pesanan=p.id_pesanan
          JOIN customers c ON c.id_customer=o.id_customer
          WHERE p.id_pesanan=? AND c.id_user=? LIMIT 1 FOR UPDATE";
    $st=mysqli_prepare($conn,$sql);
    mysqli_stmt_bind_param($st,'ii',$idPesanan,$idUser);
    mysqli_stmt_execute($st);
    $row=mysqli_fetch_assoc(mysqli_stmt_get_result($st));
    if(!$row) throw new Exception('Pesanan tidak ditemukan.');
    if($row['status_pesanan']!=='pending') throw new Exception('Status pesanan sudah berubah.');
    if(!in_array($row['status_pembayaran'],['pending','failed'],true)) throw new Exception('Pembayaran sudah diproses.');
    $status=$hasil==='berhasil'?'paid':'failed';
    $metode=$hasil==='berhasil'?'simulasi_qris_berhasil':'simulasi_qris_gagal';
    $up=mysqli_prepare($conn,"UPDATE payments SET status=?, metode_pembayaran=?, tanggal_pembayaran=IF(?='paid',NOW(),NULL) WHERE id_pembayaran=?");
    $idPembayaran=(int)$row['id_pembayaran'];
    mysqli_stmt_bind_param($up,'sssi',$status,$metode,$status,$idPembayaran);
    if(!mysqli_stmt_execute($up)) throw new Exception('Gagal memperbarui pembayaran.');
    mysqli_commit($conn);
    header('Location: pesanan.php?hasil='.$hasil.'&id='.$idPesanan); exit;
} catch(Throwable $e) {
    mysqli_rollback($conn);
    http_response_code(400);
    echo htmlspecialchars($e->getMessage(),ENT_QUOTES,'UTF-8');
}
