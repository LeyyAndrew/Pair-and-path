<?php
session_start();
include "config.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $_SESSION['flash'] = ['Missing details', 'Enter both your email and password.'];
        header("Location: index.php");
        exit();
    }

    $stmt = $conn->prepare("SELECT id, name, password, status, privileged FROM user WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();

        if (password_verify($password, $row['password'])) {

            // ❌ BLOCK if not approved
            if ($row['status'] !== 'Approved') {
                $_SESSION['flash'] = ['Not approved yet', 'Your account is still waiting for an admin to approve it. Please try again later.'];
                header("Location: index.php");
                exit();
            }

            // session
            $session_id = bin2hex(random_bytes(32));

            $_SESSION['session_id'] = $session_id;
            $_SESSION['id'] = $row['id'];
            $_SESSION['user'] = $row['name'];
            $_SESSION['role'] = $row['privileged'];

            // update DB
            $update = $conn->prepare("UPDATE user SET session_id = ?, login_status = 1 WHERE id = ?");
            $update->bind_param("si", $session_id, $row['id']);
            $update->execute();

            $_SESSION['flash'] = ['Welcome back', 'You are now logged in as ' . $row['name'] . '.'];
            header("Location: index.php");
            exit();
        }
    }

    $_SESSION['flash'] = ["Couldn't log in", 'Check your email and password, then try again.'];
    header("Location: index.php");
    exit();
}
?>