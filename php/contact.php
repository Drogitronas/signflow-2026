<?php
session_start();
header('Content-Type: application/json');
require_once "db.php";

$data = json_decode(file_get_contents('php://input'), true) ?: [];
$email   = trim($data['email'] ?? '');
$subject = trim($data['subject'] ?? '');
$message = trim($data['message'] ?? '');
$user_id = isset($_SESSION['users_id']) ? (int)$_SESSION['users_id'] : null;

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $subject === '' || $message === ''
    || mb_strlen($subject) > 255 || mb_strlen($message) > 5000) {
    echo json_encode(['status' => 'error', 'message' => 'Please fill in a valid email, subject and message.']);
    exit;
}

$stmt = $conn->prepare("INSERT INTO contact_messages (user_id, email, subject, message) VALUES (?, ?, ?, ?)");
$stmt->bind_param("isss", $user_id, $email, $subject, $message);

if ($stmt->execute()) {
    echo json_encode(['status' => 'success']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Could not send your message.']);
}
?>
