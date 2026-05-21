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

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $title = trim($_POST["title"]);
    $description = trim($_POST["description"]);
    $deadline = $_POST["deadline"];
    $importance = (int)$_POST["importance"];

    if (empty($title) || empty($deadline) || empty($importance)) {
        $klaida = "Užpildykite visus privalomus laukus.";
    } elseif ($importance < 1 || $importance > 10) {
        $klaida = "Svarbos balas turi būti nuo 1 iki 10.";
    } else {
        $quadrant = determineQuadrant($deadline, $importance, $urgentDays, $importantScore);

        $stmt = $pdo->prepare("
            INSERT INTO tasks (user_id, title, description, deadline, importance, quadrant, status) 
            VALUES (?, ?, ?, ?, ?, ?, 'aktyvi')
        ");

        $stmt->execute([
            $user_id,
            $title,
            $description,
            $deadline,
            $importance,
            $quadrant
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
    <title>Pridėti užduotį</title>
    <link rel="stylesheet" href="style.css?v=520">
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
            <h1>Nauja užduotis</h1>
            <p>Sukurkite užduotį, o sistema automatiškai priskirs ją Eisenhower matricos kategorijai.</p>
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
                <input type="text" name="title" placeholder="Pvz. Parengti baigiamojo darbo skyrių" required>

                <label>Aprašymas</label>
                <textarea name="description" placeholder="Trumpas užduoties aprašymas..." rows="6"></textarea>

                <label>Terminas</label>
                <input type="date" name="deadline" id="deadline" required>

                <label>Svarbos balas nuo 1 iki 10</label>
                <input type="number" name="importance" id="importance" min="1" max="10" placeholder="Pvz. 7" required>
                <small>
                    1 – mažiausia svarba, 10 – didžiausia svarba. 
                    Pagal jūsų nustatymus užduotis laikoma svarbia nuo <?php echo $importantScore; ?> balų.
                </small>

                <p class="settings-note">
                    Dabartinė logika: <strong>skubu per <?php echo $urgentDays; ?> d.</strong>, 
                    <strong>svarbu nuo <?php echo $importantScore; ?> balų</strong>.
                </p>

                <div id="livePreview" class="live-preview preview-empty">
                    <span>Automatinė kategorija</span>
                    <strong>Pasirinkite terminą ir svarbos balą</strong>
                    <p>Kategorija bus parodyta čia dar prieš išsaugant užduotį.</p>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn">Išsaugoti</button>
                    <a href="tasks.php" class="btn grey">Atšaukti</a>
                </div>
            </form>
        </div>

        <div class="info-card">
            <h2>Kaip veikia automatinis priskyrimas?</h2>

            <p>
                Sistema automatiškai nustato užduoties kategoriją pagal du kriterijus:
                <strong>terminą</strong> ir <strong>svarbos balą</strong>.
            </p>

            <p>
                Šiuo metu užduotis laikoma skubia, jei jos terminas patenka į 
                <strong><?php echo $urgentDays; ?> d.</strong> ribą, o svarbia – jei jos balas yra
                <strong><?php echo $importantScore; ?></strong> arba didesnis.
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

<script>
const deadlineInput = document.getElementById("deadline");
const importanceInput = document.getElementById("importance");
const livePreview = document.getElementById("livePreview");

const urgentDays = <?php echo (int)$urgentDays; ?>;
const importantScore = <?php echo (int)$importantScore; ?>;

function getUrgentLimitDate() {
    const limitDate = new Date();
    limitDate.setDate(limitDate.getDate() + urgentDays);
    return limitDate.toISOString().split("T")[0];
}

function updateLivePreview() {
    const deadline = deadlineInput.value;
    const importance = parseInt(importanceInput.value);

    livePreview.className = "live-preview";

    if (!deadline || !importance || importance < 1 || importance > 10) {
        livePreview.classList.add("preview-empty");
        livePreview.innerHTML = `
            <span>Automatinė kategorija</span>
            <strong>Pasirinkite terminą ir svarbos balą</strong>
            <p>Kategorija bus parodyta čia dar prieš išsaugant užduotį.</p>
        `;
        return;
    }

    const urgentLimit = getUrgentLimitDate();
    const urgent = deadline <= urgentLimit;
    const important = importance >= importantScore;

    let category = "";
    let explanation = "";
    let colorClass = "";

    if (important && urgent) {
        category = "Svarbu ir skubu";
        explanation = "Svarbos balas pasiekia jūsų nustatytą ribą, o terminas patenka į skubumo ribą.";
        colorClass = "preview-red";
    } else if (important && !urgent) {
        category = "Svarbu, bet neskubu";
        explanation = "Svarbos balas pasiekia jūsų nustatytą ribą, tačiau terminas nepatenka į skubumo ribą.";
        colorClass = "preview-yellow";
    } else if (!important && urgent) {
        category = "Nesvarbu, bet skubu";
        explanation = "Svarbos balas nepasiekia jūsų nustatytos ribos, tačiau terminas patenka į skubumo ribą.";
        colorClass = "preview-blue";
    } else {
        category = "Nesvarbu ir neskubu";
        explanation = "Svarbos balas nepasiekia jūsų nustatytos ribos ir terminas nepatenka į skubumo ribą.";
        colorClass = "preview-green";
    }

    livePreview.classList.add(colorClass);
    livePreview.innerHTML = `
        <span>Automatinė kategorija</span>
        <strong>${category}</strong>
        <p>${explanation}</p>
    `;
}

deadlineInput.addEventListener("change", updateLivePreview);
importanceInput.addEventListener("input", updateLivePreview);
</script>

</body>
</html>