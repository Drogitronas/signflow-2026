<?php
$servername = "127.0.0.1";
$username = "root";
$password = "";
$dbname = "wanderer";
$port = 3307;

$conn = new mysqli(
    $servername,
    $username,
    $password,
    $dbname,
    $port
);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

require_once __DIR__ . '/ensure_schema.php';
?>