<?php
require_once "config.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$search = $_GET["search"] ?? "";
$statusFilter = $_GET["status"] ?? "visos";
$periodFilter = $_GET["period"] ?? "visi";
$customFrom = $_GET["from"] ?? "";
$customTo = $_GET["to"] ?? "";

$query = "SELECT * FROM tasks WHERE user_id = ?";
$params = [$_SESSION["user_id"]];

if (!empty($search)) {
    $query .= " AND title LIKE ?";
    $params[] = "%$search%";
}

if ($statusFilter === "aktyvios") {
    $query .= " AND status = 'aktyvi'";
} elseif ($statusFilter === "atliktos") {
    $query .= " AND status = 'atlikta'";
} elseif ($statusFilter === "paveluotos") {
    $query .= " AND status = 'aktyvi' AND deadline < CURDATE()";
}

if ($periodFilter === "si_savaite") {
    $query .= " AND YEARWEEK(deadline, 1) = YEARWEEK(CURDATE(), 1)";
} elseif ($periodFilter === "kita_savaite") {
    $query .= " AND YEARWEEK(deadline, 1) = YEARWEEK(DATE_ADD(CURDATE(), INTERVAL 1 WEEK), 1)";
} elseif ($periodFilter === "sis_menuo") {
    $query .= " AND YEAR(deadline) = YEAR(CURDATE()) AND MONTH(deadline) = MONTH(CURDATE())";
} elseif ($periodFilter === "praejes_menuo") {
    $query .= " AND YEAR(deadline) = YEAR(DATE_SUB(CURDATE(), INTERVAL 1 MONTH)) 
                AND MONTH(deadline) = MONTH(DATE_SUB(CURDATE(), INTERVAL 1 MONTH))";
} elseif ($periodFilter === "kitas_menuo") {
    $query .= " AND YEAR(deadline) = YEAR(DATE_ADD(CURDATE(), INTERVAL 1 MONTH)) 
                AND MONTH(deadline) = MONTH(DATE_ADD(CURDATE(), INTERVAL 1 MONTH))";
} elseif ($periodFilter === "custom") {
    if (!empty($customFrom) && !empty($customTo)) {
        $query .= " AND deadline BETWEEN ? AND ?";
        $params[] = $customFrom;
        $params[] = $customTo;
    } elseif (!empty($customFrom)) {
        $query .= " AND deadline >= ?";
        $params[] = $customFrom;
    } elseif (!empty($customTo)) {
        $query .= " AND deadline <= ?";
        $params[] = $customTo;
    }
}

$query .= " ORDER BY deadline ASC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

$quadrants = [
    "Svarbu ir skubu" => [],
    "Svarbu, bet neskubu" => [],
    "Nesvarbu, bet skubu" => [],
    "Nesvarbu ir neskubu" => []
];

foreach ($tasks as $task) {
    if (isset($quadrants[$task["quadrant"]])) {
        $quadrants[$task["quadrant"]][] = $task;
    }
}

function quadrantClass($name) {
    if ($name === "Svarbu ir skubu") return "red-box";
    if ($name === "Svarbu, bet neskubu") return "yellow-box";
    if ($name === "Nesvarbu, bet skubu") return "blue-box";
    return "green-box";
}

function activeStatus($current, $value) {
    return $current === $value ? "active" : "";
}

function selectedPeriod($current, $value) {
    return $current === $value ? "selected" : "";
}

function statusText($status) {
    return $status === "aktyvi" ? "Aktyvi" : "Atlikta";
}

function isOverdue($task) {
    return $task["status"] === "aktyvi" && $task["deadline"] < date("Y-m-d");
}

function isDone($task) {
    return $task["status"] === "atlikta";
}

function taskMainClass($task) {
    $class = "";

    if (isOverdue($task)) {
        $class .= " overdue-task";
    }

    if (isDone($task)) {
        $class .= " done-task";
    }

    return $class;
}

function taskRowClass($task) {
    $class = "";

    if (isOverdue($task)) {
        $class .= " overdue-row";
    }

    if (isDone($task)) {
        $class .= " done-row";
    }

    return $class;
}

function buildStatusLink($status, $search, $period, $from, $to) {
    $url = "?status=" . urlencode($status)
        . "&period=" . urlencode($period)
        . "&search=" . urlencode($search);

    if ($period === "custom") {
        $url .= "&from=" . urlencode($from) . "&to=" . urlencode($to);
    }

    return $url;
}
?>

