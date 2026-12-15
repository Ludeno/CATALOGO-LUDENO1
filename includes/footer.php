<footer class="site-footer">
    <a class="brand footer-brand" href="<?= e(($base ?? '') . 'index.php') ?>"><img src="<?= e($brandLogoSrc ?? (($base ?? '') . 'assets/images/logo-ludeno-oficial.png')) ?>" alt="Lúdeno"></a>
    <p>Diseñamos muebles para espacios que se sienten como hogar.</p>
    <nav class="footer-social-links" aria-label="Redes sociales y ubicación de Lúdeno">
        <?php foreach ([
            'WhatsApp' => ['class' => 'whatsapp', 'url' => ludeno_whatsapp_link('Hola, quiero información sobre los muebles de Lúdeno.')],
            'Facebook' => ['class' => 'facebook', 'url' => $siteSettings['facebook_url']],
            'TikTok' => ['class' => 'tiktok', 'url' => $siteSettings['tiktok_url']],
            'Instagram' => ['class' => 'instagram', 'url' => $siteSettings['instagram_url']],
            'YouTube' => ['class' => 'youtube', 'url' => $siteSettings['youtube_url']],
        ] as $label => $social): ?>
            <?php if (!empty($social['url'])): ?><a class="quote-social-item quote-social-<?= e($social['class']) ?>" href="<?= e($social['url']) ?>" target="_blank" rel="noopener noreferrer" aria-label="Abrir <?= e($label) ?> de Lúdeno" title="<?= e($label) ?>"><span class="quote-social-icon"><?= ludeno_social_icon_svg($social['class']) ?></span></a><?php endif; ?>
        <?php endforeach; ?>
        <?php $directionsUrl = ludeno_business_directions_url((string)($siteSettings['business_address'] ?? '')); ?>
        <?php if ($directionsUrl !== ''): ?><a class="quote-social-item quote-social-directions" href="<?= e($directionsUrl) ?>" target="_blank" rel="noopener noreferrer" aria-label="Cómo llegar a Lúdeno" title="Cómo llegar"><span class="quote-social-icon"><?= ludeno_social_icon_svg('directions') ?></span></a><?php endif; ?>
        <?php if (!empty($siteSettings['website_url'])): ?><a class="quote-social-item quote-social-web" href="<?= e($siteSettings['website_url']) ?>" target="_blank" rel="noopener noreferrer" aria-label="Página web de Lúdeno" title="Página web"><span class="quote-social-icon"><?= ludeno_social_icon_svg('web') ?></span></a><?php endif; ?>
    </nav>
    <span>© <?= date('Y') ?> Lúdeno · Diseño a tu medida.</span>
</footer>
<?php if (!($admin ?? false) && basename(dirname($_SERVER['SCRIPT_NAME'] ?? '')) !== 'admin'): ?>
    <?php
    $whatsappMessage = isset($project['title'])
        ? 'La propuesta de ' . $project['title']
        : 'Propuestas de diseño Lúdeno';
    ?>
    <a class="admin-float" href="<?= e(($base ?? '') . (is_logged_in() ? 'admin/index.php' : 'admin/login.php')) ?>" aria-label="Ir al administrador" title="Administrador">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect x="3.5" y="4.5" width="17" height="15" rx="2"></rect>
            <path d="M8 9h8M8 13h5M8 16h3"></path>
        </svg>
        <span>ADMINISTRADOR</span>
    </a>
    <a class="whatsapp-float" href="<?= e(ludeno_whatsapp_link($whatsappMessage)) ?>" target="_blank" rel="noopener noreferrer" aria-label="Escríbenos por WhatsApp">
        <svg viewBox="0 0 32 32" aria-hidden="true" focusable="false">
            <path d="M16.02 3C9.39 3 4 8.39 4 15.02c0 2.11.55 4.17 1.59 5.98L4 27l6.15-1.61c1.77.97 3.77 1.48 5.87 1.48h.01c6.62 0 12.01-5.39 12.01-12.02 0-3.21-1.25-6.22-3.52-8.49A11.93 11.93 0 0 0 16.02 3zm0 21.84c-1.83 0-3.63-.49-5.19-1.42l-.37-.22-3.65.96.97-3.56-.24-.37a9.78 9.78 0 0 1-1.5-5.21c0-5.4 4.4-9.8 9.8-9.8 2.62 0 5.08 1.02 6.93 2.87a9.75 9.75 0 0 1 2.87 6.94c0 5.4-4.4 9.8-9.8 9.8zm5.38-7.34c-.29-.15-1.72-.85-1.99-.95-.27-.1-.46-.15-.65.15-.19.29-.75.95-.92 1.15-.17.19-.34.22-.63.07-.29-.15-1.23-.45-2.34-1.44-.86-.77-1.44-1.72-1.61-2.01-.17-.29-.02-.45.13-.6.13-.13.29-.34.44-.51.15-.17.19-.29.29-.49.1-.19.05-.36-.02-.51-.07-.15-.65-1.57-.89-2.15-.23-.56-.47-.49-.65-.5h-.56c-.19 0-.51.07-.78.36-.27.29-1.02 1-1.02 2.43s1.04 2.82 1.19 3.01c.15.19 2.05 3.13 4.97 4.39.69.3 1.23.48 1.65.61.69.22 1.32.19 1.82.12.56-.08 1.72-.7 1.96-1.38.24-.68.24-1.26.17-1.38-.07-.12-.27-.19-.56-.34z"/>
        </svg>
        <span>WhatsApp</span>
    </a>
<?php endif; ?>
<script src="<?= e(($base ?? '') . 'assets/js/app.js?v=' . filemtime(__DIR__ . '/../assets/js/app.js')) ?>"></script>
</body></html>
