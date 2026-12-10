<?php
declare(strict_types=1);

$file = $_GET['file'] ?? '';
if (!is_string($file) || !preg_match('/^[a-zA-Z0-9_-]+\.(?:jpe?g|png|webp|gif)$/iD', $file)) {
    http_response_code(404);
    exit;
}

$uploadRoot = realpath(__DIR__ . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads');
$imagePath = $uploadRoot === false ? false : realpath($uploadRoot . DIRECTORY_SEPARATOR . $file);
if ($uploadRoot === false || $imagePath === false || !str_starts_with($imagePath, $uploadRoot . DIRECTORY_SEPARATOR) || !is_file($imagePath)) {
    http_response_code(404);
    exit;
}

$mime = (new finfo(FILEINFO_MIME_TYPE))->file($imagePath);
$allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
if (!in_array($mime, $allowedTypes, true)) {
    http_response_code(404);
    exit;
}

header('Content-Type: ' . $mime);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=86400');
header('Content-Length: ' . filesize($imagePath));
readfile($imagePath);
