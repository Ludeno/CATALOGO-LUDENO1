<?php
declare(strict_types=1);

// Carga un archivo .env local sin instalar Composer.
$envFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
if (is_readable($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        if (($value[0] ?? '') === '"' && ($value[strlen($value) - 1] ?? '') === '"') $value = substr($value, 1, -1);
        $_ENV[$key] = $value;
    }
}

function env_value(string $key, string $default = ''): string
{
     $actual = getenv($key);
    return $actual !== false ? $actual : (string)($_ENV[$key] ?? $default);
}

define('DB_DRIVER', env_value('DB_DRIVER', 'mysql'));
define('DB_PORT', env_value('DB_PORT', DB_DRIVER === 'pgsql' ? '5432' : '3306'));
define('DB_HOST', env_value('DB_HOST', '127.0.0.1'));
define('DB_NAME', env_value('DB_NAME', 'portfolio_db'));
define('DB_USER', env_value('DB_USER', 'root'));
define('DB_PASS', env_value('DB_PASS', ''));
define('APP_NAME', env_value('APP_NAME', 'Ludeno Portfolio'));

if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly'=>true, 'secure'=>env_value('RENDER') === 'true' || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'), 'samesite'=>'Lax']);
    session_start();
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            DB_DRIVER === 'pgsql'
                ? 'pgsql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';sslmode=' . env_value('DB_SSLMODE', 'require')
                : 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );
    }
    return $pdo;
}

function e(?string $value): string { return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8'); }
function redirect(string $url): never { header('Location: ' . $url); exit; }
function csrf_token(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function check_csrf(): void { if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) { http_response_code(419); exit('Token de seguridad inválido.'); } }
function flash(string $type, string $message, ?string $link = null, ?string $linkLabel = null): void { $_SESSION['flash'] = compact('type', 'message', 'link', 'linkLabel'); }
function get_flash(): ?array { $flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $flash; }
