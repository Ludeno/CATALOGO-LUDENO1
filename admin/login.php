<?php
require_once __DIR__ . '/../includes/auth.php';
if (is_logged_in()) redirect('index.php');
$error = '';
$now = time();
$loginAttempts = array_values(array_filter(
    $_SESSION['admin_login_attempts'] ?? [],
    static fn($timestamp) => is_int($timestamp) && $timestamp > $now - 900
));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $username = $_POST['username'] ?? null;
    $password = $_POST['password'] ?? null;
    if (count($loginAttempts) >= 5) {
        $error = 'Demasiados intentos. Espera 15 minutos antes de volver a intentarlo.';
    } elseif (is_string($username) && is_string($password)) {
        $query = db()->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
        $query->execute([trim($username)]);
        $user = $query->fetch();
        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            unset($_SESSION['csrf']);
            unset($_SESSION['admin_login_attempts']);
            $_SESSION['user'] = ['id' => $user['id'], 'name' => $user['full_name']];
            redirect('index.php');
        }
        $loginAttempts[] = $now;
        $_SESSION['admin_login_attempts'] = $loginAttempts;
        $error = count($loginAttempts) >= 5
            ? 'Demasiados intentos. Espera 15 minutos antes de volver a intentarlo.'
            : 'Usuario o contraseña incorrectos.';
    } else {
        $error = 'Usuario o contraseña incorrectos.';
    }
}
$title = 'Acceso administrador';
$base = '../';
include __DIR__ . '/../includes/header.php';
?>
<main class="auth-page"><div class="auth-box">
    <a class="logo-link" href="../index.php"><img class="logo-image" src="<?= e($brandLogoSrc) ?>" alt="Lúdeno"></a>
    <p class="eyebrow">PANEL ADMINISTRATIVO</p>
    <h1>Bienvenido de nuevo.</h1><?php if ($error): ?><div class="flash error"><?= e($error) ?></div>
        <?php endif; ?><form method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><label>Usuario<input name="username" required autofocus></label>
        <label>Contraseña<input type="password" name="password" required>
</label><button class="button" type="submit">Entrar ↗</button></form></div></main><?php include __DIR__ . '/../includes/footer.php'; ?>
