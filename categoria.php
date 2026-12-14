<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/site_settings.php';
$siteSettings = ludeno_site_settings();

$slug = $_GET['slug'] ?? '';
if (!is_string($slug) || $slug === '') {
    http_response_code(404);
    exit('Categoría no encontrada');
}

$categoryQuery = db()->prepare('SELECT id, name, slug FROM categories WHERE slug = ? LIMIT 1');
$categoryQuery->execute([$slug]);
$category = $categoryQuery->fetch();
if (!$category) {
    http_response_code(404);
    exit('Categoría no encontrada');
}

$projectsQuery = db()->prepare('SELECT * FROM projects WHERE category_id = ? ORDER BY featured DESC, CASE WHEN sort_order=0 THEN 99999 ELSE sort_order END, created_at DESC');
$projectsQuery->execute([(int)$category['id']]);
$projects = $projectsQuery->fetchAll();
$returnProjectId = filter_var($_GET['volver'] ?? null, FILTER_VALIDATE_INT) ?: 0;
$returnProjectIndex = null;
foreach ($projects as $index => $project) {
    if ((int)$project['id'] === $returnProjectId) {
        $returnProjectIndex = $index;
        break;
    }
}

$title = 'Propuestas de ' . $category['name'] . ' | Lúdeno';
$description = 'Explora diseños de ' . lcfirst($category['name']) . ' a medida. Encuentra una propuesta para transformar tu espacio con Lúdeno.';
$ogTitle = 'Lúdeno | Propuestas de ' . $category['name'];
$ogDescription = 'Diseño de muebles a medida para ' . lcfirst($category['name']) . ', creado por Lúdeno.';
$categoryImageCandidates = [];
foreach ($projects as $project) {
    $categoryImageCandidates[] = $project['proposal_one_url'];
    $categoryImageCandidates[] = $project['proposal_two_url'];
}
foreach ($projects as $project) {
    $categoryImageCandidates[] = $project['image_url'];
}
$categoryImageCandidates[] = $siteSettings['logo_image'];
$ogImage = public_preview_image($categoryImageCandidates);
if ($ogImage !== '') $ogImage .= (str_contains($ogImage, '?') ? '&' : '?') . 'v=7';
$ogUrl = public_url('categoria.php?slug=' . rawurlencode($category['slug']));
$base = '';

include __DIR__ . '/includes/header.php';
?>
<main class="category-landing">
    <?php if ($projects): ?>
        <section class="category-projects" id="propuestas" aria-label="Propuestas de <?= e($category['name']) ?>">
            <div class="category-carousel-heading">
                <div>
                    <p class="eyebrow">DISEÑOS A MEDIDA · <?= e(strtoupper($category['name'])) ?></p>
                    <h1>Propuestas de <em><?= e($category['name']) ?></em></h1>
                </div>
                <?php if ($returnProjectIndex !== null): ?>
                    <a class="category-back-link" href="detail.php?id=<?= $returnProjectId ?>#proposalIntro">VOLVER A MI PROPUESTA</a>
                <?php else: ?>
                    <a class="category-back-link" href="index.php#catalogo">VOLVER AL PORTAFOLIO</a>
                <?php endif; ?>
            </div>
            <div class="category-carousel" id="categoryCarousel" data-initial-slide="<?= $returnProjectIndex ?? 0 ?>" aria-roledescription="carrusel" aria-label="Galería de propuestas" tabindex="0">
                <div class="category-carousel-viewport">
                    <div class="category-carousel-track" id="categoryCarouselTrack">
                        <?php foreach ($projects as $index => $project): ?>
                            <?php $previewImage = public_image_url((string)($project['proposal_one_url'] ?: $project['image_url'])); ?>
                            <article class="category-project-slide"<?= $index === 0 ? ' id="fotos"' : '' ?> role="group" aria-roledescription="diapositiva" aria-label="Propuesta <?= $index + 1 ?> de <?= count($projects) ?>">
                                <div class="category-project-title">
                                    <p class="current-label">DISEÑO A MEDIDA · <?= e(strtoupper($category['name'])) ?></p>
                                    <h2><?= e($project['title']) ?></h2>
                                </div>
                                <div class="category-project-visual">
                                    <img src="<?= e($previewImage) ?>" alt="Primera propuesta de <?= e($project['title']) ?>" loading="eager" decoding="async">
                                    <span>PROPUESTA 01</span>
                                </div>
                                <div class="category-project-info">
                                    <p class="category-project-description"><?= e($project['short_description']) ?></p>
                                    <div class="category-project-meta">
                                        <div class="price">
                                            <small>INVERSIÓN ESTIMADA</small>
                                            <b><?= number_format((float)$project['price'], 0, ',', '.') ?> <small><?= e($project['currency']) ?></small></b>
                                        </div>
                                        <a class="catalog-button" href="index.php#contacto">COTIZAR ESTA PROPUESTA <span>↗</span></a>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php if (count($projects) > 1): ?>
                    <div class="category-carousel-controls">
                        <button type="button" class="category-carousel-arrow" id="categoryCarouselPrevious" aria-label="Propuesta anterior">‹</button>
                        <span class="category-carousel-status" id="categoryCarouselStatus" aria-live="polite">Propuesta 1 de <?= count($projects) ?></span>
                        <button type="button" class="category-carousel-arrow" id="categoryCarouselNext" aria-label="Siguiente propuesta">›</button>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    <?php else: ?>
        <section class="catalog-empty">
            <span>PRÓXIMAMENTE</span>
            <h2>Estamos preparando nuevos diseños.</h2>
            <p>Muy pronto encontrarás aquí propuestas de <?= e(lcfirst($category['name'])) ?>.</p>
            <a class="catalog-button" href="index.php#catalogo">VOLVER AL PORTAFOLIO</a>
        </section>
    <?php endif; ?>
</main><?php include __DIR__ . '/includes/footer.php'; ?>
