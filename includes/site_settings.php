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
    ];
}

function ludeno_site_settings(): array
{
    static $settings = null;
    if ($settings !== null) return $settings;
    $settings = ['color_palette' => 'ludeno', 'logo_image' => 'assets/images/logo-ludeno-oficial.png', 'business_address' => '', 'business_contract' => '', 'whatsapp_url' => '', 'facebook_url' => '', 'tiktok_url' => '', 'instagram_url' => '', 'youtube_url' => '', 'website_url' => ''];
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
