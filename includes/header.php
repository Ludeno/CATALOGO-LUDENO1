<?php require_once __DIR__ . '/../config/config.php'; require_once __DIR__ . '/auth.php'; require_once __DIR__ . '/site_settings.php'; $flash = get_flash(); $siteSettings = ludeno_site_settings(); ?>
<?php $catalogSearchValue = $_GET['q'] ?? ''; if (!is_string($catalogSearchValue)) $catalogSearchValue = ''; ?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><?php
$metaTitle = $ogTitle ?? $title ?? APP_NAME;
$metaDescription = $ogDescription ?? $description ?? 'Diseño de muebles a medida de Lúdeno.';
$metaUrl = $ogUrl ?? public_url($_SERVER['REQUEST_URI'] ?? '/');
$brandLogoPath = (string)$siteSettings['logo_image'];
$brandLogoSrc = preg_match('~^(?:https?:)?//~i', $brandLogoPath) ? $brandLogoPath : ($base ?? '') . ltrim($brandLogoPath, './');
$metaImagePath = isset($ogImage) ? $ogImage : $brandLogoPath;
if (isset($ogImage) && $metaImagePath !== '' && !preg_match('~^(?:https?:)?//~i', $metaImagePath)) {
    $metaImagePath .= (str_contains($metaImagePath, '?') ? '&' : '?') . 'v=4';
}
$metaImage = $metaImagePath !== '' ? public_url($metaImagePath) : '';
$appIconPath = trim((string)($siteSettings['app_icon_image'] ?? '')) ?: $brandLogoPath;
$appIconUrl = public_image_url($appIconPath);
if ($appIconUrl !== '') {
    $appIconUrl .= (str_contains($appIconUrl, '?') ? '&' : '?') . 'v=' . substr(hash('sha256', $appIconPath), 0, 12);
}
?>
<meta property="og:type" content="website">
<meta property="og:site_name" content="Lúdeno">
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
<meta name="description" content="<?= e($description ?? 'Diseño de muebles a medida para transformar tus espacios. Descubre las propuestas de Lúdeno.') ?>">
<title><?= e($title ?? APP_NAME) ?></title>
<link rel="icon" href="<?= e($appIconUrl) ?>">
<link rel="apple-touch-icon" href="<?= e($appIconUrl) ?>">
<link rel="manifest" href="<?= e(public_url('manifest.php')) ?>?v=<?= e(substr(hash('sha256', $appIconPath), 0, 12)) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(($base ?? '') . 'assets/css/style.css?v=' . filemtime(__DIR__ . '/../assets/css/style.css')) ?>">
<link rel="stylesheet" href="<?= e(($base ?? '') . 'assets/css/logo.css?v=' . filemtime(__DIR__ . '/../assets/css/logo.css')) ?>">
<link rel="stylesheet" href="<?= e(($base ?? '') . 'assets/css/professional.css?v=' . filemtime(__DIR__ . '/../assets/css/professional.css')) ?>">
<?php
$paletteDefinition = ludeno_color_palettes()[$siteSettings['color_palette']];
$paletteColors = $paletteDefinition['colors'];
$themeTokens = ['--deep' => $paletteColors[0], '--teal' => $paletteColors[1], '--gold' => $paletteColors[1], '--orange' => $paletteColors[1], '--mint' => $paletteColors[2], '--sky' => $paletteColors[3], '--cream' => $paletteColors[2], '--ink' => $paletteColors[0], '--line' => $paletteColors[5] ?? $paletteColors[2], '--white' => $paletteColors[4]];
$adminTokens = $siteSettings['color_palette'] === 'ludeno'
    ? ['--admin-blue-1' => '#0b365a', '--admin-blue-2' => '#14618b', '--admin-cyan-1' => '#0785ab', '--admin-cyan-2' => '#35a9c1', '--admin-tint-1' => '#eaf3fa', '--admin-tint-2' => '#e1f2fa', '--admin-tint-3' => '#def4f8', '--admin-tint-4' => '#e8f9fa']
    : ['--admin-blue-1' => $paletteColors[0], '--admin-blue-2' => $paletteColors[3], '--admin-cyan-1' => $paletteColors[1], '--admin-cyan-2' => $paletteColors[3], '--admin-tint-1' => $paletteColors[2], '--admin-tint-2' => $paletteColors[5] ?? $paletteColors[2], '--admin-tint-3' => $paletteColors[4], '--admin-tint-4' => $paletteColors[2]];
