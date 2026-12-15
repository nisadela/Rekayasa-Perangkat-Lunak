
<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../auth/login.php");
    exit;
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

$idService = isset($_GET['id']) ? (int)$_GET['id'] : (int)($_POST['id_service'] ?? 0);

if ($idService <= 0) {
    header("Location: index.php");
    exit;
}

/* Ambil data layanan */
$sql = "SELECT
            cs.id_service,
            cs.id_artist,
            cs.nama_layanan,
            cs.deskripsi,
            cs.harga,
            cs.estimasi_hari,
            cs.status,
            u.nama AS nama_artist
        FROM commission_services cs
        JOIN artists a ON cs.id_artist = a.id_artist
        JOIN users u ON a.id_user = u.id_user
        WHERE cs.id_service = ?
        AND u.status = 'active'
        LIMIT 1";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $idService);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$layanan = mysqli_fetch_assoc($result);

if (!$layanan) {
    exit("Layanan tidak ditemukan.");
}

if ($layanan['status'] !== 'available') {
    exit("Maaf, layanan ini sedang tidak tersedia.");
}

/* Ambil customer */
$idUser = (int)$_SESSION['id_user'];

$stmtCustomer = mysqli_prepare(
    $conn,
    "SELECT id_customer FROM customers WHERE id_user = ? LIMIT 1"
);
mysqli_stmt_bind_param($stmtCustomer, "i", $idUser);
mysqli_stmt_execute($stmtCustomer);
$resultCustomer = mysqli_stmt_get_result($stmtCustomer);
$customer = mysqli_fetch_assoc($resultCustomer);

if (!$customer) {
    exit("Data customer tidak ditemukan.");
}

$idCustomer = (int)$customer['id_customer'];

/* Pilihan lisensi dari halaman detail */
$licenseContent = isset($_POST['license_content'])
    ? (int)$_POST['license_content']
    : (int)($_GET['license_content'] ?? 0);

$licenseMerch = isset($_POST['license_merch'])
    ? (int)$_POST['license_merch']
    : (int)($_GET['license_merch'] ?? 0);

$licenseContent = $licenseContent === 1 ? 1 : 0;
$licenseMerch = $licenseMerch === 1 ? 1 : 0;

$hargaKomisi = (float)$layanan['harga'];
$biayaContent = $licenseContent ? $hargaKomisi * 0.10 : 0;
$biayaMerch = $licenseMerch ? $hargaKomisi * 0.20 : 0;
$biayaLayanan = 5000;

$totalHarga = $hargaKomisi + $biayaContent + $biayaMerch + $biayaLayanan;

/* Gambar layanan */
$nomorGambar = isset($_GET['img'])
    ? (int)$_GET['img']
    : (int)($_POST['img'] ?? 1);

$nomorGambar = max(1, min(8, $nomorGambar));
$namaGambar = "Rectangle " . $nomorGambar . ".png";
$gambar = "../assets/images/works/" . rawurlencode($namaGambar);

$error = '';
$success = false;
$idPesananBaru = 0;

/* TOKEN FORM */
if (empty($_SESSION['csrf_pesan'])) {
    $_SESSION['csrf_pesan'] = bin2hex(random_bytes(32));
}

