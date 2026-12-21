<?php
session_start();
include "config.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name     = $_POST['name'];
    $email    = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    // ✅ CHECK DUPLICATE EMAIL
    $check = $conn->prepare("SELECT id FROM user WHERE email=?");
    $check->bind_param("s", $email);
    $check->execute();

    if ($check->get_result()->num_rows > 0) {
        $_SESSION['flash'] = ['Email already used', 'An account with this email already exists. Try logging in instead.'];
        header("Location: index.php");
        exit();
    }

    $stmt = $conn->prepare("INSERT INTO user (name, email, password, status, privileged) VALUES (?, ?, ?, 'Pending', 'user')");
    $stmt->bind_param("sss", $name, $email, $password);

    if ($stmt->execute()) {
        $_SESSION['flash'] = ['Account created', 'Please wait for an admin to approve your account before you log in.'];
        header("Location: index.php");
        exit();
    } else {
        $_SESSION['flash'] = ["Account not created", 'Something went wrong. Please try signing up again.'];
        header("Location: index.php");
        exit();
    }
}
?>