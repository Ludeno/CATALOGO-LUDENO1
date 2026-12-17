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

function ludeno_social_icon_svg(string $network): string
{
    $icons = [
        'whatsapp' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.2a9.5 9.5 0 0 0-8.15 14.38L2.6 21.4l5-1.2A9.5 9.5 0 1 0 12 2.2Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M16.7 14.3c-.28-.14-1.66-.82-1.92-.91-.26-.1-.45-.14-.64.14-.19.28-.73.91-.9 1.1-.16.19-.33.21-.61.07-.28-.14-1.18-.44-2.25-1.39-.83-.74-1.39-1.66-1.55-1.94-.16-.28-.02-.43.12-.57.12-.12.28-.33.42-.5.14-.16.19-.28.28-.47.1-.19.05-.35-.02-.5-.07-.14-.64-1.54-.88-2.11-.23-.55-.47-.48-.64-.49h-.54c-.19 0-.5.07-.76.36-.26.28-1  .98-1 2.38 0 1.4 1.02 2.75 1.16 2.94.14.19 2.01 3.07 4.88 4.3.68.29 1.21.47 1.62.6.68.22 1.3.19 1.79.11.55-.08 1.66-.68 1.9-1.34.24-.66.24-1.23.16-1.34-.07-.12-.26-.19-.54-.33Z"/></svg>',
        'facebook' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M13.8 21v-8h2.7l.4-3.2h-3.1V7.7c0-.93.28-1.56 1.58-1.56h1.67V3.28c-.29-.04-1.3-.13-2.48-.13-2.46 0-4.15 1.5-4.15 4.26v2.38H7.63V13h2.78v8h3.39Z"/></svg>',
        'tiktok' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="#25f4ee" d="M13.1 3h3.1c.17 1.45.9 2.7 2.03 3.53.8.6 1.75.95 2.77 1.02v3.08a9.1 9.1 0 0 1-4.8-1.42v6.2a6.15 6.15 0 1 1-6.15-6.15c.38 0 .75.04 1.1.1v3.2a3.1 3.1 0 1 0 1.95 2.88V3Z"/><path fill="#fe2c55" d="M11.25 4.65h3.1c.17 1.45.9 2.7 2.03 3.53.8.6 1.75.95 2.77 1.02v3.08a9.1 9.1 0 0 1-4.8-1.42v6.2a6.15 6.15 0 1 1-6.15-6.15c.38 0 .75.04 1.1.1v3.2a3.1 3.1 0 1 0 1.95 2.88V4.65Z"/><path fill="#fff" d="M12.2 3h3.1c.17 1.45.9 2.7 2.03 3.53.8.6 1.75.95 2.77 1.02v3.08a9.1 9.1 0 0 1-4.8-1.42v6.2a6.15 6.15 0 1 1-6.15-6.15c.38 0 .75.04 1.1.1v3.2a3.1 3.1 0 1 0 1.95 2.88V3Z"/></svg>',
        'instagram' => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="2.3"/><circle cx="12" cy="12" r="4.1" fill="none" stroke="currentColor" stroke-width="2.3"/><circle cx="17.7" cy="6.5" r="1.25"/></svg>',
        'youtube' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M23.5 6.2a3 3 0 0 0-2.1-2.1C19.5 3.6 12 3.6 12 3.6s-7.5 0-9.4.5A3 3 0 0 0 .5 6.2 31 31 0 0 0 0 12a31 31 0 0 0 .5 5.8 3 3 0 0 0 2.1 2.1c1.9.5 9.4.5 9.4.5s7.5 0 9.4-.5a3 3 0 0 0 2.1-2.1A31 31 0 0 0 24 12a31 31 0 0 0-.5-5.8ZM9.6 15.6V8.4l6.3 3.6-6.3 3.6Z"/></svg>',
        'directions' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 22s8-7.1 8-13a8 8 0 1 0-16 0c0 5.9 8 13 8 13Z" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="9" r="2.5" fill="none" stroke="currentColor" stroke-width="2"/></svg>',
        'web' => '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9.5" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M2.8 12h18.4M12 2.5c2.5 2.6 3.7 5.8 3.7 9.5s-1.2 6.9-3.7 9.5c-2.5-2.6-3.7-5.8-3.7-9.5s1.2-6.9 3.7-9.5Z" fill="none" stroke="currentColor" stroke-width="1.7"/></svg>',
    ];
    return $icons[$network] ?? $icons['web'];
}

function ludeno_site_settings(): array
{
    static $settings = null;
    if ($settings !== null) return $settings;
    $settings = ['color_palette' => 'ludeno', 'logo_image' => 'assets/images/logo-ludeno-oficial.png', 'logo_scale' => '100', 'app_icon_image' => 'assets/images/logo-ludeno-oficial.png', 'app_icon_size' => '', 'business_address' => '', 'business_contract' => '', 'whatsapp_url' => '', 'facebook_url' => '', 'tiktok_url' => '', 'instagram_url' => '', 'youtube_url' => '', 'website_url' => ''];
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
