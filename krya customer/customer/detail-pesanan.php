
<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';

// Proteksi halaman
if (
    !isset($_SESSION['login']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'customer'
) {
    header("Location: ../auth/login.php");
    exit;
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function rupiah($value) {
    return 'Rp ' . number_format((float)$value, 0, ',', '.');
}

$idUser = (int)$_SESSION['id_user'];
$idPesanan = (int)($_GET['id'] ?? 0);

if ($idPesanan <= 0) {
    header("Location: pesanan.php");
    exit;
}

// Ambil detail pesanan milik customer yang sedang login
$sql = "SELECT
            o.*,
            c.id_customer,
            cs.nama_layanan,
            cs.deskripsi AS deskripsi_layanan,
            cs.harga AS harga_layanan,
            cs.estimasi_hari,
            u.nama AS nama_artist,
            u.email AS email_artist,
            a.id_artist,
            p.id_pembayaran,
            p.metode_pembayaran,
            p.jumlah,
            p.status AS status_pembayaran,
            p.tanggal_pembayaran,
            pf.judul AS judul_portfolio,
            pf.gambar AS gambar_portfolio,
            COALESCE(rv.rating, 0) AS rating_artist,
            COALESCE(rv.total_ulasan, 0) AS total_ulasan
        FROM orders o
        JOIN customers c ON o.id_customer = c.id_customer
        JOIN commission_services cs ON o.id_service = cs.id_service
        JOIN artists a ON o.id_artist = a.id_artist
        JOIN users u ON a.id_user = u.id_user
        LEFT JOIN payments p ON o.id_pesanan = p.id_pesanan
        LEFT JOIN portfolios pf ON cs.id_portfolio = pf.id_portfolio
        LEFT JOIN (
            SELECT id_artist,
                   AVG(rating) AS rating,
                   COUNT(*) AS total_ulasan
            FROM reviews
            GROUP BY id_artist
        ) rv ON a.id_artist = rv.id_artist
        WHERE o.id_pesanan = ?
          AND c.id_user = ?
        LIMIT 1";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ii", $idPesanan, $idUser);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$pesanan = mysqli_fetch_assoc($result);

if (!$pesanan) {
    http_response_code(404);
    exit("Pesanan tidak ditemukan atau bukan milik akun kamu.");
}

// Ambil file referensi
$referensi = [];

$stmtRef = mysqli_prepare(
    $conn,
    "SELECT nama_file, path_file
     FROM order_references
     WHERE id_pesanan = ?
     ORDER BY created_at ASC"
);

mysqli_stmt_bind_param($stmtRef, "i", $idPesanan);
mysqli_stmt_execute($stmtRef);
$resultRef = mysqli_stmt_get_result($stmtRef);

while ($row = mysqli_fetch_assoc($resultRef)) {
    $referensi[] = $row;
}

// Ambil riwayat status
$riwayat = [];

$stmtHistory = mysqli_prepare(
    $conn,
    "SELECT status, catatan, created_at
     FROM order_status_history
     WHERE id_pesanan = ?
     ORDER BY created_at ASC"
);

mysqli_stmt_bind_param($stmtHistory, "i", $idPesanan);
mysqli_stmt_execute($stmtHistory);
$resultHistory = mysqli_stmt_get_result($stmtHistory);

while ($row = mysqli_fetch_assoc($resultHistory)) {
    $riwayat[] = $row;
}

// Data tampilan
$nomorPesanan = '#KRYA-' . str_pad(
    $pesanan['id_pesanan'], 6, '0', STR_PAD_LEFT
);

$statusBayar = $pesanan['status_pembayaran'] ?? 'pending';
$statusOrder = $pesanan['status'];

$labelPembayaran = [
    'pending' => 'Menunggu Pembayaran',
    'paid' => 'Pembayaran Berhasil',
    'failed' => 'Pembayaran Gagal',
    'refunded' => 'Dana Dikembalikan'
];

$labelOrder = [
    'pending' => 'Menunggu Konfirmasi Artist',
    'accepted' => 'Pesanan Diterima',
    'rejected' => 'Pesanan Ditolak',
    'in_progress' => 'Sedang Dikerjakan',
    'revision' => 'Dalam Tahap Revisi',
    'completed' => 'Pesanan Selesai',
    'cancelled' => 'Pesanan Dibatalkan'
];

$labelBayar = $labelPembayaran[$statusBayar] ?? $statusBayar;
$labelStatus = $labelOrder[$statusOrder] ?? $statusOrder;

$hargaKomisi = (float)$pesanan['harga_layanan'];
$totalBayar = (float)($pesanan['jumlah'] ?? $pesanan['total_harga']);
$biayaLayanan = 5000;
$biayaTambahan = max(0, $totalBayar - $hargaKomisi - $biayaLayanan);

$tanggalPesan = date(
    'd M Y, H:i',
    strtotime($pesanan['tanggal_pesan'])
);

$tanggalBayar = !empty($pesanan['tanggal_pembayaran'])
    ? date('d M Y, H:i', strtotime($pesanan['tanggal_pembayaran']))
    : '-';

// Progres pengerjaan
$tahapan = [
    'paid' => [
        'Pembayaran diterima',
        'Pembayaran telah berhasil diverifikasi.'
    ],
    'pending' => [
        'Menunggu konfirmasi artist',
        'Artist akan meninjau pesanan kamu.'
    ],
    'accepted' => [
        'Pesanan diterima',
        'Artist telah menerima pesanan kamu.'
    ],
    'in_progress' => [
        'Pengerjaan karya',
        'Artist sedang mengerjakan karya kamu.'
    ],
    'revision' => [
        'Tahap revisi',
        'Karya sedang dalam proses revisi.'
    ],
    'completed' => [
        'Hasil karya selesai',
        'Pesanan telah diselesaikan.'
    ]
];

$urutan = [
    'paid' => 0,
    'pending' => 1,
    'accepted' => 2,
    'in_progress' => 3,
    'revision' => 4,
    'completed' => 5
];

if ($statusBayar !== 'paid') {
    $posisi = -1;
} elseif ($statusOrder === 'rejected' || $statusOrder === 'cancelled') {
    $posisi = -1;
} else {
    $posisi = $urutan[$statusOrder] ?? 1;
}

$metode = strtoupper(str_replace('_', ' ', $pesanan['metode_pembayaran'] ?? '-'));
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Detail Pesanan | KRYA</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    background: #FEF7FF;
    font-family: 'Plus Jakarta Sans', sans-serif;
    color: #29223B;
}

