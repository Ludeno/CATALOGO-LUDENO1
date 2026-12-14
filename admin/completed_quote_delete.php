<?php
$admin = true;
require_once __DIR__ . '/../includes/auth.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido.');
}
check_csrf();
flash('error', 'No se eliminó nada. La eliminación de cotizaciones está deshabilitada para conservar los registros.');
redirect('module.php?seccion=completed-quotes');
