<?php
session_start();
header('Content-Type: application/json');
require_once "db.php";

if (isset($_SESSION['users_id'])) {
    $user_id = $_SESSION['users_id'];
    
    $stmt = $conn->prepare("SELECT username, profile_image FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    echo json_encode([
        'prisijunges'   => true,
        'users_id'      => $user_id,
        'username'      => $user['username'] ?? '',
        'profile_image' => $user['profile_image'] ?: 'unkown.png'
    ]);
} else {
    echo json_encode([
        'prisijunges' => false
    ]);
}
exit;
?>