.navbar {
    height: 87px;
    padding: 0 50px;
    display: flex;
    align-items: center;
    justify-content: flex-start;
    position: relative;
    background: rgba(255, 255, 255, .55);
    border-bottom: 1px solid #eee8f2;
    top: 0;
    z-index: 10;
    backdrop-filter: blur(12px);
}

.logo {
    display: flex;
    align-items: center;
}

.logo img {
    width: 100px;
    height: auto;
    display: block;
    object-fit: contain;
}

.nav-links {
    position: absolute;
    left: 50%;
    transform: translateX(-50%);
    display: flex;
    align-items: center;
    gap: 30px;
}

.nav-links a {
    font-size: 18px;
    font-weight: 700;
    color: #484555;
    padding: 8px 0;
    white-space: nowrap;
    text-decoration: none;
}

.nav-links a.active {
    color: #5F3ADD;
    border-bottom: 2px solid #5F3ADD;
}

.container {
    width: 92%;
    max-width: 1300px;
    margin: 30px auto 70px;
}

.back-link {
    display: inline-block;
    margin-bottom: 22px;
    color: #514A5D;
    text-decoration: none;
    font-size: 13px;
}

.back-link:hover {
    color: #603BDB;
}

.layout {
    display: grid;
    grid-template-columns: minmax(0, 2fr) minmax(280px, .85fr);
    gap: 25px;
    align-items: start;
}

.left-column,
.right-column {
    display: flex;
    flex-direction: column;
    gap: 20px;
    min-width: 0;
}

.card {
    background: white;
    border: 1px solid #F0EAF3;
    border-radius: 17px;
    padding: 24px;
    box-shadow: 0 4px 18px rgba(55,35,75,.035);
}

.order-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    padding-bottom: 18px;
    border-bottom: 1px solid #EEEAF1;
}

.small-label {
    color: #85808E;
    font-size: 11px;
    font-weight: 600;
}

.order-number {
    font-size: 21px;
    font-weight: 800;
    margin-top: 4px;
}

