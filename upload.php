<?php
/**
 * Local media upload helper for HostelHunt.
 * Supports image (JPG, PNG, WEBP, GIF) and short video (MP4, WEBM) uploads.
 */

function handle_media_uploads(array $files): array {
    $uploadedUrls = [];
    $uploadDir = __DIR__ . '/../assets/uploads/';

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    if (empty($files['name'])) {
        return $uploadedUrls;
    }

    $fileCount = is_array($files['name']) ? count($files['name']) : 1;

    for ($i = 0; $i < $fileCount; $i++) {
        $error = is_array($files['error']) ? $files['error'][$i] : $files['error'];
        if ($error !== UPLOAD_ERR_OK) {
            continue;
        }

        $tmpName  = is_array($files['tmp_name']) ? $files['tmp_name'][$i] : $files['tmp_name'];
        $origName = is_array($files['name']) ? $files['name'][$i] : $files['name'];
        $fileSize = is_array($files['size']) ? $files['size'][$i] : $files['size'];

        if ($fileSize > 25 * 1024 * 1024) { // 25 MB limit
            continue;
        }

        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        $allowedImageExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        $allowedVideoExts = ['mp4', 'webm', 'mov'];

        $mediaType = 'image';
        if (in_array($ext, $allowedVideoExts, true)) {
            $mediaType = 'video';
        } elseif (!in_array($ext, $allowedImageExts, true)) {
            continue;
        }

        $newFilename = 'hostel_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $targetPath  = $uploadDir . $newFilename;

        if (move_uploaded_file($tmpName, $targetPath)) {
            $uploadedUrls[] = [
                'type' => $mediaType,
                'url'  => 'assets/uploads/' . $newFilename
            ];
        }
    }

    return $uploadedUrls;
}
