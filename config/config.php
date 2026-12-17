<?php
declare(strict_types=1);

// Carga un archivo .env local sin instalar Composer.
$envFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
if (is_readable($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if (str_starts_with($line, "\xEF\xBB\xBF")) $line = substr($line, 3);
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
    return (string)($_ENV[$key] ?? ($actual !== false ? $actual : $default));
}

define('DB_DRIVER', env_value('DB_DRIVER', 'mysql'));
define('DB_PORT', env_value('DB_PORT', DB_DRIVER === 'pgsql' ? '5432' : '3306'));
define('DB_HOST', env_value('DB_HOST', '127.0.0.1'));
define('DB_NAME', env_value('DB_NAME', 'portfolio_db'));
define('DB_USER', env_value('DB_USER', 'root'));
define('DB_PASS', env_value('DB_PASS', ''));
define('APP_NAME', env_value('APP_NAME', 'Ludeno Portfolio'));
define('APP_URL', rtrim(env_value('APP_URL', ''), '/'));

function app_base_url(): string
{
    if (APP_URL !== '') return APP_URL;

    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    if (!preg_match('/^[a-z0-9.:[\]-]+$/i', $host)) $host = 'localhost';

    $appRoot = realpath(dirname(__DIR__));
    $documentRoot = realpath((string)($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $mount = '';
    if ($appRoot !== false && $documentRoot !== false) {
        $appPath = rtrim(str_replace('\\', '/', $appRoot), '/');
        $documentPath = rtrim(str_replace('\\', '/', $documentRoot), '/');
        $prefix = rtrim(strtolower($documentPath), '/') . '/';
        if (strtolower($appPath) === strtolower($documentPath)) {
            $mount = '';
        } elseif (str_starts_with(strtolower($appPath), $prefix)) {
            $relative = trim(substr($appPath, strlen($documentPath)), '/');
            $mount = '/' . implode('/', array_map('rawurlencode', explode('/', $relative)));
        }
    }

    if ($mount === '') {
        $scriptDirectory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
        $scriptDirectory = preg_replace('~/(?:admin|p|q)(?:/.*)?$~i', '', $scriptDirectory) ?? $scriptDirectory;
        $mount = rtrim($scriptDirectory, '/.');
    }
    return $scheme . '://' . $host . $mount;
}

function public_url(string $path = ''): string
{
    if (preg_match('~^https?://~i', $path)) return $path;

    if (str_starts_with($path, '//')) return 'https:' . $path;
    return rtrim(app_base_url(), '/') . '/' . ltrim($path, '/');
}

function public_image_url(string $path): string
{
    $path = trim($path);
    if ($path === '') return '';

    if (preg_match('~^https?://~i', $path)) {
        $parts = parse_url($path);
        $host = strtolower((string)($parts['host'] ?? ''));
        if (!in_array($host, ['localhost', '127.0.0.1', '::1'], true)) return $path;

        $localPath = rawurldecode((string)($parts['path'] ?? ''));
        if (preg_match('~/(assets/.*|image\.php)$~i', $localPath, $match)) {
            $path = $match[1] . (!empty($parts['query']) ? '?' . $parts['query'] : '');
        } else {
            return '';
        }
    }

    if (str_starts_with($path, '//')) return 'https:' . $path;
    $path = preg_replace('~^(?:(?:\.\./)|(?:\./))+~', '', $path) ?? $path;
    if (preg_match('~^/?assets/uploads/([^/\\\\?#]+)$~i', $path, $match)) {
        return public_url('media.php?file=' . rawurlencode(rawurldecode($match[1])));
    }
    return public_url($path);
}

function public_preview_image(array $candidates): string
{
    $root = realpath(__DIR__ . DIRECTORY_SEPARATOR . '..');

    foreach ($candidates as $candidate) {
        if (!is_string($candidate) || trim($candidate) === '') continue;
        $candidate = trim($candidate);

        if (preg_match('~^(?:https?:)?//~i', $candidate)) {
            $parts = parse_url(str_starts_with($candidate, '//') ? 'https:' . $candidate : $candidate);
            $host = strtolower((string)($parts['host'] ?? ''));
            if (!in_array($host, ['localhost', '127.0.0.1', '::1'], true)) return $candidate;
            $localPath = rawurldecode((string)($parts['path'] ?? ''));
            if (!preg_match('~/(assets/.*|image\.php)$~i', $localPath, $match)) continue;
            $candidate = $match[1] . (!empty($parts['query']) ? '?' . $parts['query'] : '');
        }
        if (preg_match('~^image\.php\?id=[a-f0-9]+$~i', $candidate) && is_file(__DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'image.php')) {
            return public_image_url($candidate);
        }

        if ($root === false) continue;
        $candidatePath = preg_replace('~^(?:(?:\.\./)|(?:\./))+~', '', $candidate) ?? $candidate;
        $relativePath = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, ltrim($candidatePath, '/\\'));
        $imagePath = realpath($root . DIRECTORY_SEPARATOR . $relativePath);
        if ($imagePath !== false && str_starts_with($imagePath, $root . DIRECTORY_SEPARATOR) && is_file($imagePath)) {
            return public_image_url($candidatePath);
        }
    }

    return '';
}

if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    // Duración temporal para probar el vencimiento automático de la sesión.
    $sessionLifetime = 60 * 10;
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.gc_maxlifetime', (string)$sessionLifetime);
    session_set_cookie_params([
        'lifetime' => $sessionLifetime,
        'httponly' => true,
        'secure' => env_value('RENDER') === 'true'
            || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https',
        'samesite' => 'Lax',
    ]);
    session_start();
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        try {
        $pdo = new PDO(
            DB_DRIVER === 'pgsql'
                ? 'pgsql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';sslmode=' . env_value('DB_SSLMODE', 'require')
                : 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );
        } catch (PDOException $exception) {
            $code = (string)$exception->getCode();
            $driverCode = (int)($exception->errorInfo[1] ?? 0);
            error_log('Ludeno: error de conexion PDO. SQLSTATE=' . $code . ' driver=' . $driverCode);
            if (PHP_SAPI === 'cli') throw $exception;
            http_response_code(503);
            exit('No se pudo conectar a la base de datos. Codigo: ' . htmlspecialchars((string)($driverCode ?: $code), ENT_QUOTES, 'UTF-8'));
        }
    }
    return $pdo;
}

function e(?string $value): string { return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8'); }
function redirect(string $url): never { header('Location: ' . $url); exit; }
function csrf_token(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function check_csrf(): void
{
    $sessionToken = $_SESSION['csrf'] ?? null;
    $submittedToken = $_POST['csrf'] ?? null;
    if (!is_string($sessionToken) || !is_string($submittedToken) || !hash_equals($sessionToken, $submittedToken)) {
        http_response_code(419);
        exit('Token de seguridad inválido.');
    }
}
function flash(string $type, string $message, ?string $link = null, ?string $linkLabel = null): void { $_SESSION['flash'] = compact('type', 'message', 'link', 'linkLabel'); }
function get_flash(): ?array { $flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $flash; }
