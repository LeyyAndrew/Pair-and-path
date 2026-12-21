<?php
session_start();
include "config.php";

$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$message = trim($_POST['message'] ?? '');

if ($name === '' || $email === '' || $message === '') {
    die("All fields are required!");
}

$conn->set_charset('utf8mb4');

// Keep the original record of contact form messages
$stmt = $conn->prepare("INSERT INTO messages (name, email, message) VALUES (?, ?, ?)");
$stmt->bind_param("sss", $name, $email, $message);
$stmt->execute();

// Also show it in the admin's chat list.
// Logged-in users go to their own chat; guests get a separate "Guest:" entry.
$thread = $_SESSION['user'] ?? mb_substr("Guest: $name ($email)", 0, 190);
$body = isset($_SESSION['user'])
    ? $message
    : "$message\n\n(From the contact form. Reply by email: $email)";

$chat = $conn->prepare("INSERT INTO chat_messages (thread, from_admin, body) VALUES (?, 0, ?)");
$chat->bind_param("ss", $thread, $body);
$chat->execute();

header("Location: index.php?sent=1");
exit();
?>