<?php
$admin = true;
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/site_settings.php';
require_once __DIR__ . '/../includes/mixed_quote_links.php';

$id = max(0, (int)($_GET['id'] ?? 0));
$providedToken = (string)($_GET['token'] ?? '');
$quote = null;
if ($providedToken !== '') {
    $quoteQuery = db()->prepare('SELECT * FROM mixed_quotes WHERE public_token = ? LIMIT 1');
    $quoteQuery->execute([$providedToken]);
    $quote = $quoteQuery->fetch() ?: null;
    if (!$quote && preg_match('/^[A-Za-z0-9_-]{16}$/', $providedToken)) {
        $tokens = db()->query("SELECT id, public_token FROM mixed_quotes WHERE public_token IS NOT NULL AND public_token <> ''")->fetchAll();
        foreach ($tokens as $candidate) {
            $candidateToken = mixed_quote_share_token((int)$candidate['id'], (string)$candidate['public_token']);
            if (hash_equals($candidateToken, $providedToken)) {
                $quoteQuery = db()->prepare('SELECT * FROM mixed_quotes WHERE id = ? LIMIT 1');
                $quoteQuery->execute([(int)$candidate['id']]);
                $quote = $quoteQuery->fetch() ?: null;
                break;
            }
        }
    }
} else {
    $quoteQuery = db()->prepare('SELECT * FROM mixed_quotes WHERE id = ? LIMIT 1');
    $quoteQuery->execute([$id]);
    $quote = $quoteQuery->fetch() ?: null;
}
if (!$quote) { http_response_code(404); exit('Cotización mixta no encontrada.'); }
$id = (int)$quote['id'];
$publicToken = trim((string)($quote['public_token'] ?? ''));
$isPublicView = $providedToken !== '' && $publicToken !== '' && (hash_equals($publicToken, $providedToken) || hash_equals(mixed_quote_share_token($id, $publicToken), $providedToken));
if (!$isPublicView) require_login();
$itemQuery = db()->prepare('SELECT i.*, c.name AS category_name, c.slug AS category_slug, p.image_url AS project_image FROM mixed_quote_items i LEFT JOIN categories c ON c.id = i.category_id LEFT JOIN projects p ON p.id = i.project_id WHERE i.mixed_quote_id = ? ORDER BY i.sort_order, i.id');
$itemQuery->execute([$id]);
$items = $itemQuery->fetchAll();
$moreCategorySlugs = [];
foreach ($items as $item) {
    $itemCategorySlug = trim((string)($item['category_slug'] ?? ''));
    if ($itemCategorySlug !== '' && preg_match('/^[a-z0-9-]+$/iD', $itemCategorySlug)) {
        $moreCategorySlugs[$itemCategorySlug] = $itemCategorySlug;
    }
}
$moreProposalsUrl = '';
if ($moreCategorySlugs) {
    $slugs = array_values($moreCategorySlugs);
    $slugsQuery = implode(',', array_map('rawurlencode', $slugs));
    $shareToken = $publicToken !== '' ? mixed_quote_share_token($id, $publicToken) : '';
    // Keep `slug` as a fallback for older deployed category.php versions;
    // the updated page uses `slugs` to show every category in the mixed quote.
    $moreProposalsUrl = public_url('categoria.php?slug=' . rawurlencode($slugs[0]) . '&slugs=' . $slugsQuery . ($shareToken !== '' ? '&volver_mixta=' . rawurlencode($shareToken) : ''));
}
foreach ($items as &$item) {
    $proposalQuery = db()->prepare('SELECT image_url, price, sort_order FROM mixed_quote_item_proposals WHERE mixed_quote_item_id = ? ORDER BY sort_order, id');
    $proposalQuery->execute([(int)$item['id']]);
    $item['proposals'] = $proposalQuery->fetchAll();
}
unset($item);
$mediaQuery = db()->prepare('SELECT * FROM mixed_quote_media WHERE mixed_quote_id = ? ORDER BY sort_order, id');
$mediaQuery->execute([$id]);
$media = $mediaQuery->fetchAll();
$previewImagePath = trim((string)($items[0]['cover_image_url'] ?? '')) ?: trim((string)($items[0]['project_image'] ?? '')) ?: trim((string)($items[0]['proposals'][0]['image_url'] ?? '')) ?: trim((string)($media[0]['image_url'] ?? ''));
$ogProductName = trim((string)($items[0]['product_name'] ?? 'propuesta personalizada'));
$ogTitle = 'Lúdeno | ' . $ogProductName . ' · Diseño a medida';
$ogDescription = 'Propuesta personalizada de ' . $ogProductName . ', diseñada por Lúdeno. Conoce el diseño, sus opciones y precio.';
$ogUrl = public_url($_SERVER['REQUEST_URI'] ?? '/');
if ($previewImagePath !== '') $ogImage = public_image_url($previewImagePath);
$socialSettings = ludeno_site_settings();
$socialIcons = array_filter([
    'WhatsApp' => ['class' => 'whatsapp', 'url' => ludeno_whatsapp_link('Hola, quiero información sobre la propuesta de ' . $ogProductName . '.')],
    'Facebook' => ['class' => 'facebook', 'url' => $socialSettings['facebook_url']],
    'TikTok' => ['class' => 'tiktok', 'url' => $socialSettings['tiktok_url']],
    'Instagram' => ['class' => 'instagram', 'url' => $socialSettings['instagram_url']],
    'YouTube' => ['class' => 'youtube', 'url' => $socialSettings['youtube_url']],
    'Cómo llegar' => ['class' => 'directions', 'url' => ludeno_business_directions_url((string)$socialSettings['business_address'])],
    'Web' => ['class' => 'web', 'url' => $socialSettings['website_url'] ?: public_url('index.php')],
], static fn($social) => trim((string)$social['url']) !== '');
$title = 'Portafolio de cotización mixta';
$siteRoot = APP_URL !== '' ? APP_URL : rtrim((string)preg_replace('~/admin$~i', '', public_url('')), '/');
$base = rtrim($siteRoot, '/') . '/';
$activeAdminMenu = 'completed-quotes';
include __DIR__ . '/../includes/header.php';
?>
<div class="<?= $isPublicView ? 'mixed-quote-public-layout' : 'admin-layout' ?>">
    <?php if ($isPublicView): ?><div class="mixed-public-brandbar"><a href="<?= e(public_url('index.php')) ?>" aria-label="Lúdeno, página principal"><img src="<?= e($brandLogoSrc) ?>" alt="Lúdeno"></a></div><?php endif; ?>
    <?php if (!$isPublicView) include __DIR__ . '/partials/sidebar.php'; ?>
    <main class="admin-content mixed-quote-portfolio<?= $isPublicView ? ' mixed-quote-public-view' : '' ?>">
        <?php if (!$isPublicView): ?><a class="back" href="module.php?seccion=completed-quotes">← Volver a cotizaciones realizadas</a><?php endif; ?>
        <section class="mixed-quote-proposal">
            <header class="mixed-quote-proposal-heading">
                <p class="eyebrow">COTIZACIÓN PERSONALIZADA · LÚDENO</p>
                <h1 data-mixed-quote-title><?= e($items[0]['product_name'] ?? 'Tu propuesta') ?></h1>
            </header>
            <section class="mixed-quote-items-section">
                <div class="mixed-item-carousel" data-mixed-item-carousel>
                <div class="mixed-quote-view-grid" data-mixed-item-track>
                    <?php foreach ($items as $itemIndex => $item): ?>
                        <?php $image = trim((string)($item['cover_image_url'] ?? '')) ?: (string)($item['project_image'] ?? ''); $imageSrc = $image !== '' ? public_image_url($image) : ''; $hasCurrentImage = $imageSrc !== ''; $proposalSlideCount = count($item['proposals']) + (int)$hasCurrentImage; $subtotal = (float)$item['unit_price']; ?>
                        <article class="mixed-quote-view-item" data-mixed-item-slide data-item-title="<?= e($item['product_name']) ?>" <?= $itemIndex > 0 ? 'hidden' : '' ?>>
                            <?php if (!empty($item['proposals'])): ?><div class="mixed-proposal-carousel" data-proposal-carousel>
                                <div class="mixed-carousel-slides">
                                    <?php if ($hasCurrentImage): ?><figure class="mixed-carousel-slide mixed-carousel-current" data-slide data-price="Consultar" hidden><img class="mixed-carousel-backdrop" src="<?= e($imageSrc) ?>" alt="" aria-hidden="true"><img src="<?= e($imageSrc) ?>" alt="Estado actual de <?= e($item['product_name']) ?>"><figcaption><span>Estado actual</span></figcaption></figure><?php endif; ?>
                                    <?php foreach ($item['proposals'] as $proposalIndex => $proposal): ?><?php $proposalSrc = public_image_url((string)$proposal['image_url']); $slideIndex = $proposalIndex + (int)$hasCurrentImage; $slidePrice = $proposal['price'] !== null ? number_format((float)$proposal['price'], 2, ',', '.') . ' Bs' : 'Consultar'; ?><figure class="mixed-carousel-slide" data-slide data-price="<?= e($slidePrice) ?>" <?= $proposalIndex > 0 ? 'hidden' : '' ?>><img class="mixed-carousel-backdrop" src="<?= e($proposalSrc) ?>" alt="" aria-hidden="true"><img src="<?= e($proposalSrc) ?>" alt="<?= e($item['product_name']) ?> · Propuesta <?= $proposalIndex + 1 ?>"><figcaption><span>PROPUESTA <?= sprintf('%02d', $proposalIndex + 1) ?></span></figcaption></figure><?php endforeach; ?>
                                </div>
                                <?php if ($proposalSlideCount > 1): ?><button class="mixed-carousel-arrow mixed-carousel-prev" type="button" data-carousel-prev aria-label="Imagen anterior">‹</button><button class="mixed-carousel-arrow mixed-carousel-next" type="button" data-carousel-next aria-label="Imagen siguiente">›</button><div class="mixed-carousel-dots" aria-label="Elegir imagen">
                                    <?php if ($hasCurrentImage): ?><button type="button" data-carousel-dot="0" aria-label="Ver estado actual"></button><?php endif; ?>
                                    <?php foreach ($item['proposals'] as $proposalIndex => $_proposal): $slideIndex = $proposalIndex + (int)$hasCurrentImage; ?><button type="button" data-carousel-dot="<?= $slideIndex ?>" aria-label="Ver propuesta <?= $proposalIndex + 1 ?>" class="<?= $proposalIndex === 0 ? 'active' : '' ?>"></button><?php endforeach; ?>
                                </div><?php endif; ?>
                            </div><?php elseif ($imageSrc !== ''): ?><div class="mixed-quote-view-image"><img src="<?= e($imageSrc) ?>" alt="<?= e($item['product_name']) ?>"></div><?php else: ?><div class="mixed-quote-view-image mixed-quote-view-placeholder" aria-hidden="true">LÚDENO</div><?php endif; ?>
                            <?php $initialProposalPrice = $item['proposals'][0]['price'] ?? null; $initialPriceLabel = $initialProposalPrice !== null ? number_format((float)$initialProposalPrice, 2, ',', '.') . ' Bs' : 'Consultar'; ?>
                            <div class="detail-price gallery-project-price mixed-item-price"><small>PRECIO</small><strong data-mixed-active-price><?= e($initialPriceLabel) ?></strong></div>
                            <div class="mixed-quote-view-copy">
                                <p class="eyebrow"><?= e($item['category_name'] ?: 'PRODUCTO') ?></p>
                                <?php if (trim((string)$item['description']) !== ''): ?><p><?= e($item['description']) ?></p><?php endif; ?>
                                <?php if (trim((string)($item['quote_reference'] ?? '')) !== ''): ?><p class="mixed-quote-reference"><?= e($item['quote_reference']) ?></p><?php endif; ?>
                            </div>
                            <?php if ($socialIcons): ?><nav class="quote-social-links mixed-quote-card-socials" aria-label="Redes y página web de Lúdeno">
                                <?php foreach ($socialIcons as $network => $socialIcon): ?><a class="quote-social-item quote-social-<?= e($socialIcon['class']) ?>" href="<?= e($socialIcon['url']) ?>" target="_blank" rel="noopener noreferrer" aria-label="Abrir <?= e($network) ?> de Lúdeno" title="<?= e($network) ?>"><span class="quote-social-icon"><?= ludeno_social_icon_svg($socialIcon['class']) ?></span></a><?php endforeach; ?>
                            </nav><?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
                <?php if (count($items) > 1): ?><div class="mixed-item-carousel-controls" aria-label="Deslizar entre cotizaciones"><button type="button" data-mixed-item-prev aria-label="Cotización anterior">‹</button><div class="mixed-item-carousel-dots"><?php foreach ($items as $itemIndex => $_item): ?><button type="button" data-mixed-item-dot="<?= $itemIndex ?>" aria-label="Ver siguiente cotización"<?= $itemIndex === 0 ? ' aria-current="true"' : '' ?>></button><?php endforeach; ?></div><button type="button" data-mixed-item-next aria-label="Siguiente cotización">›</button></div><?php endif; ?>
                </div>
            </section>
            <?php if ($moreProposalsUrl !== ''): ?><a class="proposal-more-link mixed-quote-more-proposals" href="<?= e($moreProposalsUrl) ?>">Ver más propuestas <span>↗</span></a><?php endif; ?>
            <?php if ($media): ?>
                <section class="mixed-quote-media-section"><h2>Imágenes y propuestas</h2><div class="mixed-quote-media-list">
                    <?php foreach ($media as $attachment): ?>
                        <?php $src = public_image_url((string)$attachment['image_url']); ?>
                        <article class="mixed-quote-media-row"><strong><?= $attachment['kind'] === 'proposal' ? 'Propuesta' : 'Imagen de referencia' ?></strong><img class="mixed-media-preview" src="<?= e($src) ?>" alt="<?= $attachment['kind'] === 'proposal' ? 'Propuesta adjunta' : 'Imagen adjunta' ?>"><?php if ($attachment['kind'] === 'proposal'): ?><span><?= $attachment['price'] !== null ? number_format((float)$attachment['price'], 2, ',', '.') . ' Bs' : 'Consultar' ?></span><?php endif; ?></article>
                    <?php endforeach; ?>
                </div></section>
            <?php endif; ?>
        </section>
    </main>
