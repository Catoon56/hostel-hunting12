<?php
function save_vendor_document(array $file, string $type): ?array {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || ($file['size'] ?? 0) > 10 * 1024 * 1024) return null;
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $allowed = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];
    if (!isset($allowed[$mime])) return null;
    $dir = __DIR__ . '/../storage/vendor_documents';
    if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) return null;
    $storage = $type . '_' . bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . DIRECTORY_SEPARATOR . $storage)) return null;
    return ['storage_name' => $storage, 'original_name' => basename((string)$file['name'])];
}