.badge {
    padding: 9px 14px;
    border-radius: 30px;
    font-size: 11px;
    font-weight: 700;
}

.badge.success {
    background: #E7F8ED;
    color: #218653;
}

.badge.pending {
    background: #FFF5D9;
    color: #A76B00;
}

.badge.failed {
    background: #FDEBEC;
    color: #B43D50;
}

.payment-message {
    margin-top: 18px;
    padding: 17px;
    border-radius: 12px;
    background: #EAFBEF;
    border: 1px solid #BCE9C9;
    color: #218653;
    font-size: 13px;
    line-height: 1.7;
}

.payment-message.warning {
    background: #FFF8E5;
    border-color: #F5DF9F;
    color: #946300;
}

.payment-message.failed {
    background: #FFF0F0;
    border-color: #F5CACA;
    color: #B43D50;
}

.payment-message strong {
    display: block;
    margin-bottom: 3px;
}

.card-title {
    font-size: 16px;
    font-weight: 800;
    margin: 0 0 20px;
    padding-bottom: 13px;
    border-bottom: 1px solid #EEEAF1;
}

.progress-list {
    position: relative;
    padding-left: 0;
}

.progress-item {
    display: flex;
    gap: 14px;
    position: relative;
    padding-bottom: 25px;
}

.progress-item:last-child {
    padding-bottom: 0;
}

.progress-icon {
    width: 25px;
    height: 25px;
    min-width: 25px;
    border-radius: 50%;
    border: 2px solid #D3CDDC;
    display: flex;
    align-items: center;
    justify-content: center;
    background: white;
    color: white;
    font-size: 12px;
    z-index: 1;
}

.progress-item.done .progress-icon {
    background: #603BDB;
    border-color: #603BDB;
}

.progress-item.current .progress-icon {
    border-color: #603BDB;
    color: #603BDB;
}

.progress-item:not(:last-child)::after {
    content: "";
    position: absolute;
    left: 11px;
    top: 25px;
    height: calc(100% - 25px);
    width: 2px;
    background: #E3DDEB;
}

.progress-item.done:not(:last-child)::after {
    background: #603BDB;
}

.progress-content strong {
    display: block;
    font-size: 13px;
    margin: 3px 0 5px;
}

.progress-content p {
    margin: 0;
    color: #85808E;
    font-size: 11px;
    line-height: 1.6;
}

.progress-item:not(.done):not(.current) .progress-content {
    color: #96909F;
}

.service-info {
    display: flex;
    align-items: center;
    gap: 14px;
    padding-bottom: 20px;
    border-bottom: 1px solid #EEEAF1;
}

.service-image {
    width: 75px;
    height: 75px;
    border-radius: 12px;
    object-fit: cover;
    background: #F5F0FA;
}

.service-info strong {
    display: block;
    font-size: 14px;
    margin: 5px 0;
}

.service-info p {
    color: #85808E;
    font-size: 11px;
    margin: 0;
}

.detail-field {
    margin-top: 17px;
}

.detail-field label {
    display: block;
    color: #85808E;
    font-size: 11px;
    font-weight: 600;
    margin-bottom: 7px;
}

.detail-field p {
    font-size: 13px;
    line-height: 1.7;
    margin: 0;
    overflow-wrap: anywhere;
}

.reference-list {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}

.reference-item {
    width: 100px;
}

.reference-item a {
    display: block;
    text-decoration: none;
    color: #603BDB;
}

.reference-item img {
    width: 100px;
    height: 95px;
    object-fit: cover;
    border: 1px solid #E7DDF5;
    border-radius: 11px;
    background: #F7F2FF;
}

.reference-item span {
    display: block;
    font-size: 10px;
    color: #777080;
    margin-top: 5px;
    overflow-wrap: anywhere;
}

.price-row {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    font-size: 12px;
    margin: 14px 0;
}

.price-row span {
    color: #85808E;
}

.price-row strong {
    font-weight: 600;
    text-align: right;
}

.total-row {
    border-top: 1px solid #EEEAF1;
    padding-top: 17px;
    margin-top: 18px;
}

.total-row strong {
    color: #603BDB;
    font-size: 22px;
    font-weight: 800;
}

