
<?php
session_start();

if (
    !isset($_SESSION["login"]) ||
    $_SESSION["role"] !== "admin"
) {
    header("Location: ../auth/login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Admin - KRYA</title>
</head>
<body>

    <h1>Dashboard Admin KRYA</h1>

    <h2>Halo, <?= htmlspecialchars($_SESSION["nama"]) ?>!</h2>

    <p>Ini adalah Dashboard Admin.</p>

    <a href="../auth/logout.php">Logout</a>

</body>
</html>
