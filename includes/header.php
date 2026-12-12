<?php require_once __DIR__ . '/../config/config.php'; require_once __DIR__ . '/auth.php'; require_once __DIR__ . '/site_settings.php'; $flash = get_flash(); $siteSettings = ludeno_site_settings(); ?>
<?php $catalogSearchValue = $_GET['q'] ?? ''; if (!is_string($catalogSearchValue)) $catalogSearchValue = ''; ?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><?php
$metaTitle = $ogTitle ?? $title ?? APP_NAME;
$metaDescription = $ogDescription ?? $description ?? 'DiseÃ±o de muebles a medida de LÃºdeno.';
$metaUrl = $ogUrl ?? public_url($_SERVER['REQUEST_URI'] ?? '/');
$brandLogoPath = (string)$siteSettings['logo_image'];
$brandLogoSrc = preg_match('~^(?:https?:)?//~i', $brandLogoPath) ? $brandLogoPath : ($base ?? '') . ltrim($brandLogoPath, './');
$metaImagePath = isset($ogImage) ? $ogImage : $brandLogoPath;
if (isset($ogImage) && $metaImagePath !== '' && !preg_match('~^(?:https?:)?//~i', $metaImagePath)) {
    $metaImagePath .= (str_contains($metaImagePath, '?') ? '&' : '?') . 'v=4';
}
$metaImage = $metaImagePath !== '' ? public_url($metaImagePath) : '';
?>
<meta property="og:type" content="website">
<meta property="og:site_name" content="LÃºdeno">
<meta property="og:title" content="<?= e($metaTitle) ?>">
<meta property="og:description" content="<?= e($metaDescription) ?>">
<meta property="og:url" content="<?= e($metaUrl) ?>">
<?php if ($metaImage !== ''): ?>
<meta property="og:image" content="<?= e($metaImage) ?>">
<meta property="og:image:secure_url" content="<?= e($metaImage) ?>">
<meta property="og:image:alt" content="<?= e($metaTitle) ?>">
<?php endif; ?>
<meta name="twitter:card" content="<?= $metaImage !== '' ? 'summary_large_image' : 'summary' ?>">
<meta name="twitter:title" content="<?= e($metaTitle) ?>">
<meta name="twitter:description" content="<?= e($metaDescription) ?>">
<?php if ($metaImage !== ''): ?><meta name="twitter:image" content="<?= e($metaImage) ?>"><?php endif; ?>
<meta name="description" content="<?= e($description ?? 'DiseÃ±o de muebles a medida para transformar tus espacios. Descubre las propuestas de LÃºdeno.') ?>">
<title><?= e($title ?? APP_NAME) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(($base ?? '') . 'assets/css/style.css') ?>">
<link rel="stylesheet" href="<?= e(($base ?? '') . 'assets/css/logo.css') ?>">
<link rel="stylesheet" href="<?= e(($base ?? '') . 'assets/css/professional.css?v=' . filemtime(__DIR__ . '/../assets/css/professional.css')) ?>">
<?php
$paletteDefinition = ludeno_color_palettes()[$siteSettings['color_palette']];
$paletteColors = $paletteDefinition['colors'];
$themeTokens = ['--deep' => $paletteColors[0], '--teal' => $paletteColors[3], '--gold' => $paletteColors[1], '--orange' => $paletteColors[1], '--mint' => $paletteColors[2], '--sky' => $paletteColors[3], '--cream' => $paletteColors[2], '--white' => '#ffffff'];
?>
<style>:root{<?php foreach ($themeTokens as $token => $value): ?><?= $token ?>:<?= e($value) ?>;<?php endforeach; ?>}</style>
</head><body<?= !empty($proposalPage) ? ' class="proposal-view"' : '' ?>>
<?php if (!($admin ?? false) && basename(dirname($_SERVER['SCRIPT_NAME'] ?? '')) !== 'admin'): ?>
<nav class="navbar" aria-label="NavegaciÃ³n principal">
    <a class="logo-link" href="<?= e(($base ?? '') . 'index.php') ?>"><img class="logo-image" src="<?= e($brandLogoSrc) ?>" alt="LÃºdeno IngenierÃ­a en Vidrio y Aluminio"></a>
    <button class="mobile-menu-toggle" type="button" aria-expanded="false" aria-controls="primaryNavLinks" aria-label="Abrir menÃº"><span></span><span></span><span></span></button>
    <div class="nav-links" id="primaryNavLinks">
        <a class="catalog-nav-link" href="<?= e(($base ?? '') . 'index.php#catalogo') ?>">CatÃ¡logo</a>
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
        <a class="nav-button" href="<?= e(($base ?? '') . 'index.php#contacto') ?>">Hablemos â†—</a>
    </div>
    <form class="header-search" action="<?= e(($base ?? '') . 'index.php#catalogo') ?>" method="get" role="search">
        <label class="header-search-label">
            <span class="visually-hidden">Buscar propuestas por espacio, categorÃ­a o nombre</span>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                <circle cx="10.8" cy="10.8" r="6.8"></circle>
                <path d="m16 16 4.5 4.5"></path>
            </svg>
            <input id="catalogSearch" name="q" type="search" list="catalogSearchSuggestions" value="<?= e($catalogSearchValue) ?>" placeholder="Ej.: cocina, sala..." autocomplete="off" title="Prueba con: cocina, sala o dormitorio">
            <datalist id="catalogSearchSuggestions">
                <option value="Cocina">
                <option value="Sala">
                <option value="Dormitorio">
                <option value="Muebles Especiales">
            </datalist>
        </label>
    </form>
</nav>
<?php endif; ?>
<?php if ($flash): ?><div class="flash <?= e($flash['type']) ?>"><span><?= e($flash['message']) ?></span><?php if (!empty($flash['link'])): ?><a class="flash-link" href="<?= e($flash['link']) ?>"><?= e($flash['linkLabel'] ?? 'Abrir') ?> â†—</a><?php endif; ?></div><?php endif; ?>
