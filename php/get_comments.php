<?php
header('Content-Type: application/json');
require_once "db.php";

$post_id = (int)($_GET['post_id'] ?? 0);

$stmt = $conn->prepare(
    "SELECT comments.id, comments.content, comments.created_at, users.username, users.profile_image
     FROM comments JOIN users ON comments.user_id = users.id
     WHERE comments.post_id = ? ORDER BY comments.created_at ASC"
);
$stmt->bind_param("i", $post_id);
$stmt->execute();
$result = $stmt->get_result();

$comments = [];
while ($row = $result->fetch_assoc()) {
    $row['profile_image'] = $row['profile_image'] ?: 'unkown.png';
    $comments[] = $row;
}
echo json_encode($comments);
?>
