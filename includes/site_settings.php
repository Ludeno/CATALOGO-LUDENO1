<?php
require_once __DIR__ . '/../config/config.php';

function ludeno_color_palettes(): array
{
    return [
        'ludeno' => ['name' => 'Lúdeno', 'colors' => ['#092b43', '#edc84a', '#f7f4ec', '#153e5a', '#ffffff']],
        'ocean' => ['name' => 'Azul océano', 'colors' => ['#112d4e', '#3f72af', '#dbe2ef', '#8ecae6', '#f7fbff']],
        'forest' => ['name' => 'Bosque', 'colors' => ['#183a37', '#4f772d', '#ecf1df', '#90a955', '#f7f8f1']],
        'terracotta' => ['name' => 'Terracota', 'colors' => ['#572d2d', '#c76d52', '#f4e7df', '#dfad87', '#fffaf6']],
        'lavender' => ['name' => 'Lavanda', 'colors' => ['#302b63', '#7469c8', '#e6e4ff', '#b8b0e8', '#faf9ff']],
        'graphite' => ['name' => 'Grafito', 'colors' => ['#20252b', '#13a8a0', '#e6ecec', '#81939a', '#ffffff']],
        'berry-cyan' => ['name' => 'Ciruela y turquesa', 'colors' => ['#3e1831', '#c90c47', '#fff3f7', '#66b6c8', '#ffffff', '#ecd7e0']],
        'blue-violet' => ['name' => 'Azul violeta', 'colors' => ['#30233c', '#9a438f', '#f2f1fa', '#78a9e8', '#ffffff', '#ddd9eb']],
        'editorial-rose' => ['name' => 'Rosa editorial', 'colors' => ['#34292e', '#b44569', '#f8f2f4', '#cd819a', '#ffffff', '#e8d6dc']],
        'sage-coral' => ['name' => 'Salvia y coral', 'colors' => ['#26373a', '#df465b', '#f0f5f0', '#8cb497', '#ffffff', '#d9e6dc']],
        'peach-slate' => ['name' => 'Durazno y pizarra', 'colors' => ['#29485e', '#df796f', '#fff4ef', '#a97188', '#ffffff', '#ead9d2']],
        'olive-stone' => ['name' => 'Oliva y piedra', 'colors' => ['#303b34', '#a87843', '#f5f3ed', '#829487', '#ffffff', '#dfdfd3']],
        'executive-blue' => ['name' => 'Azul ejecutivo', 'colors' => ['#172c45', '#397eaa', '#f1f5f9', '#6c9cb8', '#ffffff', '#d8e2eb']],
    ];
}

function ludeno_site_settings(): array
{
    static $settings = null;
    if ($settings !== null) return $settings;
    $settings = ['color_palette' => 'ludeno', 'logo_image' => 'assets/images/logo-ludeno-oficial.png', 'logo_scale' => '100', 'business_address' => '', 'business_contract' => '', 'whatsapp_url' => '', 'facebook_url' => '', 'tiktok_url' => '', 'instagram_url' => '', 'youtube_url' => '', 'website_url' => ''];
    try {
        foreach (db()->query('SELECT setting_key, setting_value FROM site_settings')->fetchAll() as $setting) {
            if (array_key_exists((string)$setting['setting_key'], $settings) && $setting['setting_value'] !== null && $setting['setting_value'] !== '') {
                $settings[$setting['setting_key']] = (string)$setting['setting_value'];
            }
        }
    } catch (PDOException $error) {
        // La app sigue usando identidad y paleta Lúdeno hasta aplicar la migración.
    }
    if (!isset(ludeno_color_palettes()[$settings['color_palette']])) $settings['color_palette'] = 'ludeno';
    $settings['logo_scale'] = (string)max(50, min(160, (int)$settings['logo_scale']));
    return $settings;
}

function ludeno_whatsapp_link(string $message): string
{
    $url = ludeno_site_settings()['whatsapp_url'] ?: 'https://wa.me/59174850831';
    $parts = parse_url($url);
    if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) return 'https://wa.me/59174850831?text=' . rawurlencode($message);
    parse_str((string)($parts['query'] ?? ''), $query);
    $query['text'] = $message;
    $authority = $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
    $path = $parts['path'] ?? '';
    $fragment = isset($parts['fragment']) ? '#' . $parts['fragment'] : '';
    return $parts['scheme'] . '://' . $authority . $path . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986) . $fragment;
}

function ludeno_business_directions_url(string $address = ''): string
{
    $address = trim($address);
    if ($address === '') return '';
    if (filter_var($address, FILTER_VALIDATE_URL)) {
        $scheme = strtolower((string)parse_url($address, PHP_URL_SCHEME));
        if (in_array($scheme, ['http', 'https'], true)) return $address;
    }
    return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($address);
}
