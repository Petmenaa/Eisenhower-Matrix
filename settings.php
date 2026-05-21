<?php
require_once "config.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION["user_id"];
$klaida = "";
$sekme = "";

// pasiima dabartinius nustatymus
$stmt = $pdo->prepare("SELECT urgent_days, important_score FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$settings = $stmt->fetch(PDO::FETCH_ASSOC);

$urgentDays = (int)($settings["urgent_days"] ?? 2);
$importantScore = (int)($settings["important_score"] ?? 6);

if ($urgentDays < 1) {
    $urgentDays = 2;
}

if ($importantScore < 1) {
    $importantScore = 6;
}

// nustato Eisenhower kategorija pagal vartotojo nustatymus
function determineQuadrant($deadline, $importance, $urgentDays, $importantScore) {
    $urgentLimit = date("Y-m-d", strtotime("+" . $urgentDays . " days"));

    $urgent = ($deadline <= $urgentLimit);
    $important = ((int)$importance >= (int)$importantScore);

    if ($important && $urgent) {
        return "Svarbu ir skubu";
    } elseif ($important && !$urgent) {
        return "Svarbu, bet neskubu";
    } elseif (!$important && $urgent) {
        return "Nesvarbu, bet skubu";
    } else {
        return "Nesvarbu ir neskubu";
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $newUrgentDays = (int)$_POST["urgent_days"];
    $newImportantScore = (int)$_POST["important_score"];

    if ($newUrgentDays < 1 || $newUrgentDays > 30) {
        $klaida = "Skubumo riba turi būti nuo 1 iki 30 dienų.";
    } elseif ($newImportantScore < 1 || $newImportantScore > 10) {
        $klaida = "Svarbos riba turi būti nuo 1 iki 10 balų.";
    } else {
        // issaugo naujus nustatymus
        $stmt = $pdo->prepare("UPDATE users SET urgent_days = ?, important_score = ? WHERE id = ?");
        $stmt->execute([$newUrgentDays, $newImportantScore, $user_id]);

        // perskaiciuoja visas vartotojo uzduotis pagal naujus nustatymus
        $stmt = $pdo->prepare("SELECT id, deadline, importance FROM tasks WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($tasks as $task) {
            $newQuadrant = determineQuadrant(
                $task["deadline"],
                $task["importance"],
                $newUrgentDays,
                $newImportantScore
            );

            $update = $pdo->prepare("UPDATE tasks SET quadrant = ? WHERE id = ? AND user_id = ?");
            $update->execute([$newQuadrant, $task["id"], $user_id]);
        }

        $urgentDays = $newUrgentDays;
        $importantScore = $newImportantScore;
        $sekme = "Nustatymai išsaugoti, o užduočių kategorijos perskaičiuotos.";
    }
}
?>

<!DOCTYPE html>
<html lang="lt">
<head>
    <meta charset="UTF-8">
    <title>Nustatymai</title>
    <link rel="stylesheet" href="style.css?v=500">
</head>
<body>

<div class="page">

    <div class="top-menu">
        <div class="brand">Eisenhower</div>
        <div>
            <a href="dashboard.php">Pagrindinis</a>
            <a href="tasks.php">Mano užduotys</a>
            <a href="add_task.php">Pridėti užduotį</a>
            <a href="settings.php">Nustatymai</a>
            <a href="logout.php">Atsijungti</a>
        </div>
    </div>

    <div class="page-header">
        <div>
            <h1>Nustatymai</h1>
            <p>Čia galite keisti, kaip sistema automatiškai priskiria užduotis Eisenhower matricos kategorijoms.</p>
        </div>

        <a href="dashboard.php" class="btn grey">Grįžti</a>
    </div>

    <div class="form-layout">

        <div class="form-card">
            <h2>Automatinio vertinimo nustatymai</h2>

            <?php if ($klaida): ?>
                <p class="error"><?php echo $klaida; ?></p>
            <?php endif; ?>

            <?php if ($sekme): ?>
                <p class="success"><?php echo $sekme; ?></p>
            <?php endif; ?>

            <form method="POST">
                <label>Kiek dienų iki termino laikyti užduotį skubia?</label>
                <input
                    type="number"
                    name="urgent_days"
                    min="1"
                    max="30"
                    value="<?php echo htmlspecialchars($urgentDays); ?>"
                    required
                >
                <small>
                    Pavyzdžiui, jei įrašyta 2, skubiomis bus laikomos užduotys,
                    kurių terminas yra šiandien, rytoj arba per artimiausias 2 dienas.
                </small>

                <label>Nuo kokio svarbos balo užduotį laikyti svarbia?</label>
                <input
                    type="number"
                    name="important_score"
                    min="1"
                    max="10"
                    value="<?php echo htmlspecialchars($importantScore); ?>"
                    required
                >
                <small>
                    Pavyzdžiui, jei įrašyta 6, užduotys su 6–10 balų bus laikomos svarbiomis,
                    o su 1–5 balais – mažiau svarbiomis.
                </small>

<p class="settings-note">
    Dabartinė logika: <strong>skubu jei liko <?php echo $urgentDays; ?> d. ir mažiau</strong>, 
    <strong>svarbu nuo <?php echo $importantScore; ?> balų</strong>.
    Pakeitus nustatymus, sistema perskaičiuos visas jūsų užduočių kategorijas.
</p>
                <div class="form-actions">
                    <button type="submit" class="btn">Išsaugoti nustatymus</button>
                    <a href="dashboard.php" class="btn grey">Atšaukti</a>
                </div>
            </form>
        </div>

        <div class="info-card">
            <h2>Kaip tai veikia?</h2>

            <p>
                Sistema naudoja du kriterijus: <strong>skubumą</strong> ir <strong>svarbos balą</strong>.
                Pagal jų kombinaciją užduotis automatiškai priskiriama vienai iš keturių Eisenhower matricos kategorijų.
            </p>

            <div class="rule-list">
                <div class="rule-red">
                    <strong>Svarbu ir skubu</strong>
                    <span>Svarbos balas pasiekia nustatytą ribą, o terminas patenka į skubumo ribą.</span>
                </div>

                <div class="rule-yellow">
                    <strong>Svarbu, bet neskubu</strong>
                    <span>Svarbos balas pasiekia nustatytą ribą, bet terminas nepatenka į skubumo ribą.</span>
                </div>

                <div class="rule-blue">
                    <strong>Nesvarbu, bet skubu</strong>
                    <span>Svarbos balas nepasiekia nustatytos ribos, bet terminas patenka į skubumo ribą.</span>
                </div>

                <div class="rule-green">
                    <strong>Nesvarbu ir neskubu</strong>
                    <span>Svarbos balas nepasiekia nustatytos ribos ir terminas nepatenka į skubumo ribą.</span>
                </div>
            </div>
        </div>

    </div>

</div>

</body>
</html>