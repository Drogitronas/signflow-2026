<?php
$__flag = __DIR__ . '/schema_ok_v2.flag';

if (!file_exists($__flag)) {
    try {
        $__exists = function (string $table) use ($conn): bool {
            $s = $conn->prepare("SELECT COUNT(*) AS c FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?");
            $s->bind_param("s", $table);
            $s->execute();
            return (int)$s->get_result()->fetch_assoc()['c'] > 0;
        };
        $__hasColumn = function (string $table, string $column) use ($conn): bool {
            $s = $conn->prepare(
                "SELECT COUNT(*) AS c FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?"
            );
            $s->bind_param("ss", $table, $column);
            $s->execute();
            return (int)$s->get_result()->fetch_assoc()['c'] > 0;
        };

        $__ensureTable = function (string $table, array $requiredCols, string $createSql) use ($conn, $__exists, $__hasColumn) {
            if ($__exists($table)) {
                $ok = true;
                foreach ($requiredCols as $col) {
                    if (!$__hasColumn($table, $col)) { $ok = false; break; }
                }
                if ($ok) return;
                $backup = $table . '_old_backup';
                if ($__exists($backup)) {
                    $backup .= '_' . date('YmdHis');
                }
                $conn->query("RENAME TABLE `$table` TO `$backup`");
            }
            $conn->query($createSql);
        };

        if (!$__hasColumn('users', 'profile_image')) {
            $conn->query("ALTER TABLE users ADD COLUMN profile_image VARCHAR(255) NULL");
        }
        if (!$__hasColumn('users', 'bio')) {
            $conn->query("ALTER TABLE users ADD COLUMN bio VARCHAR(255) NULL");
        }
        if (!$__hasColumn('posts', 'image')) {
            $conn->query("ALTER TABLE posts ADD COLUMN image VARCHAR(255) NULL");
        }

        $__ensureTable('comments', ['id', 'post_id', 'user_id', 'content', 'created_at'],
            "CREATE TABLE comments (
                id INT AUTO_INCREMENT PRIMARY KEY,
                post_id INT NOT NULL,
                user_id INT NOT NULL,
                content VARCHAR(500) NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX (post_id)
            )");

        $__ensureTable('follows', ['follower_id', 'followed_id', 'created_at'],
            "CREATE TABLE follows (
                follower_id INT NOT NULL,
                followed_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (follower_id, followed_id)
            )");

        $__ensureTable('contact_messages', ['id', 'user_id', 'email', 'subject', 'message', 'created_at'],
            "CREATE TABLE contact_messages (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NULL,
                email VARCHAR(255) NOT NULL,
                subject VARCHAR(255) NOT NULL,
                message TEXT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )");

        @file_put_contents($__flag, 'ok');
    } catch (Throwable $e) {
        error_log('ensure_schema failed: ' . $e->getMessage());
    }
}