<!DOCTYPE html>
<html lang="lt">
<head>
    <meta charset="UTF-8">
    <title>Mano užduotys</title>
    <link rel="stylesheet" href="style.css?v=560">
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
            <h1>Mano užduotys</h1>
            <p>Sveiki, <strong><?php echo htmlspecialchars($_SESSION["username"]); ?></strong></p>
        </div>

        <a href="add_task.php" class="btn">+ Pridėti užduotį</a>
    </div>

    <div class="task-filter-panel">

        <div>
            <p class="filter-title">Užduočių būsena</p>

            <div class="filter-buttons">
                <a href="<?php echo buildStatusLink('visos', $search, $periodFilter, $customFrom, $customTo); ?>"
                   class="filter-btn <?php echo activeStatus($statusFilter, 'visos'); ?>">
                    Visos
                </a>

                <a href="<?php echo buildStatusLink('aktyvios', $search, $periodFilter, $customFrom, $customTo); ?>"
                   class="filter-btn <?php echo activeStatus($statusFilter, 'aktyvios'); ?>">
                    Aktyvios
                </a>

                <a href="<?php echo buildStatusLink('atliktos', $search, $periodFilter, $customFrom, $customTo); ?>"
                   class="filter-btn <?php echo activeStatus($statusFilter, 'atliktos'); ?>">
                    Atliktos
                </a>

                <a href="<?php echo buildStatusLink('paveluotos', $search, $periodFilter, $customFrom, $customTo); ?>"
                   class="filter-btn danger-filter <?php echo activeStatus($statusFilter, 'paveluotos'); ?>">
                    Pavėluotos
                </a>
            </div>
        </div>

        <form method="GET" class="task-search-form">
            <input type="hidden" name="status" value="<?php echo htmlspecialchars($statusFilter); ?>">

            <div class="search-row">
                <input type="text" name="search" placeholder="Paieška pagal pavadinimą..." value="<?php echo htmlspecialchars($search); ?>">

                <select name="period">
                    <option value="visi" <?php echo selectedPeriod($periodFilter, "visi"); ?>>Visas laikotarpis</option>
                    <option value="si_savaite" <?php echo selectedPeriod($periodFilter, "si_savaite"); ?>>Ši savaitė</option>
                    <option value="kita_savaite" <?php echo selectedPeriod($periodFilter, "kita_savaite"); ?>>Kita savaitė</option>
                    <option value="sis_menuo" <?php echo selectedPeriod($periodFilter, "sis_menuo"); ?>>Šis mėnuo</option>
                    <option value="praejes_menuo" <?php echo selectedPeriod($periodFilter, "praejes_menuo"); ?>>Praėjęs mėnuo</option>
                    <option value="kitas_menuo" <?php echo selectedPeriod($periodFilter, "kitas_menuo"); ?>>Kitas mėnuo</option>
                    <option value="custom" <?php echo selectedPeriod($periodFilter, "custom"); ?>>Pasirinktas laikotarpis</option>
                </select>

                <button type="submit" class="btn">Filtruoti</button>
            </div>

            <?php if ($periodFilter === "custom"): ?>
                <div class="custom-dates task-custom-dates">
                    <input type="date" name="from" value="<?php echo htmlspecialchars($customFrom); ?>">
                    <input type="date" name="to" value="<?php echo htmlspecialchars($customTo); ?>">
                    <button type="submit" class="btn small-btn">Taikyti datas</button>
                </div>
            <?php endif; ?>
        </form>

    </div>

    <div class="matrix">
        <?php foreach ($quadrants as $name => $items): ?>
            <div class="matrix-box <?php echo quadrantClass($name); ?>">
                <div class="box-header">
                    <h2><?php echo $name; ?></h2>
                    <span><?php echo count($items); ?></span>
                </div>

                <?php if (count($items) === 0): ?>
                    <p class="empty">Užduočių nėra</p>
                <?php else: ?>

                    <?php $first = $items[0]; ?>

                    <div class="task-main <?php echo taskMainClass($first); ?>">
                        <h3><?php echo htmlspecialchars($first["title"]); ?></h3>

                        <?php if (!empty($first["description"])): ?>
                            <p><?php echo nl2br(htmlspecialchars($first["description"])); ?></p>
                        <?php endif; ?>

                        <div class="task-info">
                            <strong><?php echo htmlspecialchars($first["deadline"]); ?></strong>

                            <div>
                                <?php if (isOverdue($first)): ?>
                                    <span class="overdue-badge">Pavėluota</span>
                                <?php endif; ?>

                                <?php if (isDone($first)): ?>
                                    <span class="done-badge">Atlikta</span>
                                <?php else: ?>
                                    <span><?php echo statusText($first["status"]); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="task-actions icon-actions">
                            <button type="button"
                                    class="icon-btn view-btn open-task-modal"
                                    title="Peržiūrėti"
                                    data-title="<?php echo htmlspecialchars($first["title"]); ?>"
                                    data-description="<?php echo htmlspecialchars($first["description"]); ?>"
                                    data-deadline="<?php echo htmlspecialchars($first["deadline"]); ?>"
                                    data-status="<?php echo htmlspecialchars($first["status"]); ?>"
                                    data-quadrant="<?php echo htmlspecialchars($first["quadrant"]); ?>"
                                    data-importance="<?php echo htmlspecialchars($first["importance"]); ?>">
                                👁
                            </button>

                            <a href="change_status.php?id=<?php echo $first["id"]; ?>"
                               class="status-toggle <?php echo ($first["status"] === "atlikta") ? 'completed' : ''; ?>"
                               title="Keisti būseną"></a>

                            <a href="edit_task.php?id=<?php echo $first["id"]; ?>" class="icon-btn edit-btn" title="Redaguoti">✎</a>
                            <a href="delete_task.php?id=<?php echo $first["id"]; ?>" class="icon-btn delete-btn" title="Trinti" onclick="return confirm('Ar tikrai norite ištrinti?')">🗑</a>
                        </div>
                    </div>

                    <?php if (count($items) > 1): ?>
                        <div class="task-list">
                            <?php for ($i = 1; $i < count($items); $i++): ?>
                                <div class="task-row <?php echo taskRowClass($items[$i]); ?>">
                                    <div>
                                        <strong><?php echo htmlspecialchars($items[$i]["title"]); ?></strong>
                                        <small>
                                            <?php echo htmlspecialchars($items[$i]["deadline"]); ?> |
                                            <?php echo statusText($items[$i]["status"]); ?>

                                            <?php if (isOverdue($items[$i])): ?>
                                                | Pavėluota
                                            <?php endif; ?>
                                        </small>
                                    </div>

                                    <div class="row-links icon-actions">
                                        <button type="button"
                                                class="icon-btn view-btn open-task-modal"
                                                title="Peržiūrėti"
                                                data-title="<?php echo htmlspecialchars($items[$i]["title"]); ?>"
                                                data-description="<?php echo htmlspecialchars($items[$i]["description"]); ?>"
                                                data-deadline="<?php echo htmlspecialchars($items[$i]["deadline"]); ?>"
                                                data-status="<?php echo htmlspecialchars($items[$i]["status"]); ?>"
                                                data-quadrant="<?php echo htmlspecialchars($items[$i]["quadrant"]); ?>"
                                                data-importance="<?php echo htmlspecialchars($items[$i]["importance"]); ?>">
                                            👁
                                        </button>

                                        <a href="change_status.php?id=<?php echo $items[$i]["id"]; ?>"
                                           class="status-toggle <?php echo ($items[$i]["status"] === "atlikta") ? 'completed' : ''; ?>"
                                           title="Keisti būseną"></a>

                                        <a href="edit_task.php?id=<?php echo $items[$i]["id"]; ?>" class="icon-btn edit-btn" title="Redaguoti">✎</a>
                                        <a href="delete_task.php?id=<?php echo $items[$i]["id"]; ?>" class="icon-btn delete-btn" title="Trinti" onclick="return confirm('Ar tikrai norite ištrinti?')">🗑</a>
                                    </div>
                                </div>
                            <?php endfor; ?>
                        </div>
                    <?php endif; ?>

                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>

