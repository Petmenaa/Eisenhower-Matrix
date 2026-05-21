<?php
require_once "config.php";

// neleidzia ieiti neprisijungus
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// tikrina ar gautas uzduoties id
if (isset($_GET["id"])) {
    $id = (int)$_GET["id"];

    // istrina tik savo uzduoti
    $stmt = $pdo->prepare("DELETE FROM tasks WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $_SESSION["user_id"]]);
}

header("Location: tasks.php");
exit;
?>