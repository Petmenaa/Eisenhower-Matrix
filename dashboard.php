<?php
require_once "config.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION["user_id"];

$statusFilter = $_GET["status"] ?? "visos";
$periodFilter = $_GET["period"] ?? "visi";
$customFrom = $_GET["from"] ?? "";
$customTo = $_GET["to"] ?? "";

$statusCondition = "";
$periodCondition = "";

// būsenos filtras
if ($statusFilter === "aktyvios") {
    $statusCondition = " AND status = 'aktyvi'";
} elseif ($statusFilter === "atliktos") {
    $statusCondition = " AND status = 'atlikta'";
} elseif ($statusFilter === "paveluotos") {
    $statusCondition = " AND status = 'aktyvi' AND deadline < CURDATE()";
}

// laikotarpio filtras
if ($periodFilter === "si_savaite") {
    $periodCondition = " AND YEARWEEK(deadline, 1) = YEARWEEK(CURDATE(), 1)";
} elseif ($periodFilter === "kita_savaite") {
    $periodCondition = " AND YEARWEEK(deadline, 1) = YEARWEEK(DATE_ADD(CURDATE(), INTERVAL 1 WEEK), 1)";
} elseif ($periodFilter === "sis_menuo") {
    $periodCondition = " AND YEAR(deadline) = YEAR(CURDATE()) AND MONTH(deadline) = MONTH(CURDATE())";
} elseif ($periodFilter === "praejes_menuo") {
    $periodCondition = " AND YEAR(deadline) = YEAR(DATE_SUB(CURDATE(), INTERVAL 1 MONTH)) 
                         AND MONTH(deadline) = MONTH(DATE_SUB(CURDATE(), INTERVAL 1 MONTH))";
} elseif ($periodFilter === "kitas_menuo") {
    $periodCondition = " AND YEAR(deadline) = YEAR(DATE_ADD(CURDATE(), INTERVAL 1 MONTH)) 
                         AND MONTH(deadline) = MONTH(DATE_ADD(CURDATE(), INTERVAL 1 MONTH))";
} elseif ($periodFilter === "custom") {
    if (!empty($customFrom) && !empty($customTo)) {
        $periodCondition = " AND deadline BETWEEN " . $pdo->quote($customFrom) . " AND " . $pdo->quote($customTo);
    } elseif (!empty($customFrom)) {
        $periodCondition = " AND deadline >= " . $pdo->quote($customFrom);
    } elseif (!empty($customTo)) {
        $periodCondition = " AND deadline <= " . $pdo->quote($customTo);
    }
}

$mainCondition = $statusCondition . $periodCondition;

// kiek užduočių rodoma pagal pasirinktą būseną ir laikotarpį
$stmt = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE user_id = ? $mainCondition");
$stmt->execute([$user_id]);
$totalFiltered = $stmt->fetchColumn();

// aktyvios pagal laikotarpį
$stmt = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE user_id = ? AND status = 'aktyvi' $periodCondition");
$stmt->execute([$user_id]);
$active = $stmt->fetchColumn();

// atliktos pagal laikotarpį
$stmt = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE user_id = ? AND status = 'atlikta' $periodCondition");
$stmt->execute([$user_id]);
$done = $stmt->fetchColumn();

// pavėluotos pagal laikotarpį
$stmt = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE user_id = ? AND status = 'aktyvi' AND deadline < CURDATE() $periodCondition");
$stmt->execute([$user_id]);
$overdue = $stmt->fetchColumn();