.payment-info {
    margin-top: 18px;
    padding: 14px;
    background: #F7F6F8;
    border-radius: 12px;
}

.payment-info .price-row {
    margin: 9px 0;
    font-size: 11px;
}

.artist-row {
    display: flex;
    align-items: center;
    gap: 12px;
}

.artist-avatar {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    background: #F0E9FF;
    display: flex;
    justify-content: center;
    align-items: center;
    color: #603BDB;
    font-size: 20px;
    font-weight: 800;
}

.artist-row strong {
    display: block;
    font-size: 14px;
}

.artist-row p {
    color: #85808E;
    font-size: 11px;
    margin: 5px 0 0;
}

.security-card {
    background: #F2EAFF;
    border: 1px solid #DED0F5;
}

.security-icon {
    font-size: 24px;
    margin-bottom: 12px;
}

.security-card strong {
    font-size: 14px;
}

.security-card p {
    color: #71677D;
    font-size: 11px;
    line-height: 1.7;
}

.action-button {
    display: block;
    width: 100%;
    padding: 12px;
    text-align: center;
    border-radius: 30px;
    border: none;
    background: #603BDB;
    color: white;
    font-family: inherit;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
    cursor: pointer;
    margin-top: 15px;
}

.action-button:hover {
    background: #4E2CC2;
}

.secondary-button {
    background: white;
    border: 1px solid #D9D2E2;
    color: #514A5D;
}

.secondary-button:hover {
    background: #F7F2FF;
    color: #603BDB;
}

.empty-note {
    color: #85808E;
    font-size: 12px;
}

@media(max-width: 850px) {
    .layout {
        grid-template-columns: 1fr;
    }

    .navbar {
        padding: 0 4%;
    }

    .nav-links {
        gap: 12px;
    }

    .nav-links a {
        font-size: 11px;
    }
}

@media(max-width: 520px) {
    .logo img {
        width: 75px;
    }

    .navbar {
        height: 75px;
    }

    .nav-links {
        gap: 9px;
    }

    .nav-links a {
        font-size: 10px;
    }

    .container {
        width: 94%;
    }

    .card {
        padding: 18px;
    }

    .order-number {
        font-size: 17px;
    }
}

@media print {
    body {
        background: white;
    }

    .navbar,
    .back-link,
    .no-print {
        display: none !important;
    }

    .container {
        width: 100%;
        margin: 0;
    }

    .layout {
        display: block;
    }

    .card {
        box-shadow: none;
        break-inside: avoid;
        margin-bottom: 15px;
    }
}
</style>
</head>

<body>

<header class="navbar">
    <a href="index.php" class="logo">
        <img src="../assets/images/logo-krya.png" alt="KRYA">
    </a>

    <nav class="nav-links">
        <a href="index.php">Beranda</a>
        <a href="index.php">Katalog</a>
        <a href="pesanan.php" class="active">Pesanan Saya</a>
        <a href="tentang.php">Tentang Kami</a>
    </nav>
</header>

