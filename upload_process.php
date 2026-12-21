<?php
session_start();
include "config.php";
require_once __DIR__ . '/cloud.php';

// admin only
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $category    = $_POST['category'] ?? '';

    // ✅ CATEGORY must be one of the allowed values
    $categories = ["Leonabelle's Pic", "Lei's Pic", "Us"];
    if (!in_array($category, $categories, true)) {
        die("Please choose a valid category!");
    }

    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        die("No file uploaded!");
    }

    $fileName = basename($_FILES['file']['name']);
    $tempName = $_FILES['file']['tmp_name'];

    // ✅ CREATE FOLDER IF NOT EXISTS
    if (!is_dir("uploads")) {
        mkdir("uploads", 0755, true);
    }

    // extension
    $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

    $allowed = ['jpg','jpeg','png','gif','webp','jfif','mp4','webm'];

    if (!in_array($ext, $allowed)) {
        die("Only images and videos allowed!");
    }

    // safe file name (no spaces / odd characters)
    $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', $fileName);
    $newName  = time() . "_" . $safeName;
    $folder   = "uploads/" . $newName;

    ensure_file_name_len($conn);
    list($cloudOk, $cloudRes) = cloud_upload($tempName, $fileName);

    if ($cloudOk) {
        $newName = $cloudRes;   // full Cloudinary link

        $stmt = $conn->prepare("INSERT INTO uploads (title, description, category, file_name, file_type, uploaded_by) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssss", $title, $description, $category, $newName, $ext, $_SESSION['user']);
        $stmt->execute();

        header("Location: admin.php?page=upload");
        exit();

    } else {
        echo "Upload failed: " . htmlspecialchars($cloudRes);
    }
}
?>