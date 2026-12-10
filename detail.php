<?php
require_once __DIR__ . '/config/config.php';
$id = (int)($_GET['id'] ?? 0);
$q = db()->prepare('SELECT p.*, c.name category_name FROM projects p LEFT JOIN categories c ON c.id=p.category_id WHERE p.id=?');
$q->execute([$id]);
$project = $q->fetch();
if (!$project) {
    http_response_code(404);
    exit('Proyecto no encontrado');
}

$title = $project['title'] . ' | Lúdeno';
$description = $project['short_description'];
$ogTitle = $project['title'] . ' | Diseño a medida | Lúdeno';
$ogDescription = 'Hola, conoce la propuesta ' . $project['title'] . ' de Lúdeno. Explora el estado actual y desliza para ver todas las imágenes del diseño.';
$ogImage = public_image_url((string)($project['proposal_one_url'] ?: $project['image_url']));
if ($ogImage === '') $ogImage = public_preview_image(['assets/images/logo-ludeno-oficial.png']);
if ($ogImage !== '') $ogImage .= (str_contains($ogImage, '?') ? '&' : '?') . 'v=5';
$ogUrl = public_url('detail.php?id=' . $id . '&preview=5');
$base = '';
$galleryImages = [['label' => 'ESTADO ACTUAL', 'url' => $project['image_url'], 'alt' => 'Estado actual']];
foreach ([
    ['label' => 'PROPUESTA 01', 'url' => $project['proposal_one_url'], 'alt' => 'Propuesta 1'],
    ['label' => 'PROPUESTA 02', 'url' => $project['proposal_two_url'], 'alt' => 'Propuesta 2'],
] as $proposal) {
    if (!empty($proposal['url']) && !in_array($proposal['url'], array_column($galleryImages, 'url'), true)) {
        $galleryImages[] = $proposal;
    }
}
foreach ($galleryImages as &$galleryImage) {
    $galleryImage['url'] = public_image_url((string)$galleryImage['url']);
}
unset($galleryImage);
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
            <p class="eyebrow">UNA PROPUESTA PARA TI</p>
            <h1><?= e($project['title']) ?></h1>
        </header>
        <div class="gallery-viewport">
            <div class="gallery-track" id="detailGalleryTrack">
                <?php foreach ($galleryImages as $index => $image): ?>
                    <figure class="gallery-slide" role="group" aria-roledescription="diapositiva" aria-label="<?= $index + 1 ?> de <?= count($galleryImages) ?>">
                        <span><?= e($image['label']) ?></span>
                        <img src="<?= e($image['url']) ?>" alt="<?= e($image['alt']) ?>" loading="eager" decoding="async" draggable="false">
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
            <small>PRECIO DEL PROYECTO</small>
            <strong><?= number_format((float)$project['price'], 0, ',', '.') ?> <?= e($project['currency']) ?></strong>
        </div>
        <span class="visually-hidden" id="galleryStatus" aria-live="polite"></span>
    </section>
    <div class="detail-footer">
        <p><?= e($project['technologies'] ?: 'Diseño personalizado') ?></p>
        <div class="detail-footer-actions">
            <button class="share-button" type="button" data-share-url="detail.php?id=<?= $id ?>&amp;preview=5#proposalIntro" data-share-title="<?= e($project['title']) ?>" data-share-message="Hola, te comparto la propuesta de <?= e($project['title']) ?>. Al abrir el enlace podrás deslizar para ver todas las imágenes.">ENVIAR ENLACE</button>
            <button class="share-button image-share-button" type="button" data-share-url="detail.php?id=<?= $id ?>&amp;preview=5#proposalIntro" data-share-image="<?= e(public_image_url((string)($project['proposal_one_url'] ?: $project['image_url']))) ?>" data-share-title="<?= e($project['title']) ?>" data-share-message="Hola, te comparto la propuesta de <?= e($project['title']) ?>. El enlace te muestra las demás imágenes.">ENVIAR FOTO + ENLACE</button>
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
                                <img src="<?= e(public_image_url((string)$relatedProject['image_url'])) ?>" alt="<?= e($relatedProject['title']) ?>" loading="lazy">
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
                            <button class="share-button" type="button" data-share-url="detail.php?id=<?= (int)$relatedProject['id'] ?>&amp;preview=5#proposalIntro" data-share-title="<?= e($relatedProject['title']) ?>" data-share-message="Hola, te comparto la propuesta de <?= e($relatedProject['title']) ?>. Al abrir el enlace podrás deslizar para ver todas las imágenes.">ENVIAR ENLACE</button>
                            <button class="share-button image-share-button" type="button" data-share-url="detail.php?id=<?= (int)$relatedProject['id'] ?>&amp;preview=5#proposalIntro" data-share-image="<?= e(public_image_url((string)($relatedProject['proposal_one_url'] ?: $relatedProject['image_url']))) ?>" data-share-title="<?= e($relatedProject['title']) ?>" data-share-message="Hola, te comparto la propuesta de <?= e($relatedProject['title']) ?>. El enlace te muestra las demás imágenes.">ENVIAR FOTO + ENLACE</button>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
