<?php
// Renames one of the logged-in user's folders (renaming to an existing name merges them).
session_start();
header('Content-Type: application/json; charset=utf-8');
include "config.php";

function out($ok, $msg, $code = 200) {
    http_response_code($code);
    echo json_encode(['ok' => $ok, 'message' => $msg]);
    exit;
}

if (!isset($_SESSION['user']))             out(false, 'Please log in again.', 401);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(false, 'Invalid request.', 405);
if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) {
    out(false, 'Session expired. Refresh the page and try again.', 403);
}

$clean = function ($v) {
    $v = preg_replace('/[\x00-\x1F\x7F]/u', ' ', (string)$v);
    return mb_substr(trim(preg_replace('/\s+/u', ' ', $v)), 0, 80);
};
$old = $clean($_POST['old'] ?? '');
$new = $clean($_POST['new'] ?? '');
if ($old === '' || $new === '') out(false, 'Folder name cannot be empty.', 422);

$user = $_SESSION['user'];
$stmt = $conn->prepare("UPDATE uploads SET folder = ? WHERE uploaded_by = ? AND folder = ?");
if (!$stmt) out(false, 'Database error.', 500);
$stmt->bind_param("sss", $new, $user, $old);
if (!$stmt->execute()) out(false, 'Database error.', 500);

out(true, 'Renamed');