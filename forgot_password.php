<?php
include "config.php";
?>

<!DOCTYPE html>
<html>
<head>
  <title>Wandercamp - Reset Password</title>

  <!-- Google Font -->
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">

  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Poppins', sans-serif;
    }

    body {
      height: 100vh;
      background: linear-gradient(rgba(0, 100, 0, 0.6), rgba(34, 139, 34, 0.7)),
                  url('https://images.unsplash.com/photo-1501785888041-af3ef285b470') no-repeat center/cover;
      display: flex;
      justify-content: center;
      align-items: center;
    }

    .container {
      background: rgba(255, 255, 255, 0.95);
      padding: 40px;
      border-radius: 15px;
      width: 350px;
      box-shadow: 0 10px 25px rgba(0,0,0,0.3);
      text-align: center;
    }

    .container h2 {
      margin-bottom: 20px;
      color: #2e7d32;
    }

    input {
      width: 100%;
      padding: 10px;
      margin: 10px 0;
      border-radius: 8px;
      border: 1px solid #ccc;
      outline: none;
      transition: 0.3s;
    }

    input:focus {
      border-color: #2e7d32;
      box-shadow: 0 0 5px #2e7d32;
    }

    button {
      width: 100%;
      padding: 12px;
      background: #2e7d32;
      border: none;
      color: white;
      border-radius: 8px;
      font-weight: bold;
      cursor: pointer;
      transition: 0.3s;
    }

    button:hover {
      background: #1b5e20;
    }

    .message {
      margin-top: 10px;
      font-size: 14px;
    }

    .success {
      color: green;
    }

    .error {
      color: red;
    }

    a {
      display: block;
      margin-top: 15px;
      text-decoration: none;
      color: #2e7d32;
      font-size: 14px;
    }

    a:hover {
      text-decoration: underline;
    }

    .brand {
      font-weight: 600;
      font-size: 20px;
      margin-bottom: 10px;
      color: #1b5e20;
    }

  </style>
</head>

<body>

<div class="container">

  <div class="brand">🌿 Wandercamp</div>
  <h2>Reset Password</h2>

  <form method="POST">

    <input type="email" name="email" placeholder="Enter your email" required>

    <input type="password" name="new_password" placeholder="New Password" required>

    <input type="password" name="confirm_password" placeholder="Confirm Password" required>

    <button type="submit">Reset Password</button>

  </form>

  <?php
  if ($_SERVER["REQUEST_METHOD"] == "POST") {

      $email = $_POST['email'];
      $pass1 = $_POST['new_password'];
      $pass2 = $_POST['confirm_password'];

      if ($pass1 !== $pass2) {
          echo "<p class='message error'>Passwords do not match!</p>";
      } else {

          $hashed = password_hash($pass1, PASSWORD_DEFAULT);

          $stmt = $conn->prepare("UPDATE user SET password = ? WHERE email = ?");
          $stmt->bind_param("ss", $hashed, $email);

          if ($stmt->execute()) {
              echo "<p class='message success'>Password updated successfully!</p>";
          } else {
              echo "<p class='message error'>Error updating password.</p>";
          }
      }
  }
  ?>

  <a href="index.php">← Back to Login</a>

</div>

</body>
</html>