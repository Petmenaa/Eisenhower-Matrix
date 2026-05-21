<?php
require_once "config.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

if (!isset($_GET["id"])) {
    header("Location: tasks.php");
    exit;
}

$id = (int)$_GET["id"];

$stmt = $pdo->prepare("
    SELECT status 
    FROM tasks 
    WHERE id = ? AND user_id = ?
");

$stmt->execute([$id, $_SESSION["user_id"]]);

$task = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$task) {
    header("Location: tasks.php");
    exit;
}

$newStatus = "aktyvi";
$completedAt = null;

if ($task["status"] === "aktyvi") {
    $newStatus = "atlikta";
    $completedAt = date("Y-m-d H:i:s");
}

$stmt = $pdo->prepare("
    UPDATE tasks
    SET status = ?, completed_at = ?
    WHERE id = ? AND user_id = ?
");

$stmt->execute([
    $newStatus,
    $completedAt,
    $id,
    $_SESSION["user_id"]
]);

header("Location: tasks.php");
exit;
?>