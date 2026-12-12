<?php
session_start();
require_once "db.php";
require_once "upload_helper.php";

if (!isset($_SESSION['users_id'])) {
    header("Location: ../Wanderer%20programa/login.html");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = (int)$_SESSION['users_id'];
    $content = trim($_POST['content'] ?? '');
    $imagePath = null;

    if (isset($_FILES['photo'])) {
        $dir = __DIR__ . '/../Wanderer programa/post_images';
        [$filename, $error] = save_uploaded_image($_FILES['photo'], $dir, "post_" . $user_id);
        if ($error) {
            die($error);
        }
        if ($filename) {
            $imagePath = "post_images/" . $filename;
        }
    }

    // A post needs text or a photo
    if ($content !== '' || $imagePath !== null) {
        $stmt = $conn->prepare("INSERT INTO posts (user_id, content, image) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $user_id, $content, $imagePath);

        if (!$stmt->execute()) {
            die("Error saving post: " . $stmt->error);
        }
        $stmt->close();
    }
}

$conn->close();
header("Location: ../Wanderer%20programa/wander.html");
exit;
?>
