
<?php
session_start();

require_once __DIR__ . '/../config/koneksi.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../auth/login.php");
    exit;
}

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
            cs.harga,
            cs.status,
            u.nama AS nama_artist
        FROM commission_services cs
        INNER JOIN artists a ON cs.id_artist = a.id_artist
        INNER JOIN users u ON a.id_user = u.id_user
        WHERE u.status = 'active'
        ORDER BY cs.created_at DESC";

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
    $harga = number_format((float) $item['harga'], 0, ',', '.');

    $indexGambar = $nomorGambar % count($gambarKarya);
    $namaFile = $gambarKarya[$indexGambar];
    $gambar = rawurlencode($namaFile);

    $tersedia = ($item['status'] === 'available');
    $kelasStatus = $tersedia ? 'open' : 'waitlist';
    $labelStatus = $tersedia ? '✓ OPEN' : '⌛ WAITLIST';
    ?>

    <article class="art-card">
        <a href="detail.php?id=<?= $idService ?>&img=<?= $indexGambar ?>" class="art-detail-link">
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

        <button type="button" class="favorite-button" aria-label="Favorit">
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
    <title>Katalog | KRYA</title>
    <link rel="stylesheet" href="../assets/css/customer.css">

    <style>
        .catalog-page {
            max-width: 1200px;
            margin: 50px auto;
            padding: 0 30px;
        }

        .catalog-heading {
            margin-bottom: 30px;
        }

        .catalog-heading h1 {
            margin-bottom: 8px;
        }

        .catalog-back {
            display: inline-block;
            margin-bottom: 25px;
            color: #5F3ADD;
            text-decoration: none;
        }

        .empty-catalog {
            padding: 40px 0;
            text-align: center;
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
        <a href="katalog.php" class="active">Katalog</a>
        <a href="pesanan.php">Pesanan Saya</a>
        <a href="tentang.php">Tentang Kami</a>
    </nav>
</header>

<main class="catalog-page">

    <a href="index.php#katalog" class="catalog-back">
        ← Kembali ke Beranda
    </a>

    <div class="catalog-heading">
        <h1>Semua Karya</h1>
        <p>Temukan berbagai layanan komisi dari para kreator KRYA.</p>
    </div>

    <div class="art-grid">

        <?php if (count($daftarKarya) > 0): ?>

            <?php foreach ($daftarKarya as $i => $item): ?>
                <?php tampilkanKartu($item, $i); ?>
            <?php endforeach; ?>

        <?php else: ?>

            <p class="empty-catalog">
                Belum ada layanan artist yang tersedia.
            </p>

        <?php endif; ?>

    </div>

</main>

<footer class="footer">
    <p>
        © <?= date('Y') ?> KRYA.
        Temukan dan wujudkan karya seni impianmu.
    </p>
</footer>

</body>
</html>
