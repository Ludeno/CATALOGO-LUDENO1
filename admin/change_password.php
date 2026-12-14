<?php
$admin = true;
require_once __DIR__ . '/../includes/auth.php';
require_login();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    $q = db()->prepare('SELECT password FROM users WHERE id = ?');
    $q->execute([$_SESSION['user']['id']]);
    $user = $q->fetch();

    if (!$user || !password_verify($current, $user['password'])) {
        $error = 'La contraseña actual no es correcta.';
    } elseif (strlen($new) < 12) {
        $error = 'La nueva contraseña debe tener al menos 12 caracteres.';
    } elseif ($new !== $confirm) {
        $error = 'Las contraseñas nuevas no coinciden.';
    } else {
        $q = db()->prepare('UPDATE users SET password = ? WHERE id = ?');
        $q->execute([password_hash($new, PASSWORD_DEFAULT), $_SESSION['user']['id']]);
        flash('success', 'Contraseña actualizada correctamente.');
        redirect('index.php');
    }
}

$title = 'Cambiar contraseña'; $base = '../';
include __DIR__ . '/../includes/header.php';
?>
<main class="auth-page"><div class="auth-box"><a class="logo-link" href="index.php"><img class="logo-image" src="../assets/images/logo-ludeno.svg" alt="Ludeno"></a><p class="eyebrow">SEGURIDAD</p><h1>Cambiar contraseña.</h1><?php if ($error): ?><div class="flash error"><?= e($error) ?></div><?php endif; ?><form method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><label>Contraseña actual<input type="password" name="current_password" required></label><label>Nueva contraseña<input type="password" name="new_password" minlength="12" required></label><label>Confirmar contraseña<input type="password" name="confirm_password" minlength="12" required></label><button class="catalog-button" type="submit">GUARDAR CONTRASEÑA ↗</button></form></div></main><?php include __DIR__ . '/../includes/footer.php'; ?>
