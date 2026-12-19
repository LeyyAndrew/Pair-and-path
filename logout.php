<?php
session_start();
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");
include "config.php";

// 🔥 check if logged in
if (isset($_SESSION['id'])) {

    // 🔥 remove session_id from DB
    $stmt = $conn->prepare("UPDATE user SET session_id = NULL, login_status = 0 WHERE id = ?");
$stmt->bind_param("i", $_SESSION['id']);
$stmt->execute();
}

// 🔥 destroy session
session_unset();
session_destroy();

// 🔥 redirect
header("Location: index.php");
exit();
?>