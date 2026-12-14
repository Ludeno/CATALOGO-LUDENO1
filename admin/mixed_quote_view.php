<?php
$admin = true;
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/site_settings.php';

$id = max(0, (int)($_GET['id'] ?? 0));
$providedToken = (string)($_GET['token'] ?? '');
$quoteQuery = db()->prepare('SELECT * FROM mixed_quotes WHERE id = ? LIMIT 1');
$quoteQuery->execute([$id]);
$quote = $quoteQuery->fetch();
if (!$quote) { http_response_code(404); exit('Cotización mixta no encontrada.'); }
$publicToken = trim((string)($quote['public_token'] ?? ''));
$isPublicView = $providedToken !== '' && $publicToken !== '' && hash_equals($publicToken, $providedToken);
if (!$isPublicView) require_login();
$itemQuery = db()->prepare('SELECT i.*, c.name AS category_name, p.image_url AS project_image FROM mixed_quote_items i LEFT JOIN categories c ON c.id = i.category_id LEFT JOIN projects p ON p.id = i.project_id WHERE i.mixed_quote_id = ? ORDER BY i.sort_order, i.id');
$itemQuery->execute([$id]);
$items = $itemQuery->fetchAll();
foreach ($items as &$item) {
    $proposalQuery = db()->prepare('SELECT image_url, price, sort_order FROM mixed_quote_item_proposals WHERE mixed_quote_item_id = ? ORDER BY sort_order, id');
    $proposalQuery->execute([(int)$item['id']]);
    $item['proposals'] = $proposalQuery->fetchAll();
}
unset($item);
$mediaQuery = db()->prepare('SELECT * FROM mixed_quote_media WHERE mixed_quote_id = ? ORDER BY sort_order, id');
$mediaQuery->execute([$id]);
$media = $mediaQuery->fetchAll();
$previewImagePath = (string)($items[0]['proposals'][0]['image_url'] ?? $items[0]['cover_image_url'] ?? $items[0]['project_image'] ?? $media[0]['image_url'] ?? '');
$ogProductName = trim((string)($items[0]['product_name'] ?? 'propuesta personalizada'));
$ogTitle = 'Lúdeno | ' . $ogProductName . ' · Diseño a medida';
$ogDescription = 'Propuesta personalizada de ' . $ogProductName . ', diseñada por Lúdeno. Conoce el diseño, sus opciones y precio.';
$ogUrl = public_url($_SERVER['REQUEST_URI'] ?? '/');
if ($previewImagePath !== '') $ogImage = public_image_url($previewImagePath);
$settings = ludeno_site_settings();
$socialLinks = array_filter([
    'WhatsApp' => ['class' => 'whatsapp', 'icon' => 'WA', 'url' => ludeno_whatsapp_link('Hola, quiero información sobre mi cotización.')],
    'Facebook' => ['class' => 'facebook', 'icon' => 'f', 'url' => $settings['facebook_url']],
    'TikTok' => ['class' => 'tiktok', 'icon' => '♪', 'url' => $settings['tiktok_url']],
    'Instagram' => ['class' => 'instagram', 'icon' => '◎', 'url' => $settings['instagram_url']],
    'YouTube' => ['class' => 'youtube', 'icon' => '▶', 'url' => $settings['youtube_url']],
    'Página web' => ['class' => 'web', 'icon' => '⌂', 'url' => $settings['website_url'] ?: '../index.php'],
], static fn($social) => trim((string)$social['url']) !== '');
$title = 'Portafolio de cotización mixta';
$base = '../';
$activeAdminMenu = 'completed-quotes';
include __DIR__ . '/../includes/header.php';
?>
<div class="<?= $isPublicView ? 'mixed-quote-public-layout' : 'admin-layout' ?>">
    <?php if (!$isPublicView) include __DIR__ . '/partials/sidebar.php'; ?>
    <main class="admin-content mixed-quote-portfolio<?= $isPublicView ? ' mixed-quote-public-view' : '' ?>">
        <?php if (!$isPublicView): ?><a class="back" href="module.php?seccion=completed-quotes">← Volver a cotizaciones realizadas</a><?php endif; ?>
        <section class="mixed-quote-proposal">
            <header class="mixed-quote-proposal-heading">
                <a class="mixed-quote-brand" href="../index.php" target="_blank" rel="noopener"><img src="<?= e($brandLogoSrc) ?>" alt="Lúdeno"></a>
                <p class="eyebrow">COTIZACIÓN PERSONALIZADA · LÚDENO</p>
                <h1><?= e($quote['client_name']) ?></h1>
                <p class="mixed-quote-client-phone">Propuesta preparada para <?= e($quote['client_name']) ?> · <?= e($quote['client_phone'] ?: 'Sin celular') ?></p>
            </header>
            <section class="mixed-quote-items-section">
                <h2>Tu propuesta</h2>
                <div class="mixed-quote-view-grid">
                    <?php foreach ($items as $item): ?>
                        <?php $image = (string)($item['cover_image_url'] ?? $item['project_image'] ?? ''); $imageSrc = $image !== '' ? ((str_starts_with($image, 'assets/') || str_starts_with($image, 'image.php?')) ? '../' . $image : $image) : ''; $subtotal = (float)$item['unit_price']; ?>
                        <article class="mixed-quote-view-item">
                            <?php if (!empty($item['proposals'])): ?><div class="mixed-proposal-carousel" data-proposal-carousel>
                                <div class="mixed-carousel-slides"><?php foreach ($item['proposals'] as $proposalIndex => $proposal): ?><?php $proposalSrc = str_starts_with((string)$proposal['image_url'], 'assets/') || str_starts_with((string)$proposal['image_url'], 'image.php?') ? '../' . $proposal['image_url'] : $proposal['image_url']; ?><figure class="mixed-carousel-slide" data-slide <?= $proposalIndex > 0 ? 'hidden' : '' ?>><img src="<?= e($proposalSrc) ?>" alt="<?= e($item['product_name']) ?> · Propuesta <?= $proposalIndex + 1 ?>"><figcaption><span>Propuesta <?= sprintf('%02d', $proposalIndex + 1) ?></span><strong><?= $proposal['price'] !== null ? number_format((float)$proposal['price'], 2, ',', '.') . ' Bs' : 'Consultar' ?></strong></figcaption></figure><?php endforeach; ?></div>
                                <?php if (count($item['proposals']) > 1): ?><button class="mixed-carousel-arrow mixed-carousel-prev" type="button" data-carousel-prev aria-label="Propuesta anterior">‹</button><button class="mixed-carousel-arrow mixed-carousel-next" type="button" data-carousel-next aria-label="Siguiente propuesta">›</button><div class="mixed-carousel-dots" aria-label="Elegir propuesta"><?php foreach ($item['proposals'] as $proposalIndex => $_proposal): ?><button type="button" data-carousel-dot="<?= $proposalIndex ?>" aria-label="Ver propuesta <?= $proposalIndex + 1 ?>" class="<?= $proposalIndex === 0 ? 'active' : '' ?>"></button><?php endforeach; ?></div><?php endif; ?>
                            </div><?php elseif ($imageSrc !== ''): ?><div class="mixed-quote-view-image"><img src="<?= e($imageSrc) ?>" alt="<?= e($item['product_name']) ?>"></div><?php else: ?><div class="mixed-quote-view-image mixed-quote-view-placeholder" aria-hidden="true">LÚDENO</div><?php endif; ?>
                            <div class="mixed-quote-view-copy">
                                <p class="eyebrow"><?= e($item['category_name'] ?: 'PRODUCTO') ?></p>
                                <h3><?= e($item['product_name']) ?></h3>
                                <?php if (trim((string)$item['description']) !== ''): ?><p><?= e($item['description']) ?></p><?php endif; ?>
                                <?php if (trim((string)($item['quote_reference'] ?? '')) !== ''): ?><p class="mixed-quote-reference"><?= e($item['quote_reference']) ?></p><?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php if ($media): ?>
                <section class="mixed-quote-media-section"><h2>Imágenes y propuestas</h2><div class="mixed-quote-media-list">
                    <?php foreach ($media as $attachment): ?>
                        <?php $src = str_starts_with((string)$attachment['image_url'], 'assets/') || str_starts_with((string)$attachment['image_url'], 'image.php?') ? '../' . $attachment['image_url'] : $attachment['image_url']; ?>
                        <article class="mixed-quote-media-row"><strong><?= $attachment['kind'] === 'proposal' ? 'Propuesta' : 'Imagen de referencia' ?></strong><img class="mixed-media-preview" src="<?= e($src) ?>" alt="<?= $attachment['kind'] === 'proposal' ? 'Propuesta adjunta' : 'Imagen adjunta' ?>"><?php if ($attachment['kind'] === 'proposal'): ?><span><?= $attachment['price'] !== null ? number_format((float)$attachment['price'], 2, ',', '.') . ' Bs' : 'Consultar' ?></span><?php endif; ?></article>
                    <?php endforeach; ?>
                </div></section>
            <?php endif; ?>
            <?php if (trim((string)$quote['notes']) !== ''): ?><section class="mixed-quote-notes"><h2>Referencia</h2><p><?= nl2br(e($quote['notes'])) ?></p></section><?php endif; ?>
            <?php if ($socialLinks): ?><nav class="quote-social-links mixed-quote-social-links" aria-label="Accesos directos a las redes y página web de Lúdeno"><?php foreach ($socialLinks as $network => $social): ?><a class="quote-social-item quote-social-<?= e($social['class']) ?>" href="<?= e($social['url']) ?>" target="_blank" rel="noopener noreferrer" aria-label="Abrir <?= e($network) ?> de Lúdeno" title="<?= e($network) ?>"><span class="quote-social-icon" aria-hidden="true"><?= e($social['icon']) ?></span></a><?php endforeach; ?></nav><?php endif; ?>
            <?php if (trim((string)$settings['business_address']) !== '' || trim((string)$settings['business_contract']) !== ''): ?><details class="quote-business-conditions"><summary>Dirección y condiciones del servicio</summary><?php if (trim((string)$settings['business_address']) !== ''): ?><p><strong>Dirección:</strong> <?= e($settings['business_address']) ?></p><?php endif; ?><?php if (trim((string)$settings['business_contract']) !== ''): ?><p><?= nl2br(e($settings['business_contract'])) ?></p><?php endif; ?></details><?php endif; ?>
        </section>
    </main>
</div>
<script>
document.addEventListener('click', event => {
    const button = event.target.closest('[data-carousel-prev], [data-carousel-next], [data-carousel-dot]');
    if (!button) return;
    const carousel = button.closest('[data-proposal-carousel]');
    const slides = [...carousel.querySelectorAll('[data-slide]')];
    let active = slides.findIndex(slide => !slide.hidden);
    if (button.hasAttribute('data-carousel-prev')) active = (active - 1 + slides.length) % slides.length;
    else if (button.hasAttribute('data-carousel-next')) active = (active + 1) % slides.length;
    else active = Number(button.dataset.carouselDot);
    slides.forEach((slide, index) => { slide.hidden = index !== active; });
    carousel.querySelectorAll('[data-carousel-dot]').forEach((dot, index) => { dot.classList.toggle('active', index === active); dot.setAttribute('aria-current', index === active ? 'true' : 'false'); });
});
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
