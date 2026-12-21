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
    <input type="file" name="file" accept="image/*,video/mp4,video/webm" required>
    <br><br>

    <label for="title">Title</label><br>
    <input type="text" name="title" id="title" maxlength="120" required>
    <br><br>

    <label for="description">Description</label><br>
    <textarea name="description" id="description" maxlength="500"></textarea>
    <br><br>

    <label for="category">Category</label><br>
    <select name="category" id="category" required>
        <option value="" disabled selected>Choose a category</option>
        <option value="Leonabelle's Pic">Leonabelle's Pic</option>
        <option value="Lei's Pic">Lei's Pic</option>
        <option value="Us">Us</option>
    </select>
    <br><br>

    <button type="submit">Upload</button>
</form>

<br>
<a href="admin.php">Back</a>