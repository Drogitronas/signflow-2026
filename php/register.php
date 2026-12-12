<?php
session_start();
require_once "db.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../Wanderer%20programa/Register.html");
    exit;
}

$username = trim($_POST['username'] ?? '');
$email    = trim($_POST['email'] ?? '');
$rawPass  = $_POST['password'] ?? '';

if ($username === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($rawPass) < 6) {
    header("Location: ../Wanderer%20programa/Register.html?error=invalid");
    exit;
}


$dup = $conn->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
$dup->bind_param("ss", $email, $username);
$dup->execute();
if ($dup->get_result()->num_rows > 0) {
    header("Location: ../Wanderer%20programa/Register.html?error=exists");
    exit;
}
$dup->close();

$password = password_hash($rawPass, PASSWORD_DEFAULT);

$stmt = $conn->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
$stmt->bind_param("sss", $username, $email, $password);

if ($stmt->execute()) {

    session_regenerate_id(true);
    $_SESSION['users_id'] = $stmt->insert_id;
    $_SESSION['username'] = $username;
    header("Location: ../Wanderer%20programa/wander.html");
} else {
    echo "Registracija nepavyko: " . $stmt->error;
}

$stmt->close();
$conn->close();
?>
