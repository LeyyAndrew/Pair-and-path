<?php
session_start();
include "config.php";
require_once __DIR__ . '/cloud.php';

// must be logged in
if (!isset($_SESSION['user'])) {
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

    $origName = basename($_FILES['file']['name']);
    $tempName = $_FILES['file']['tmp_name'];

    // ✅ ONLY images and videos (previously any file type was accepted)
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    $allowed = ['jpg','jpeg','png','gif','webp','jfif','mp4','webm'];
    if (!in_array($ext, $allowed)) {
        die("Only images and videos allowed!");
    }

    // ✅ CREATE FOLDER IF NOT EXISTS
    if (!is_dir("uploads")) {
        mkdir("uploads", 0755, true);
    }

    $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', $origName);
    $fileName = time() . "_" . $safeName;
    $folder   = "uploads/" . $fileName;

    ensure_file_name_len($conn);
    list($cloudOk, $cloudRes) = cloud_upload($tempName, $origName);

    if ($cloudOk) {
        $fileName = $cloudRes;   // full Cloudinary link

        $stmt = $conn->prepare("INSERT INTO uploads (title, description, category, file_name, file_type, uploaded_by) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssss", $title, $description, $category, $fileName, $ext, $_SESSION['user']);
        $stmt->execute();

        header("Location: dashboard.php?posted=1");
        exit();

    } else {
        echo "Upload failed: " . htmlspecialchars($cloudRes);
    }
}
?>