<?php
session_start();
include "config.php";

// 🔒 only admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

$id = $_GET['id'];
$action = $_GET['action'];

if ($action == "approve") {
    $status = "Approved";
} else {
    $status = "Disapproved";
}

$stmt = $conn->prepare("UPDATE user SET status=? WHERE id=?");
$stmt->bind_param("si", $status, $id);
$stmt->execute();

header("Location: admin.php");
exit();
?>