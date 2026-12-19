<?php
session_start();
include "config.php";

$name = $_POST['name'];
$email = $_POST['email'];
$user = $_SESSION['user'];

$profile_pic = null;

if (!empty($_FILES['profile_pic']['name'])) {
    $filename = time() . "_" . $_FILES['profile_pic']['name'];
    move_uploaded_file($_FILES['profile_pic']['tmp_name'], "profiles/" . $filename);
    $profile_pic = $filename;

    $stmt = $conn->prepare("UPDATE user SET name=?, email=?, profile_pic=? WHERE name=?");
    $stmt->bind_param("ssss", $name, $email, $profile_pic, $user);
} else {
    $stmt = $conn->prepare("UPDATE user SET name=?, email=? WHERE name=?");
    $stmt->bind_param("sss", $name, $email, $user);
}

$stmt->execute();

// update session name
$_SESSION['user'] = $name;

header("Location: dashboard.php");