<main class="container">

    <a href="pesanan.php" class="back-link">
        ← Kembali ke Pesanan Saya
    </a>

    <div class="layout">

        <div class="left-column">

            <!-- HEADER PESANAN -->
            <section class="card">

                <div class="order-heading">
                    <div>
                        <div class="small-label">ID PESANAN KOMISI</div>
                        <div class="order-number">
                            <?= e($nomorPesanan) ?>
                        </div>
                    </div>

                    <span class="badge <?= $statusBayar === 'paid' ? 'success' : ($statusBayar === 'failed' ? 'failed' : 'pending') ?>">
                        <?= e($labelBayar) ?>
                    </span>
                </div>

                <div class="small-label" style="margin-top:15px">
                    Dipesan <?= e($tanggalPesan) ?> WIB
                </div>

                <?php if ($statusBayar === 'paid'): ?>

                    <div class="payment-message">
                        <strong>✓ Pembayaran sebesar <?= rupiah($totalBayar) ?> telah diterima!</strong>
                        Artist akan segera mengonfirmasi pesanan kamu.
                    </div>

                <?php elseif ($statusBayar === 'pending'): ?>

                    <div class="payment-message warning">
                        <strong>Menunggu pembayaran</strong>
                        Selesaikan pembayaran agar pesanan dapat diproses oleh artist.
                    </div>

                <?php elseif ($statusBayar === 'failed'): ?>

                    <div class="payment-message failed">
                        <strong>Pembayaran gagal</strong>
                        Silakan periksa kembali status pembayaran kamu.
                    </div>

                <?php else: ?>

                    <div class="payment-message">
                        <strong>Dana telah dikembalikan.</strong>
                        Status pengembalian dana tercatat di sistem KRYA.
                    </div>

                <?php endif; ?>

                <button class="action-button secondary-button no-print"
                        onclick="window.print()">
                    ↓ Cetak / Unduh Invoice
                </button>

            </section>

            <!-- PROGRES PESANAN -->
            <section class="card">

                <h2 class="card-title">Progres Pesanan</h2>

                <?php if (in_array($statusOrder, ['rejected', 'cancelled'], true)): ?>

                    <div class="payment-message failed">
                        <strong><?= e($labelStatus) ?></strong>
                        <?= $statusOrder === 'rejected'
                            ? 'Artist belum dapat menerima pesanan ini.'
                            : 'Pesanan ini telah dibatalkan.' ?>
                    </div>

                <?php else: ?>

                    <div class="progress-list">

                        <?php $index = 0; ?>

                        <?php foreach ($tahapan as $key => $tahap): ?>

                            <?php
                            $selesai = $posisi >= $index;
                            $aktif = $posisi === $index;
                            ?>

                            <div class="progress-item <?= $selesai ? 'done' : '' ?> <?= $aktif ? 'current' : '' ?>">

                                <div class="progress-icon">
                                    <?= $selesai ? '✓' : ($aktif ? '●' : '') ?>
                                </div>

                                <div class="progress-content">
                                    <strong><?= e($tahap[0]) ?></strong>
                                    <p><?= e($tahap[1]) ?></p>
                                </div>

                            </div>

                            <?php $index++; ?>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

                <?php if (!empty($riwayat)): ?>
                    <div class="detail-field">
                        <label>Riwayat Pembaruan Pesanan</label>

                        <?php foreach ($riwayat as $item): ?>
                            <p style="margin-bottom:10px">
                                <strong><?= e(ucwords(str_replace('_', ' ', $item['status']))) ?></strong><br>
                                <span class="small-label">
                                    <?= e(date('d M Y, H:i', strtotime($item['created_at']))) ?>
                                </span>

                                <?php if (!empty($item['catatan'])): ?>
                                    <br><?= e($item['catatan']) ?>
                                <?php endif; ?>
                            </p>
                        <?php endforeach; ?>

                    </div>
                <?php endif; ?>

            </section>

            <!-- DETAIL KOMISI -->
            <section class="card">

                <h2 class="card-title">Detail Komisi</h2>

                <div class="service-info">

                    <?php
$nomorGambar = $_SESSION['gambar_pesanan_' . $idPesanan] ?? 1;
$nomorGambar = max(1, min(8, (int)$nomorGambar));

$namaGambar = "Rectangle " . $nomorGambar . ".png";
$gambarLayanan = "../assets/images/works/" . rawurlencode($namaGambar);
?>

<img
    class="service-image"
    src="<?= e($gambarLayanan) ?>"
    alt="<?= e($pesanan['nama_layanan']) ?>"
    onerror="this.style.display='none';"
