<?php
session_start();
include "config.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        echo "<script>alert('Please fill all fields!'); window.location.href='index.php';</script>";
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
                echo "<script>alert('Account not approved!'); window.location.href='index.php';</script>";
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

            header("Location: index.php");
            exit();
        }
    }

    echo "<script>alert('Invalid email or password!'); window.location.href='index.php';</script>";
    exit();
}
?>