
<?php
session_start();
require_once "../config/koneksi.php";

$pesan = "";
$tipe_pesan = "";

$nama = "";
$email = "";
$role = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Mengambil data dari form
    $nama = trim($_POST["nama"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $role = $_POST["role"] ?? "";
    $password = $_POST["password"] ?? "";
    $konfirmasi = $_POST["konfirmasi"] ?? "";

    // Validasi input
    if (
        $nama === "" ||
        $email === "" ||
        $role === "" ||
        $password === "" ||
        $konfirmasi === ""
    ) {
        $pesan = "Semua kolom wajib diisi!";
        $tipe_pesan = "error";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $pesan = "Format email tidak valid!";
        $tipe_pesan = "error";

    } elseif (!in_array($role, ["customer", "artist"], true)) {

        $pesan = "Pilihan role tidak valid!";
        $tipe_pesan = "error";

    } elseif (strlen($password) < 8) {

        $pesan = "Password minimal 8 karakter!";
        $tipe_pesan = "error";

    } elseif ($password !== $konfirmasi) {

        $pesan = "Konfirmasi password tidak cocok!";
        $tipe_pesan = "error";

    } else {

        try {

            // Cek email sudah terdaftar atau belum
            $cek = mysqli_prepare(
                $conn,
                "SELECT id_user FROM users WHERE email = ?"
            );

            mysqli_stmt_bind_param($cek, "s", $email);
            mysqli_stmt_execute($cek);
            mysqli_stmt_store_result($cek);

            $email_ada = mysqli_stmt_num_rows($cek) > 0;

            mysqli_stmt_close($cek);

            if ($email_ada) {

                $pesan = "Email sudah terdaftar!";
                $tipe_pesan = "error";

            } else {

                // Enkripsi password
                $password_hash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                // Memulai transaksi database
                mysqli_begin_transaction($conn);

                // Simpan akun ke tabel users
                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO users
                    (nama, email, password, role)
                    VALUES (?, ?, ?, ?)"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    "ssss",
                    $nama,
                    $email,
                    $password_hash,
                    $role
                );

                mysqli_stmt_execute($stmt);

                // Mengambil ID user yang baru dibuat
                $id_user = mysqli_insert_id($conn);

                mysqli_stmt_close($stmt);

                // Simpan profil berdasarkan pilihan role
                if ($role === "customer") {

                    $stmt2 = mysqli_prepare(
                        $conn,
                        "INSERT INTO customers (id_user)
                         VALUES (?)"
                    );

                } else {

                    $stmt2 = mysqli_prepare(
                        $conn,
                        "INSERT INTO artists (id_user)
                         VALUES (?)"
                    );

                }

                mysqli_stmt_bind_param(
                    $stmt2,
                    "i",
                    $id_user
                );

                mysqli_stmt_execute($stmt2);
                mysqli_stmt_close($stmt2);

                // Menyelesaikan transaksi
                mysqli_commit($conn);

                $pesan = "Registrasi berhasil! Silakan login.";
                $tipe_pesan = "success";

                // Kosongkan form
                $nama = "";
                $email = "";
                $role = "";

            }

        } catch (Throwable $e) {

            // Batalkan transaksi jika terjadi kesalahan
            mysqli_rollback($conn);

            $pesan = "Registrasi gagal. Silakan coba kembali.";
            $tipe_pesan = "error";

        }

    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Daftar Akun - KRYA</title>

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            min-height: 100vh;
            background: #fff7ff;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 30px 15px;
        }

        .container {
            width: 100%;
            max-width: 430px;
            background: white;
            padding: 35px;
            border-radius: 18px;
            box-shadow: 0 8px 30px rgba(100, 50, 150, 0.12);
        }

        .logo img {
            width: 120px;
            height: auto;
            object-fit: contain;
            display: block;
            margin-bottom: 25px;
        }

        h2 {
            text-align: center;
            color: #29213a;
            margin-bottom: 8px;
        }

        .subtitle {
            text-align: center;
            color: #888;
            font-size: 13px;
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 17px;
        }

        label {
            display: block;
            font-size: 13px;
            font-weight: bold;
            margin-bottom: 8px;
            color: #393047;
        }

        input, select {
            width: 100%;
            padding: 12px;
            border: 1px solid #e5dced;
            border-radius: 9px;
            outline: none;
            font-size: 13px;
            background: white;
        }

        input:focus, select:focus {
            border-color: #7040d8;
        }

        .btn-register {
            width: 100%;
            padding: 13px;
            border: none;
            border-radius: 9px;
            background: #7040d8;
            color: white;
            font-weight: bold;
            cursor: pointer;
            margin-top: 8px;
        }

        .btn-register:hover {
            background: #5b30b9;
        }

        .pesan {
            padding: 12px;
            border-radius: 8px;
            font-size: 13px;
            margin-bottom: 18px;
            text-align: center;
        }

        .success {
            background: #e5f8ed;
            color: #187743;
        }

        .error {
            background: #ffe8e8;
            color: #b42323;
        }

        .login-link {
            text-align: center;
            margin-top: 22px;
            font-size: 13px;
            color: #777;
        }

        a {
            color: #7040d8;
            text-decoration: none;
            font-weight: bold;
        }

    </style>

</head>

<body>

    <div class="container">

        <div class="logo">
    <img src="../assets/images/logo-krya.png" alt="KRYA">
</div>

        <h2>Daftar Akun Baru</h2>

        <p class="subtitle">
            Bergabung dan mulai berkarya bersama KRYA!
        </p>

        <?php if ($pesan !== ""): ?>

            <div class="pesan <?= $tipe_pesan ?>">
                <?= htmlspecialchars($pesan) ?>
            </div>

        <?php endif; ?>

        <form method="POST" action="">

            <div class="form-group">

                <label>Nama Lengkap</label>

                <input
                    type="text"
                    name="nama"
                    placeholder="Masukkan nama lengkap"
                    value="<?= htmlspecialchars($nama) ?>"
                    required
                >

            </div>

            <div class="form-group">

                <label>Daftar Sebagai</label>

                <select name="role" required>

                    <option value="">-- Pilih Role --</option>

                    <option
                        value="customer"
                        <?= $role === "customer" ? "selected" : "" ?>
                    >
                        Customer
                    </option>

                    <option
                        value="artist"
                        <?= $role === "artist" ? "selected" : "" ?>
                    >
                        Artist
                    </option>

                </select>

            </div>

            <div class="form-group">

                <label>Email</label>

                <input
                    type="email"
                    name="email"
                    placeholder="Masukkan email"
                    value="<?= htmlspecialchars($email) ?>"
                    required
                >

            </div>

            <div class="form-group">

                <label>Password</label>

                <input
                    type="password"
                    name="password"
                    placeholder="Minimal 8 karakter"
                    minlength="8"
                    required
                >

            </div>

            <div class="form-group">

                <label>Konfirmasi Password</label>

                <input
                    type="password"
                    name="konfirmasi"
                    placeholder="Masukkan ulang password"
                    minlength="8"
                    required
                >

            </div>

            <button type="submit" class="btn-register">
                DAFTAR SEKARANG
            </button>

        </form>

        <div class="login-link">

            Sudah punya akun?

            <a href="login.php">Login di sini</a>

        </div>

    </div>

</body>

</html>
