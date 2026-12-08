<?php require_once __DIR__ . '/../config/config.php'; require_once __DIR__ . '/auth.php'; $flash = get_flash(); ?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="description" content="<?= e($description ?? 'Diseño de muebles a medida para transformar tus espacios. Descubre las propuestas de Lúdeno.') ?>"><title><?= e($title ?? APP_NAME) ?></title><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="<?= e(($base ?? '') . 'assets/css/style.css') ?>"><link rel="stylesheet" href="<?= e(($base ?? '') . 'assets/css/logo.css') ?>"><link rel="stylesheet" href="<?= e(($base ?? '') . 'assets/css/professional.css?v=' . filemtime(__DIR__ . '/../assets/css/professional.css')) ?>"></head><body>
<?php if (!($admin ?? false) && basename(dirname($_SERVER['SCRIPT_NAME'] ?? '')) !== 'admin'): ?>
<nav class="navbar" aria-label="Navegación principal">
    <a class="logo-link" href="<?= e(($base ?? '') . 'index.php') ?>"><img class="logo-image" src="<?= e(($base ?? '') . 'assets/images/logo-ludeno-oficial.png') ?>" alt="Lúdeno Ingeniería en Vidrio y Aluminio"></a>
    <div class="nav-links">
        <a href="<?= e(($base ?? '') . 'index.php#catalogo') ?>">Catálogo</a>
        <a href="<?= e(($base ?? '') . 'index.php#contacto') ?>">Contacto</a>
        <?php if (is_logged_in()): ?>
        <a class="nav-admin" href="<?= e(($base ?? '') . 'admin/index.php') ?>" aria-label="Volver a proyectos" title="Volver a proyectos">
            <svg class="nav-admin-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3.75" y="3.75" width="6.5" height="6.5" rx="1"></rect>
                <rect x="13.75" y="3.75" width="6.5" height="6.5" rx="1"></rect>
                <rect x="3.75" y="13.75" width="6.5" height="6.5" rx="1"></rect>
                <rect x="13.75" y="13.75" width="6.5" height="6.5" rx="1"></rect>
            </svg>
            <span>Panel de proyectos</span>
        </a>
        <?php endif; ?>
        <a class="nav-button" href="<?= e(($base ?? '') . 'index.php#contacto') ?>">Hablemos ↗</a>
    </div>
</nav>
<?php endif; ?>
<?php if ($flash): ?><div class="flash <?= e($flash['type']) ?>"><span><?= e($flash['message']) ?></span><?php if (!empty($flash['link'])): ?><a class="flash-link" href="<?= e($flash['link']) ?>"><?= e($flash['linkLabel'] ?? 'Abrir') ?> ↗</a><?php endif; ?></div><?php endif; ?>
