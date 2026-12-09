<?php
require_once __DIR__ . '/config/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (!$name || !filter_var($email, FILTER_VALIDATE_EMAIL) || !$subject || !$message) {
        flash('error', 'Completa todos los campos correctamente.');
    } else {
        $query = db()->prepare('INSERT INTO messages (name,email,subject,message) VALUES (?,?,?,?)');
        $query->execute([$name, $email, $subject, $message]);

        $whatsappMessage = implode("\n", [
            'Hola, quiero solicitar una asesoría de diseño.',
            '',
            'Nombre: ' . $name,
            'Correo: ' . $email,
            'Espacio a diseñar: ' . $subject,
            'Detalles: ' . $message,
        ]);
        redirect('https://wa.me/59174850831?text=' . rawurlencode($whatsappMessage));
    }
}

redirect('index.php#contacto');
