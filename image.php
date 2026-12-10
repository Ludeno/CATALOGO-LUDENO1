<?php
require_once __DIR__ . '/config/config.php';

$id = $_GET['id'] ?? '';
if (!is_string($id) || !preg_match('/^[a-f0-9]{32}$/D', $id)) {
    http_response_code(404);
    exit;
}

if (DB_DRIVER === 'pgsql') {
    $query = db()->prepare('SELECT mime, content_base64 AS content FROM project_images WHERE id = ?');
    $query->execute([$id]);
    $image = $query->fetch();
    $bytes = $image ? base64_decode($image['content'], true) : false;
} else {
    $query = db()->prepare('SELECT mime, content FROM project_images WHERE id = ?');
    $query->execute([$id]);
    $image = $query->fetch();
    $bytes = $image['content'] ?? false;
}

if (!$image || !in_array($image['mime'], ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true) || !is_string($bytes)) {
    http_response_code(404);
    exit;
}

header('Content-Type: ' . $image['mime']);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=86400');
header('Content-Length: ' . strlen($bytes));
echo $bytes;
