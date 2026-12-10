<?php
require_once __DIR__ . '/config/config.php';
$title = 'Diseño de muebles a medida | Lúdeno'; $description = 'Explora propuestas de muebles personalizados para cocina, sala y dormitorio. Diseñamos ambientes a tu medida.'; $base = '';
$categories = db()->query('SELECT * FROM categories ORDER BY name')->fetchAll();
$projects = db()->query('SELECT p.*, c.name category_name FROM projects p LEFT JOIN categories c ON c.id=p.category_id ORDER BY p.featured DESC, p.created_at DESC')->fetchAll();
$projectImageCandidates = [];
foreach ($projects as $previewProject) {
    $projectImageCandidates[] = $previewProject['proposal_one_url'];
    $projectImageCandidates[] = $previewProject['proposal_two_url'];
}
foreach ($projects as $previewProject) {
    $projectImageCandidates[] = $previewProject['image_url'];
}
$ogImage = public_preview_image($projectImageCandidates);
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
        $ogTitle = $category['name'] . ' | Diseño a medida | Lúdeno';
        $ogDescription = 'Descubre propuestas de diseño para ' . lcfirst($category['name']) . ', creadas a medida por Lúdeno.';
        $categoryImageCandidates[] = 'assets/images/logo-ludeno-oficial.png';
        $ogImage = public_preview_image($categoryImageCandidates);
        if ($ogImage !== '') $ogImage .= (str_contains($ogImage, '?') ? '&' : '?') . 'v=5';
        $previewVersion = ($_GET['preview'] ?? '') === '5' ? '&preview=5' : '';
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
            <img id="heroCarouselImage" src="<?= e(public_image_url((string)$featuredProject['image_url'])) ?>" alt="<?= e($featuredProject['title']) ?>">
            </a>
            <span class="hero-visual-badge">DISEÑO A TU MEDIDA</span>
            <a class="hero-visual-card" id="heroCarouselCard" href="detail.php?id=<?= (int)$featuredProject['id'] ?>#proposalIntro">
                <span>PROYECTO DESTACADO</span>
                <strong id="heroCarouselTitle"><?= e($featuredProject['title']) ?></strong>
                <span>Descubrir propuesta <b>↗</b></span>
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
            <script type="application/json" id="heroCarouselData"><?= json_encode(array_map(fn($project) => ['id' => (int)$project['id'], 'title' => $project['title'], 'image' => public_image_url((string)$project['image_url'])], $projects), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?></script>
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
                <div class="category-filter-group">
                    <button class="filter" data-filter="<?= (int)$category['id'] ?>" data-category-slug="<?= e($category['slug']) ?>" aria-pressed="false"><?= e(strtoupper($category['name'])) ?></button>
                    <?php $categoryProjects = array_values(array_filter($projects, fn($project) => (int)$project['category_id'] === (int)$category['id'])); $categoryShareImage = $categoryProjects ? public_image_url((string)($categoryProjects[0]['proposal_one_url'] ?: $categoryProjects[0]['image_url'])) : ''; ?>
                    <button class="share-button category-share-button" type="button" data-share-url="categoria.php?slug=<?= rawurlencode($category['slug']) ?>&amp;preview=5#fotos" data-share-title="Catálogo de <?= e($category['name']) ?>" data-share-message="Hola, te comparto esta propuesta de <?= e(lcfirst($category['name'])) ?> de Lúdeno. Desliza para ver las imágenes y propuestas." aria-label="Enviar categoría <?= e($category['name']) ?> por WhatsApp">ENVIAR ENLACE ↗</button>
                    <?php if ($categoryShareImage !== ''): ?><button class="share-button image-share-button category-share-button" type="button" data-share-url="categoria.php?slug=<?= rawurlencode($category['slug']) ?>&amp;preview=5#fotos" data-share-image="<?= e($categoryShareImage) ?>" data-share-title="Catálogo de <?= e($category['name']) ?>" data-share-message="Hola, te comparto la propuesta de <?= e(lcfirst($category['name'])) ?> de Lúdeno. Abre el enlace para ver las demás fotos." aria-label="Enviar foto grande de <?= e($category['name']) ?> con el enlace">FOTO + ENLACE ↗</button><?php endif; ?>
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
                            <img src="<?= e(public_image_url((string)$project['image_url'])) ?>" alt="<?= e($project['title']) ?>">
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
                        <button class="share-button" type="button" data-share-url="detail.php?id=<?= (int)$project['id'] ?>&amp;preview=5#proposalIntro" data-share-title="<?= e($project['title']) ?>" data-share-message="Hola, te comparto la propuesta de <?= e($project['title']) ?>. Al abrir el enlace podrás deslizar para ver todas las imágenes.">ENVIAR ENLACE ↗</button>
                        <?php $shareImage = public_image_url((string)($project['proposal_one_url'] ?: $project['image_url'])); ?>
                        <button class="share-button image-share-button" type="button" data-share-url="detail.php?id=<?= (int)$project['id'] ?>&amp;preview=5#proposalIntro" data-share-image="<?= e($shareImage) ?>" data-share-title="<?= e($project['title']) ?>" data-share-message="Hola, te comparto la propuesta de <?= e($project['title']) ?>. El enlace te muestra las demás imágenes.">ENVIAR FOTO + ENLACE ↗</button>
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
<section class="catalog-contact" id="contacto"><div><p class="eyebrow">03 · HAGAMOS REALIDAD TU IDEA</p><h2>¿Tienes un espacio<br>por transformar?</h2><p>Cuéntanos qué tienes en mente y preparemos una propuesta para ti.</p></div><form action="contacto.php" method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input name="name" placeholder="Tu nombre" required><input name="email" type="email" placeholder="Tu correo electrónico" required><input name="subject" placeholder="¿Qué espacio quieres diseñar?" required><textarea name="message" rows="3" placeholder="Cuéntanos un poco más..." required></textarea><p class="contact-whatsapp-note">Al continuar, WhatsApp abrirá tu consulta completa para que la revises y la envíes.</p><button class="catalog-button" type="submit">ENVIAR POR WHATSAPP ↗</button></form></section>
</main><?php include __DIR__ . '/includes/footer.php'; ?>
