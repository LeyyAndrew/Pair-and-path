<?php
session_start();
include "config.php";

// 🔒 only admin can delete
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

$id = $_GET['id'] ?? 0;

// 🔒 check if user exists
$stmt = $conn->prepare("SELECT privileged FROM user WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();

// ❌ prevent deleting admin
if ($row && $row['privileged'] === 'admin') {
    die("Cannot delete admin!");
}

// ✅ delete user
$stmt = $conn->prepare("DELETE FROM user WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();

// redirect back
header("Location: admin.php");
exit();
?>