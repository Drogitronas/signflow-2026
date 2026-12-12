<?php
session_start();
require_once "db.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../Wanderer%20programa/login.html");
    exit;
}

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

$stmt = $conn->prepare("SELECT id, username, password FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if ($user && password_verify($password, $user['password'])) {
    session_regenerate_id(true);
    $_SESSION['users_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    header("Location: ../Wanderer%20programa/wander.html");
} else {
    header("Location: ../Wanderer%20programa/login.html?error=1");
}

$stmt->close();
$conn->close();
exit;
?>
