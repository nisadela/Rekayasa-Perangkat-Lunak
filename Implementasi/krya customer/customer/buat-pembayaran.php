<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';

if (!isset($_SESSION['login']) || ($_SESSION['role'] ?? '') !== 'customer') {
    header("Location: ../auth/login.php"); exit;
}
function e($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
$idUser=(int)$_SESSION['id_user'];
$idPesanan=(int)($_GET['id'] ?? 0);
$sql="SELECT o.id_pesanan,o.judul_pesanan,o.total_harga,o.status,
             p.status AS status_pembayaran,p.jumlah
      FROM orders o
      JOIN customers c ON c.id_customer=o.id_customer
      JOIN payments p ON p.id_pesanan=o.id_pesanan
      WHERE o.id_pesanan=? AND c.id_user=? LIMIT 1";
$stmt=mysqli_prepare($conn,$sql);
mysqli_stmt_bind_param($stmt,'ii',$idPesanan,$idUser);
mysqli_stmt_execute($stmt);
$data=mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if(!$data){http_response_code(404);exit('Pesanan tidak ditemukan.');}
if($data['status']!=='pending'){header('Location: detail-pesanan.php?id='.$idPesanan);exit;}
if($data['status_pembayaran']==='paid'){header('Location: detail-pesanan.php?id='.$idPesanan);exit;}
if(!in_array($data['status_pembayaran'],['pending','failed'],true)){exit('Pembayaran tidak dapat diproses.');}
header('Location: pesanan.php?bayar='.$idPesanan);
exit;
?>
