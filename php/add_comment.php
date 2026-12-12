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
$content = trim($data['content'] ?? '');
$user_id = (int)$_SESSION['users_id'];

if ($post_id <= 0 || $content === '' || mb_strlen($content) > 500) {
    echo json_encode(['status' => 'error', 'message' => 'Komentaras tuščias arba per ilgas (max 500)']);
    exit;
}

$stmt = $conn->prepare("INSERT INTO comments (post_id, user_id, content) VALUES (?, ?, ?)");
$stmt->bind_param("iis", $post_id, $user_id, $content);
if (!$stmt->execute()) {
    echo json_encode(['status' => 'error', 'message' => 'Nepavyko išsaugoti komentaro']);
    exit;
}
$newId = $stmt->insert_id;

$get = $conn->prepare(
    "SELECT comments.id, comments.content, comments.created_at, users.username, users.profile_image
     FROM comments JOIN users ON comments.user_id = users.id WHERE comments.id = ?"
);
$get->bind_param("i", $newId);
$get->execute();
$comment = $get->get_result()->fetch_assoc();
$comment['profile_image'] = $comment['profile_image'] ?: 'unkown.png';

$cnt = $conn->prepare("SELECT COUNT(*) AS total FROM comments WHERE post_id = ?");
$cnt->bind_param("i", $post_id);
$cnt->execute();
$total = (int)$cnt->get_result()->fetch_assoc()['total'];

echo json_encode(['status' => 'success', 'comment' => $comment, 'total' => $total]);
?>
