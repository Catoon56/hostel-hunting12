<?php
require_login(); ensure_vendor_documents_table(); $id = (int)($_GET['id'] ?? 0); $stmt = db()->prepare('SELECT * FROM vendor_documents WHERE id = ? LIMIT 1'); $stmt->execute([$id]); $doc = $stmt->fetch(); $user = current_user();
if (!$doc || !($user['role'] === 'admin' || ($user['role'] === 'vendor' && (int)$doc['vendor_id'] === (int)$user['id']))) { http_response_code(403); exit('Not authorized.'); }
$path = __DIR__ . '/../storage/vendor_documents/' . basename($doc['storage_name']); if (!is_file($path)) { http_response_code(404); exit('Document not found.'); }
header('Content-Type: ' . (mime_content_type($path) ?: 'application/octet-stream')); header('Content-Length: ' . filesize($path)); header('Content-Disposition: inline; filename="' . str_replace('"', '', $doc['original_name']) . '"'); readfile($path); exit;
