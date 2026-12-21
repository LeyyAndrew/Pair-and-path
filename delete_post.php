<?php
session_start();
include "config.php";
require_once __DIR__ . '/cloud.php';

// must be logged in
if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

$isAdmin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';

if (!isset($_GET['id'])) {
    die("No ID");
}

$id = intval($_GET['id']);

// get the post
$stmt = $conn->prepare("SELECT file_name, uploaded_by FROM uploads WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

if (!$data) {
    die("Post not found");
}

// admins can delete anything; users can only delete their own posts
if (!$isAdmin && $data['uploaded_by'] !== $_SESSION['user']) {
    die("Access denied");
}

// delete file
if (preg_match('#^https?://#i', $data['file_name'])) {
    cloud_delete($data['file_name']);          // file lives on Cloudinary
} else {
    $filePath = "uploads/" . basename($data['file_name']);
    if (file_exists($filePath)) {
        unlink($filePath);
    }
}

// delete DB record
$stmt = $conn->prepare("DELETE FROM uploads WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

// redirect back to where they came from
if ($isAdmin) {
    header("Location: admin.php?page=upload");
} else {
    header("Location: dashboard.php?deleted=1");
}
exit();
?>