>

                    <div>
                        <div class="small-label">
                            <?= e($pesanan['nama_artist']) ?>
                        </div>

                        <strong><?= e($pesanan['nama_layanan']) ?></strong>

                        <p>
                            Estimasi pengerjaan:
                            <?= (int)$pesanan['estimasi_hari'] ?> hari
                        </p>
                    </div>

                </div>

                <div class="detail-field">
                    <label>Nama Karakter / Subjek Karya</label>
                    <p><?= e($pesanan['judul_pesanan']) ?></p>
                </div>

                <div class="detail-field">
                    <label>Deskripsi Singkat & Pose / Mood</label>
                    <p><?= nl2br(e($pesanan['deskripsi_pesanan'])) ?></p>
                </div>

                <div class="detail-field">
                    <label>Referensi Gambar</label>

                    <?php if (count($referensi) > 0): ?>

                        <div class="reference-list">

                            <?php foreach ($referensi as $file): ?>

                                <div class="reference-item">
                                    <a href="../<?= e(ltrim($file['path_file'], '/')) ?>"
                                       target="_blank">

                                        <?php
                                        $ext = strtolower(pathinfo($file['nama_file'], PATHINFO_EXTENSION));
                                        $isImage = in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true);
                                        ?>

                                        <?php if ($isImage): ?>
                                            <img
                                                src="../<?= e(ltrim($file['path_file'], '/')) ?>"
                                                alt="<?= e($file['nama_file']) ?>"
                                            >
                                        <?php else: ?>
                                            <div style="width:100px;height:95px;background:#F7F2FF;border:1px solid #E7DDF5;border-radius:11px;display:flex;align-items:center;justify-content:center;color:#603BDB;font-weight:700">
                                                <?= e(strtoupper($ext)) ?>
                                            </div>
                                        <?php endif; ?>

                                        <span><?= e($file['nama_file']) ?></span>
                                    </a>
                                </div>

                            <?php endforeach; ?>

                        </div>

                    <?php else: ?>

                        <p class="empty-note">Tidak ada gambar referensi.</p>

                    <?php endif; ?>

                </div>

                <div class="detail-field">
                    <label>Deadline</label>
                    <p>
                        <?= !empty($pesanan['deadline'])
                            ? e(date('d M Y', strtotime($pesanan['deadline'])))
                            : 'Tidak ditentukan' ?>
                    </p>
                </div>

                <div class="detail-field">
                    <label>Catatan Tambahan</label>
                    <p>
                        <?= !empty($pesanan['catatan'])
                            ? nl2br(e($pesanan['catatan']))
                            : 'Tidak ada catatan tambahan.' ?>
                    </p>
                </div>

            </section>

        </div>

        <!-- KOLOM KANAN -->
        <aside class="right-column">

            <!-- RINCIAN PEMBAYARAN -->
            <section class="card">

                <h2 class="card-title">Rincian Pembayaran</h2>

                <div class="price-row">
                    <span>Biaya Komisi</span>
                    <strong><?= rupiah($hargaKomisi) ?></strong>
                </div>

                <div class="price-row">
                    <span>Biaya Layanan</span>
                    <strong><?= rupiah($biayaLayanan) ?></strong>
                </div>

                <?php if ($biayaTambahan > 0): ?>
                    <div class="price-row">
                        <span>Lisensi / Biaya Tambahan</span>
                        <strong><?= rupiah($biayaTambahan) ?></strong>
                    </div>
                <?php endif; ?>

                <div class="price-row total-row">
                    <span>Total Dibayar</span>
                    <strong><?= rupiah($totalBayar) ?></strong>
                </div>

                <div class="payment-info">

                    <div class="price-row">
                        <span>Metode</span>
                        <strong><?= e($metode) ?></strong>
                    </div>

                    <div class="price-row">
                        <span>No. Referensi</span>
                        <strong><?= e($pesanan['id_pesanan'] ?? '-') ?></strong>
                    </div>

                    <div class="price-row">
                        <span>Waktu Pembayaran</span>
                        <strong><?= e($tanggalBayar) ?></strong>
                    </div>

                    <div class="price-row">
                        <span>Status</span>
                        <strong><?= e($labelBayar) ?></strong>
                    </div>

                </div>

            </section>

            <!-- ARTIST -->
            <section class="card">

                <h2 class="card-title">Artist</h2>

                <div class="artist-row">

                    <div class="artist-avatar">
                        <?= e(strtoupper(substr($pesanan['nama_artist'], 0, 1))) ?>
                    </div>

                    <div>
                        <strong><?= e($pesanan['nama_artist']) ?></strong>

                        <p>
                            ★ <?= number_format((float)$pesanan['rating_artist'], 1) ?>
                            (<?= (int)$pesanan['total_ulasan'] ?> ulasan)
                        </p>
                    </div>

                </div>

            </section>

            <!-- KEAMANAN -->
            <section class="card security-card">

                <div class="security-icon">♧</div>

                <strong>Transaksi Aman & Terpercaya</strong>

                <p>
                    Informasi pesanan dan pembayaran kamu tersimpan
                    di sistem KRYA. Pantau perkembangan pesanan melalui
                    halaman ini.
                </p>

            </section>

        </aside>

    </div>

</main>

</body>
</html>
