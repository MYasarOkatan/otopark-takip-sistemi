<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

// Belgeler web kökünden doğrudan erişilemez; yalnızca süper admin bu betik üzerinden görüntüleyebilir.
require_method('GET');
$u = current_user();
if (!$u || $u['role'] !== 'admin') {
    log_action('unauthorized_access', 'view_document.php');
    http_response_code(403);
    exit('Erişim engellendi.');
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    http_response_code(400);
    exit('Geçersiz istek.');
}

$st = db()->prepare('SELECT document_path FROM users WHERE id = ?');
$st->execute([$id]);
$row = $st->fetch();

// Yol, yalnızca bizim ürettiğimiz biçimle eşleşirse kullanılır (path traversal engeli)
if (!$row || !$row['document_path'] || !preg_match('/^[a-f0-9]{32}\.(pdf|jpg|png)$/', $row['document_path'])) {
    http_response_code(404);
    exit('Belge bulunamadı.');
}

$file = DOCUMENT_DIR . '/' . $row['document_path'];
if (!is_file($file)) {
    http_response_code(404);
    exit('Belge dosyası bulunamadı.');
}

$types = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'png' => 'image/png'];
$ext   = pathinfo($file, PATHINFO_EXTENSION);

log_action('document_viewed', 'user_id=' . $id);

header('Content-Type: ' . $types[$ext]);
header('Content-Length: ' . filesize($file));
header('Content-Disposition: inline; filename="belge-' . $id . '.' . $ext . '"');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; img-src 'self' data:; style-src 'unsafe-inline'; sandbox");
header('Cache-Control: private, no-store');
readfile($file);
