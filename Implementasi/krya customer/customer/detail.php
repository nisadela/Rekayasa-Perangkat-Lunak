
<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../auth/login.php");
    exit;
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$idService = (int) $_GET['id'];

$sql = "SELECT
            cs.id_service,
            cs.nama_layanan,
            cs.deskripsi,
            cs.harga,
            cs.estimasi_hari,
            cs.status,
            a.id_artist,
            a.keahlian,
            u.nama AS nama_artist
        FROM commission_services cs
        INNER JOIN artists a ON cs.id_artist = a.id_artist
        INNER JOIN users u ON a.id_user = u.id_user
        WHERE cs.id_service = ?
        AND u.status = 'active'
        LIMIT 1";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $idService);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$layanan = mysqli_fetch_assoc($result);

if (!$layanan) {
    echo "Layanan tidak ditemukan.";
    exit;
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$judul = e($layanan['nama_layanan']);
$artist = e($layanan['nama_artist']);
$deskripsi = e($layanan['deskripsi'] ?? '');
$keahlian = e($layanan['keahlian'] ?? '');
$hargaAsli = (float)$layanan['harga'];
$harga = number_format($hargaAsli, 0, ',', '.');
$estimasi = (int)$layanan['estimasi_hari'];
$tersedia = $layanan['status'] === 'available';

$nomorGambar = isset($_GET['img']) ? (int)$_GET['img'] : 0;
$nomorGambar = max(0, min(7, $nomorGambar));

$namaGambar = "Rectangle " . ($nomorGambar + 1) . ".png";
$gambar = "../assets/images/works/" . rawurlencode($namaGambar);

$avatar = "../assets/images/works/profil%201.png";
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $judul ?> | KRYA</title>
    <link rel="stylesheet" href="../assets/css/detail.css">
</head>
<body>

<header class="navbar">
    <a href="index.php" class="logo">
        <img src="../assets/images/logo-krya.png" alt="KRYA">
    </a>

    <nav class="nav-links">
        <a href="index.php">Beranda</a>
        <a href="index.php" class="active">Katalog</a>
        <a href="pesanan.php">Pesanan Saya</a>
        <a href="#">Tentang Kami</a>
    </nav>
</header>

<main class="page-container">

    <a href="index.php" class="back-link">← Kembali ke Katalog</a>

    <div class="detail-layout">

        <!-- KOLOM KIRI -->
        <section class="artwork-card">

            <img
                src="<?= e($gambar) ?>"
                alt="<?= $judul ?>"
                class="main-artwork"
            >

            <div class="artwork-content">
                <h1><?= $judul ?></h1>

                <h2 class="terms-title">Syarat & Ketentuan Karya</h2>

                <div class="terms-grid">

                    <div class="terms-box do-box">
                        <h3>Bisa Dikerjakan (DO)</h3>
                        <ul>
                            <li>Original Character (OC) & Fanart</li>
                            <li>Cute & Kawaii Characters</li>
                            <li>Twitch & Discord Emotes</li>
                            <li>Hewan peliharaan lucu (kucing/anjing)</li>
                            <li>Ekspresi dan pose chibi</li>
                        </ul>
                    </div>

                    <div class="terms-box dont-box">
                        <h3>Tidak Menerima (DON'T)</h3>
                        <ul>
                            <li>Konten NSFW / Ekstrem 18+</li>
                            <li>Gore atau kekerasan berlebih</li>
                            <li>Mecha / Robot berskala rumit</li>
                            <li>Meniru 100% gaya artis lain tanpa izin</li>
                        </ul>
                    </div>

                </div>
            </div>
        </section>

        <!-- KOLOM KANAN -->
        <aside class="right-column">

            <section class="description-card">
                <h2>Tentang layanan komisi</h2>

                <p>
                    <?= $deskripsi !== '' ? nl2br($deskripsi) : 'Belum ada deskripsi layanan.' ?>
                </p>

                <?php if ($keahlian !== ''): ?>
                    <p class="skill-text">
                        <strong>Keahlian:</strong> <?= $keahlian ?>
                    </p>
                <?php endif; ?>

                <p class="estimate-text">
                    <strong>Estimasi pengerjaan:</strong>
                    <?= $estimasi ?> hari
                </p>
            </section>

            <section class="order-card">

                <div class="artist-profile">
                    <img
                        src="<?= e($avatar) ?>"
                        alt="Foto artist"
                        class="artist-avatar"
                        onerror="this.style.display='none';"
                    >

                    <strong>@<?= e(str_replace(' ', '.', strtolower($artist))) ?></strong>
                </div>

                <div class="price-heading">HARGA JASA KOMISI</div>

                <div class="price-line">
                    <span>Mulai</span>
                    <strong id="totalPrice">Rp<?= $harga ?></strong>
                </div>

                <!-- FORM PEMESANAN -->
                <form action="pesan.php" method="GET" id="orderForm">

                    <!-- ID LAYANAN WAJIB DIKIRIM -->
                    <input
                        type="hidden"
                        name="id"
                        value="<?= $idService ?>"
                    >

                    <input
                        type="hidden"
                        name="img"
                        value="<?= $nomorGambar ?>"
                    >

                    <div class="license-option">
                        <label>
                            <input type="checkbox" checked disabled>
                            <strong>Personal</strong>
                            <span class="license-info">ⓘ</span>
                        </label>
                        <span>Included</span>
                    </div>

                    <div class="license-option">
                        <label>
                            <input
                                type="checkbox"
                                name="license_content"
                                id="licenseContent"
                                value="1"
                            >
                            <strong>Commercial: Content</strong>
                            <span class="license-info">ⓘ</span>
                        </label>
                        <span>+10%</span>
                    </div>

                    <div class="license-option">
                        <label>
                            <input
                                type="checkbox"
                                name="license_merch"
                                id="licenseMerch"
                                value="1"
                            >
                            <strong>Commercial: Merchandising</strong>
                            <span class="license-info">ⓘ</span>
                        </label>
                        <span>+20%</span>
                    </div>

                    <input
                        type="hidden"
                        name="total_harga"
                        id="totalHargaInput"
                        value="<?= $hargaAsli ?>"
                    >

                    <?php if ($tersedia): ?>
                        <button type="submit" class="order-button">
                            Pesan Komisi Sekarang <span>→</span>
                        </button>
                    <?php else: ?>
                        <button
                            type="button"
                            class="order-button disabled"
                            disabled
                        >
                            Layanan Sedang WAITLIST
                        </button>
                    <?php endif; ?>

                </form>

                <p class="estimate-note">
                    Estimasi pengerjaan: <?= $estimasi ?> hari
                </p>

            </section>
        </aside>
    </div>

    <!-- ULASAN -->
    <section class="reviews-section">
        <div class="reviews-header">
            <div>
                <h2>Ulasan Klien</h2>
                <p>Ulasan dari pelanggan yang telah memesan layanan ini.</p>
            </div>
        </div>

        <div class="empty-reviews">
            <span>♡</span>
            <strong>Belum ada ulasan</strong>
            <p>Ulasan pelanggan akan tampil di sini.</p>
        </div>
    </section>

</main>

<footer class="footer">
    © <?= date('Y') ?> KRYA
</footer>

<script>
const hargaDasar = <?= json_encode($hargaAsli) ?>;

const content = document.getElementById('licenseContent');
const merch = document.getElementById('licenseMerch');
const totalPrice = document.getElementById('totalPrice');
const totalInput = document.getElementById('totalHargaInput');

function hitungHarga() {
    let persentase = 0;

    if (content.checked) {
        persentase += 0.10;
    }

    if (merch.checked) {
        persentase += 0.20;
    }

    const total = hargaDasar * (1 + persentase);

    totalPrice.textContent =
        'Rp' + Math.round(total).toLocaleString('id-ID');

    totalInput.value = Math.round(total);
}

content.addEventListener('change', hitungHarga);
merch.addEventListener('change', hitungHarga);
</script>

</body>
</html>
