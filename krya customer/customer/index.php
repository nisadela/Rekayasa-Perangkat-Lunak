
<?php
session_start();

require_once __DIR__ . '/../config/koneksi.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../auth/login.php");
    exit;
}

$nama = htmlspecialchars($_SESSION['nama'], ENT_QUOTES, 'UTF-8');

$gambarKarya = [
    "Rectangle 1.png",
    "Rectangle 2.png",
    "Rectangle 3.png",
    "Rectangle 4.png",
    "Rectangle 5.png",
    "Rectangle 6.png",
    "Rectangle 7.png",
    "Rectangle 8.png"
];

$sql = "SELECT
            cs.id_service,
            cs.nama_layanan,
            cs.deskripsi,
            cs.harga,
            cs.status,
            a.id_artist,
            u.nama AS nama_artist
        FROM commission_services cs
        INNER JOIN artists a ON cs.id_artist = a.id_artist
        INNER JOIN users u ON a.id_user = u.id_user
        WHERE u.status = 'active'
        ORDER BY cs.created_at DESC
        LIMIT 8";

$result = mysqli_query($conn, $sql);

if (!$result) {
    die("Gagal mengambil data layanan: " . mysqli_error($conn));
}

$daftarKarya = [];

while ($row = mysqli_fetch_assoc($result)) {
    $daftarKarya[] = $row;
}

function tampilkanKartu($item, $nomorGambar) {
    global $gambarKarya;

    $idService = (int) $item['id_service'];
    $judul = htmlspecialchars($item['nama_layanan'], ENT_QUOTES, 'UTF-8');
    $artist = htmlspecialchars($item['nama_artist'], ENT_QUOTES, 'UTF-8');
    $harga = number_format((float)$item['harga'], 0, ',', '.');

    $namaFile = $gambarKarya[$nomorGambar] ?? $gambarKarya[0];
    $gambar = rawurlencode($namaFile);

    $tersedia = ($item['status'] === 'available');
    $kelasStatus = $tersedia ? 'open' : 'waitlist';
    $labelStatus = $tersedia ? '✓ OPEN' : '⌛ WAITLIST';
    ?>

    <article class="art-card">

        <a href="detail.php?id=<?= $idService ?>&img=<?= $nomorGambar ?>" class="art-detail-link">

            <div class="art-image-wrapper">
                <img
                    src="../assets/images/works/<?= $gambar ?>"
                    class="art-image"
                    alt="<?= $judul ?>"
                >

                <span class="art-status <?= $kelasStatus ?>">
                    <?= $labelStatus ?>
                </span>
            </div>

            <div class="art-info">
                <h3><?= $judul ?></h3>
                <p class="artist-name"><?= $artist ?></p>
                <p class="art-price">Mulai Rp<?= $harga ?></p>
            </div>

        </a>

        <button
            type="button"
            class="favorite-button"
            aria-label="Favorit"
        >
            ♡
        </button>

    </article>

    <?php
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Beranda Customer | KRYA</title>

    <link rel="stylesheet" href="../assets/css/customer.css">

    <style>
        html {
            scroll-behavior: smooth;
        }

        #katalog {
            scroll-margin-top: 110px;
        }
    </style>
</head>

<body>

<header class="navbar">

    <a href="index.php" class="logo">
        <img src="../assets/images/logo-krya.png" alt="KRYA">
    </a>

    <nav class="nav-links">
        <a href="index.php" class="active">Beranda</a>
        <a href="#katalog">Katalog</a>
        <a href="pesanan.php">Pesanan Saya</a>
        <a href="tentang.php">Tentang Kami</a>
    </nav>

</header>

<section class="hero-section">
    <a href="katalog.php" class="hero">
        <img src="../assets/images/hero.jpg" alt="Jelajahi Katalog KRYA">
    </a>
</section>

<main class="content">

    <!-- KATALOG / JELAJAHI KARYA -->
    <section id="katalog">

        <div class="section-heading">
            <div>
                <h2>Jelajahi Karya</h2>
                <p>Temukan inspirasi dari karya para kreator KRYA.</p>
            </div>

            <a href="katalog.php" class="see-all">Lihat Semua →</a>
        </div>

        <div class="art-grid">

            <?php if (count($daftarKarya) > 0): ?>

                <?php
                for ($i = 0; $i < min(4, count($daftarKarya)); $i++) {
                    tampilkanKartu($daftarKarya[$i], $i);
                }
                ?>

            <?php else: ?>

                <p>Belum ada layanan artist yang tersedia.</p>

            <?php endif; ?>

        </div>

    </section>

    <!-- PROMO -->
    <section class="promo-banner">

        <h2>Punya Ide Karya yang Ingin Diwujudkan?</h2>

        <p>
            Temukan kreator yang tepat dan mulai pesan komisi
            senimu di KRYA.
        </p>

    </section>

    <!-- INSPIRASI KARYA LAINNYA -->
    <section>

        <div class="section-heading">
            <div>
                <h2>Inspirasi Karya Lainnya</h2>
                <p>Lebih banyak karya menarik dari para kreator.</p>
            </div>
        </div>

        <div class="art-grid">

            <?php
            for ($i = 4; $i < count($daftarKarya); $i++) {
                tampilkanKartu($daftarKarya[$i], $i);
            }
            ?>

        </div>

    </section>

</main>

<footer class="footer">
    <p>
        © <?= date('Y') ?> KRYA.
        Temukan dan wujudkan karya seni impianmu.
    </p>
</footer>

</body>
</html>
