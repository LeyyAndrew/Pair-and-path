<?php
// Receives ONE file per request from the dashboard's batch / folder uploader.
session_start();
header('Content-Type: application/json; charset=utf-8');
include "config.php";

function out($ok, $msg, $code = 200) {
    http_response_code($code);
    echo json_encode(['ok' => $ok, 'message' => $msg]);
    exit;
}

if (!isset($_SESSION['user']))                    out(false, 'Please log in again.', 401);
if ($_SERVER['REQUEST_METHOD'] !== 'POST')        out(false, 'Invalid request.', 405);

// File bigger than post_max_size: PHP drops the whole body
if (empty($_POST) && empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    out(false, 'File is larger than the server allows.', 413);
}
if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) {
    out(false, 'Session expired. Refresh the page and try again.', 403);
}

$allowedCats = ["Leonabelle's Pic", "Lei's Pic", "Us"];
$category = (string)($_POST['category'] ?? '');
if (!in_array($category, $allowedCats, true)) out(false, 'Invalid category.', 422);

if (!isset($_FILES['file']) || !is_array($_FILES['file'])) out(false, 'No file received.', 422);
$f = $_FILES['file'];
if ($f['error'] !== UPLOAD_ERR_OK) {
    $m = [
        UPLOAD_ERR_INI_SIZE  => 'File is larger than the server allows.',
        UPLOAD_ERR_FORM_SIZE => 'File is too large.',
        UPLOAD_ERR_PARTIAL   => 'Upload was interrupted.',
        UPLOAD_ERR_NO_FILE   => 'No file received.',
    ];
    out(false, $m[$f['error']] ?? 'Upload error.', 422);
}
if ($f['size'] > 50 * 1024 * 1024) out(false, 'File is over 50 MB.', 413);

// Extension + real MIME type must agree
$ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
$types = [
    'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'jfif' => ['image/jpeg'], 'png' => ['image/png'],
    'gif' => ['image/gif'], 'webp' => ['image/webp'],
    'mp4' => ['video/mp4'], 'webm' => ['video/webm'],
];
if (!isset($types[$ext])) out(false, 'File type not allowed.', 415);
if (function_exists('finfo_open')) {
    $fi = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($fi, $f['tmp_name']);
    finfo_close($fi);
    if (!in_array($mime, $types[$ext], true)) out(false, 'File content does not match its type.', 415);
}

// Clean text fields
$clean = function ($v, $max) {
    $v = preg_replace('/[\x00-\x1F\x7F]/u', ' ', (string)$v);
    $v = trim(preg_replace('/\s+/u', ' ', $v));
    return mb_substr($v, 0, $max);
};
$title  = $clean($_POST['title'] ?? '', 120);
if ($title === '') $title = 'Untitled';
$desc   = mb_substr(trim((string)($_POST['description'] ?? '')), 0, 500);
$folder = $clean($_POST['folder'] ?? '', 80);

// Make sure the folder column exists (one-time, automatic)
$col = $conn->query("SHOW COLUMNS FROM uploads LIKE 'folder'");
if ($col && $col->num_rows === 0) {
    $conn->query("ALTER TABLE uploads ADD COLUMN folder VARCHAR(80) NOT NULL DEFAULT ''");
}

// Save the file
$dir = __DIR__ . '/uploads/';
if (!is_dir($dir) && !mkdir($dir, 0755, true)) out(false, 'Could not create uploads folder.', 500);
$name = bin2hex(random_bytes(8)) . '.' . $ext;
if (!move_uploaded_file($f['tmp_name'], $dir . $name)) out(false, 'Could not save the file.', 500);

$user = $_SESSION['user'];
$stmt = $conn->prepare("INSERT INTO uploads (title, description, category, file_name, file_type, uploaded_by, folder) VALUES (?, ?, ?, ?, ?, ?, ?)");
if (!$stmt) { @unlink($dir . $name); out(false, 'Database error.', 500); }
$stmt->bind_param("sssssss", $title, $desc, $category, $name, $ext, $user, $folder);
if (!$stmt->execute()) { @unlink($dir . $name); out(false, 'Database error.', 500); }

out(true, 'Uploaded');