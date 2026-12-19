<?php
session_start();
include "config.php";

if (!isset($_SESSION['user'])) {
    echo "login_required";
    exit();
}

$post_id = (int) $_POST['post_id'];
$type    = $_POST['type'];
$user    = $_SESSION['user'];

// Fetch existing reaction for this user on this post
$stmt = $conn->prepare("SELECT reaction_type FROM reactions WHERE post_id = ? AND user_name = ? LIMIT 1");
$stmt->bind_param("is", $post_id, $user);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

if ($row) {
    if (empty($type)) {
    $stmt = $conn->prepare("DELETE FROM reactions WHERE post_id = ? AND user_name = ?");
    $stmt->bind_param("is", $post_id, $user);
    $stmt->execute();
    echo "removed";
    exit();
   } else {
    // Switch reaction
    $stmt = $conn->prepare("UPDATE reactions SET reaction_type = ? WHERE post_id = ? AND user_name = ?");
    $stmt->bind_param("sis", $type, $post_id, $user);
    $stmt->execute();
    echo "switched";
    }
} else {
    // No existing reaction → insert
    $stmt = $conn->prepare("INSERT INTO reactions (post_id, user_name, reaction_type) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $post_id, $user, $type);
    $stmt->execute();
    echo "success";
}