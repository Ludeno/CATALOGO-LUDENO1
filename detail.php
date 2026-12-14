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
                        <span class="quote-social-icon" aria-hidden="true"><?= e($socialIcon['icon']) ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
        <span class="visually-hidden" id="galleryStatus" aria-live="polite"></span>
    </section>
    <?php if (trim((string)$siteSettings['business_address']) !== '' || trim((string)$siteSettings['business_contract']) !== ''): ?>
        <details class="quote-business-conditions">
            <summary>Dirección y condiciones del servicio</summary>
            <?php if (trim((string)$siteSettings['business_address']) !== ''): ?><p><strong>Dirección:</strong> <?= e($siteSettings['business_address']) ?></p><?php endif; ?>
            <?php if (trim((string)$siteSettings['business_contract']) !== ''): ?><p><?= nl2br(e($siteSettings['business_contract'])) ?></p><?php endif; ?>
        </details>
    <?php endif; ?>
    <?php if (!empty($project['category_slug'])): ?>
        <a class="proposal-more-link" href="<?= e(public_url('categoria.php?slug=' . rawurlencode($project['category_slug']) . '&volver=' . $id)) ?>">Ver más propuestas de <?= e(lcfirst($project['category_name'])) ?> <span>↗</span></a>
    <?php endif; ?>
    <div class="detail-footer">
        <p><?= e($project['technologies'] ?: 'Diseño personalizado') ?></p>
        <div class="detail-footer-actions">
            <button class="share-button" type="button" data-share-url="<?= e(public_url('detail.php?slug=' . rawurlencode($project['slug']))) ?>" data-share-title="<?= e($project['title']) ?>" data-share-message="Propuesta de <?= e($project['title']) ?> · Lúdeno">ENVIAR POR WHATSAPP</button>
            <a class="catalog-button" href="<?= e(public_url('index.php#contacto')) ?>">QUIERO UNA PROPUESTA ↗</a>
            <a class="catalog-button" href="<?= e(public_url('index.php#contacto')) ?>">COTIZAR PROPUESTA ↗</a>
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
                            <a class="catalog-image-link" href="<?= e(public_url('detail.php?id=' . (int)$relatedProject['id'] . '#proposalIntro')) ?>" aria-label="Ver propuestas de <?= e($relatedProject['title']) ?>">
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
                            <a href="<?= e(public_url('detail.php?id=' . (int)$relatedProject['id'] . '#proposalIntro')) ?>">VER PROPUESTAS <span>↗</span></a>
                            <button class="share-button" type="button" data-share-url="<?= e(public_url('detail.php?slug=' . rawurlencode($relatedProject['slug']))) ?>" data-share-title="<?= e($relatedProject['title']) ?>" data-share-message="Propuesta de <?= e($relatedProject['title']) ?> · Lúdeno">ENVIAR POR WHATSAPP</button>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
