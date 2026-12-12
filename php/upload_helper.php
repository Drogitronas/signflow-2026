<?php

function save_uploaded_image(array $file, string $dir, string $prefix, int $maxBytes = 5242880): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return [null, null];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return [null, 'Upload failed.'];
    }
    if ($file['size'] > $maxBytes) {
        return [null, 'Image is too large (max 5 MB).'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $map = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp',
    ];
    if (!isset($map[$mime])) {
        return [null, 'Only JPG, PNG, GIF and WEBP images are allowed.'];
    }

    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        return [null, 'Could not create upload folder.'];
    }

    $name = $prefix . '_' . bin2hex(random_bytes(8)) . '.' . $map[$mime];
    if (!move_uploaded_file($file['tmp_name'], rtrim($dir, '/\\') . '/' . $name)) {
        return [null, 'Could not save image.'];
    }
    return [$name, null];
}
