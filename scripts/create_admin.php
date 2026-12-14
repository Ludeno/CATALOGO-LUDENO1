<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/config.php';

$username = trim((string)($argv[1] ?? ''));
$fullName = trim((string)($argv[2] ?? ''));
if (!preg_match('/^[a-zA-Z0-9._-]{1,80}$/D', $username) || $fullName === '' || mb_strlen($fullName, 'UTF-8') > 120) {
    fwrite(STDERR, "Uso: php scripts/create_admin.php <usuario> <nombre completo>\n");
    exit(1);
}

fwrite(STDOUT, "Contraseña nueva (mínimo 12 caracteres): ");
$input = fgets(STDIN);
$password = $input === false ? '' : rtrim($input, "\r\n");
if (strlen($password) < 12 || strlen($password) > 4096) {
    fwrite(STDERR, "\nLa contraseña debe tener entre 12 y 4096 bytes.\n");
    exit(1);
}

$statement = db()->prepare('INSERT INTO users (username, password, full_name) VALUES (?, ?, ?)');
$statement->execute([$username, password_hash($password, PASSWORD_DEFAULT), $fullName]);
fwrite(STDOUT, "\nCuenta administrativa creada.\n");
