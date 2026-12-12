<?php
session_start();
header('Content-Type: application/json');
require_once "db.php";

$me = (int)($_SESSION['users_id'] ?? 0);
if ($me === 0) {
    echo json_encode([]);
    exit;
}

$stmt = $conn->prepare(
    "SELECT id, username, profile_image FROM users
     WHERE id <> ? AND id NOT IN (SELECT followed_id FROM follows WHERE follower_id = ?)
     ORDER BY RAND() LIMIT 3"
);
$stmt->bind_param("ii", $me, $me);
$stmt->execute();
$result = $stmt->get_result();

$users = [];
while ($row = $result->fetch_assoc()) {
    $row['profile_image'] = $row['profile_image'] ?: 'unkown.png';
    $users[] = $row;
}
echo json_encode($users);
?>
