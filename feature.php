<?php
session_start();
include "config.php";

// 🔒 ADMIN ONLY ACCESS
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

// 📌 GET VALUES
$id = $_GET['id'] ?? 0;
$page = $_GET['page'] ?? 'dashboard';

// ❌ INVALID ID CHECK
if ($id == 0) {
    header("Location: admin.php?page=" . $page);
    exit();
}

// 🔥 REMOVE OLD FEATURED (ONLY 1 ALLOWED)
$conn->query("UPDATE uploads SET featured = 0");

// ✅ SET NEW FEATURED
$stmt = $conn->prepare("UPDATE uploads SET featured = 1 WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

// 🔁 REDIRECT BACK TO CORRECT PAGE
header("Location: admin.php?page=" . $page);
exit();
?>  