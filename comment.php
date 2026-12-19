<?php
session_start();
include "config.php";

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

// ✅ SAFELY GET DATA — check GET, then POST fallback
$post_id = 0;
if (isset($_GET['id']) && (int)$_GET['id'] > 0) {
    $post_id = (int)$_GET['id'];
} elseif (isset($_POST['post_id']) && (int)$_POST['post_id'] > 0) {
    $post_id = (int)$_POST['post_id'];
}
$comment = trim($_POST['comment'] ?? '');
$user = $_SESSION['user'];
$parent_id = isset($_POST['parent_id']) && $_POST['parent_id'] !== ''
    ? (int)$_POST['parent_id']
    : NULL;

// 🔥 TEMP DEBUG (REMOVE LATER)
if ($post_id <= 0) {
    echo "<pre>";
    echo "ERROR: post_id missing\n\n";
    echo "_GET: ";  print_r($_GET);
    echo "_POST: "; print_r($_POST);
    echo "</pre>";
    exit();
}
if ($comment === '') {
    die("ERROR: comment empty");
}

// ✅ INSERT (SAFE)
if ($parent_id === NULL) {
    $stmt = $conn->prepare("
        INSERT INTO comments (post_id, user_name, comment, parent_id)
        VALUES (?, ?, ?, NULL)
    ");
    $stmt->bind_param("iss", $post_id, $user, $comment);
} else {
    $stmt = $conn->prepare("
        INSERT INTO comments (post_id, user_name, comment, parent_id)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->bind_param("issi", $post_id, $user, $comment, $parent_id);
}

$stmt->execute();

// ✅ REDIRECT BACK PROPERLY
header("Location: post.php?id=" . $post_id);
exit();
?>