<?php
require_once "config.php";

// jei vartotojas jau prisijunges, nukreipia i dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="lt">
<head>
    <meta charset="UTF-8">
    <title>Eisenhower irankis</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h1>Užduočių prioritetizavimo sistema</h1>
        <p>Naudojanti Eisenhower matricą</p>

        <div class="actions">
            <a href="register.php" class="btn">Registracija</a>
            <a href="login.php" class="btn">Prisijungimas</a>
        </div>
    </div>
</body>
</html>