<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/site_settings.php';
$siteSettings = ludeno_site_settings();
$title = 'Diseño de muebles a medida | Lúdeno'; $description = 'Explora propuestas de muebles personalizados para cocina, sala y dormitorio. Diseñamos ambientes a tu medida.'; $base = '';
try {
    $categories = db()->query('SELECT * FROM categories ORDER BY CASE WHEN display_row=0 THEN 9999 ELSE display_row END, CASE WHEN display_column=0 THEN sort_order ELSE display_column END, sort_order, name')->fetchAll();
} catch (PDOException $error) {
    // Sigue cargando el catálogo si el hosting aún no tiene la migración del orden visual.
    $categories = db()->query('SELECT * FROM categories ORDER BY sort_order, name')->fetchAll();
    foreach ($categories as &$category) {
        $category['display_row'] = 0;
        $category['display_column'] = 0;
    }
    unset($category);
}
$projects = db()->query('SELECT p.*, c.name category_name FROM projects p LEFT JOIN categories c ON c.id=p.category_id ORDER BY p.featured DESC, CASE WHEN p.sort_order=0 THEN 99999 ELSE p.sort_order END, p.created_at DESC')->fetchAll();
$projectImageCandidates = [];
foreach ($projects as $previewProject) {
    $projectImageCandidates[] = $previewProject['proposal_one_url'];
    $projectImageCandidates[] = $previewProject['proposal_two_url'];
}
foreach ($projects as $previewProject) {
    $projectImageCandidates[] = $previewProject['image_url'] ?: $previewProject['proposal_one_url'];
}
$ogImage = public_preview_image([...$projectImageCandidates, $siteSettings['logo_image']]);
$requestedCategory = $_GET['categoria'] ?? '';
if (is_string($requestedCategory)) {
    foreach ($categories as $category) {
        if ($category['slug'] !== $requestedCategory) continue;

        $categoryProjects = array_values(array_filter($projects, fn($project) => (int)$project['category_id'] === (int)$category['id']));
        $categoryImageCandidates = [];
        foreach ($categoryProjects as $categoryProject) {
            $categoryImageCandidates[] = $categoryProject['proposal_one_url'];
            $categoryImageCandidates[] = $categoryProject['proposal_two_url'];
        }
        foreach ($categoryProjects as $categoryProject) {
            $categoryImageCandidates[] = $categoryProject['image_url'];
        }
        $ogTitle = 'Lúdeno | Propuestas de ' . $category['name'];
        $ogDescription = 'Diseño de muebles a medida para ' . lcfirst($category['name']) . ', creado por Lúdeno.';
        $categoryImageCandidates[] = $siteSettings['logo_image'];
        $ogImage = public_preview_image($categoryImageCandidates);
        if ($ogImage !== '') $ogImage .= (str_contains($ogImage, '?') ? '&' : '?') . 'v=7';
        $previewVersion = ($_GET['preview'] ?? '') === '7' ? '&preview=7' : '';
        $ogUrl = public_url('index.php?categoria=' . rawurlencode($category['slug']) . $previewVersion);
        break;
    }
}
include __DIR__ . '/includes/header.php';
?>
<main class="catalog-page">
<section class="catalog-hero">
    <div class="hero-copy">
        <p class="eyebrow">LÚDENO <span>·</span> DISEÑO DE MUEBLES</p>
        <h1>Diseños que<br><strong>transforman</strong><br>tus espacios.</h1>
        <p class="hero-text">Visualiza tu próximo ambiente antes de hacerlo realidad. Explora nuestras propuestas de muebles personalizados para cocina, sala y dormitorio.</p>
        <a class="catalog-button" href="#catalogo">EXPLORAR CATÁLOGO <span>↓</span></a>
    </div>
    <div class="hero-visual" id="heroCarousel" aria-roledescription="carousel" aria-label="Proyectos destacados">
        <?php if (!empty($projects)): $featuredProject = $projects[0]; ?>
            <a class="hero-visual-image-link" id="heroCarouselImageLink" href="detail.php?id=<?= (int)$featuredProject['id'] ?>#proposalIntro">
            <img id="heroCarouselImage" src="<?= e(public_image_url((string)($featuredProject['image_url'] ?: $featuredProject['proposal_one_url']))) ?>" alt="<?= e($featuredProject['title']) ?>">
            </a>
            <span class="hero-visual-badge">UNA PROPUESTA PARA TI</span>
            <a class="hero-visual-card" id="heroCarouselCard" href="detail.php?id=<?= (int)$featuredProject['id'] ?>#proposalIntro">
                <span>PROYECTO DESTACADO</span>
                <strong id="heroCarouselTitle"><?= e($featuredProject['title']) ?></strong>
                <span class="hero-project-price">PRECIO <b id="heroCarouselPrice"><?= number_format((float)$featuredProject['price'], 0, ',', '.') ?> <?= e($featuredProject['currency']) ?></b></span>
            </a>
            <div class="hero-carousel-controls">
                <button type="button" class="hero-carousel-arrow" id="heroCarouselPrev" aria-label="Proyecto anterior">‹</button>
                <div class="hero-carousel-dots" id="heroCarouselDots" aria-label="Elegir proyecto">
                    <?php foreach ($projects as $index => $project): ?>
                        <button type="button" class="hero-carousel-dot<?= $index === 0 ? ' active' : '' ?>" data-slide="<?= $index ?>" aria-label="Mostrar proyecto <?= $index + 1 ?>"<?= $index === 0 ? ' aria-current="true"' : '' ?>></button>
                    <?php endforeach; ?>
                </div>
                <button type="button" class="hero-carousel-arrow" id="heroCarouselNext" aria-label="Proyecto siguiente">›</button>
            </div>
            <script type="application/json" id="heroCarouselData"><?= json_encode(array_map(fn($project) => ['id' => (int)$project['id'], 'title' => $project['title'], 'image' => public_image_url((string)($project['image_url'] ?: $project['proposal_one_url'])), 'price' => number_format((float)$project['price'], 0, ',', '.') . ' ' . $project['currency']], $projects), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?></script>
        <?php else: ?>
            <div class="hero-empty" aria-hidden="true">LÚDENO</div>
        <?php endif; ?>
    </div>
</section>
<section class="catalog-intro"><h2>Del estado actual<br>a la <em>propuesta ideal.</em></h2><p>Presentamos cada proyecto con fotografías del espacio actual y distintas alternativas de diseño para que puedas elegir la que más se adapte a tu hogar.</p></section>
<section id="catalogo" class="catalog-section">
    <div class="catalog-heading">
        <div>
            <p class="eyebrow">02 · PROPUESTAS</p>
            <h2>Encuentra tu<br><em>próximo ambiente.</em></h2>
        </div>
        <div class="filters">
            <p class="filters-help">Elige una categoría o comparte el enlace directo con tu cliente.</p>
            <button class="filter active" data-filter="all" aria-pressed="true">TODOS</button>
            <?php foreach ($categories as $category): ?>
                <div class="category-filter-group" style="--category-row:<?= max(3, (int)($category['display_row'] ?: (int)ceil((int)$category['sort_order'] / 3)) + 2) ?>;--category-column:<?= max(1, (int)($category['display_column'] ?: (((int)$category['sort_order'] - 1) % 3 + 1))) ?>;--category-order:<?= max(1, (int)$category['sort_order']) ?>">
                    <button class="filter" style="--category-row:<?= max(1, (int)($category['display_row'] ?: 1)) ?>;--category-column:<?= max(1, (int)($category['display_column'] ?: 1)) ?>" data-filter="<?= (int)$category['id'] ?>" data-category-slug="<?= e($category['slug']) ?>" aria-pressed="false"><?= e(strtoupper($category['name'])) ?></button>
                    <button class="share-button category-share-button" type="button" data-share-url="categoria.php?slug=<?= rawurlencode($category['slug']) ?>" data-share-title="<?= e($category['name']) ?>" data-share-message="Propuestas de <?= e(lcfirst($category['name'])) ?> · Lúdeno" aria-label="Enviar categoría <?= e($category['name']) ?> por WhatsApp">ENVIAR POR WHATSAPP ↗</button>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php if ($projects): ?>
        <div class="catalog-grid">
            <?php foreach ($projects as $project): ?>
                <article class="catalog-card" data-category="<?= (int)$project['category_id'] ?>" data-search="<?= e($project['title'] . ' ' . $project['room'] . ' ' . ($project['category_name'] ?? '') . ' ' . $project['short_description']) ?>">
                    <div class="catalog-image">
                        <a class="catalog-image-link" href="detail.php?id=<?= (int)$project['id'] ?>#proposalIntro" aria-label="Ver propuestas de <?= e($project['title']) ?>">
                            <img src="<?= e(public_image_url((string)($project['image_url'] ?: $project['proposal_one_url']))) ?>" alt="<?= e($project['title']) ?>">
                        </a>
                        <span class="room-badge"><?= e(strtoupper($project['room'])) ?></span>
                        <span class="proposal-badge">PROPUESTA</span>
                    </div>
                    <div class="catalog-card-body">
                        <div>
                            <p class="current-label">DISEÑO DE MUEBLE</p>
                            <h3><?= e($project['title']) ?></h3>
                            <p><?= e($project['short_description']) ?></p>
                        </div>
                        <div class="price">
                            <small>DESDE</small>
                            <b><?= number_format((float)$project['price'], 0, ',', '.') ?> <small><?= e($project['currency']) ?></small></b>
                        </div>
                    </div>
                    <div class="card-actions">
                        <a href="detail.php?id=<?= (int)$project['id'] ?>#proposalIntro">VER PROPUESTAS <span>↗</span></a>
                        <button class="share-button" type="button" data-share-url="detail.php?slug=<?= rawurlencode($project['slug']) ?>" data-share-title="<?= e($project['title']) ?>" data-share-message="Propuesta de <?= e($project['title']) ?> · Lúdeno">ENVIAR POR WHATSAPP ↗</button>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <p class="catalog-search-empty" id="catalogSearchEmpty" aria-live="polite" hidden>No encontramos propuestas con esos términos.</p>
    <?php else: ?>
        <div class="catalog-empty">
            <span>PRÓXIMAMENTE</span>
            <h3>Estamos preparando nuevas ideas.</h3>
            <p>Muy pronto encontrarás aquí nuestras propuestas de diseño.</p>
        </div>
    <?php endif; ?>
</section>
<section class="catalog-contact" id="contacto"><div><p class="eyebrow">03 · HAGAMOS REALIDAD TU IDEA</p><h2>¿Tienes un espacio<br>por transformar?</h2><p>Cuéntanos qué tienes en mente y preparemos una propuesta para ti.</p></div><form action="contacto.php" method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><div class="visually-hidden" aria-hidden="true"><label>Deja este campo vacío<input name="website" tabindex="-1" autocomplete="off"></label></div><input name="name" maxlength="120" placeholder="Tu nombre" required><input name="email" type="email" maxlength="160" placeholder="Tu correo electrónico" required><input name="subject" maxlength="180" placeholder="¿Qué espacio quieres diseñar?" required><textarea name="message" rows="3" maxlength="5000" placeholder="Cuéntanos un poco más..." required></textarea><p class="contact-whatsapp-note">Al continuar, WhatsApp abrirá tu consulta completa para que la revises y la envíes.</p><button class="catalog-button" type="submit">ENVIAR POR WHATSAPP ↗</button></form></section>
</main><?php include __DIR__ . '/includes/footer.php'; ?>
