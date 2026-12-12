<?php
session_start();
header('Content-Type: application/json');
require_once "db.php";

if (!isset($_SESSION['users_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Turite prisijungti']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true) ?: [];
$bio = trim($data['bio'] ?? '');
if (mb_strlen($bio) > 255) {
    echo json_encode(['status' => 'error', 'message' => 'Bio per ilgas (max 255)']);
    exit;
}

$me = (int)$_SESSION['users_id'];
$stmt = $conn->prepare("UPDATE users SET bio = ? WHERE id = ?");
$stmt->bind_param("si", $bio, $me);
$stmt->execute();

echo json_encode(['status' => 'success', 'bio' => $bio]);
?>
