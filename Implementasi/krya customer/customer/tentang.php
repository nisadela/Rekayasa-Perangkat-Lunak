
<?php
session_start();

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../auth/login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tentang Kami | KRYA</title>
    <link rel="stylesheet" href="../assets/css/customer.css">

    <style>
        body {
            background: #FEF7FF;
            color: #241B35;
        }

        .about-container {
            max-width: 1150px;
            margin: 45px auto;
            padding: 0 25px;
        }

        .about-hero {
            background: linear-gradient(120deg, #4B2AA8, #8060D9);
            color: white;
            padding: 65px 55px;
            border-radius: 22px;
            text-align: center;
        }

        .about-hero h1 {
            font-size: 36px;
            margin-bottom: 15px;
        }

        .about-hero p {
            max-width: 650px;
            margin: auto;
            line-height: 1.7;
        }

        .about-section {
            margin-top: 65px;
            text-align: center;
        }

        .about-section h2 {
            font-size: 27px;
            margin-bottom: 12px;
        }

        .about-section > p {
            color: #686273;
            line-height: 1.7;
        }

        .about-cards {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 22px;
            margin-top: 30px;
        }

        .about-card {
            background: white;
            padding: 28px;
            border-radius: 16px;
            text-align: left;
            box-shadow: 0 4px 15px rgba(50, 30, 80, 0.05);
        }

        .about-card h3 {
            color: #5F3ADD;
            margin-bottom: 12px;
        }

        .about-card p {
            color: #686273;
            line-height: 1.6;
            font-size: 14px;
        }

        .about-cta {
            margin-top: 65px;
            padding: 35px;
            background: #F1EAFE;
            border: 1px solid #DCCEF5;
            border-radius: 18px;
            text-align: center;
        }

        .about-cta h2 {
            margin-bottom: 12px;
        }

        .about-button {
            display: inline-block;
            margin-top: 15px;
            padding: 13px 28px;
            background: #5F3ADD;
            color: white;
            text-decoration: none;
            border-radius: 30px;
            font-weight: 600;
        }

        .about-button:hover {
            background: #4B2AA8;
        }

        @media (max-width: 768px) {
            .about-cards {
                grid-template-columns: 1fr;
            }

            .about-hero {
                padding: 45px 25px;
            }

            .about-hero h1 {
                font-size: 28px;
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
        <a href="pesanan.php">Pesanan Saya</a>
        <a href="tentang.php" class="active">Tentang Kami</a>
    </nav>
</header>

<main class="about-container">

    <section class="about-hero">
        <h1>Karya Nusantara, Langsung dari Kreatornya.</h1>
        <p>
            KRYA adalah platform yang mempertemukan kamu dengan
            ilustrator berbakat Indonesia. Wujudkan ide dan imajinasimu
            menjadi karya seni melalui layanan komisi yang mudah dan aman.
        </p>
    </section>

    <section class="about-section">
        <h2>Kenapa KRYA?</h2>
        <p>Tempat yang nyaman untuk pemesan dan kreator.</p>

        <div class="about-cards">

            <div class="about-card">
                <h3>Ilustrator Nusantara</h3>
                <p>
                    Temukan kreator berbakat dari berbagai daerah
                    dengan gaya dan portofolio yang beragam.
                </p>
            </div>

            <div class="about-card">
                <h3>Transaksi Aman</h3>
                <p>
                    Pembayaran dilakukan melalui sistem yang aman
                    sehingga proses pemesanan lebih nyaman.
                </p>
            </div>

            <div class="about-card">
                <h3>Mudah dan Praktis</h3>
                <p>
                    Pesan karya, lakukan pembayaran, dan pantau
                    perkembangan pesanan melalui satu platform.
                </p>
            </div>

        </div>
    </section>

    <section class="about-section">
        <h2>Bagaimana Cara Kerjanya?</h2>
        <p>Empat langkah mudah untuk mendapatkan karya impianmu.</p>

        <div class="about-cards">

            <div class="about-card">
                <h3>01. Pilih Kreator</h3>
                <p>Jelajahi katalog dan temukan kreator yang sesuai.</p>
            </div>

            <div class="about-card">
                <h3>02. Isi Formulir</h3>
                <p>Ceritakan ide, karakter, dan referensi karya yang diinginkan.</p>
            </div>

            <div class="about-card">
                <h3>03. Lakukan Pembayaran</h3>
                <p>Selesaikan pembayaran melalui metode yang tersedia.</p>
            </div>

        </div>
    </section>

    <section class="about-cta">
        <h2>Siap Mewujudkan Karyamu?</h2>
        <p>Temukan kreator yang cocok dan mulai pesan komisi pertamamu.</p>

        <a href="index.php#katalog" class="about-button">
            Jelajahi Katalog →
        </a>
    </section>

</main>

<footer class="footer">
    <p>© <?= date('Y') ?> KRYA. Platform komisi ilustrator nusantara.</p>
</footer>

</body>
</html>
