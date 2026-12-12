<?php
session_start();
header('Content-Type: application/json');
require_once "db.php";

$current_user_id = (int)($_SESSION['users_id'] ?? 0);

$onlyMine = isset($_GET['mine']) && $_GET['mine'] === '1';
if ($onlyMine && $current_user_id === 0) {
    echo json_encode([]);
    exit;
}

$sql = "SELECT
            posts.id,
            posts.user_id,
            posts.content,
            posts.image,
            posts.created_at,
            users.username,
            users.profile_image,
            (SELECT COUNT(*) FROM comments  WHERE post_id = posts.id) AS comment_count,
            (SELECT COUNT(*) FROM reactions WHERE post_id = posts.id AND reaction_type = 'repost')  AS repost_count,
            (SELECT COUNT(*) FROM reactions WHERE post_id = posts.id AND reaction_type = 'like')    AS like_count,
            (SELECT COUNT(*) FROM reactions WHERE post_id = posts.id AND reaction_type = 'view')    AS view_count,
            (SELECT COUNT(*) FROM reactions WHERE post_id = posts.id AND reaction_type = 'clover')  AS clover_count,
            (SELECT COUNT(*) FROM reactions WHERE post_id = posts.id AND user_id = ? AND reaction_type = 'like')   AS user_liked,
            (SELECT COUNT(*) FROM reactions WHERE post_id = posts.id AND user_id = ? AND reaction_type = 'clover') AS user_clovered,
            (SELECT COUNT(*) FROM reactions WHERE post_id = posts.id AND user_id = ? AND reaction_type = 'repost') AS user_reposted,
            (SELECT COUNT(*) FROM reactions WHERE post_id = posts.id AND user_id = ? AND reaction_type = 'view')   AS user_viewed
        FROM posts
        JOIN users ON posts.user_id = users.id ";

$types  = "iiii";
$params = [$current_user_id, $current_user_id, $current_user_id, $current_user_id];
$conds  = [];

if ($onlyMine) {
    $conds[] = "posts.user_id = ?";
    $types .= "i";
    $params[] = $current_user_id;
}

$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $conds[] = "(posts.content LIKE ? OR users.username LIKE ?)";
    $types .= "ss";
    $params[] = $like;
    $params[] = $like;
}

if ($conds) {
    $sql .= "WHERE " . implode(" AND ", $conds) . " ";
}
$sql .= "ORDER BY posts.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

$posts = [];
while ($row = $result->fetch_assoc()) {
    $row['profile_image'] = $row['profile_image'] ?: 'unkown.png';
    $posts[] = $row;
}

echo json_encode($posts);
$stmt->close();
$conn->close();
?>