/* PROSES SIMPAN PESANAN */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_pesan'], $_POST['csrf_token'])
    ) {
        $error = "Sesi formulir tidak valid. Silakan muat ulang halaman.";
    } else {

        $judulPesanan = trim($_POST['judul_pesanan'] ?? '');
        $deskripsiPesanan = trim($_POST['deskripsi_pesanan'] ?? '');
        $catatan = trim($_POST['catatan'] ?? '');
        $deadlineInput = trim($_POST['deadline'] ?? '');

        if ($judulPesanan === '' || $deskripsiPesanan === '') {
            $error = "Nama karakter dan deskripsi pesanan wajib diisi.";
        } elseif (mb_strlen($judulPesanan) > 150) {
            $error = "Nama karakter maksimal 150 karakter.";
        } else {

            $deadline = null;

            if ($deadlineInput !== '') {
                $tanggal = DateTime::createFromFormat('Y-m-d', $deadlineInput);

                if (!$tanggal || $tanggal->format('Y-m-d') !== $deadlineInput) {
                    $error = "Format deadline tidak valid.";
                } elseif ($deadlineInput < date('Y-m-d')) {
                    $error = "Deadline tidak boleh tanggal yang sudah lewat.";
                } else {
                    $deadline = $deadlineInput;
                }
            }

            /* Validasi file referensi */
            $fileDisimpan = null;
            $folderUpload = __DIR__ . '/../uploads/references/';

            if ($error === '' && isset($_FILES['referensi']) &&
                $_FILES['referensi']['error'] !== UPLOAD_ERR_NO_FILE) {

                $file = $_FILES['referensi'];
                $ekstensi = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $ekstensiDiizinkan = ['png', 'jpg', 'jpeg', 'psd'];

                if ($file['error'] !== UPLOAD_ERR_OK) {
                    $error = "Upload gambar gagal. Coba lagi.";
                } elseif ($file['size'] > 25 * 1024 * 1024) {
                    $error = "Ukuran file maksimal 25 MB.";
                } elseif (!in_array($ekstensi, $ekstensiDiizinkan, true)) {
                    $error = "Format file harus PNG, JPG, JPEG, atau PSD.";
                } elseif (in_array($ekstensi, ['png', 'jpg', 'jpeg'], true)
                    && getimagesize($file['tmp_name']) === false) {
                    $error = "File gambar tidak valid.";
                } else {
                    $namaBaru = bin2hex(random_bytes(16)) . '.' . $ekstensi;
                    $fileDisimpan = $namaBaru;
                }
            }

            if ($error === '') {

                $fileBerhasilDipindah = false;

                mysqli_begin_transaction($conn);

                try {
                    /* Simpan pesanan */
                    $sqlOrder = "INSERT INTO orders
                        (id_customer, id_artist, id_service,
                         judul_pesanan, deskripsi_pesanan,
                         total_harga, deadline, status, catatan)
                        VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', ?)";

                    $stmtOrder = mysqli_prepare($conn, $sqlOrder);

                    mysqli_stmt_bind_param(
                        $stmtOrder,
                        "iiissdss",
                        $idCustomer,
                        $layanan['id_artist'],
                        $idService,
                        $judulPesanan,
                        $deskripsiPesanan,
                        $totalHarga,
                        $deadline,
                        $catatan
                    );

                    if (!mysqli_stmt_execute($stmtOrder)) {
                        throw new Exception("Gagal menyimpan pesanan.");
                    }

                    $idPesananBaru = mysqli_insert_id($conn);

                    /* Simpan riwayat status */
                    $statusAwal = 'pending';

                    $stmtHistory = mysqli_prepare(
                        $conn,
                        "INSERT INTO order_status_history
                        (id_pesanan, id_user, status, catatan)
                        VALUES (?, ?, ?, ?)"
                    );

                    $catatanHistory = 'Pesanan dibuat oleh customer.';

                    mysqli_stmt_bind_param(
                        $stmtHistory,
                        "iiss",
                        $idPesananBaru,
                        $idUser,
                        $statusAwal,
                        $catatanHistory
                    );

                    if (!mysqli_stmt_execute($stmtHistory)) {
                        throw new Exception("Gagal menyimpan riwayat pesanan.");
                    }

                    /* Buat data pembayaran pending */
                    $metodePembayaran = null;
                    $jumlahPembayaran = $totalHarga;

                    $stmtPayment = mysqli_prepare(
                        $conn,
                        "INSERT INTO payments
                        (id_pesanan, metode_pembayaran, jumlah, status)
                        VALUES (?, ?, ?, 'pending')"
                    );

                    mysqli_stmt_bind_param(
                        $stmtPayment,
                        "isd",
                        $idPesananBaru,
                        $metodePembayaran,
                        $jumlahPembayaran
                    );

                    if (!mysqli_stmt_execute($stmtPayment)) {
                        throw new Exception("Gagal membuat data pembayaran.");
                    }

                    /* Simpan file referensi jika ada */
                    if ($fileDisimpan !== null) {

                        if (!is_dir($folderUpload)) {
                            if (!mkdir($folderUpload, 0755, true)) {
                                throw new Exception("Folder upload gagal dibuat.");
                            }
                        }

                        $tujuanFile = $folderUpload . $fileDisimpan;

                        if (!move_uploaded_file(
                            $_FILES['referensi']['tmp_name'],
                            $tujuanFile
                        )) {
                            throw new Exception("Gagal menyimpan gambar referensi.");
                        }

                        $fileBerhasilDipindah = true;
                        $pathDatabase = 'uploads/references/' . $fileDisimpan;
                        $namaAsli = $_FILES['referensi']['name'];

                        $stmtReference = mysqli_prepare(
                            $conn,
                            "INSERT INTO order_references
                            (id_pesanan, nama_file, path_file)
                            VALUES (?, ?, ?)"
                        );

                        mysqli_stmt_bind_param(
                            $stmtReference,
                            "iss",
                            $idPesananBaru,
                            $namaAsli,
                            $pathDatabase
                        );

                        if (!mysqli_stmt_execute($stmtReference)) {
                            throw new Exception("Gagal menyimpan referensi pesanan.");
                        }
                    }

                    mysqli_commit($conn);
                    $_SESSION['gambar_pesanan_' . $idPesananBaru] = $nomorGambar;

                    unset($_SESSION['csrf_pesan']);
                    $_SESSION['payment_started_' . $idPesananBaru] = time();

header("Location: pesanan.php?bayar=" . $idPesananBaru);
exit;

                } catch (Throwable $e) {

                    mysqli_rollback($conn);

                    if ($fileBerhasilDipindah && $fileDisimpan !== null) {
                        @unlink($folderUpload . $fileDisimpan);
                    }

                    $idPesananBaru = 0;
                    $error = "Pesanan gagal disimpan: " . $e->getMessage();
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Formulir Pemesanan | KRYA</title>
    <link rel="stylesheet" href="../assets/css/pesan.css">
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

    <?php if ($success): ?>

        <section class="success-card">
            <div class="success-icon">✓</div>
            <h1>Pesanan Berhasil Dibuat!</h1>
            <p>
                Pesanan kamu sudah tersimpan dengan status
                <strong>Pending</strong>.
            </p>
            <p class="order-number">
                Nomor pesanan: #<?= (int)$idPesananBaru ?>
            </p>
            <p class="success-note">
                Data pembayaran juga sudah disiapkan. Tahap pembayaran
                akan dilanjutkan melalui halaman pembayaran.
            </p>
            <a href="index.php" class="back-button">Kembali ke Beranda</a>
        </section>

    <?php else: ?>

        <?php if ($error !== ''): ?>
            <div class="error-message"><?= e($error) ?></div>
        <?php endif; ?>

        <div class="booking-layout">

            <!-- FORM PEMESANAN -->
            <section class="form-card">

                <h1>Formulir Pemesanan Komisi</h1>
                <p class="form-subtitle">
                    Isi detail singkat kebutuhan artwork Anda untuk kreator.
                </p>

                <form method="POST" enctype="multipart/form-data">

                    <input type="hidden" name="csrf_token"
                           value="<?= e($_SESSION['csrf_pesan']) ?>">

                    <input type="hidden" name="id_service"
                           value="<?= $idService ?>">

                    <input type="hidden" name="img"
                           value="<?= $nomorGambar ?>">

                    <input type="hidden" name="license_content"
                           value="<?= $licenseContent ?>">

                    <input type="hidden" name="license_merch"
                           value="<?= $licenseMerch ?>">

                    <div class="form-group">
                        <label for="judul_pesanan">
                            Nama Karakter / Subjek Karya <span>*</span>
                        </label>

                        <input
                            type="text"
                            id="judul_pesanan"
                            name="judul_pesanan"
                            placeholder="Misal: Original Character Sora / Fanart Anya Forger"
                            maxlength="150"
                            value="<?= e($_POST['judul_pesanan'] ?? '') ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="deskripsi_pesanan">
                            Deskripsi Singkat & Pose / Mood <span>*</span>
                        </label>

                        <textarea
                            id="deskripsi_pesanan"
                            name="deskripsi_pesanan"
                            placeholder="Jelaskan pose, ekspresi wajah, suasana warna, atau nuansa konsep yang Anda bayangkan secara ringkas..."
                            required
                        ><?= e($_POST['deskripsi_pesanan'] ?? '') ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="referensi">
                            Unggah Referensi Gambar
                        </label>

                        <label class="upload-box" for="referensi">
                            <div class="upload-icon">▧</div>
                            <strong>Tarik gambar referensi atau
                                <span>Klik untuk Browse</span>
                            </strong>
                            <small>Format PNG, JPG, PSD (Maksimal 25MB)</small>
                            <div id="file-name"></div>
                        </label>

                        <input
                            type="file"
                            id="referensi"
                            name="referensi"
                            accept=".png,.jpg,.jpeg,.psd"
                            hidden
                        >
                    </div>

                    <div class="form-group">
                        <label for="deadline">Deadline</label>
                        <input
                            type="date"
                            id="deadline"
                            name="deadline"
                            min="<?= date('Y-m-d') ?>"
                            value="<?= e($_POST['deadline'] ?? '') ?>"
                        >
                    </div>

                    <div class="form-group">
                        <label for="catatan">Catatan Tambahan</label>
                        <input
                            type="text"
                            id="catatan"
                            name="catatan"
                            placeholder="Contoh: Deadline, detail tambahan, dan sebagainya"
                            value="<?= e($_POST['catatan'] ?? '') ?>"
                        >
                    </div>

                    <p class="required-note">
                        Tanda <span>*</span> Wajib diisi
                    </p>

                    <button type="submit" class="submit-button">
                        Lanjut ke Pembayaran
                    </button>

                </form>
            </section>

            <!-- RINGKASAN PESANAN -->
            <aside class="summary-card">

                <h2>Ringkasan Pesanan</h2>

                <div class="summary-service">
                    <img src="<?= e($gambar) ?>" alt="<?= e($layanan['nama_layanan']) ?>">

                    <div class="summary-service-info">
                        <span class="summary-artist">
                            @<?= e(str_replace(' ', '.', strtolower($layanan['nama_artist']))) ?>
                        </span>

                        <strong><?= e($layanan['nama_layanan']) ?></strong>

                        <small>
                            Estimasi pengerjaan:
                            <?= (int)$layanan['estimasi_hari'] ?> Hari
                        </small>
                    </div>
                </div>

                <div class="price-row">
                    <span>Biaya Komisi</span>
                    <strong><?= rupiah($hargaKomisi) ?></strong>
                </div>

                <?php if ($licenseContent): ?>
                    <div class="price-row">
                        <span>Commercial: Content (+10%)</span>
                        <strong><?= rupiah($biayaContent) ?></strong>
                    </div>
                <?php endif; ?>

                <?php if ($licenseMerch): ?>
                    <div class="price-row">
                        <span>Commercial: Merchandising (+20%)</span>
                        <strong><?= rupiah($biayaMerch) ?></strong>
                    </div>
                <?php endif; ?>

                <div class="price-row">
                    <span>Biaya Layanan</span>
                    <strong><?= rupiah($biayaLayanan) ?></strong>
                </div>

                <div class="summary-total">
                    <div>
                        <span>Total Pembayaran</span>
                        <small>Termasuk garansi revisi 2x</small>
                    </div>

                    <strong><?= rupiah($totalHarga) ?></strong>
                </div>

            </aside>

        </div>

    <?php endif; ?>

</main>

<script>
const inputFile = document.getElementById('referensi');
const fileName = document.getElementById('file-name');

if (inputFile) {
    inputFile.addEventListener('change', function () {
        if (this.files.length > 0) {
            const file = this.files[0];

            if (file.size > 25 * 1024 * 1024) {
                alert('Ukuran file maksimal 25MB.');
                this.value = '';
                fileName.textContent = '';
                return;
            }

            fileName.textContent = 'File dipilih: ' + file.name;
        } else {
            fileName.textContent = '';
        }
    });
}
</script>

</body>
</html>
