
<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';

// Proteksi halaman customer
if (!isset($_SESSION['login'], $_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header('Location: ../auth/login.php');
    exit;
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function rupiah($angka) {
    return 'Rp' . number_format((float)$angka, 0, ',', '.');
}

$idUser = (int)($_SESSION['id_user'] ?? 0);
$stmtCustomer = mysqli_prepare($conn, 'SELECT id_customer FROM customers WHERE id_user = ? LIMIT 1');
mysqli_stmt_bind_param($stmtCustomer, 'i', $idUser);
mysqli_stmt_execute($stmtCustomer);
$customer = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtCustomer));

if (!$customer) {
    exit('Data customer tidak ditemukan.');
}

$idCustomer = (int)$customer['id_customer'];

// Filter daftar pesanan
$filter = $_GET['filter'] ?? 'semua';
$filterValid = ['semua', 'menunggu', 'dikerjakan', 'selesai'];

if (!in_array($filter, $filterValid, true)) {
    $filter = 'semua';
}

$sql = "SELECT o.id_pesanan, o.judul_pesanan, o.deskripsi_pesanan,
               o.total_harga, o.tanggal_pesan, o.deadline,
               o.status AS status_pesanan, cs.nama_layanan,
               u.nama AS nama_artist, p.status AS status_pembayaran,
               p.jumlah AS jumlah_pembayaran
        FROM orders o
        INNER JOIN commission_services cs ON o.id_service = cs.id_service
        INNER JOIN artists a ON o.id_artist = a.id_artist
        INNER JOIN users u ON a.id_user = u.id_user
        LEFT JOIN payments p ON o.id_pesanan = p.id_pesanan
        WHERE o.id_customer = ?
        ORDER BY o.tanggal_pesan DESC";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'i', $idCustomer);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$pesananList = [];

while ($row = mysqli_fetch_assoc($result)) {
    $pesananList[] = $row;
}

// Kelompok tab pesanan
function kategoriPesanan($pesanan) {
    $bayar = $pesanan['status_pembayaran'] ?? 'pending';
    $status = $pesanan['status_pesanan'];

    if (in_array($status, ['cancelled', 'rejected'], true)) return 'lainnya';
    if ($status === 'completed') return 'selesai';
    if (in_array($status, ['accepted', 'in_progress', 'revision'], true)) return 'dikerjakan';
    if ($status === 'pending' && in_array($bayar, ['pending', 'paid', 'failed'], true)) return 'menunggu';

    return 'lainnya';
}

function labelStatus($pesanan) {
    $bayar = $pesanan['status_pembayaran'] ?? 'pending';
    $status = $pesanan['status_pesanan'];

    if ($status === 'cancelled') return 'Dibatalkan';
    if ($status === 'rejected') return 'Ditolak';
    if ($status === 'completed') return 'Selesai';
    if ($status === 'revision') return 'Dalam Revisi';
    if ($status === 'in_progress') return 'Sedang Dikerjakan';
    if ($status === 'accepted') return 'Diterima Artist';
    if ($bayar === 'paid') return 'Menunggu Konfirmasi Artist';
    if ($bayar === 'failed') return 'Pembayaran Gagal';
    if ($bayar === 'refunded') return 'Dana Dikembalikan';

    return 'Menunggu Pembayaran';
}

$pesananTampil = [];
$jumlahSemua = count($pesananList);
$jumlahMenunggu = $jumlahDikerjakan = $jumlahSelesai = 0;

foreach ($pesananList as $pesanan) {
    $kategori = kategoriPesanan($pesanan);

    if ($kategori === 'menunggu') $jumlahMenunggu++;
    if ($kategori === 'dikerjakan') $jumlahDikerjakan++;
    if ($kategori === 'selesai') $jumlahSelesai++;

    if ($filter === 'semua' || $filter === $kategori) {
        $pesananTampil[] = $pesanan;
    }
}

// Popup pembayaran QRIS simulasi
$pesananBayar = null;

