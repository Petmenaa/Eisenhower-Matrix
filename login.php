<?php
require_once "config.php";

$klaida = "";

// tikrina ar forma išsiųsta
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"]);
    $password = trim($_POST["password"]);

    // tikrina ar visi laukai užpildyti
    if (empty($email) || empty($password)) {
        $klaida = "Užpildykite visus laukus";
    } else {
        // ieško vartotojo pagal el. paštą
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // tikrina slaptažodį
        if ($user && password_verify($password, $user["password"])) {
            $_SESSION["user_id"] = $user["id"];
            $_SESSION["username"] = $user["username"];
            $_SESSION["email"] = $user["email"];

            header("Location: dashboard.php");
            exit;
        } else {
            $klaida = "Neteisingi prisijungimo duomenys";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="lt">
<head>
    <meta charset="UTF-8">
    <title>Prisijungimas</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container small">
        <h2>Prisijungimas</h2>

        <?php if ($klaida): ?>
            <p class="error"><?php echo $klaida; ?></p>
        <?php endif; ?>

        <form method="POST">
            <input type="email" name="email" placeholder="El. paštas" required>
            <input type="password" name="password" placeholder="Slaptažodis" required>
            <button type="submit" class="btn">Prisijungti</button>
        </form>

        <p><a href="register.php">Neturite paskyros? Registruokites</a></p>
        <p><a href="index.php">Grižti į pradžią</a></p>
    </div>
</body>
</html>