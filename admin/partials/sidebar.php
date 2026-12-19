<?php
$activeAdminMenu = $activeAdminMenu ?? 'projects';
$quotationModules = [
    'catalog-quotes' => ['icon' => '▣', 'label' => 'Cotizaciones de catálogo'],
    'mixed-quotes' => ['icon' => '▤', 'label' => 'Cotizaciones de catálogo mixtas'],
    'completed-quotes' => ['icon' => '✓', 'label' => 'Cotizaciones realizadas'],
    'service-updates' => ['icon' => '⚙', 'label' => 'Actualización de datos de servicios'],
];
?>
<aside class="admin-sidebar">
    <a class="brand admin-brand" href="index.php"><img src="<?= e($brandLogoSrc ?? '../assets/images/logo-ludeno-oficial.png') ?>" alt=""><span>Lúdeno</span></a>
    <p class="eyebrow">ADMINISTRACIÓN</p>
    <details class="admin-module-group" id="adminModuleGroup">
        <summary class="admin-module-toggle">
            <span class="admin-module-toggle-icon" aria-hidden="true">▣</span>
            <span class="admin-module-toggle-label">COTIZACI&#211;N DE LOS SERVICIOS</span>
            <span class="admin-module-toggle-chevron" aria-hidden="true">⌄</span>
        </summary>
        <nav class="admin-module-links" aria-label="Módulos de cotización">
            <?php foreach ($quotationModules as $slug => $module): ?>
                <a class="admin-module-link<?= $activeAdminMenu === $slug ? ' active' : '' ?>" href="<?= $slug === 'service-updates' ? 'service_settings.php' : 'module.php?seccion=' . rawurlencode($slug) ?>">
                    <span class="admin-module-icon" aria-hidden="true"><?= e($module['icon']) ?></span>
                    <span><?= e($module['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
    </details>

    <a class="side-link" href="../index.php" target="_blank" rel="noopener noreferrer">↗ Ver catálogo público</a>
    <form method="post" action="logout.php">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <button class="side-link" type="submit">↪ Cerrar sesión</button>
    </form>
</aside>
