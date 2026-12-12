<?php
session_start();
header('Content-Type: application/json');
require_once "db.php";

if (!isset($_SESSION['users_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Turite prisijungti']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true) ?: [];
$post_id = (int)($data['post_id'] ?? 0);
$reaction_type = $data['reaction_type'] ?? '';
$user_id = (int)$_SESSION['users_id'];


$allowed = ['repost', 'like', 'view', 'clover'];
if ($post_id <= 0 || !in_array($reaction_type, $allowed, true)) {
    echo json_encode(['status' => 'error', 'message' => 'Neteisingas reakcijos tipas']);
    exit;
}


$postCheck = $conn->prepare("SELECT id FROM posts WHERE id = ?");
$postCheck->bind_param("i", $post_id);
$postCheck->execute();
if ($postCheck->get_result()->num_rows === 0) {
    echo json_encode(['status' => 'error', 'message' => 'Įrašas nerastas']);
    exit;
}

$check = $conn->prepare("SELECT id FROM reactions WHERE post_id = ? AND user_id = ? AND reaction_type = ?");
$check->bind_param("iis", $post_id, $user_id, $reaction_type);
$check->execute();
$exists = $check->get_result()->num_rows > 0;

if ($exists && $reaction_type === 'view') {

    $action = 'unchanged';
} elseif ($exists) {
    $del = $conn->prepare("DELETE FROM reactions WHERE post_id = ? AND user_id = ? AND reaction_type = ?");
    $del->bind_param("iis", $post_id, $user_id, $reaction_type);
    $del->execute();
    $action = 'removed';
} else {
    $ins = $conn->prepare("INSERT INTO reactions (post_id, user_id, reaction_type) VALUES (?, ?, ?)");
    $ins->bind_param("iis", $post_id, $user_id, $reaction_type);
    $ins->execute();
    $action = 'added';
}

$countStmt = $conn->prepare("SELECT COUNT(*) AS total FROM reactions WHERE post_id = ? AND reaction_type = ?");
$countStmt->bind_param("is", $post_id, $reaction_type);
$countStmt->execute();
$total = (int)$countStmt->get_result()->fetch_assoc()['total'];

echo json_encode([
    'status' => 'success',
    'action' => $action,
    'total'  => $total
]);
?>
