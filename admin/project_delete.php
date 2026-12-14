<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('index.php');
check_csrf();
$id = max(0, (int)($_POST['id'] ?? 0));
$q = db()->prepare('DELETE FROM projects WHERE id=?');
$q->execute([$id]);
flash('success', 'Mueble eliminado.');
if (($_GET['return_to'] ?? '') === 'service-settings') {
    $categoryId = max(0, (int)($_GET['categoria_id'] ?? 0));
    redirect('service_settings.php?panel=services-order' . ($categoryId > 0 ? '&categoria_id=' . $categoryId . '#service-category-' . $categoryId : ''));
}
redirect('index.php');
