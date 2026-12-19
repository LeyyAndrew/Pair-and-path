<?php
session_start();
include "config.php";

// 🔒 admin only
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

$id = $_GET['id'] ?? 0;
$action = $_GET['role'] ?? "";


$stmt = $conn->prepare("SELECT name FROM user WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if ($user && $user['name'] === $_SESSION['user']) {
    die("You cannot change your own role!");
}

// 🔥 change role
if ($action === "make_admin") {
    $role = "admin";
} elseif ($action === "make_user") {
    $role = "user";
} else {
    header("Location: admin.php");
    exit();
}

$stmt = $conn->prepare("UPDATE user SET privileged=? WHERE id=?");
$stmt->bind_param("si", $role, $id);
$stmt->execute();

header("Location: admin.php");
exit();
?>