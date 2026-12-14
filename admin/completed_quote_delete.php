<?php
$admin = true;
require_once __DIR__ . '/../includes/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido.');
}
check_csrf();

$type = (string)($_POST['type'] ?? '');
$id = max(0, (int)($_POST['id'] ?? 0));
if ($id < 1 || !in_array($type, ['catalog', 'mixed'], true)) {
    flash('error', 'No se pudo identificar la cotización.');
    redirect('module.php?seccion=completed-quotes');
}

try {
    if ($type === 'catalog') {
        // Catalog projects are also shown publicly: remove only the client
        // data so the furniture and its images remain in the catalog.
        $delete = db()->prepare("UPDATE projects SET client_name = '', client_phone = '' WHERE id = ? AND (COALESCE(client_name, '') <> '' OR COALESCE(client_phone, '') <> '')");
        $delete->execute([$id]);
        if ($delete->rowCount() < 1) {
            throw new RuntimeException('No se encontró ese cliente o ya fue eliminado.');
        }
        flash('success', 'Cliente eliminado de las cotizaciones realizadas. El mueble sigue en el catálogo.');
    } else {
        $delete = db()->prepare('DELETE FROM mixed_quotes WHERE id = ?');
        $delete->execute([$id]);
        if ($delete->rowCount() < 1) {
            throw new RuntimeException('No se encontró esa cotización mixta o ya fue eliminada.');
        }
        flash('success', 'Cotización mixta eliminada.');
    }
} catch (Throwable $error) {
    flash('error', $error instanceof RuntimeException ? $error->getMessage() : 'No se pudo eliminar la cotización.');
}

redirect('module.php?seccion=completed-quotes');
