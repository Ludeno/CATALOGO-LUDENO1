<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/site_settings.php';
$id = (int)($_GET['id'] ?? 0);
$slug = $_GET['slug'] ?? '';
if ($id > 0) {
    $q = db()->prepare('SELECT p.*, c.name category_name, c.slug category_slug FROM projects p LEFT JOIN categories c ON c.id=p.category_id WHERE p.id=?');
    $q->execute([$id]);
} elseif (is_string($slug) && preg_match('/^[a-z0-9-]+$/iD', $slug)) {
    $q = db()->prepare('SELECT p.*, c.name category_name, c.slug category_slug FROM projects p LEFT JOIN categories c ON c.id=p.category_id WHERE p.slug=?');
    $q->execute([$slug]);
} else {
    $q = null;
}
$project = $q ? $q->fetch() : false;
if (!$project) {
    http_response_code(404);
    exit('Proyecto no encontrado');
}
$id = (int)$project['id'];

$title = $project['title'] . ' | Lúdeno';
$description = $project['short_description'];
$ogTitle = 'Lúdeno | ' . $project['title'] . ' · Diseño a medida';
$ogDescription = 'Propuesta personalizada de ' . $project['title'] . ', diseñada por Lúdeno. Conoce el diseño, sus opciones y precio.';
$ogImage = public_image_url((string)($project['proposal_one_url'] ?: $project['image_url']));
if ($ogImage === '') $ogImage = public_preview_image([$siteSettings['logo_image']]);
if ($ogImage !== '') $ogImage .= (str_contains($ogImage, '?') ? '&' : '?') . 'v=7';
$ogUrl = public_url('detail.php?slug=' . rawurlencode($project['slug']));
$base = rtrim(app_base_url(), '/') . '/';
$proposalPage = true;
$galleryImages = [];
if (trim((string)$project['image_url']) !== '') {
    $galleryImages[] = [
        'label' => 'ESTADO ACTUAL', 'url' => $project['image_url'], 'alt' => 'Estado actual',
        'price' => $project['price_current'] ?? null, 'is_current' => true,
    ];
}
$proposalRows = [];
try {
    $proposalQuery = db()->prepare('SELECT image_url, price FROM project_proposals WHERE project_id = ? ORDER BY sort_order, id');
    $proposalQuery->execute([$id]);
    $proposalRows = $proposalQuery->fetchAll();
} catch (PDOException $error) {
    // Mantiene compatibilidad mientras se aplica la migración de propuestas.
}
if (!$proposalRows) {
    $proposalRows = [
        ['image_url' => $project['proposal_one_url'], 'price' => $project['price_proposal_one'] ?? null],
        ['image_url' => $project['proposal_two_url'], 'price' => $project['price_proposal_two'] ?? null],
    ];
}
foreach ($proposalRows as $index => $proposalRow) {
    $proposal = ['label' => 'PROPUESTA ' . sprintf('%02d', $index + 1), 'url' => $proposalRow['image_url'], 'alt' => 'Propuesta ' . ($index + 1), 'price' => $proposalRow['price']];
    if (!empty($proposal['url']) && !in_array($proposal['url'], array_column($galleryImages, 'url'), true)) {
        $galleryImages[] = $proposal;
    }
}
foreach ($galleryImages as &$galleryImage) {
    $galleryImage['url'] = public_image_url((string)$galleryImage['url']);
    $galleryImage['formatted_price'] = $galleryImage['price'] !== null && $galleryImage['price'] !== ''
        ? number_format((float)$galleryImage['price'], 0, ',', '.') . ' ' . $project['currency']
        : '';
}
unset($galleryImage);
$initialGalleryIndex = !empty($project['image_url']) && count($galleryImages) > 1 ? 1 : 0;
$initialQuotePrice = $galleryImages
    ? ($galleryImages[$initialGalleryIndex]['formatted_price'] ?: ($galleryImages[$initialGalleryIndex]['is_current'] ? '—' : 'Consultar'))
    : 'Consultar';
