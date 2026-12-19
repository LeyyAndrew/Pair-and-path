<?php
session_start();
include "config.php";

// must be logged in
if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $title = $_POST['title'];
    $description = $_POST['description'];

    $fileName = time() . "_" . $_FILES['file']['name'];
    $tempName = $_FILES['file']['tmp_name'];

    // ✅ CREATE FOLDER IF NOT EXISTS
    if (!is_dir("uploads")) {
        mkdir("uploads", 0777, true);
    }

    $folder = "uploads/" . $fileName;

    if (move_uploaded_file($tempName, $folder)) {

        // ✅ GET FILE TYPE
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        // ✅ FIXED INSERT (with file_type)
        $stmt = $conn->prepare("INSERT INTO uploads (title, description, file_name, file_type, uploaded_by) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $title, $description, $fileName, $ext, $_SESSION['user']);
        $stmt->execute();

        header("Location: dashboard.php");
        exit();

    } else {
        echo "Upload failed!";
    }
}
?>