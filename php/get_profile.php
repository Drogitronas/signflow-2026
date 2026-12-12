<?php
session_start();
header('Content-Type: application/json');
require_once "db.php";
ini_set('display_errors', '0');

try {

$me = (int)($_SESSION['users_id'] ?? 0);
$id = isset($_GET['id']) ? (int)$_GET['id'] : $me;

if ($id <= 0) {
    echo json_encode(['status' => 'error', 'code' => 'login', 'message' => 'Turite prisijungti']);
    exit;
}

function count_query($conn, $sql, $id) {
    $s = $conn->prepare($sql);
    $s->bind_param("i", $id);
    $s->execute();
    return (int)$s->get_result()->fetch_assoc()['total'];
}

$u = $conn->prepare("SELECT id, username, profile_image, bio FROM users WHERE id = ?");
$u->bind_param("i", $id);
$u->execute();
$user = $u->get_result()->fetch_assoc();
if (!$user) {
    echo json_encode(['status' => 'error', 'message' => 'Vartotojas nerastas']);
    exit;
}

$isFollowing = false;
if ($me > 0 && $me !== $id) {
    $c = $conn->prepare("SELECT 1 FROM follows WHERE follower_id = ? AND followed_id = ?");
    $c->bind_param("ii", $me, $id);
    $c->execute();
    $isFollowing = $c->get_result()->num_rows > 0;
}

$following = [];
$f = $conn->prepare(
    "SELECT users.id, users.username, users.profile_image
     FROM follows JOIN users ON users.id = follows.followed_id
     WHERE follows.follower_id = ? ORDER BY follows.created_at DESC LIMIT 10"
);
$f->bind_param("i", $id);
$f->execute();
$res = $f->get_result();
while ($row = $res->fetch_assoc()) {
    $row['profile_image'] = $row['profile_image'] ?: 'unkown.png';
    $following[] = $row;
}

echo json_encode([
    'status'        => 'success',
    'id'            => (int)$user['id'],
    'username'      => $user['username'],
    'profile_image' => $user['profile_image'] ?: 'unkown.png',
    'bio'           => $user['bio'] ?? '',
    'is_me'         => $me === $id,
    'is_following'  => $isFollowing,
    'posts'         => count_query($conn, "SELECT COUNT(*) AS total FROM posts WHERE user_id = ?", $id),
    'followers'     => count_query($conn, "SELECT COUNT(*) AS total FROM follows WHERE followed_id = ?", $id),
    'following'     => count_query($conn, "SELECT COUNT(*) AS total FROM follows WHERE follower_id = ?", $id),
    'following_users' => $following
]);

} catch (Throwable $e) {
    // Most common cause: a missing column/table -> run migration.sql
    echo json_encode(['status' => 'error', 'code' => 'server', 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
