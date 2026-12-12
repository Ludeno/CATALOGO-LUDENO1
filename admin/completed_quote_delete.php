<?php
$admin = true;
require_once __DIR__ . '/../includes/auth.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido.');
}
check_csrf();
$id = max(0, (int)($_POST['id'] ?? 0));
$type = (string)($_POST['type'] ?? '');
if (!$id || !in_array($type, ['catalog', 'mixed'], true)) {
    http_response_code(400);
    exit('Cotización no válida.');
}

if ($type === 'catalog') {
    $delete = db()->prepare('DELETE FROM projects WHERE id = ?');
    $delete->execute([$id]);
} else {
    $delete = db()->prepare('DELETE FROM mixed_quotes WHERE id = ?');
    $delete->execute([$id]);
}

if ($delete->rowCount() > 0) {
    flash('success', 'Cotización eliminada.');
} else {
    flash('error', 'No se encontró la cotización para eliminar.');
}
redirect('module.php?seccion=completed-quotes');