// Eisenhower kategorijos pagal pasirinktus filtrus
$stmt = $pdo->prepare("
    SELECT quadrant, COUNT(*) as total
    FROM tasks
    WHERE user_id = ? $mainCondition
    GROUP BY quadrant
");
$stmt->execute([$user_id]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$quadrantStats = [
    "Svarbu ir skubu" => 0,
    "Svarbu, bet neskubu" => 0,
    "Nesvarbu, bet skubu" => 0,
    "Nesvarbu ir neskubu" => 0
];

foreach ($rows as $row) {
    if (isset($quadrantStats[$row["quadrant"]])) {
        $quadrantStats[$row["quadrant"]] = $row["total"];
    }
}

// progresas skaičiuojamas tik kai pasirinkta "visos"
$progressTotal = $active + $done;
$percentDone = 0;

if ($progressTotal > 0) {
    $percentDone = round(($done / $progressTotal) * 100);
}

// šiandienos aktyvios užduotys
$stmt = $pdo->prepare("
    SELECT * FROM tasks
    WHERE user_id = ?
    AND status = 'aktyvi'
    AND deadline = CURDATE()
    ORDER BY created_at DESC
    LIMIT 5
");
$stmt->execute([$user_id]);
$todayTasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

function activeStatus($current, $value) {
    return $current === $value ? "active" : "";
}

function selectedPeriod($current, $value) {
    return $current === $value ? "selected" : "";
}

function buildStatusLink($status, $period, $from, $to) {
    $url = "?status=" . urlencode($status) . "&period=" . urlencode($period);

    if ($period === "custom") {
        $url .= "&from=" . urlencode($from) . "&to=" . urlencode($to);
    }

    return $url;
}

function quadrantColorClass($quadrant) {
    if ($quadrant === "Svarbu ir skubu") return "today-red";
    if ($quadrant === "Svarbu, bet neskubu") return "today-yellow";
    if ($quadrant === "Nesvarbu, bet skubu") return "today-blue";
    return "today-green";
}
?>

<!DOCTYPE html>
<html lang="lt">
<head>
    <meta charset="UTF-8">
    <title>Pagrindinis</title>
    <link rel="stylesheet" href="style.css?v=450">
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
            <h1>Pagrindinis puslapis</h1>
            <p>Sveiki, <strong><?php echo htmlspecialchars($_SESSION["username"]); ?></strong></p>
        </div>

        <a href="add_task.php" class="btn">+ Pridėti užduotį</a>
    </div>

    <div class="dashboard-filters">

        <div>
            <p class="filter-title">Užduočių būsena</p>

            <div class="filter-buttons">
                <a href="<?php echo buildStatusLink('visos', $periodFilter, $customFrom, $customTo); ?>"
                   class="filter-btn <?php echo activeStatus($statusFilter, 'visos'); ?>">
                    Visos
                </a>

                <a href="<?php echo buildStatusLink('aktyvios', $periodFilter, $customFrom, $customTo); ?>"
                   class="filter-btn <?php echo activeStatus($statusFilter, 'aktyvios'); ?>">
                    Aktyvios
                </a>

                <a href="<?php echo buildStatusLink('atliktos', $periodFilter, $customFrom, $customTo); ?>"
                   class="filter-btn <?php echo activeStatus($statusFilter, 'atliktos'); ?>">
                    Atliktos
                </a>

                <a href="<?php echo buildStatusLink('paveluotos', $periodFilter, $customFrom, $customTo); ?>"
                   class="filter-btn danger-filter <?php echo activeStatus($statusFilter, 'paveluotos'); ?>">
                    Pavėluotos
                </a>
            </div>
        </div>

        <form method="GET" class="period-form">
            <input type="hidden" name="status" value="<?php echo htmlspecialchars($statusFilter); ?>">

            <div class="period-filter">
                <p class="filter-title">Laikotarpis</p>

                <select name="period" onchange="this.form.submit()">
                    <option value="visi" <?php echo selectedPeriod($periodFilter, "visi"); ?>>Visas laikotarpis</option>
                    <option value="si_savaite" <?php echo selectedPeriod($periodFilter, "si_savaite"); ?>>Ši savaitė</option>
                    <option value="kita_savaite" <?php echo selectedPeriod($periodFilter, "kita_savaite"); ?>>Kita savaitė</option>
                    <option value="sis_menuo" <?php echo selectedPeriod($periodFilter, "sis_menuo"); ?>>Šis mėnuo</option>
                    <option value="praejes_menuo" <?php echo selectedPeriod($periodFilter, "praejes_menuo"); ?>>Praėjęs mėnuo</option>
                    <option value="kitas_menuo" <?php echo selectedPeriod($periodFilter, "kitas_menuo"); ?>>Kitas mėnuo</option>
                    <option value="custom" <?php echo selectedPeriod($periodFilter, "custom"); ?>>Pasirinktas laikotarpis</option>
                </select>
            </div>

            <?php if ($periodFilter === "custom"): ?>
                <div class="custom-dates">
                    <input type="date" name="from" value="<?php echo htmlspecialchars($customFrom); ?>">
                    <input type="date" name="to" value="<?php echo htmlspecialchars($customTo); ?>">
                    <button type="submit" class="btn small-btn">Taikyti</button>
                </div>
            <?php endif; ?>
        </form>

    </div>

    <div class="stats-grid <?php echo ($statusFilter !== 'visos') ? 'single-stat-grid' : ''; ?>">

        <?php if ($statusFilter === "visos"): ?>
            <div class="stat-card">
                <span>Rodoma pagal filtrus</span>
                <strong><?php echo $totalFiltered; ?></strong>
            </div>

            <div class="stat-card active-stat">
                <span>Aktyvios</span>
                <strong><?php echo $active; ?></strong>
            </div>

            <div class="stat-card done-stat">
                <span>Atliktos</span>
                <strong><?php echo $done; ?></strong>
            </div>

            <div class="stat-card danger-stat">
                <span>Pavėluotos</span>
                <strong><?php echo $overdue; ?></strong>
            </div>
        <?php endif; ?>

        <?php if ($statusFilter === "aktyvios"): ?>
            <div class="stat-card active-stat">
                <span>Aktyvios užduotys pagal filtrą</span>
                <strong><?php echo $totalFiltered; ?></strong>
            </div>
        <?php endif; ?>

        <?php if ($statusFilter === "atliktos"): ?>
            <div class="stat-card done-stat">
                <span>Atliktos užduotys pagal filtrą</span>
                <strong><?php echo $totalFiltered; ?></strong>
            </div>
        <?php endif; ?>

        <?php if ($statusFilter === "paveluotos"): ?>
            <div class="stat-card danger-stat">
                <span>Pavėluotos užduotys pagal filtrą</span>
                <strong><?php echo $totalFiltered; ?></strong>
            </div>
        <?php endif; ?>

    </div>

    <?php if ($statusFilter === "visos"): ?>
        <div class="dashboard-block progress-card">
            <h2>Atlikimo progresas</h2>

            <div class="progress-line">
                <div style="width: <?php echo $percentDone; ?>%;"></div>
            </div>

            <p>Atlikta: <strong><?php echo $percentDone; ?>%</strong></p>
        </div>
    <?php endif; ?>

    <div class="dashboard-block">
        <h2>Užduotys pagal Eisenhower kategorijas</h2>

        <div class="quad-stats">
            <div class="quad-stat red-box">
                <h3>Svarbu ir skubu</h3>
                <strong><?php echo $quadrantStats["Svarbu ir skubu"]; ?></strong>
            </div>

            <div class="quad-stat yellow-box">
                <h3>Svarbu, bet neskubu</h3>
                <strong><?php echo $quadrantStats["Svarbu, bet neskubu"]; ?></strong>
            </div>

            <div class="quad-stat blue-box">
                <h3>Nesvarbu, bet skubu</h3>
                <strong><?php echo $quadrantStats["Nesvarbu, bet skubu"]; ?></strong>
            </div>

            <div class="quad-stat green-box">
                <h3>Nesvarbu ir neskubu</h3>
                <strong><?php echo $quadrantStats["Nesvarbu ir neskubu"]; ?></strong>
            </div>
        </div>
    </div>

    <div class="dashboard-block">
        <h2>Šiandienos aktyvios užduotys</h2>

        <?php if (count($todayTasks) === 0): ?>
            <p class="empty">Šiandien aktyvių užduočių nėra.</p>
        <?php else: ?>
            <div class="today-list">
                <?php foreach ($todayTasks as $task): ?>
                    <div class="today-item <?php echo quadrantColorClass($task["quadrant"]); ?>">
                        <div>
                            <strong><?php echo htmlspecialchars($task["title"]); ?></strong>
                            <small><?php echo htmlspecialchars($task["quadrant"]); ?></small>
                        </div>

                        <a href="edit_task.php?id=<?php echo $task["id"]; ?>">Peržiūrėti</a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

</div>

</body>
</html>