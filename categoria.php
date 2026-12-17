<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/site_settings.php';
$siteSettings = ludeno_site_settings();

$rawCategorySlugs = $_GET['slugs'] ?? '';
$categorySlugs = is_string($rawCategorySlugs)
    ? array_values(array_unique(array_filter(array_map('trim', explode(',', $rawCategorySlugs)), static fn($value) => preg_match('/^[a-z0-9-]+$/iD', $value))))
    : [];
$slug = $_GET['slug'] ?? ($categorySlugs[0] ?? '');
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

$categories = [$category];
if (count($categorySlugs) > 1) {
    $categoryPlaceholders = implode(',', array_fill(0, count($categorySlugs), '?'));
    $categoriesQuery = db()->prepare("SELECT id, name, slug FROM categories WHERE slug IN ($categoryPlaceholders) ORDER BY CASE WHEN display_row=0 THEN 9999 ELSE display_row END, CASE WHEN display_column=0 THEN sort_order ELSE display_column END, sort_order, name");
    $categoriesQuery->execute($categorySlugs);
    $categories = $categoriesQuery->fetchAll();
    if (!$categories) {
        http_response_code(404);
        exit('No se encontraron esas categorías.');
    }
    $category = $categories[0];
    $categoryIds = array_map(static fn($item) => (int)$item['id'], $categories);
    $projectPlaceholders = implode(',', array_fill(0, count($categoryIds), '?'));
    $projectsQuery = db()->prepare("SELECT p.*, c.name AS category_name, c.slug AS category_slug FROM projects p LEFT JOIN categories c ON c.id = p.category_id WHERE p.category_id IN ($projectPlaceholders) ORDER BY c.sort_order, p.featured DESC, CASE WHEN p.sort_order=0 THEN 99999 ELSE p.sort_order END, p.created_at DESC");
    $projectsQuery->execute($categoryIds);
} else {
    $categorySlugs = [(string)$category['slug']];
    $projectsQuery = db()->prepare('SELECT p.*, c.name AS category_name, c.slug AS category_slug FROM projects p LEFT JOIN categories c ON c.id = p.category_id WHERE p.category_id = ? ORDER BY p.featured DESC, CASE WHEN p.sort_order=0 THEN 99999 ELSE p.sort_order END, p.created_at DESC');
    $projectsQuery->execute([(int)$category['id']]);
}
$projects = $projectsQuery->fetchAll();
$firstProposalImages = [];
try {
    $proposalImageRows = db()->query("SELECT project_id, image_url FROM project_proposals WHERE image_url IS NOT NULL AND image_url <> '' ORDER BY project_id, sort_order, id")->fetchAll();
    foreach ($proposalImageRows as $proposalImageRow) {
        $projectId = (int)$proposalImageRow['project_id'];
        if (!isset($firstProposalImages[$projectId])) $firstProposalImages[$projectId] = $proposalImageRow['image_url'];
    }
} catch (PDOException $error) {
    // Usa la primera propuesta heredada si la tabla de propuestas aún no existe.
}
foreach ($projects as &$project) {
    $project['proposal_one_url'] = $firstProposalImages[(int)$project['id']] ?? ($project['proposal_one_url'] ?? '');
}
unset($project);
$returnProjectId = filter_var($_GET['volver'] ?? null, FILTER_VALIDATE_INT) ?: 0;
$returnMixedToken = $_GET['volver_mixta'] ?? '';
if (!is_string($returnMixedToken) || !preg_match('/^[A-Za-z0-9_-]{16,64}$/D', $returnMixedToken)) $returnMixedToken = '';
$categoryNames = array_column($categories, 'name');
$categoryNameLabel = count($categoryNames) > 1 ? implode(' y ', array_map('lcfirst', $categoryNames)) : (string)$category['name'];
$returnProjectIndex = null;
foreach ($projects as $index => $project) {
    if ((int)$project['id'] === $returnProjectId) {
        $returnProjectIndex = $index;
        break;
    }
}

$title = 'Propuestas de ' . $categoryNameLabel . ' | Lúdeno';
$description = 'Explora diseños a medida de ' . $categoryNameLabel . '. Encuentra una propuesta para transformar tu espacio con Lúdeno.';
$ogTitle = 'Lúdeno | Propuestas de ' . $categoryNameLabel;
$ogDescription = 'Diseño de muebles a medida de ' . $categoryNameLabel . ', creado por Lúdeno.';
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
$categoryUrlSlugs = implode(',', array_map('rawurlencode', $categorySlugs));
$ogUrl = public_url('categoria.php?slugs=' . $categoryUrlSlugs);
$returnMixedUrl = $returnMixedToken !== '' ? public_url('q/' . rawurlencode($returnMixedToken)) : '';
$base = '';

include __DIR__ . '/includes/header.php';
?>
<main class="category-landing">
    <?php if ($projects): ?>
        <section class="category-projects" id="propuestas" aria-label="Propuestas de <?= e($categoryNameLabel) ?>">
            <div class="category-carousel-heading">
                <div>
                    <p class="eyebrow">DISEÑOS A MEDIDA · <?= e(strtoupper($categoryNameLabel)) ?></p>
                    <h1>Propuestas de <em><?= e($categoryNameLabel) ?></em></h1>
                </div>
                <?php if ($returnMixedUrl !== ''): ?>
                    <a class="category-back-link" href="<?= e($returnMixedUrl) ?>">VOLVER A MI PROPUESTA</a>
                <?php elseif ($returnProjectIndex !== null): ?>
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
                                    <p class="current-label">DISEÑO A MEDIDA · <?= e(strtoupper($project['category_name'] ?? $category['name'])) ?></p>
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
            <p>Muy pronto encontrarás aquí propuestas de <?= e($categoryNameLabel) ?>.</p>
            <a class="catalog-button" href="index.php#catalogo">VOLVER AL PORTAFOLIO</a>
        </section>
    <?php endif; ?>
</main><?php include __DIR__ . '/includes/footer.php'; ?>
