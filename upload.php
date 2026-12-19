<?php
session_start();

// 🔒 admin only
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}
?>

<h2>Upload File</h2>

<form action="upload_process.php" method="POST" enctype="multipart/form-data">
    <input type="file" name="file" required>
    <br><br>
    <button type="submit">Upload</button>
</form>

<br>
<a href="admin.php">Back</a>