<?php
require_once "config.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$klaida = "";
$user_id = $_SESSION["user_id"];

// pasiimami vartotojo nustatymai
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

// nustato Eisenhower kategoriją pagal vartotojo nustatymus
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

if (!isset($_GET["id"])) {
    header("Location: tasks.php");
    exit;
}

$id = (int)$_GET["id"];

$stmt = $pdo->prepare("SELECT * FROM tasks WHERE id = ? AND user_id = ?");
$stmt->execute([$id, $user_id]);
$task = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$task) {
    header("Location: tasks.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $title = trim($_POST["title"]);
    $description = trim($_POST["description"]);
    $deadline = $_POST["deadline"];
    $importance = (int)$_POST["importance"];
    $status = $_POST["status"];

    if (empty($title) || empty($deadline) || empty($importance) || empty($status)) {
        $klaida = "Užpildykite visus privalomus laukus.";
    } elseif ($importance < 1 || $importance > 10) {
        $klaida = "Svarbos balas turi būti nuo 1 iki 10.";
    } else {
        $quadrant = determineQuadrant($deadline, $importance, $urgentDays, $importantScore);

        if ($status === "atlikta") {
            $stmt = $pdo->prepare("
                UPDATE tasks
                SET title = ?, description = ?, deadline = ?, importance = ?, quadrant = ?, status = ?, completed_at = IFNULL(completed_at, NOW())
                WHERE id = ? AND user_id = ?
            ");
        } else {
            $stmt = $pdo->prepare("
                UPDATE tasks
                SET title = ?, description = ?, deadline = ?, importance = ?, quadrant = ?, status = ?, completed_at = NULL
                WHERE id = ? AND user_id = ?
            ");
        }

        $stmt->execute([
            $title,
            $description,
            $deadline,
            $importance,
            $quadrant,
            $status,
            $id,
            $user_id
        ]);

        header("Location: tasks.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="lt">
<head>
    <meta charset="UTF-8">
    <title>Redaguoti užduotį</title>
    <link rel="stylesheet" href="style.css?v=530">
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
            <h1>Redaguoti užduotį</h1>
            <p>Pakeitus terminą arba svarbos balą, kategorija bus perskaičiuota automatiškai.</p>
        </div>

        <a href="tasks.php" class="btn grey">Grįžti</a>
    </div>

    <div class="form-layout">

        <div class="form-card">
            <h2>Užduoties duomenys</h2>

            <?php if ($klaida): ?>
                <p class="error"><?php echo $klaida; ?></p>
            <?php endif; ?>

            <form method="POST">
                <label>Užduoties pavadinimas</label>
                <input type="text" name="title" value="<?php echo htmlspecialchars($task["title"]); ?>" required>

                <label>Aprašymas</label>
                <textarea name="description" rows="6"><?php echo htmlspecialchars($task["description"]); ?></textarea>

                <label>Terminas</label>
                <input type="date" name="deadline" value="<?php echo htmlspecialchars($task["deadline"]); ?>" required>

                <label>Svarbos balas nuo 1 iki 10</label>
                <input
                    type="number"
                    name="importance"
                    min="1"
                    max="10"
                    value="<?php echo htmlspecialchars($task["importance"]); ?>"
                    required
                >
                <small>
                    Pagal jūsų nustatymus užduotis laikoma svarbia nuo <?php echo $importantScore; ?> balų.
                </small>

                <label>Būsena</label>
                <select name="status" required>
                    <option value="aktyvi" <?php echo ($task["status"] === "aktyvi") ? "selected" : ""; ?>>Aktyvi</option>
                    <option value="atlikta" <?php echo ($task["status"] === "atlikta") ? "selected" : ""; ?>>Atlikta</option>
                </select>

                <p class="settings-note">
                    Dabartinė logika: <strong>skubu per <?php echo $urgentDays; ?> d.</strong>,
                    <strong>svarbu nuo <?php echo $importantScore; ?> balų</strong>.
                </p>

                <div class="form-actions">
                    <button type="submit" class="btn">Atnaujinti</button>
                    <a href="tasks.php" class="btn grey">Atšaukti</a>
                </div>
            </form>
        </div>

        <div class="info-card">
            <h2>Dabartinė kategorija</h2>

            <div class="current-quadrant">
                <strong><?php echo htmlspecialchars($task["quadrant"]); ?></strong>
            </div>

            <p>
                Kategorija nėra pasirenkama rankiniu būdu. Ji automatiškai nustatoma pagal užduoties
                terminą, svarbos balą ir jūsų pasirinktus nustatymus.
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