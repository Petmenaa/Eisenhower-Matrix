<?php
require_once "config.php";

$klaida = "";
$sekme = "";

// tikrina ar forma issiusta
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"]);
    $email = trim($_POST["email"]);
    $password = trim($_POST["password"]);
    $confirm_password = trim($_POST["confirm_password"]);

    // tikrina ar visi laukai uzpildyti
    if (empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
        $klaida = "užpildykite visus laukus";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $klaida = "neteisingas el. pašto formatas";
    } elseif ($password !== $confirm_password) {
        $klaida = "slaptažodžai nesutampa";
    } elseif (strlen($password) < 6) {
        $klaida = "slaptažodis turi buti bent 6 simbolių";
    } else {
        // tikrina ar toks el. pastas jau egzistuoja
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            $klaida = "Toks el. paštas jau užregistruotas";
        } else {
            // užkoduoja slaptažodį
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // išsaugo nauja vartotoją
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
            $stmt->execute([$username, $email, $hashed_password]);

            $sekme = "Registracija sekminga, dabar galite prisijungti";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="lt">
<head>
    <meta charset="UTF-8">
    <title>Registracija</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container small">
        <h2>Registracija</h2>

        <?php if ($klaida): ?>
            <p class="error"><?php echo $klaida; ?></p>
        <?php endif; ?>

        <?php if ($sekme): ?>
            <p class="success"><?php echo $sekme; ?></p>
        <?php endif; ?>

        <form method="POST">
            <input type="text" name="username" placeholder="Vartotojo vardas" required>
            <input type="email" name="email" placeholder="El. paštas" required>
            <input type="password" name="password" placeholder="Slaptažodis" required>
            <input type="password" name="confirm_password" placeholder="Pakartokite slaptažodį" required>
            <button type="submit" class="btn">Registruotis</button>
        </form>

        <p><a href="login.php">Jau turite paskyrą? Prisijunkite</a></p>
        <p><a href="index.php">Grižti į pradzią</a></p>
    </div>
</body>
</html>