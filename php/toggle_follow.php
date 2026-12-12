<?php
session_start();
header('Content-Type: application/json');
require_once "db.php";

if (!isset($_SESSION['users_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Turite prisijungti']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true) ?: [];
$me = (int)$_SESSION['users_id'];
$target = (int)($data['user_id'] ?? 0);

if ($target <= 0 || $target === $me) {
    echo json_encode(['status' => 'error', 'message' => 'Negalima sekti šio vartotojo']);
    exit;
}

$exists = $conn->prepare("SELECT id FROM users WHERE id = ?");
$exists->bind_param("i", $target);
$exists->execute();
if ($exists->get_result()->num_rows === 0) {
    echo json_encode(['status' => 'error', 'message' => 'Vartotojas nerastas']);
    exit;
}

$check = $conn->prepare("SELECT 1 FROM follows WHERE follower_id = ? AND followed_id = ?");
$check->bind_param("ii", $me, $target);
$check->execute();

if ($check->get_result()->num_rows > 0) {
    $q = $conn->prepare("DELETE FROM follows WHERE follower_id = ? AND followed_id = ?");
    $following = false;
} else {
    $q = $conn->prepare("INSERT INTO follows (follower_id, followed_id) VALUES (?, ?)");
    $following = true;
}
$q->bind_param("ii", $me, $target);
$q->execute();

$cnt = $conn->prepare("SELECT COUNT(*) AS total FROM follows WHERE followed_id = ?");
$cnt->bind_param("i", $target);
$cnt->execute();
$followers = (int)$cnt->get_result()->fetch_assoc()['total'];

echo json_encode(['status' => 'success', 'following' => $following, 'followers' => $followers]);
?>