if (isset($_GET['bayar']) && ctype_digit((string)$_GET['bayar'])) {
    $idBayar = (int)$_GET['bayar'];

    $sqlBayar = "SELECT o.id_pesanan, o.judul_pesanan, o.total_harga,
                        p.status AS status_pembayaran
                 FROM orders o
                 INNER JOIN payments p ON p.id_pesanan = o.id_pesanan
                 WHERE o.id_pesanan = ? AND o.id_customer = ?
                 LIMIT 1";

    $stmtBayar = mysqli_prepare($conn, $sqlBayar);
    mysqli_stmt_bind_param($stmtBayar, 'ii', $idBayar, $idCustomer);
    mysqli_stmt_execute($stmtBayar);

    $pesananBayar = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtBayar));

    if (
        !$pesananBayar ||
        !in_array($pesananBayar['status_pembayaran'], ['pending', 'failed'], true)
    ) {
        $pesananBayar = null;
    }
}

// Hasil simulasi pembayaran
$hasilSimulasi = null;

if (isset($_GET['hasil'], $_GET['id']) && ctype_digit((string)$_GET['id'])) {
    $idHasil = (int)$_GET['id'];

    $stHasil = mysqli_prepare($conn, "SELECT o.id_pesanan, o.judul_pesanan,
        p.jumlah, p.status AS status_pembayaran
        FROM orders o
        JOIN payments p ON p.id_pesanan = o.id_pesanan
        WHERE o.id_pesanan = ? AND o.id_customer = ?
        LIMIT 1");

    mysqli_stmt_bind_param($stHasil, 'ii', $idHasil, $idCustomer);
    mysqli_stmt_execute($stHasil);

    $hasilSimulasi = mysqli_fetch_assoc(mysqli_stmt_get_result($stHasil));

    if (
        !$hasilSimulasi ||
        !in_array($hasilSimulasi['status_pembayaran'], ['paid', 'failed'], true)
    ) {
        $hasilSimulasi = null;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pesanan Saya | KRYA</title>

<link rel="stylesheet" href="../assets/css/pesan.css">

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

.orders-container {
    max-width: 1250px;
    width: 90%;
    margin: 55px auto 80px;
}

.orders-heading {
    margin-bottom: 28px;
}

.orders-heading h1 {
    font-size: 32px;
    margin: 0 0 8px;
    font-weight: 800;
}

.orders-heading p {
    color: #85808E;
    font-size: 14px;
    margin: 0;
}

.filter-list {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 25px;
}

.filter-item {
    text-decoration: none;
    padding: 10px 19px;
    border: 1px solid #DED7E8;
    border-radius: 30px;
    background: white;
    color: #514A5D;
    font-size: 13px;
    font-weight: 600;
    transition: .2s;
}

.filter-item.active {
    background: #603BDB;
    border-color: #603BDB;
    color: white;
}

.filter-item:hover {
    border-color: #603BDB;
    color: #603BDB;
}

.filter-item.active:hover {
    color: white;
}

.orders-list {
    display: flex;
    flex-direction: column;
    gap: 18px;
}

.order-card {
    background: white;
    border: 1px solid #F0EAF3;
    border-radius: 18px;
    padding: 25px 28px;
    box-shadow: 0 4px 18px rgba(55,35,75,.035);
}

.order-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    padding-bottom: 17px;
    border-bottom: 1px solid #EEEAF1;
}

.order-id-label {
    font-size: 10px;
    color: #898391;
    margin-bottom: 5px;
    font-weight: 600;
}

.order-id {
    font-size: 15px;
    font-weight: 800;
}

.status {
    display: inline-block;
    padding: 8px 13px;
    border-radius: 30px;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}

.status.menunggu {
    background: #FFF5D9;
    color: #A76B00;
}

.status.dikerjakan {
    background: #F0E9FF;
    color: #603BDB;
}

.status.selesai {
    background: #E7F8ED;
    color: #218653;
}

.status.lainnya {
    background: #FDEBEC;
    color: #B43D50;
}

.order-content {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    padding: 20px 0;
}

.order-info h3 {
    margin: 0 0 8px;
    font-size: 17px;
    font-weight: 700;
}

.order-info p {
    color: #817B89;
    font-size: 13px;
    margin: 5px 0;
}

.order-price {
    text-align: right;
    flex-shrink: 0;
}

.order-price span {
    display: block;
    color: #85808E;
    font-size: 12px;
    margin-bottom: 5px;
}

.order-price strong {
    color: #603BDB;
    font-size: 21px;
    font-weight: 800;
}

.order-bottom {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    border-top: 1px solid #EEEAF1;
    padding-top: 17px;
}

.order-date {
    color: #85808E;
    font-size: 12px;
}

.order-button {
    display: inline-block;
    text-decoration: none;
    border: none;
    background: #603BDB;
    color: white;
    border-radius: 30px;
    padding: 12px 23px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: .2s;
    text-align: center;
}

.order-button:hover {
    background: #4E2CC2;
    transform: translateY(-1px);
}

.empty-orders {
    background: white;
    border-radius: 18px;
    padding: 60px 20px;
    text-align: center;
    border: 1px solid #F0EAF3;
}

.empty-icon {
    font-size: 42px;
    color: #A18BCF;
    margin-bottom: 12px;
}

.empty-orders h3 {
    margin: 0 0 8px;
    font-size: 18px;
}

.empty-orders p {
    color: #85808E;
    font-size: 13px;
    margin: 0;
}

/* POPUP PEMBAYARAN */
.payment-overlay {
    position: fixed;
    inset: 0;
    z-index: 9999;
    background: rgba(24,18,35,.58);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 12px;
    overflow-y: auto;
}

.payment-modal {
    background: #fff;
    width: 100%;
    max-width: 440px;
    max-height: calc(100vh - 24px);
    overflow-y: auto;
    border-radius: 22px;
    padding: 20px 24px;
    box-shadow: 0 20px 70px rgba(0,0,0,.22);
    position: relative;
    text-align: center;
}

.payment-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    text-align: left;
    border-bottom: 1px solid #eeeaf1;
    padding-bottom: 14px;
    gap: 12px;
}

.payment-head small {
    display: block;
    color: #898391;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: .5px;
    margin-bottom: 5px;
}

.payment-head strong {
    font-size: 15px;
}

.timer-pill {
    border-radius: 30px;
    padding: 7px 10px;
    background: #fff6df;
    color: #986300;
    font-size: 10px;
    font-weight: 700;
    white-space: nowrap;
}

.payment-modal h2 {
    font-size: 18px;
    margin: 15px 0 12px;
}

.fake-qr {
    width: 175px;
    height: 175px;
    margin: 0 auto 10px;
    border: 1px solid #e8e3ed;
    border-radius: 16px;
    display: grid;
    place-items: center;
    background: #fff;
}

.fake-qr svg {
    width: 145px;
    height: 145px;
}

.qr-caption {
    font-size: 11px;
    color: #817b89;
    line-height: 1.6;
}

.payment-total {
    display: flex;
    align-items: center;
    justify-content: space-between;
    text-align: left;
    background: #f7f1ff;
    border: 1px solid #eadfff;
    border-radius: 13px;
    padding: 12px 14px;
    margin: 13px 0;
}

.payment-total span {
    font-size: 11px;
    color: #655d70;
}

.payment-total strong {
    display: block;
    color: #603bdb;
    font-size: 20px;
    margin-top: 3px;
}

.sim-status {
    display: inline-block;
    border-radius: 30px;
    padding: 7px 12px;
    font-size: 10px;
    font-weight: 700;
    background: #fff6df;
    color: #946000;
    margin: 3px 0 10px;
}

.sim-actions {
    display: flex;
    gap: 10px;
    margin-top: 12px;
}

.sim-actions form {
    flex: 1;
    min-width: 0;
}

.sim-btn {
    width: 100%;
    border: 0;
    border-radius: 30px;
    padding: 11px 9px;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
}

.sim-success {
    background: #603bdb;
    color: #fff;
}

.sim-failed {
    background: #f4f1f6;
    color: #514a5d;
    border: 1px solid #e4deea;
}

.sim-close {
    display: block;
    margin-top: 12px;
    color: #603bdb;
    font-size: 11px;
    text-decoration: none;
    font-weight: 700;
}

.result-icon {
    width: 58px;
    height: 58px;
    border-radius: 50%;
    display: grid;
    place-items: center;
    margin: 18px auto 10px;
    font-size: 32px;
    font-weight: 800;
}

.result-icon.ok {
    background: #e4f8ed;
    color: #1b9a63;
}

.result-icon.no {
    background: #fdebec;
    color: #bd3d4b;
}

.result-meta {
    background: #faf8fc;
    border-radius: 12px;
    padding: 12px 14px;
    text-align: left;
    font-size: 11px;
    color: #77717f;
    line-height: 2;
    margin: 15px 0;
}

.result-meta strong {
    float: right;
    color: #373044;
}

.footer {
    text-align: center;
    color: #85808E;
    font-size: 12px;
    padding: 20px;
}

/* RESPONSIVE */
@media(max-width:700px) {
    .orders-container {
        width: 92%;
        margin-top: 35px;
    }

    .orders-heading h1 {
        font-size: 26px;
    }

    .order-card {
        padding: 20px;
    }

    .order-content {
        align-items: flex-start;
        flex-direction: column;
    }

    .order-price {
        text-align: left;
    }

    .order-bottom {
        align-items: stretch;
        flex-direction: column;
    }

    .order-button {
        width: 100%;
    }

    .order-top {
        align-items: flex-start;
        flex-direction: column;
    }
}

@media(max-width:520px) {
    .payment-overlay {
        padding: 8px;
    }

    .payment-modal {
        max-height: calc(100vh - 16px);
        padding: 17px 15px;
        border-radius: 18px;
    }

    .payment-head strong {
        font-size: 12px;
    }

    .timer-pill {
        font-size: 9px;
        padding: 6px 8px;
    }

    .fake-qr {
        width: 155px;
        height: 155px;
    }

    .fake-qr svg {
        width: 130px;
        height: 130px;
    }

    .sim-actions {
        flex-direction: column;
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
        <a href="index.php#katalog">Katalog</a>
        <a href="pesanan.php" class="active">Pesanan Saya</a>
        <a href="tentang.php">Tentang Kami</a>
    </nav>
</header>

<main class="orders-container">

    <div class="orders-heading">
        <h1>Pesanan Saya</h1>
        <p>Pantau pesanan commission dan status pembayaran kamu di sini.</p>
    </div>

    <div class="filter-list">
        <a href="pesanan.php?filter=semua" class="filter-item <?= $filter === 'semua' ? 'active' : '' ?>">
            Semua (<?= $jumlahSemua ?>)
        </a>

        <a href="pesanan.php?filter=menunggu" class="filter-item <?= $filter === 'menunggu' ? 'active' : '' ?>">
            Menunggu (<?= $jumlahMenunggu ?>)
        </a>

        <a href="pesanan.php?filter=dikerjakan" class="filter-item <?= $filter === 'dikerjakan' ? 'active' : '' ?>">
            Dikerjakan (<?= $jumlahDikerjakan ?>)
        </a>

        <a href="pesanan.php?filter=selesai" class="filter-item <?= $filter === 'selesai' ? 'active' : '' ?>">
            Selesai (<?= $jumlahSelesai ?>)
        </a>
    </div>

    <div class="orders-list">

    <?php if ($pesananTampil): ?>

        <?php foreach ($pesananTampil as $pesanan):
            $kategori = kategoriPesanan($pesanan);
            $label = labelStatus($pesanan);
            $tanggal = date('d M Y, H:i', strtotime($pesanan['tanggal_pesan']));
            $nomorPesanan = '#KRYA-' . str_pad($pesanan['id_pesanan'], 6, '0', STR_PAD_LEFT);
            $statusBayar = $pesanan['status_pembayaran'] ?? 'pending';
            $bisaBayar = $pesanan['status_pesanan'] === 'pending' &&
                in_array($statusBayar, ['pending', 'failed'], true);
        ?>

        <article class="order-card">

            <div class="order-top">
                <div>
                    <div class="order-id-label">ID PESANAN KOMISI</div>
                    <div class="order-id"><?= e($nomorPesanan) ?></div>
                </div>

                <span class="status <?= e($kategori) ?>">
                    <?= e($label) ?>
                </span>
            </div>

            <div class="order-content">
                <div class="order-info">
                    <h3><?= e($pesanan['judul_pesanan']) ?></h3>
                    <p><?= e($pesanan['nama_layanan']) ?></p>
                    <p>Artist: <?= e($pesanan['nama_artist']) ?></p>

                    <?php if (!empty($pesanan['deadline'])): ?>
                        <p>Deadline: <?= e(date('d M Y', strtotime($pesanan['deadline']))) ?></p>
                    <?php endif; ?>
                </div>

                <div class="order-price">
                    <span>Total Pembayaran</span>
                    <strong><?= rupiah($pesanan['jumlah_pembayaran'] ?? $pesanan['total_harga']) ?></strong>
                </div>
            </div>

            <div class="order-bottom">
                <span class="order-date"><?= e($tanggal) ?></span>

                <?php if ($bisaBayar): ?>
                    <a href="buat-pembayaran.php?id=<?= (int)$pesanan['id_pesanan'] ?>" class="order-button">
                        Lanjutkan Pembayaran
                    </a>
                <?php else: ?>
                    <a href="detail-pesanan.php?id=<?= (int)$pesanan['id_pesanan'] ?>" class="order-button">
                        Lihat Detail
                    </a>
                <?php endif; ?>
            </div>

        </article>

        <?php endforeach; ?>

    <?php else: ?>

        <div class="empty-orders">
            <div class="empty-icon">♡</div>
            <h3>Belum Ada Pesanan</h3>
            <p>Pesanan commission kamu akan muncul di halaman ini.</p>
        </div>

    <?php endif; ?>

    </div>
</main>

<footer class="footer">© <?= date('Y') ?> KRYA</footer>

<?php if ($pesananBayar): ?>

<div class="payment-overlay">

    <section class="payment-modal" role="dialog" aria-modal="true" aria-labelledby="paymentTitle">

        <div class="payment-head">
            <div>
                <small>ID PESANAN KOMISI</small>
                <strong>#KRYA-<?= str_pad((int)$pesananBayar['id_pesanan'], 6, '0', STR_PAD_LEFT) ?></strong>
            </div>

            <span class="timer-pill" id="timer">◷ Selesaikan dalam 15:00</span>
        </div>

        <h2 id="paymentTitle">QRIS PEMBAYARAN</h2>

        <div class="fake-qr" aria-label="Ilustrasi QR untuk simulasi">
            <svg viewBox="0 0 160 160" role="img" aria-label="Ilustrasi QR simulasi">
                <rect width="160" height="160" fill="white"/>
                <g fill="#111">
                    <path d="M8 8h48v48H8zM16 16v32h32V16z" fill-rule="evenodd"/>
                    <path d="M20 20h24v24H20z"/>
                    <path d="M104 8h48v48h-48zM112 16v32h32V16z" fill-rule="evenodd"/>
                    <path d="M116 20h24v24h-24z"/>
                    <path d="M8 104h48v48H8zM16 112v32h32v-32z" fill-rule="evenodd"/>
                    <path d="M20 116h24v24H20z"/>
                    <path d="M68 8h12v12H68zM84 24h12v12H84zM68 40h12v12H68zM64 64h16v16H64zM88 64h12v12H88zM108 68h12v12h-12zM132 68h12v12h-12zM68 88h12v12H68zM88 88h12v12H88zM108 88h12v12h-12zM128 92h16v16h-16zM64 112h12v12H64zM84 112h12v12H84zM104 112h12v12h-12zM128 116h12v12h-12zM68 136h12v12H68zM92 132h12v12H92zM112 140h12v12h-12zM140 136h12v12h-12z"/>
                </g>
            </svg>
        </div>

        <div class="qr-caption">
            Merchant: <strong>KRYA System</strong><br>
            QRIS khusus simulasi demo — tidak dapat dipindai untuk pembayaran nyata.
        </div>

        <div class="payment-total">
            <div>
                <span>Total Pembayaran</span>
                <strong><?= rupiah($pesananBayar['total_harga']) ?></strong>
            </div>
            <span>SIMULASI</span>
        </div>

        <div class="sim-status" id="paymentStatus">
            ● Status: Menunggu Pembayaran
        </div>

        </p>

        <div class="sim-actions">

            <form method="post" action="simulasi-pembayaran.php" onsubmit="return confirm('Simulasikan pembayaran berhasil?')">
                <input type="hidden" name="id_pesanan" value="<?= (int)$pesananBayar['id_pesanan'] ?>">
                <button class="sim-btn sim-success" type="submit" name="hasil" value="berhasil">
                    ✓ Simulasikan Berhasil
                </button>
            </form>

            <form method="post" action="simulasi-pembayaran.php" onsubmit="return confirm('Simulasikan pembayaran gagal?')">
                <input type="hidden" name="id_pesanan" value="<?= (int)$pesananBayar['id_pesanan'] ?>">
                <button class="sim-btn sim-failed" type="submit" name="hasil" value="gagal">
                    × Simulasikan Gagal
                </button>
            </form>

        </div>

        <a class="sim-close" href="pesanan.php">Tutup · Bayar nanti</a>

    </section>
</div>

<script>
(function() {
    let seconds = 900;
    const el = document.getElementById('timer');

    const tick = () => {
        if (!el) return;

        let m = String(Math.floor(seconds / 60)).padStart(2, '0');
        let s = String(seconds % 60).padStart(2, '0');

        el.textContent = seconds > 0
            ? '◷ Selesaikan dalam ' + m + ':' + s
            : '◷ Waktu Habis (00:00)';

        if (seconds <= 0) {
            el.style.background = '#fdebec';
            el.style.color = '#b43d50';

            document.getElementById('paymentStatus').textContent =
                '● Status: Waktu Simulasi Habis';

            document.querySelectorAll('.sim-btn').forEach(button => {
                button.disabled = true;
            });

            return;
        }

        seconds--;
        setTimeout(tick, 1000);
    };

    tick();
})();
</script>

<?php endif; ?>

<?php if ($hasilSimulasi): ?>

<div class="payment-overlay">

    <section class="payment-modal" role="dialog" aria-modal="true">

        <div class="payment-head">
            <div>
                <small>ID PESANAN KOMISI</small>
                <strong>#KRYA-<?= str_pad((int)$hasilSimulasi['id_pesanan'], 6, '0', STR_PAD_LEFT) ?></strong>
            </div>

            <span class="timer-pill"
                style="background:<?= $hasilSimulasi['status_pembayaran'] === 'paid' ? '#e4f8ed' : '#fdebec' ?>;
                color:<?= $hasilSimulasi['status_pembayaran'] === 'paid' ? '#218653' : '#b43d50' ?>">

                <?= $hasilSimulasi['status_pembayaran'] === 'paid' ? '✓ Selesai' : '◷ Simulasi Gagal' ?>

            </span>
        </div>

        <div class="result-icon <?= $hasilSimulasi['status_pembayaran'] === 'paid' ? 'ok' : 'no' ?>">
            <?= $hasilSimulasi['status_pembayaran'] === 'paid' ? '✓' : '×' ?>
        </div>

        <h2>
            <?= $hasilSimulasi['status_pembayaran'] === 'paid'
                ? 'Pembayaran Berhasil Diterima!'
                : 'Pembayaran Gagal' ?>
        </h2>

        <p>
            <?= $hasilSimulasi['status_pembayaran'] === 'paid'
                ? 'Pembayaran simulasi berhasil. Pesanan kamu tercatat sudah dibayar.'
                : 'Simulasi pembayaran gagal. Kamu bisa mencoba simulasi kembali dari halaman pesanan.' ?>
        </p>

        <div class="result-meta">
            <div>Metode <strong>QRIS (Simulasi)</strong></div>
            <div>Total Pembayaran <strong><?= rupiah($hasilSimulasi['jumlah']) ?></strong></div>
            <div>Status <strong><?= $hasilSimulasi['status_pembayaran'] === 'paid' ? 'LUNAS' : 'GAGAL' ?></strong></div>
        </div>

        <a class="order-button" style="display:block" href="detail-pesanan.php?id=<?= (int)$hasilSimulasi['id_pesanan'] ?>">
            Lihat Pesanan Saya →
        </a>

        <a class="sim-close" href="pesanan.php">Tutup</a>

    </section>
</div>

<?php endif; ?>

</body>
</html>
