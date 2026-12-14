<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/site_settings.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $values = [];
    foreach (['name', 'email', 'subject', 'message'] as $field) {
        if (!isset($_POST[$field]) || !is_string($_POST[$field])) {
            flash('error', 'Completa todos los campos correctamente.');
            redirect('index.php#contacto');
        }
        $values[$field] = trim($_POST[$field]);
    }

    $name = $values['name'];
    $email = $values['email'];
    $subject = $values['subject'];
    $message = $values['message'];
    $now = time();
    $recentSubmissions = array_values(array_filter(
        $_SESSION['contact_submissions'] ?? [],
        static fn($timestamp) => is_int($timestamp) && $timestamp > $now - 3600
    ));

    if (!empty($_POST['website'] ?? '') || !$name || !$subject || !$message) {
        flash('error', 'Completa todos los campos correctamente.');
    } elseif (count($recentSubmissions) >= 5 || (!empty($recentSubmissions) && end($recentSubmissions) > $now - 30)) {
        flash('error', 'Espera un momento antes de enviar otra consulta.');
    } elseif (mb_strlen($name, 'UTF-8') > 120 || mb_strlen($email, 'UTF-8') > 160 ||
        mb_strlen($subject, 'UTF-8') > 180 || mb_strlen($message, 'UTF-8') > 5000 ||
        !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash('error', 'Completa todos los campos correctamente.');
    } else {
        $query = db()->prepare('INSERT INTO messages (name,email,subject,message) VALUES (?,?,?,?)');
        $query->execute([$name, $email, $subject, $message]);
        $_SESSION['contact_submissions'] = [...$recentSubmissions, $now];

        $whatsappMessage = implode("\n", [
            'Hola, quiero solicitar una asesoría de diseño.',
            '',
            'Nombre: ' . $name,
            'Correo: ' . $email,
            'Espacio a diseñar: ' . $subject,
            'Detalles: ' . $message,
        ]);
        redirect(ludeno_whatsapp_link($whatsappMessage));
    }
}

redirect('index.php#contacto');
