<?php
session_start();
include "config.php";

$user = $_SESSION['user'];
$comment_id = $_POST['comment_id'];

// check if already liked
$check = $conn->prepare("SELECT * FROM comment_likes WHERE comment_id=? AND user=?");
$check->bind_param("is", $comment_id, $user);
$check->execute();
$res = $check->get_result();

if ($res->num_rows > 0) {
    // unlike
    $stmt = $conn->prepare("DELETE FROM comment_likes WHERE comment_id=? AND user=?");
    $stmt->bind_param("is", $comment_id, $user);
} else {
    // like
    $stmt = $conn->prepare("INSERT INTO comment_likes (comment_id, user) VALUES (?, ?)");
    $stmt->bind_param("is", $comment_id, $user);
}

$stmt->execute();
echo "ok";