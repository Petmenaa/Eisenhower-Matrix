<?php
// pradeda sesija visame projekte
session_start();

// duomenu bazes prisijungimo nustatymai
$host = "localhost";
$dbname = "eisenhower_db";
$user = "root";
$pass = "";

// bando prisijungti prie duomenu bazes
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("klaida jungiantis prie duomenu bazes: " . $e->getMessage());
}
?>