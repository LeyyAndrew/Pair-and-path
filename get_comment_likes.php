<?php
include "config.php";

// check if parameter exists
if (!isset($_GET['comment_id'])) {
    echo 0;
    exit();
}

$comment_id = $_GET['comment_id'];

// prepare query
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM comment_likes WHERE comment_id=?");
$stmt->bind_param("i", $comment_id);
$stmt->execute();

$result = $stmt->get_result();
$data = $result->fetch_assoc();

// return number only
echo $data['total'];