
<?php
session_start();

if (
    !isset($_SESSION["login"]) ||
    $_SESSION["role"] !== "artist"
) {
    header("Location: ../auth/login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Artist - KRYA</title>
</head>
<body>

    <h1>Selamat Datang di KRYA Artist!</h1>

    <h2>Halo, <?= htmlspecialchars($_SESSION["nama"]) ?>!</h2>

    <p>Ini adalah Dashboard Artist.</p>

    <a href="../auth/logout.php">Logout</a>

</body>
</html>