</div>
<script>
document.querySelectorAll('[data-mixed-item-carousel]').forEach(carousel => {
    const slides = [...carousel.querySelectorAll('[data-mixed-item-slide]')];
    const dots = [...carousel.querySelectorAll('[data-mixed-item-dot]')];
    const heading = document.querySelector('[data-mixed-quote-title]');
    let active = Math.max(0, slides.findIndex(slide => !slide.hidden));
    const show = index => {
        active = (index + slides.length) % slides.length;
        slides.forEach((slide, i) => { slide.hidden = i !== active; });
        dots.forEach((dot, i) => dot.setAttribute('aria-current', i === active ? 'true' : 'false'));
        if (heading && slides[active]) heading.textContent = slides[active].dataset.itemTitle;
    };
    carousel.addEventListener('click', event => {
        if (event.target.closest('[data-mixed-item-prev]')) show(active - 1);
        if (event.target.closest('[data-mixed-item-next]')) show(active + 1);
        const dot = event.target.closest('[data-mixed-item-dot]');
        if (dot) show(Number(dot.dataset.mixedItemDot));
    });
    let touchStartX = null;
    carousel.addEventListener('touchstart', event => { touchStartX = event.changedTouches[0].clientX; }, { passive: true });
    carousel.addEventListener('touchend', event => {
        if (touchStartX === null) return;
        const deltaX = event.changedTouches[0].clientX - touchStartX;
        if (Math.abs(deltaX) > 55) show(active + (deltaX < 0 ? 1 : -1));
        touchStartX = null;
    }, { passive: true });
});
document.addEventListener('click', event => {
    const button = event.target.closest('[data-carousel-prev], [data-carousel-next], [data-carousel-dot]');
    if (!button) return;
    const carousel = button.closest('[data-proposal-carousel]');
    const slides = [...carousel.querySelectorAll('[data-slide]')];
    let active = slides.findIndex(slide => !slide.hidden);
    if (button.hasAttribute('data-carousel-prev')) active = (active - 1 + slides.length) % slides.length;
    else if (button.hasAttribute('data-carousel-next')) active = (active + 1) % slides.length;
    else active = Number(button.dataset.carouselDot);
    showProposalSlide(carousel, active);
});
function showProposalSlide(carousel, active) {
    const slides = [...carousel.querySelectorAll('[data-slide]')];
    if (!slides.length) return;
    active = (active + slides.length) % slides.length;
    slides.forEach((slide, index) => { slide.hidden = index !== active; });
    carousel.querySelectorAll('[data-carousel-dot]').forEach((dot, index) => { dot.classList.toggle('active', index === active); dot.setAttribute('aria-current', index === active ? 'true' : 'false'); });
    const price = carousel.closest('[data-mixed-item-slide]')?.querySelector('[data-mixed-active-price]');
    if (price) price.textContent = slides[active].dataset.price || 'Consultar';
}
document.querySelectorAll('[data-proposal-carousel]').forEach(carousel => {
    let startX = null;
    carousel.addEventListener('touchstart', event => { startX = event.changedTouches[0].clientX; event.stopPropagation(); }, { passive: true });
    carousel.addEventListener('touchend', event => {
        event.stopPropagation();
        if (startX === null) return;
        const delta = event.changedTouches[0].clientX - startX;
        if (Math.abs(delta) > 45) {
            const slides = [...carousel.querySelectorAll('[data-slide]')];
            const active = slides.findIndex(slide => !slide.hidden);
            showProposalSlide(carousel, active + (delta < 0 ? 1 : -1));
        }
        startX = null;
    }, { passive: true });
});
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
