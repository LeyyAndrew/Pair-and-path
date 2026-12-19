<?php
session_start();
include "config.php";

// admin only
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $title = $_POST['title'];
    $description = $_POST['description'];

    $fileName = $_FILES['file']['name'];
    $tempName = $_FILES['file']['tmp_name'];

    // ✅ CREATE FOLDER IF NOT EXISTS
    if (!is_dir("uploads")) {
        mkdir("uploads", 0777, true);
    }

    // extension
    $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

    $allowed = ['jpg','jpeg','png','gif','webp','jfif','mp4','webm'];

    if (!in_array($ext, $allowed)) {
        die("Only images and videos allowed!");
    }

    $newName = time() . "_" . $fileName;
    $folder = "uploads/" . $newName;

    if (move_uploaded_file($tempName, $folder)) {

        $stmt = $conn->prepare("INSERT INTO uploads (title, description, file_name, file_type, uploaded_by) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $title, $description, $newName, $ext, $_SESSION['user']);
        $stmt->execute();

        header("Location: admin.php?page=upload");
        exit();

    } else {
        echo "Upload failed!";
    }
}
?>