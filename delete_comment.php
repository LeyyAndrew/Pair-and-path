<?php
session_start();
include "config.php";

// 🔒 admin only
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

$id = $_GET['id'];
$post_id = $_GET['post_id'];

$stmt = $conn->prepare("DELETE FROM comments WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

header("Location: post.php?id=" . $post_id);
exit();
?>