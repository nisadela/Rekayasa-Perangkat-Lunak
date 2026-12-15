
<?php
session_start();
require_once "../config/koneksi.php";

$pesan = "";
$tipe_pesan = "";

$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($email === "" || $password === "") {

        $pesan = "Email dan password wajib diisi!";
        $tipe_pesan = "error";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $pesan = "Format email tidak valid!";
        $tipe_pesan = "error";

    } else {

        // Cari akun berdasarkan email
        $stmt = mysqli_prepare(
            $conn,
            "SELECT id_user, nama, email, password, role, status
             FROM users
             WHERE email = ?
             LIMIT 1"
        );

        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);

        mysqli_stmt_close($stmt);

        if (!$user || !password_verify($password, $user["password"])) {

            $pesan = "Email atau password salah!";
            $tipe_pesan = "error";

        } elseif ($user["status"] !== "active") {

            $pesan = "Akun Anda sedang tidak aktif!";
            $tipe_pesan = "error";

        } else {

            // Membuat session login
            session_regenerate_id(true);

            $_SESSION["login"] = true;
            $_SESSION["id_user"] = $user["id_user"];
            $_SESSION["nama"] = $user["nama"];
            $_SESSION["email"] = $user["email"];
            $_SESSION["role"] = $user["role"];

            // Arahkan berdasarkan role
            if ($user["role"] === "customer") {

                header("Location: ../customer/index.php");
                exit;

            } elseif ($user["role"] === "artist") {

                header("Location: ../artist/index.php");
                exit;

            } elseif ($user["role"] === "admin") {

                header("Location: ../admin/index.php");
                exit;

            } else {

                session_destroy();

                $pesan = "Role akun tidak dikenali!";
                $tipe_pesan = "error";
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

    <title>Login - KRYA</title>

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
            padding: 25px 15px;
        }

        .container {
            width: 100%;
            max-width: 420px;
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
            margin-bottom: 28px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            font-size: 13px;
            font-weight: bold;
            margin-bottom: 8px;
            color: #393047;
        }

        input {
            width: 100%;
            padding: 13px;
            border: 1px solid #e5dced;
            border-radius: 9px;
            outline: none;
            font-size: 13px;
        }

        input:focus {
            border-color: #7040d8;
        }

        .options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 22px;
            font-size: 12px;
        }

        .remember {
            display: flex;
            align-items: center;
            gap: 6px;
            font-weight: normal;
            margin: 0;
        }

        .remember input {
            width: auto;
        }

        a {
            color: #7040d8;
            text-decoration: none;
            font-weight: bold;
        }

        .btn-login {
            width: 100%;
            padding: 13px;
            border: none;
            border-radius: 9px;
            background: #7040d8;
            color: white;
            font-weight: bold;
            cursor: pointer;
        }

        .btn-login:hover {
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

        .register-link {
            text-align: center;
            margin-top: 25px;
            font-size: 13px;
            color: #777;
        }

    </style>
</head>

<body>

    <div class="container">

        <div class="logo">
        <img src="../assets/images/logo-krya.png" alt="KRYA">
</div>

        <h2>Selamat Datang Kembali</h2>

        <p class="subtitle">
            Masuk ke akun KRYA dan wujudkan ide kreatif Anda.
        </p>

        <?php if ($pesan !== ""): ?>

            <div class="pesan <?= $tipe_pesan ?>">
                <?= htmlspecialchars($pesan) ?>
            </div>

        <?php endif; ?>

        <form method="POST" action="">

            <div class="form-group">

                <label>Email</label>

                <input
                    type="email"
                    name="email"
                    placeholder="nama@gmail.com"
                    value="<?= htmlspecialchars($email) ?>"
                    required
                >

            </div>

            <div class="form-group">

                <label>Kata Sandi</label>

                <input
                    type="password"
                    name="password"
                    placeholder="Masukkan kata sandi"
                    required
                >

            </div>

            <div class="options">

                <label class="remember">
                    <input type="checkbox" name="remember">
                    Ingat Saya
                </label>

                <a href="#" onclick="return false;">
                    Lupa Kata Sandi?
                </a>

            </div>

            <button type="submit" class="btn-login">
                MASUK KE KRYA
            </button>

        </form>

        <div class="register-link">

            Belum memiliki akun KRYA?

            <a href="register.php">Daftar sekarang</a>

        </div>

    </div>

</body>
</html>
