<?php
session_start();
include "config.php";

// The page sends this header when it deletes without reloading
$isAjax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';

function fail(bool $isAjax, int $code, string $msg, string $redirect = 'index.php') {
    if ($isAjax) {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'error' => $msg]);
    } else {
        http_response_code($code);
        exit($msg);
    }
    exit();
}

// Must be logged in
if (!isset($_SESSION['user'])) {
    if ($isAjax) fail(true, 401, 'Please log in first.');
    header("Location: index.php#login");
    exit();
}

// POST only (a link or image tag must never be able to delete things)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail($isAjax, 405, 'Method not allowed');
}

// CSRF check
$token = $_POST['csrf'] ?? '';
if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $token)) {
    fail($isAjax, 403, 'Your session expired. Please reload the page.');
}

$comment_id = (int)($_POST['comment_id'] ?? 0);
if ($comment_id <= 0) {
    fail($isAjax, 400, 'Invalid comment ID');
}

// Look the comment up ourselves; never trust a post_id sent by the browser
$stmt = $conn->prepare("SELECT id, post_id, user_name FROM comments WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $comment_id);
$stmt->execute();
$comment = $stmt->get_result()->fetch_assoc();

if (!$comment) {
    fail($isAjax, 404, 'This comment was already deleted.');
}

// Admins can delete any comment; everyone else only their own
$isAdmin = isset($_SESSION['role']) && strtolower($_SESSION['role']) === 'admin';
$isOwner = $comment['user_name'] === $_SESSION['user'];

if (!$isAdmin && !$isOwner) {
    fail($isAjax, 403, 'You are not allowed to delete this comment.');
}

// Delete the comment together with its replies
$deleted = 0;
$conn->begin_transaction();
try {
    $del = $conn->prepare("DELETE FROM comments WHERE id = ? OR parent_id = ?");
    $del->bind_param("ii", $comment_id, $comment_id);
    $del->execute();
    $deleted = $del->affected_rows;
    $conn->commit();
} catch (Throwable $e) {
    $conn->rollback();
    fail($isAjax, 500, 'Could not delete the comment.');
}

$post_id = (int)$comment['post_id'];

if ($isAjax) {
    // Tell the page how many comments are left so it can update the counter
    $cnt = $conn->prepare("SELECT COUNT(*) AS n FROM comments WHERE post_id = ?");
    $cnt->bind_param("i", $post_id);
    $cnt->execute();
    $remaining = (int)$cnt->get_result()->fetch_assoc()['n'];

    header('Content-Type: application/json');
    echo json_encode(['ok' => true, 'deleted' => $deleted, 'remaining' => $remaining]);
    exit();
}

// Fallback for browsers with JavaScript off
header("Location: post.php?id=" . $post_id);
exit();