$themeTokens = array_merge($themeTokens, $adminTokens);
?>
<style>
:root{<?php foreach ($themeTokens as $token => $value): ?><?= $token ?>:<?= e($value) ?>;<?php endforeach; ?>}
html,body{background-color:var(--cream)!important;color:var(--ink)!important}
.navbar,.catalog-card,.related-card,.service-settings-card,.admin-form,.stats,.table-wrap,.proposal-card,.mixed-quote-card{background-color:var(--white)!important}
.catalog-intro,.catalog-section,.admin-content,.admin-main,.admin-top{background-color:var(--cream)!important}
.catalog-contact,.site-footer,.admin-sidebar,.proposal-view .gallery-project-price,.mixed-quote-total{background-color:var(--deep)!important;color:var(--white)!important}
.catalog-button,.nav-button,.filter.active,.admin-module-link.active,.button:not(.secondary){background-color:var(--gold)!important;color:var(--deep)!important}
.catalog-category-picker-heading .catalog-menu-button{background-color:var(--sky)!important;color:var(--white)!important}
.filter:not(.active),.category-filter-group,.quote-business-conditions{background-color:var(--white)!important;color:var(--deep)!important;border-color:var(--line)!important}
.eyebrow,.catalog-nav-link,.proposal-more-link,.catalog-card h2,.catalog-card h3,.price strong,.service-settings-card h2,.service-settings-card legend,.service-settings-card label{color:var(--deep)!important}
.service-settings-tile,.service-settings-tile:hover{background:linear-gradient(135deg,var(--deep),var(--sky))!important;color:var(--white)!important}
.service-settings-tile:nth-child(2n){background:linear-gradient(135deg,var(--teal),var(--deep))!important}
.service-settings-card input:not([type=radio]):not([type=file]),.service-settings-card textarea,.service-settings-card select{background-color:var(--white)!important;color:var(--ink)!important;border-color:var(--line)!important}
.quote-social-web{background:var(--deep)!important}
.category-sort-item{border-color:var(--line)!important;background:var(--white)!important}
.admin-layout aside,.admin-sidebar{background:linear-gradient(180deg,var(--deep),var(--sky))!important;color:var(--white)!important}
.admin-content{background:linear-gradient(125deg,var(--white),var(--admin-tint-1))!important}
.admin-content .admin-form,.admin-content .table-wrap,.admin-content .stats>div,.admin-content .admin-module-placeholder,.admin-content .service-settings-card,.admin-content .quote-client-data,.admin-content .mixed-quote-items-section,.admin-content .mixed-quote-media-section,.admin-content .mixed-quote-notes,.admin-content .catalog-quote-cover,.admin-content .catalog-proposals-editor,.admin-content .catalog-quote-preview-card,.admin-content .mixed-quote-item,.admin-content .mixed-quote-media-row{border:1px solid var(--admin-blue-2)!important;border-top:3px solid var(--admin-blue-2)!important;border-radius:4px!important;background:linear-gradient(120deg,var(--white),var(--admin-tint-1))!important;box-shadow:0 4px 12px rgba(20,48,69,.08)}
.admin-content table{background:transparent!important}
.admin-content th{border-bottom:2px solid var(--sky)!important;background:linear-gradient(110deg,var(--cream),var(--white))!important;color:var(--deep)!important}
.admin-content td{border-bottom:1px solid var(--line)!important}
.admin-content tbody tr:hover{background:linear-gradient(100deg,var(--cream),var(--white))!important}
.admin-content input:not([type=radio]):not([type=checkbox]):not([type=file]),.admin-content textarea,.admin-content select{border:1px solid var(--admin-blue-2)!important;border-radius:4px!important;background:linear-gradient(120deg,var(--white),var(--admin-tint-1))!important;color:var(--ink)!important}
.admin-content .button:not(.secondary),.admin-content button[type=submit],.admin-content .catalog-button{border:1px solid var(--admin-blue-2)!important;border-radius:4px!important;background:linear-gradient(115deg,var(--admin-blue-2),var(--admin-blue-1))!important;color:var(--white)!important;box-shadow:0 3px 9px rgba(20,48,69,.12)}
.admin-content .button.secondary,.admin-content .category-delete-toggle,.admin-content .proposal-remove,.admin-content .mixed-quote-remove{border:1px solid var(--admin-blue-2)!important;border-radius:4px!important;background:linear-gradient(115deg,var(--white),var(--admin-tint-1))!important;color:var(--deep)!important}
.admin-module-link{border:1px solid rgba(255,255,255,.35)!important;border-radius:4px!important;color:var(--white)!important}
<?php if ($siteSettings['color_palette'] === 'ludeno'): ?>
.admin-module-link:nth-child(1){background:linear-gradient(110deg,var(--admin-blue-1),#15527b)!important}
.admin-module-link:nth-child(2){background:linear-gradient(110deg,#135579,var(--admin-blue-2))!important}
.admin-module-link:nth-child(3){background:linear-gradient(110deg,var(--admin-cyan-1),#16a8c6)!important}
.admin-module-link:nth-child(4){background:linear-gradient(110deg,var(--admin-cyan-2),#65c6d8)!important}
<?php else: ?>
.admin-module-link:nth-child(1){background:linear-gradient(110deg,var(--admin-blue-1),var(--admin-blue-2))!important}
.admin-module-link:nth-child(2){background:linear-gradient(110deg,var(--admin-blue-2),var(--admin-cyan-1))!important}
.admin-module-link:nth-child(3){background:linear-gradient(110deg,var(--admin-cyan-1),var(--admin-cyan-2))!important}
.admin-module-link:nth-child(4){background:linear-gradient(110deg,var(--admin-cyan-2),var(--admin-tint-2))!important}
<?php endif; ?>
.admin-module-link.active{box-shadow:0 4px 12px rgba(9,43,67,.22)!important;filter:saturate(1.08)}
.auth-page .auth-box{border:1px solid var(--sky);border-top:3px solid var(--sky);border-radius:4px;background:linear-gradient(120deg,var(--white),var(--cream))}
.auth-page .auth-box input{border:1px solid var(--sky);border-radius:4px;background:linear-gradient(120deg,var(--white),var(--cream))}
.auth-page .auth-box .button{border:1px solid var(--sky);border-radius:4px;background:linear-gradient(115deg,var(--sky),var(--deep));color:var(--white)}
<?php if ($siteSettings['color_palette'] !== 'ludeno'): ?>
.proposal-view .navbar{background:var(--deep)!important;border-color:var(--gold)!important}
.proposal-view .detail-page{background:var(--cream)!important}
.proposal-view .proposal-board{background:linear-gradient(135deg,var(--white),var(--mint))!important;border-color:var(--sky)!important}
.proposal-view .gallery-project-heading .eyebrow{color:var(--teal)!important}
.proposal-view .gallery-project-price,.proposal-view .gallery-slide-price{background:var(--deep)!important;border-color:var(--sky)!important;border-left-color:var(--gold)!important;color:var(--white)!important}
.proposal-view .gallery-project-price small,.proposal-view .gallery-project-price strong,.proposal-view .gallery-slide-price span{color:var(--gold)!important}
.quote-whatsapp-cta{background:linear-gradient(110deg,var(--deep),var(--sky))!important;border-color:var(--gold)!important;color:var(--white)!important}
.proposal-view .gallery-slide{background:var(--deep)!important;border-color:var(--sky)!important}
.proposal-view .quote-social-links{border-color:var(--line)!important}
.mixed-quote-public-layout{background:var(--cream)!important}
.mixed-quote-public-view .mixed-quote-proposal,.mixed-quote-public-view .mixed-quote-view-item,.catalog-quote-client-preview{background:var(--white)!important;border-color:var(--sky)!important}
.mixed-quote-public-view .mixed-quote-notes,.catalog-image-crop-dialog{background:var(--mint)!important;border-color:var(--sky)!important}
.mixed-quote-public-view .mixed-carousel-slide figcaption,.mixed-quote-public-view .mixed-item-carousel-controls>button{background:var(--deep)!important;border-color:var(--sky)!important;color:var(--gold)!important}
.service-logo-preview{background:var(--cream)!important;border-color:var(--sky)!important}
.service-logo-scale-control input[type=range]{accent-color:var(--teal)}
@media(max-width:700px){.navbar{background:var(--deep)!important;border-color:var(--gold)!important}.header-search-label{background:var(--white)!important}.header-search-label svg{color:var(--deep)!important}.catalog-hero{background:var(--deep)!important}}
<?php endif; ?>
.admin-content .catalog-category-picker-heading{border-color:var(--admin-blue-2)!important;background:linear-gradient(120deg,var(--white),var(--admin-tint-1))!important}
.admin-content .catalog-quote-group{border:1px solid var(--admin-blue-2)!important;border-top:3px solid var(--admin-blue-2)!important;border-radius:4px!important}
.admin-content .catalog-quote-group:nth-child(4n+1){background:linear-gradient(115deg,var(--white),var(--admin-tint-1))!important}
.admin-content .catalog-quote-group:nth-child(4n+2){background:linear-gradient(115deg,var(--white),var(--admin-tint-2))!important}
.admin-content .catalog-quote-group:nth-child(4n+3){background:linear-gradient(115deg,var(--white),var(--admin-tint-3))!important}
.admin-content .catalog-quote-group:nth-child(4n){background:linear-gradient(115deg,var(--white),var(--admin-tint-4))!important}
.service-settings-tile,.service-settings-tile:hover{color:var(--white)!important}
<?php if ($siteSettings['color_palette'] === 'ludeno'): ?>
.service-settings-dashboard .tile-prices{background:linear-gradient(145deg,#16a34a,#22c55e)!important;color:#fff!important}
.service-settings-dashboard .tile-specs{background:linear-gradient(145deg,#d1a923,#ead46a)!important;color:#292516!important}
.service-settings-dashboard .tile-add{background:linear-gradient(145deg,#c92c3a,#e64a55)!important;color:#fff!important}
.service-settings-dashboard .tile-business{background:linear-gradient(145deg,#087bb8,#25a1d0)!important;color:#fff!important}
.service-settings-dashboard .tile-services{background:linear-gradient(145deg,#7549bc,#9771d3)!important;color:#fff!important}
.service-settings-dashboard .tile-order{background:linear-gradient(145deg,#bca22b,#e0c849)!important;color:#302910!important}
.service-settings-dashboard .tile-logo{background:linear-gradient(145deg,#58372b,#80533c)!important;color:#fff!important}
<?php else: ?>
.service-settings-dashboard .tile-prices{background:linear-gradient(145deg,var(--admin-cyan-1),var(--admin-cyan-2))!important;color:var(--white)!important}
.service-settings-dashboard .tile-specs{background:linear-gradient(145deg,var(--gold),var(--sky))!important;color:var(--deep)!important}
.service-settings-dashboard .tile-add{background:linear-gradient(145deg,var(--deep),var(--teal))!important;color:var(--white)!important}
.service-settings-dashboard .tile-business{background:linear-gradient(145deg,var(--sky),var(--deep))!important;color:var(--white)!important}
.service-settings-dashboard .tile-services{background:linear-gradient(145deg,var(--teal),var(--sky))!important;color:var(--white)!important}
.service-settings-dashboard .tile-order{background:linear-gradient(145deg,var(--deep),var(--sky))!important;color:var(--white)!important}
.service-settings-dashboard .tile-logo{background:linear-gradient(145deg,var(--deep),var(--teal))!important;color:var(--white)!important}
<?php endif; ?>
</style>
</head><body<?= !empty($proposalPage) ? ' class="proposal-view"' : '' ?> style="--ludeno-logo-scale:<?= e((string)((int)$siteSettings['logo_scale'] / 100)) ?>">
<?php if (!($admin ?? false) && basename(dirname($_SERVER['SCRIPT_NAME'] ?? '')) !== 'admin'): ?>
<nav class="navbar" aria-label="Navegación principal">
    <a class="logo-link" href="<?= e(($base ?? '') . 'index.php') ?>"><img class="logo-image" src="<?= e($brandLogoSrc) ?>" alt="Lúdeno Ingeniería en Vidrio y Aluminio"></a>
    <button class="mobile-menu-toggle" type="button" aria-expanded="false" aria-controls="primaryNavLinks" aria-label="Abrir menú"><span></span><span></span><span></span></button>
    <div class="nav-links" id="primaryNavLinks">
        <a class="catalog-nav-link" href="<?= e(($base ?? '') . 'index.php#catalogo') ?>">Catálogo</a>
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
    <form class="header-search" action="<?= e(($base ?? '') . 'index.php#catalogo') ?>" method="get" role="search">
        <label class="header-search-label">
            <span class="visually-hidden">Buscar propuestas por espacio, categoría o nombre</span>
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
