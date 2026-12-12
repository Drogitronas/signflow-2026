<?php
session_start();
require_once "db.php";
require_once "upload_helper.php";

if (!isset($_SESSION['users_id'])) {
    header("Location: ../Wanderer%20programa/login.html");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['avatar'])) {
    $user_id = (int)$_SESSION['users_id'];

    $dir = __DIR__ . '/../Wanderer programa/avatars';
    [$filename, $error] = save_uploaded_image($_FILES['avatar'], $dir, "avatar_" . $user_id);
    if ($error) {
        die($error);
    }

    if ($filename) {
        $dbPath = "avatars/" . $filename;
        $stmt = $conn->prepare("UPDATE users SET profile_image = ? WHERE id = ?");
        $stmt->bind_param("si", $dbPath, $user_id);
        $stmt->execute();
        $stmt->close();
    }
}

header("Location: ../Wanderer%20programa/profile.html");
exit;
?>