$quoteReference = trim((string)($project['quote_reference'] ?? '')) ?: trim((string)$project['short_description']);
$siteSettings = ludeno_site_settings();
$directionsUrl = ludeno_business_directions_url((string)$siteSettings['business_address']);
$socialIcons = array_filter([
    'WhatsApp' => ['class' => 'whatsapp', 'url' => ludeno_whatsapp_link('Hola, quiero información sobre ' . $project['title'] . '.')],
    'Facebook' => ['class' => 'facebook', 'url' => $siteSettings['facebook_url']],
    'TikTok' => ['class' => 'tiktok', 'url' => $siteSettings['tiktok_url']],
    'Instagram' => ['class' => 'instagram', 'url' => $siteSettings['instagram_url']],
    'YouTube' => ['class' => 'youtube', 'url' => $siteSettings['youtube_url']],
    'Cómo llegar' => ['class' => 'directions', 'url' => $directionsUrl],
    'Web' => ['class' => 'web', 'url' => $siteSettings['website_url'] ?: public_url('index.php')],
], static fn($social) => trim((string)$social['url']) !== '');
$relatedProjects = [];
$relatedLabel = $project['category_name'] ?: $project['room'];
if (!empty($project['category_id'])) {
    $relatedQuery = db()->prepare('SELECT * FROM projects WHERE category_id = ? AND id <> ? ORDER BY featured DESC, created_at DESC LIMIT 3');
    $relatedQuery->execute([$project['category_id'], $id]);
    $relatedProjects = $relatedQuery->fetchAll();
}
if (!$relatedProjects) {
    $relatedLabel = $project['room'];
    $relatedQuery = db()->prepare('SELECT * FROM projects WHERE room = ? AND id <> ? ORDER BY featured DESC, created_at DESC LIMIT 3');
    $relatedQuery->execute([$project['room'], $id]);
    $relatedProjects = $relatedQuery->fetchAll();
}
include __DIR__ . '/includes/header.php';
?>
<main class="detail-page">
    <a class="back-link" href="index.php#catalogo">← VOLVER AL CATÁLOGO</a>
    <div class="detail-head">
        <div>
            <p class="eyebrow">DISEÑO DE MUEBLE · <?= e(strtoupper($project['room'])) ?></p>
            <p><?= e($project['description']) ?></p>
        </div>
    </div>
    <section class="proposal-board" id="detailGallery" aria-label="Galería del proyecto" aria-roledescription="carrusel" tabindex="0">
        <header class="gallery-project-heading" id="proposalIntro">
            <p class="eyebrow">COTIZACIÓN PERSONALIZADA · LÚDENO</p>
            <h1><?= e($project['title']) ?></h1>
        </header>
        <div class="gallery-viewport">
            <div class="gallery-track" id="detailGalleryTrack">
                <?php foreach ($galleryImages as $index => $image): ?>
                    <figure class="gallery-slide" data-price="<?= e($image['formatted_price']) ?>" data-current="<?= !empty($image['is_current']) ? 'true' : 'false' ?>" role="group" aria-roledescription="diapositiva" aria-label="<?= $index + 1 ?> de <?= count($galleryImages) ?>">
                        <span><?= e($image['label']) ?></span>
                        <img class="gallery-slide-backdrop" src="<?= e($image['url']) ?>" alt="" aria-hidden="true" loading="eager" decoding="async" draggable="false">
                        <img src="<?= e($image['url']) ?>" alt="<?= e($image['alt']) ?>" loading="eager" decoding="async" draggable="false">
                        <figcaption class="gallery-slide-price">
                            <strong><?= e($image['label']) ?></strong>
                            <span><?= !empty($image['is_current']) ? 'Estado actual' : e($image['formatted_price'] ?: 'Consultar') ?></span>
                        </figcaption>
                    </figure>
                <?php endforeach; ?>
            </div>
            <?php if (count($galleryImages) > 1): ?>
                <button type="button" class="gallery-arrow gallery-previous" id="galleryPrevious" aria-label="Imagen anterior">‹</button>
                <button type="button" class="gallery-arrow gallery-next" id="galleryNext" aria-label="Imagen siguiente">›</button>
                <div class="gallery-pagination" id="galleryPagination" aria-label="Elegir imagen">
                    <?php foreach ($galleryImages as $index => $image): ?>
                        <button type="button" class="gallery-dot<?= $index === 0 ? ' active' : '' ?>" data-slide="<?= $index ?>" aria-label="<?= e($image['label']) ?>" aria-pressed="<?= $index === 0 ? 'true' : 'false' ?>"></button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <div class="detail-price gallery-project-price">
            <small>PRECIO</small>
            <strong id="galleryProjectPrice" aria-live="polite"><?= e($initialQuotePrice) ?></strong>
        </div>
        <?php if ($quoteReference !== ''): ?>
            <p class="quote-reference" id="quoteReference"><?= e($quoteReference) ?></p>
        <?php endif; ?>
        <?php if ($socialIcons): ?>
            <nav class="quote-social-links" aria-label="Redes y página web de Lúdeno">
                <?php foreach ($socialIcons as $network => $socialIcon): ?>
                    <a class="quote-social-item quote-social-<?= e($socialIcon['class']) ?>" href="<?= e($socialIcon['url']) ?>" target="_blank" rel="noopener noreferrer" aria-label="Abrir <?= e($network) ?> de Lúdeno" title="<?= e($network) ?>">
                        <span class="quote-social-icon"><?= ludeno_social_icon_svg($socialIcon['class']) ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
        <span class="visually-hidden" id="galleryStatus" aria-live="polite"></span>
    </section>
    <?php if (trim((string)$siteSettings['business_address']) !== '' || trim((string)$siteSettings['business_contract']) !== ''): ?>
        <details class="quote-business-conditions">
            <summary>Dirección y condiciones del servicio</summary>
            <?php if (trim((string)$siteSettings['business_address']) !== ''): ?><p><strong>Dirección:</strong> <?php if (filter_var($siteSettings['business_address'], FILTER_VALIDATE_URL)): ?><a href="<?= e($directionsUrl) ?>" target="_blank" rel="noopener noreferrer">Abrir ubicación</a><?php else: ?><?= e($siteSettings['business_address']) ?> · <a href="<?= e($directionsUrl) ?>" target="_blank" rel="noopener noreferrer">Cómo llegar</a><?php endif; ?></p><?php endif; ?>
            <?php if (trim((string)$siteSettings['business_contract']) !== ''): ?><p><?= nl2br(e($siteSettings['business_contract'])) ?></p><?php endif; ?>
        </details>
    <?php endif; ?>
    <?php if (!empty($project['category_slug'])): ?>
        <a class="proposal-more-link" href="<?= e(public_url('categoria.php?slug=' . rawurlencode($project['category_slug']) . '&volver=' . $id)) ?>">Ver más propuestas de <?= e(lcfirst($project['category_name'])) ?> <span>↗</span></a>
    <?php endif; ?>
    <div class="detail-footer">
        <p><?= e($project['technologies'] ?: 'Diseño personalizado') ?></p>
        <div class="detail-footer-actions">
            <button class="share-button" type="button" data-share-url="detail.php?slug=<?= rawurlencode($project['slug']) ?>" data-share-title="<?= e($project['title']) ?>" data-share-message="Propuesta de <?= e($project['title']) ?> · Lúdeno">ENVIAR POR WHATSAPP</button>
            <a class="catalog-button" href="index.php#contacto">QUIERO UNA PROPUESTA ↗</a>
            <a class="catalog-button" href="index.php#contacto">COTIZAR PROPUESTA ↗</a>
        </div>
    </div>
    <?php if ($relatedProjects): ?>
        <section class="related-projects" aria-labelledby="relatedProjectsTitle">
            <p class="eyebrow">TAMBIÉN TE PUEDE INTERESAR</p>
            <h2 id="relatedProjectsTitle">Más propuestas de <?= e($relatedLabel) ?></h2>
            <div class="catalog-grid related-projects-grid">
                <?php foreach ($relatedProjects as $relatedProject): ?>
                    <article class="catalog-card">
                        <div class="catalog-image">
                            <a class="catalog-image-link" href="detail.php?id=<?= (int)$relatedProject['id'] ?>#proposalIntro" aria-label="Ver propuestas de <?= e($relatedProject['title']) ?>">
                                <?php $relatedImage = public_image_url((string)($relatedProject['proposal_one_url'] ?: $relatedProject['image_url'])); ?>
                                <?php if ($relatedImage !== ''): ?><img src="<?= e($relatedImage) ?>" alt="<?= e($relatedProject['title']) ?>" loading="lazy"><?php else: ?><span class="catalog-image-placeholder" aria-hidden="true"><?= e($relatedProject['title']) ?></span><?php endif; ?>
                            </a>
                            <span class="room-badge"><?= e(strtoupper($relatedProject['room'])) ?></span>
                            <span class="proposal-badge">PROPUESTA</span>
                        </div>
                        <div class="catalog-card-body">
                            <div>
                                <p class="current-label">DISEÑO DE MUEBLE</p>
                                <h3><?= e($relatedProject['title']) ?></h3>
                                <p><?= e($relatedProject['short_description']) ?></p>
                            </div>
                            <div class="price">
                                <small>DESDE</small>
                                <b><?= number_format((float)$relatedProject['price'], 0, ',', '.') ?> <small><?= e($relatedProject['currency']) ?></small></b>
                            </div>
                        </div>
                        <div class="card-actions">
                            <a href="detail.php?id=<?= (int)$relatedProject['id'] ?>#proposalIntro">VER PROPUESTAS <span>↗</span></a>
                            <button class="share-button" type="button" data-share-url="detail.php?slug=<?= rawurlencode($relatedProject['slug']) ?>" data-share-title="<?= e($relatedProject['title']) ?>" data-share-message="Propuesta de <?= e($relatedProject['title']) ?> · Lúdeno">ENVIAR POR WHATSAPP</button>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
