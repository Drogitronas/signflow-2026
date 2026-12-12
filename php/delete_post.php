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
$me = (int)$_SESSION['users_id'];

$own = $conn->prepare("SELECT image FROM posts WHERE id = ? AND user_id = ?");
$own->bind_param("ii", $post_id, $me);
$own->execute();
$post = $own->get_result()->fetch_assoc();
if (!$post) {
    echo json_encode(['status' => 'error', 'message' => 'Negalite ištrinti šio įrašo']);
    exit;
}

foreach (["DELETE FROM reactions WHERE post_id = ?", "DELETE FROM comments WHERE post_id = ?", "DELETE FROM posts WHERE id = ?"] as $sql) {
    $s = $conn->prepare($sql);
    $s->bind_param("i", $post_id);
    $s->execute();
}

if (!empty($post['image'])) {
    $file = __DIR__ . '/../Wanderer programa/post_images/' . basename($post['image']);
    if (is_file($file)) {
        @unlink($file);
    }
}

echo json_encode(['status' => 'success']);
?>
