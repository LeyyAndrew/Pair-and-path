<?php
// Uses environment variables on Render; falls back to local XAMPP settings.
$host = getenv('DB_HOST') ?: "localhost";
$user = getenv('DB_USER') ?: "root";
$pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : "";
$db   = getenv('DB_NAME') ?: "wandercamp";
$port = (int)(getenv('DB_PORT') ?: 3306);

$conn = mysqli_init();
$flags = 0;

// TiDB Cloud only accepts encrypted (SSL) connections
if (getenv('DB_SSL')) {
    $conn->ssl_set(null, null, '/etc/ssl/certs/ca-certificates.crt', null, null);
    $flags = MYSQLI_CLIENT_SSL;
}

if (!$conn->real_connect($host, $user, $pass, $db, $port, null, $flags)) {
    die("Connection failed. Check the database settings.");
}

$conn->set_charset('utf8mb4');
?>