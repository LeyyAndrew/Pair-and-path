<?php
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
        echo "<script>alert('Email already exists!'); window.location.href='index.php';</script>";
        exit();
    }

    $stmt = $conn->prepare("INSERT INTO user (name, email, password, status, privileged) VALUES (?, ?, ?, 'Pending', 'user')");
    $stmt->bind_param("sss", $name, $email, $password);

    if ($stmt->execute()) {
        header("Location: index.php?login=1");
        exit();
    } else {
        header("Location: index.php");
        exit();
    }
}
?>