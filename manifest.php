<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/site_settings.php';

$settings = ludeno_site_settings();
$palette = ludeno_color_palettes()[$settings['color_palette']];
$iconUrl = public_image_url((string)$settings['app_icon_image']);
if ($iconUrl !== '') {
    $iconUrl .= (str_contains($iconUrl, '?') ? '&' : '?') . 'v=' . substr(hash('sha256', (string)$settings['app_icon_image']), 0, 12);
}
$icon = ['src' => $iconUrl, 'purpose' => 'any'];

if (preg_match('/^\d+x\d+$/', (string)$settings['app_icon_size'])) {
    $icon['sizes'] = (string)$settings['app_icon_size'];
}

$baseUrl = rtrim(app_base_url(), '/') . '/';
$manifest = [
    'id' => $baseUrl,
    'name' => 'Lúdeno',
    'short_name' => 'Lúdeno',
    'description' => 'Diseño de muebles a medida',
    'start_url' => public_url('index.php'),
    'scope' => $baseUrl,
    'display' => 'standalone',
    'background_color' => $palette['colors'][2],
    'theme_color' => $palette['colors'][0],
    'icons' => [$icon],
];

header('Content-Type: application/manifest+json; charset=utf-8');
header('Cache-Control: no-cache, must-revalidate');
echo json_encode($manifest, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