</div>

<div id="taskModal" class="modal-overlay">
    <div class="modal-box">
        <div class="modal-header">
            <h2 id="modalTitle">Užduotis</h2>
            <button type="button" class="modal-close" id="closeModal">&times;</button>
        </div>

        <div class="modal-content">
            <p id="modalDescription"></p>

            <div class="modal-info-grid">
                <div>
                    <span>Terminas</span>
                    <strong id="modalDeadline"></strong>
                </div>

                <div>
                    <span>Būsena</span>
                    <strong id="modalStatus"></strong>
                </div>

                <div>
                    <span>Svarbos balas</span>
                    <strong id="modalImportance"></strong>
                </div>

                <div>
                    <span>Kategorija</span>
                    <strong id="modalQuadrant"></strong>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const modal = document.getElementById("taskModal");
const closeModal = document.getElementById("closeModal");

const modalTitle = document.getElementById("modalTitle");
const modalDescription = document.getElementById("modalDescription");
const modalDeadline = document.getElementById("modalDeadline");
const modalStatus = document.getElementById("modalStatus");
const modalImportance = document.getElementById("modalImportance");
const modalQuadrant = document.getElementById("modalQuadrant");

document.querySelectorAll(".open-task-modal").forEach(button => {
    button.addEventListener("click", () => {

        modalTitle.textContent = button.dataset.title || "Be pavadinimo";
        modalDescription.textContent = button.dataset.description || "Aprašymo nėra";
        modalDeadline.textContent = button.dataset.deadline || "-";
        modalStatus.textContent = button.dataset.status === "aktyvi" ? "Aktyvi" : "Atlikta";
        modalImportance.textContent = button.dataset.importance || "-";
        modalQuadrant.textContent = button.dataset.quadrant || "-";

        const box = modal.querySelector(".modal-box");
        box.classList.remove("modal-red", "modal-yellow", "modal-blue", "modal-green");

        const q = button.dataset.quadrant;

        if (q === "Svarbu ir skubu") {
            box.classList.add("modal-red");
        } else if (q === "Svarbu, bet neskubu") {
            box.classList.add("modal-yellow");
        } else if (q === "Nesvarbu, bet skubu") {
            box.classList.add("modal-blue");
        } else {
            box.classList.add("modal-green");
        }

        modal.classList.add("show");
    });
});

closeModal.addEventListener("click", () => {
    modal.classList.remove("show");
});

modal.addEventListener("click", (event) => {
    if (event.target === modal) {
        modal.classList.remove("show");
    }
});

document.addEventListener("keydown", (event) => {
    if (event.key === "Escape") {
        modal.classList.remove("show");
    }
});
</script>

</body>
</html>