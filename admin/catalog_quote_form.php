<?php
$admin = true;
require_once __DIR__ . '/../includes/auth.php';
require_login();

$id = max(0, (int)($_GET['id'] ?? 0));
$serviceMode = (($_GET['mode'] ?? $_POST['quote_mode'] ?? '') === 'service');
$serviceCategoryId = max(0, (int)($_GET['categoria_id'] ?? $_POST['service_category_id'] ?? 0));
$groupSlug = (string)($_GET['categoria'] ?? $_POST['group_slug'] ?? '');
if ($serviceMode) {
    if ($serviceCategoryId < 1) {
        http_response_code(400);
        exit('Selecciona una categoría para el mueble.');
    }
    $categoryQuery = db()->prepare('SELECT id, name, slug FROM categories WHERE id = ? LIMIT 1');
    $categoryQuery->execute([$serviceCategoryId]);
    $category = $categoryQuery->fetch();
    $groupSlug = (string)($category['slug'] ?? '');
} else {
    if ($groupSlug === '' || mb_strlen($groupSlug, 'UTF-8') > 90) {
        http_response_code(400);
        exit('Selecciona una categoría del catálogo.');
    }
    $categoryQuery = db()->prepare('SELECT id, name, slug FROM categories WHERE slug = ? LIMIT 1');
    $categoryQuery->execute([$groupSlug]);
    $category = $categoryQuery->fetch();
}
if (!$category) {
    http_response_code(404);
    exit('No existe este grupo en las categorías del catálogo.');
}

$project = null;
$proposals = [];
if ($id) {
    $projectQuery = db()->prepare('SELECT * FROM projects WHERE id = ? AND category_id = ? LIMIT 1');
    $projectQuery->execute([$id, $category['id']]);
    $project = $projectQuery->fetch();
    if (!$project) {
        http_response_code(404);
        exit('No se encontró la cotización en este grupo.');
    }
    $proposalQuery = db()->prepare('SELECT image_url, price FROM project_proposals WHERE project_id = ? ORDER BY sort_order, id');
    $proposalQuery->execute([$id]);
    $proposals = $proposalQuery->fetchAll();
    if (!$proposals) {
        foreach ([['proposal_one_url', 'price_proposal_one'], ['proposal_two_url', 'price_proposal_two']] as [$urlKey, $priceKey]) {
            if (!empty($project[$urlKey])) $proposals[] = ['image_url' => $project[$urlKey], 'price' => $project[$priceKey] ?? null];
        }
    }
}

$project = $project ?: [
    'title' => '', 'slug' => '', 'room' => $category['name'],
    'short_description' => '', 'description' => '', 'image_url' => '', 'price' => '', 'currency' => 'Bs',
    'quote_reference' => '', 'client_name' => '', 'client_phone' => '', 'featured' => 0,
];
while (count($proposals) < 2) $proposals[] = ['image_url' => '', 'price' => ''];

// Los valores definidos en “Agregar servicio” se usan como punto de partida
// para una cotización nueva. Los proyectos existentes conservan sus propios datos.
if (!$id) {
    try {
        $defaultsQuery = db()->prepare('SELECT setting_key, setting_value FROM site_settings WHERE setting_key IN (?, ?, ?)');
        $defaultsQuery->execute(['service_default_short_description', 'service_default_reference', 'service_default_price']);
        $serviceDefaults = [];
        foreach ($defaultsQuery->fetchAll() as $defaultRow) {
            $serviceDefaults[$defaultRow['setting_key']] = (string)$defaultRow['setting_value'];
        }

        $defaultReference = trim($serviceDefaults['service_default_reference'] ?? '');
        $defaultShortDescription = trim($serviceDefaults['service_default_short_description'] ?? '');
        $defaultPrice = trim($serviceDefaults['service_default_price'] ?? '');

        if ($defaultShortDescription === '') {
            $lastService = db()->query("SELECT short_description FROM projects WHERE COALESCE(quote_reference, '') <> '' OR price > 0 ORDER BY created_at DESC, id DESC LIMIT 1")->fetch();
            $defaultShortDescription = trim((string)($lastService['short_description'] ?? ''));
        }

        if ($defaultShortDescription !== '') {
            $project['short_description'] = $defaultShortDescription;
        }
        if ($defaultReference !== '') {
            $project['quote_reference'] = $defaultReference;
        }
        if ($defaultPrice !== '') {
            $proposals[0]['price'] = $defaultPrice;
        }
    } catch (PDOException $error) {
        error_log('No se pudieron cargar los valores predeterminados del servicio: ' . $error->getMessage());
    }
}

function catalog_quote_slug(string $title): string
{
    $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $title);
    $slug = strtolower((string)preg_replace('/[^a-z0-9]+/', '-', $ascii === false ? $title : $ascii));
    return substr(trim($slug, '-') ?: 'cotizacion', 0, 180);
}

function ensure_catalog_quote_image_table(): void
{
    if (DB_DRIVER === 'pgsql') {
        db()->exec("CREATE TABLE IF NOT EXISTS project_images (
            id CHAR(32) PRIMARY KEY,
            mime VARCHAR(32) NOT NULL,
            content_base64 TEXT NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        )");
        return;
    }
    if (DB_DRIVER !== 'mysql') return;
    db()->exec("CREATE TABLE IF NOT EXISTS project_images (
      id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
      mime VARCHAR(32) NOT NULL, content LONGBLOB NOT NULL,
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function save_catalog_quote_image(array $file, string $current = ''): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return $current;
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) throw new RuntimeException('No se pudo subir una de las imágenes.');
    if (($file['size'] ?? 0) > 8 * 1024 * 1024) throw new RuntimeException('Cada imagen debe pesar como máximo 8 MB.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) throw new RuntimeException('Usa imágenes JPG, PNG, WEBP o GIF.');
    $imageInfo = getimagesize($file['tmp_name']);
    if (!$imageInfo || $imageInfo[0] < 100 || $imageInfo[1] < 100 || $imageInfo[0] > 8000 || $imageInfo[1] > 8000) throw new RuntimeException('Las fotos deben medir entre 100 y 8000 px por lado.');
    $imageId = bin2hex(random_bytes(16));
    $bytes = file_get_contents($file['tmp_name']);
    if ($bytes === false) throw new RuntimeException('No se pudo leer una imagen.');
    if (DB_DRIVER === 'pgsql') {
        db()->prepare('INSERT INTO project_images (id,mime,content_base64) VALUES (?,?,?)')->execute([$imageId, $mime, base64_encode($bytes)]);
    } else {
        $insert = db()->prepare('INSERT INTO project_images (id,mime,content) VALUES (?,?,?)');
        $insert->bindValue(1, $imageId, PDO::PARAM_STR);
        $insert->bindValue(2, $mime, PDO::PARAM_STR);
        $insert->bindValue(3, $bytes, PDO::PARAM_LOB);
        $insert->execute();
    }
    return 'image.php?id=' . $imageId;
}

$errorMessage = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    try {
        $titleValue = mb_strtoupper(trim((string)($_POST['title'] ?? '')), 'UTF-8');
        $clientName = trim((string)($_POST['client_name'] ?? ''));
        $clientPhone = trim((string)($_POST['client_phone'] ?? ''));
        $shortDescription = trim((string)($_POST['short_description'] ?? ''));
        $reference = trim((string)($_POST['quote_reference'] ?? ''));
        $currency = 'Bs';
        if ($titleValue === '' || mb_strlen($titleValue, 'UTF-8') > 150) throw new RuntimeException('Escribe el nombre del proyecto (máximo 150 caracteres).');
        if ($clientName === '' || mb_strlen($clientName, 'UTF-8') > 160) throw new RuntimeException('Escribe el nombre del cliente (máximo 160 caracteres).');
        if ($clientPhone === '' || mb_strlen($clientPhone, 'UTF-8') > 40) throw new RuntimeException('Escribe el celular del cliente (máximo 40 caracteres).');
        if ($shortDescription === '' || mb_strlen($shortDescription, 'UTF-8') > 255) throw new RuntimeException('La descripción corta es obligatoria y admite hasta 255 caracteres.');
        if (mb_strlen($reference, 'UTF-8') > 160) throw new RuntimeException('La referencia corta admite hasta 160 caracteres.');

        ensure_catalog_quote_image_table();
        db()->beginTransaction();
        $existingRows = is_array($_POST['existing_image'] ?? null) ? $_POST['existing_image'] : [];
        $prices = is_array($_POST['proposal_price'] ?? null) ? $_POST['proposal_price'] : [];
        $files = $_FILES['proposal_file'] ?? ['name' => [], 'tmp_name' => [], 'error' => [], 'size' => []];
        $proposalRows = [];
        $rowCount = max(count($prices), count($existingRows), count($files['name'] ?? []));
        if ($rowCount < 1 || $rowCount > 12) throw new RuntimeException('Agrega de 1 a 12 propuestas.');
        for ($i = 0; $i < $rowCount; $i++) {
            $oldUrl = trim((string)($existingRows[$i] ?? ''));
            $file = [
                'name' => $files['name'][$i] ?? '', 'tmp_name' => $files['tmp_name'][$i] ?? '',
                'error' => $files['error'][$i] ?? UPLOAD_ERR_NO_FILE, 'size' => $files['size'][$i] ?? 0,
            ];
            $url = save_catalog_quote_image($file, $oldUrl);
            $rawPrice = trim((string)($prices[$i] ?? ''));
            if ($rawPrice !== '' && (!is_numeric($rawPrice) || (float)$rawPrice < 0)) throw new RuntimeException('Cada precio debe ser un monto válido o quedar vacío.');
            if ($url === '') {
                if ($rawPrice !== '') throw new RuntimeException('Sube una foto para cada propuesta que tenga precio.');
                continue;
            }
            $proposalRows[] = ['url' => $url, 'price' => $rawPrice === '' ? null : (float)$rawPrice];
        }
        if (count($proposalRows) < 1) throw new RuntimeException('Sube al menos la foto de una propuesta.');
        if (($_FILES['cover_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $coverUrl = save_catalog_quote_image($_FILES['cover_file']);
        } elseif (!empty($_POST['remove_cover'])) {
            $coverUrl = '';
        } else {
            $coverUrl = (string)($project['image_url'] ?? '');
        }

        $slugBase = catalog_quote_slug($titleValue);
        $slug = $slugBase;
        for ($suffix = 2; ; $suffix++) {
            $check = db()->prepare('SELECT COUNT(*) FROM projects WHERE slug = ? AND id <> ?');
            $check->execute([$slug, $id]);
            if ((int)$check->fetchColumn() === 0) break;
            $ending = '-' . $suffix;
            $slug = substr($slugBase, 0, 180 - strlen($ending)) . $ending;
        }
        $first = $proposalRows[0];
        $second = $proposalRows[1] ?? ['url' => null, 'price' => null];
        $data = [
            $clientName !== '' ? $clientName : null, $clientPhone !== '' ? $clientPhone : null, $category['id'], $titleValue, $slug, $category['name'],
            $shortDescription, $reference !== '' ? $reference : $shortDescription, $coverUrl,
            $first['url'], $second['url'], $first['price'], $second['price'],
            $reference, '', (float)($first['price'] ?? 0), $currency, $serviceMode ? (int)($project['featured'] ?? 0) : 0,
        ];
        $isNewProject = !$id;
        if ($id) {
            $save = db()->prepare('UPDATE projects SET client_name=?, client_phone=?, category_id=?, title=?, slug=?, room=?, short_description=?, description=?, image_url=?, proposal_one_url=?, proposal_two_url=?, price_current=NULL, price_proposal_one=?, price_proposal_two=?, quote_reference=?, technologies=?, price=?, currency=?, featured=?, updated_at=CURRENT_TIMESTAMP WHERE id=?');
            $save->execute([...$data, $id]);
            db()->prepare('DELETE FROM project_proposals WHERE project_id = ?')->execute([$id]);
        } else {
            $save = db()->prepare('INSERT INTO projects (client_name,client_phone,category_id,title,slug,room,short_description,description,image_url,proposal_one_url,proposal_two_url,price_current,price_proposal_one,price_proposal_two,quote_reference,technologies,price,currency,featured) VALUES (?,?,?,?,?,?,?,?,?,?,?,NULL,?,?,?,?,?,?,?)');
            $save->execute($data);
            $id = (int)db()->lastInsertId();
        }
        if ($serviceMode && $isNewProject) {
            $nextPosition = db()->prepare('SELECT COALESCE(MAX(sort_order),0)+1 FROM projects WHERE category_id=? AND id<>?');
            $nextPosition->execute([$category['id'], $id]);
            db()->prepare('UPDATE projects SET sort_order=? WHERE id=?')->execute([(int)$nextPosition->fetchColumn(), $id]);
        }
        $proposalInsert = db()->prepare('INSERT INTO project_proposals (project_id,sort_order,image_url,price) VALUES (?,?,?,?)');
        foreach ($proposalRows as $index => $proposal) $proposalInsert->execute([$id, $index + 1, $proposal['url'], $proposal['price']]);
        db()->commit();
        if ($serviceMode) {
            flash('success', $isNewProject ? 'Mueble agregado correctamente.' : 'Mueble actualizado correctamente.');
            redirect('service_settings.php?panel=services-order&categoria_id=' . (int)$category['id'] . '#service-category-' . (int)$category['id']);
        }
        flash('success', 'Cotización guardada correctamente.');
        redirect('module.php?seccion=catalog-quotes&categoria=' . rawurlencode($groupSlug));
    } catch (Throwable $error) {
        if (db()->inTransaction()) db()->rollBack();
        $errorMessage = $error instanceof RuntimeException && !($error instanceof PDOException) ? $error->getMessage() : 'No se pudo guardar la cotización. Revisa que esté aplicada la migración de propuestas.';
        error_log($error->getMessage());
    }
}

$title = $serviceMode ? ($id ? 'Editar mueble' : 'Agregar mueble') : ($id ? 'Editar cotización' : 'Nueva cotización');
$base = '../';
$activeAdminMenu = $serviceMode ? 'service-updates' : 'catalog-quotes';
include __DIR__ . '/../includes/header.php';
?>
<div class="admin-layout">
    <?php include __DIR__ . '/partials/sidebar.php'; ?>
    <main class="admin-content catalog-quote-admin-content">
        <a class="back" href="<?= $serviceMode ? 'service_settings.php?panel=services-order&amp;categoria_id=' . (int)$category['id'] . '#service-category-' . (int)$category['id'] : 'module.php?seccion=catalog-quotes&amp;categoria=' . e($groupSlug) ?>">← Volver a <?= e($category['name']) ?></a>
        <p class="eyebrow"><?= $serviceMode ? 'MUEBLE DEL CATÁLOGO' : 'COTIZACIÓN DE CATÁLOGO' ?> · <?= e(mb_strtoupper($category['name'], 'UTF-8')) ?></p>
        <h1 class="catalog-quote-page-title"><?= $serviceMode ? ($id ? 'Editar mueble' : 'Agregar mueble') : ($id ? 'Editar cotización' : 'Nueva cotización') ?></h1>
        <?php if ($errorMessage !== ''): ?><div class="notice error"><?= e($errorMessage) ?></div><?php endif; ?>
        <form class="admin-form catalog-quote-form" method="post" enctype="multipart/form-data" id="catalogQuoteForm">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <?php if ($serviceMode): ?><input type="hidden" name="quote_mode" value="service"><input type="hidden" name="service_category_id" value="<?= (int)$category['id'] ?>"><?php else: ?><input type="hidden" name="group_slug" value="<?= e($groupSlug) ?>"><?php endif; ?>
            <section class="quote-client-data">
                <h2>Datos del cliente</h2>
                <div><label>Nombre del cliente *<input name="client_name" maxlength="160" value="<?= e((string)($project['client_name'] ?? '')) ?>" required placeholder="Nombre y apellido"></label>
                <label>Celular *<input name="client_phone" maxlength="40" value="<?= e((string)($project['client_phone'] ?? '')) ?>" required placeholder="Ej.: 70546730"></label></div>
            </section>
            <label>Nombre del proyecto *
                <input name="title" maxlength="150" value="<?= e($project['title']) ?>" placeholder="Ej.: Cocina moderna con isla" required>
            </label>
            <label>Descripción corta *
                <input name="short_description" maxlength="255" value="<?= e($project['short_description']) ?>" placeholder="Una frase breve sobre esta propuesta" required>
            </label>
            <label>Referencia corta
                <textarea name="quote_reference" rows="2" maxlength="160" placeholder="Materiales, acabado o detalle del mueble (máx. 160 caracteres)"><?= e($project['quote_reference'] ?? '') ?></textarea>
            </label>
            <div class="catalog-quote-image-editor-grid">
            <section class="catalog-quote-cover catalog-quote-image-card">
                <h2>Estado actual (opcional)</h2>
                <p>Agrega una foto del espacio actual si la tienes. Si no, el cliente verá directamente las propuestas. Medida recomendada: 1600 × 1200 px.</p>
                <input type="file" name="cover_file" accept="image/jpeg,image/png,image/webp,image/gif">
                <?php if (!empty($project['image_url'])): ?><label class="catalog-remove-cover"><input type="checkbox" name="remove_cover" value="1"> Quitar foto de estado actual</label><?php endif; ?>
                <button class="catalog-image-adjust" type="button" data-adjust-image="cover_file" <?= empty($project['image_url']) ? 'hidden' : '' ?>>Ajustar tamaño de imagen</button>
                <?php if (!empty($project['image_url'])): ?><img class="catalog-quote-preview" src="<?= e(str_starts_with((string)$project['image_url'], 'image.php?') || str_starts_with((string)$project['image_url'], 'assets/') ? '../' . $project['image_url'] : $project['image_url']) ?>" alt="Portada actual"><?php else: ?><img class="catalog-quote-preview" alt="Vista previa de portada" hidden><?php endif; ?>
            </section>
            <section class="catalog-proposals-editor">
                <div class="catalog-proposals-heading"><div><h2>Propuestas</h2><p>Cada foto usa la medida general 1600 × 1200 px; se ajusta completa, sin recortarse. <?= $serviceMode ? 'Puedes agregar varias opciones para este mueble.' : 'Revisa cómo recibirá la cotización el cliente.' ?></p></div><div><button class="button secondary" type="button" id="previewCatalogQuote">Vista previa</button> <button class="button" type="button" id="addCatalogProposal">+ Agregar más propuestas</button></div></div>
                <div id="catalogQuoteProposalList">
                    <?php foreach ($proposals as $index => $proposal): ?>
                        <article class="catalog-proposal-row">
                            <div class="catalog-proposal-row-heading"><strong class="catalog-proposal-number">Propuesta <?= sprintf('%02d', $index + 1) ?></strong><div><button type="button" class="proposal-move-up" aria-label="Mover arriba">↑</button><button type="button" class="proposal-move-down" aria-label="Mover abajo">↓</button><button type="button" class="proposal-remove" aria-label="Quitar propuesta">Quitar</button></div></div>
                            <input type="hidden" name="existing_image[]" value="<?= e($proposal['image_url']) ?>">
                            <label>Foto de la propuesta <?= sprintf('%02d', $index + 1) ?>
                                <input type="file" name="proposal_file[]" accept="image/jpeg,image/png,image/webp,image/gif">
                            </label>
                            <button class="catalog-image-adjust" type="button" data-adjust-row-image <?= empty($proposal['image_url']) ? 'hidden' : '' ?>>Ajustar tamaño de imagen</button>
                            <small class="catalog-upload-hint">JPG, PNG, WEBP o GIF · máx. 8 MB</small>
                            <img class="catalog-proposal-preview" src="<?= $proposal['image_url'] ? e(str_starts_with((string)$proposal['image_url'], 'image.php?') || str_starts_with((string)$proposal['image_url'], 'assets/') ? '../' . $proposal['image_url'] : $proposal['image_url']) : '' ?>" alt="Vista previa de propuesta <?= sprintf('%02d', $index + 1) ?>" <?= $proposal['image_url'] ? '' : 'hidden' ?>>
                            <label class="catalog-proposal-price">Precio
                                <span class="catalog-price-input-wrap"><input type="number" name="proposal_price[]" min="0" step="0.01" value="<?= e((string)($proposal['price'] ?? '')) ?>" placeholder="Ej.: 2450"><span>Bs</span></span>
                            </label>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
            </div>
            <div class="form-actions"><button type="submit" class="button"><?= $serviceMode ? 'Guardar mueble' : 'Guardar cotización' ?></button><a class="back" href="<?= $serviceMode ? 'service_settings.php?panel=services-order&amp;categoria_id=' . (int)$category['id'] . '#service-category-' . (int)$category['id'] : 'module.php?seccion=catalog-quotes&amp;categoria=' . e($groupSlug) ?>">Cancelar</a></div>
        </form>
    </main>
</div>
<dialog class="catalog-quote-preview-dialog" id="catalogQuotePreviewDialog" aria-labelledby="catalogQuotePreviewTitle">
    <div class="catalog-quote-preview-toolbar"><strong>Vista previa para el cliente</strong><button type="button" id="closeCatalogQuotePreview" aria-label="Cerrar vista previa">×</button></div>
    <article class="catalog-quote-client-preview">
        <p class="eyebrow">COTIZACIÓN PERSONALIZADA · LÚDENO</p>
        <h2 id="catalogQuotePreviewTitle"></h2>
        <p class="catalog-quote-preview-description"></p>
        <div class="catalog-quote-preview-images" id="catalogQuotePreviewImages"></div>
        <p class="catalog-quote-preview-reference"></p>
    </article>
</dialog>
<dialog class="catalog-image-crop-dialog" id="catalogImageCropDialog" aria-labelledby="catalogImageCropTitle">
    <div class="catalog-quote-preview-toolbar"><strong id="catalogImageCropTitle">Ajustar imagen</strong><button type="button" id="closeCatalogCrop" aria-label="Cerrar editor">×</button></div>
    <div class="catalog-image-crop-content">
        <p>Elige conservar la foto completa o recortarla. En modo recorte puedes arrastrarla y acercarla para elegir qué parte mostrar.</p>
        <div class="catalog-image-mode-switch" role="group" aria-label="Modo de ajuste de imagen"><button type="button" data-image-mode="fit" aria-pressed="true">Foto completa</button><button type="button" data-image-mode="crop" aria-pressed="false">Recortar imagen</button></div>
        <div class="catalog-image-size-controls">
            <label>Ancho general (px)<input type="number" id="cropOutputWidth" min="100" max="4000" value="1600"></label>
            <label>Alto general (px)<input type="number" id="cropOutputHeight" min="100" max="4000" value="1200"></label>
        </div>
        <label class="catalog-image-zoom" id="catalogImageZoomControl" hidden>Acercar imagen<input type="range" id="catalogImageZoom" min="1" max="3" value="1" step="0.01"></label>
        <div class="mixed-crop-stage catalog-crop-stage" data-image-size-stage><canvas id="catalogCropCanvas" aria-label="Ajusta la foto completa estirando sus lados o esquinas"></canvas><div class="image-size-box" data-image-size-box><span data-image-size-handle="n"></span><span data-image-size-handle="ne"></span><span data-image-size-handle="e"></span><span data-image-size-handle="se"></span><span data-image-size-handle="s"></span><span data-image-size-handle="sw"></span><span data-image-size-handle="w"></span><span data-image-size-handle="nw"></span></div></div>
        <div class="catalog-image-crop-actions"><button class="button" id="saveCatalogCrop" type="button">Usar esta imagen</button></div>
    </div>
</dialog>
<template id="catalogProposalTemplate">
    <article class="catalog-proposal-row">
        <div class="catalog-proposal-row-heading"><strong class="catalog-proposal-number"></strong><div><button type="button" class="proposal-move-up" aria-label="Mover arriba">↑</button><button type="button" class="proposal-move-down" aria-label="Mover abajo">↓</button><button type="button" class="proposal-remove" aria-label="Quitar propuesta">Quitar</button></div></div>
        <input type="hidden" name="existing_image[]" value="">
        <label>Foto de la propuesta
            <input type="file" name="proposal_file[]" accept="image/jpeg,image/png,image/webp,image/gif">
        </label>
        <button class="catalog-image-adjust" type="button" data-adjust-row-image hidden>Ajustar tamaño de imagen</button>
        <small class="catalog-upload-hint">JPG, PNG, WEBP o GIF · máx. 8 MB</small>
        <img class="catalog-proposal-preview" alt="Vista previa" hidden>
        <label class="catalog-proposal-price">Precio
            <span class="catalog-price-input-wrap"><input type="number" name="proposal_price[]" min="0" step="0.01" placeholder="Ej.: 2450"><span>Bs</span></span>
        </label>
    </article>
</template>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const list = document.querySelector('#catalogQuoteProposalList');
    const template = document.querySelector('#catalogProposalTemplate');
    const add = document.querySelector('#addCatalogProposal');
    const form = document.querySelector('#catalogQuoteForm');
    if (!list || !template || !add) return;
    const update = () => {
        [...list.querySelectorAll('.catalog-proposal-row')].forEach((row, index) => {
            row.querySelector('.catalog-proposal-number').textContent = `Propuesta ${String(index + 1).padStart(2, '0')}`;
            const fileLabel = row.querySelector('label');
            if (fileLabel) fileLabel.firstChild.textContent = `Foto de la propuesta ${String(index + 1).padStart(2, '0')} `;
            row.querySelector('.proposal-move-up').disabled = index === 0;
            row.querySelector('.proposal-move-down').disabled = index === list.children.length - 1;
            row.querySelector('.proposal-remove').disabled = list.children.length <= 1;
        });
        add.disabled = list.children.length >= 12;
    };
    add.addEventListener('click', () => { if (list.children.length < 12) { list.append(template.content.cloneNode(true)); update(); } });
    list.addEventListener('click', event => {
        const row = event.target.closest('.catalog-proposal-row');
        if (!row) return;
        if (event.target.closest('.proposal-remove') && list.children.length > 1) row.remove();
        if (event.target.closest('.proposal-move-up') && row.previousElementSibling) list.insertBefore(row, row.previousElementSibling);
        if (event.target.closest('.proposal-move-down') && row.nextElementSibling) list.insertBefore(row.nextElementSibling, row);
        update();
    });
    const cropDialog = document.querySelector('#catalogImageCropDialog');
    const cropCanvas = document.querySelector('#catalogCropCanvas');
    const cropStage = document.querySelector('.catalog-crop-stage');
    const cropContext = cropCanvas.getContext('2d');
    const cropWidth = document.querySelector('#cropOutputWidth');
    const cropHeight = document.querySelector('#cropOutputHeight');
    const cropZoom = document.querySelector('#catalogImageZoom');
    const cropZoomControl = document.querySelector('#catalogImageZoomControl');
    const cropModeButtons = [...cropDialog.querySelectorAll('[data-image-mode]')];
    let activeCropInput = null;
    let cropImage = null;
    let cropImageRect = null;
    let cropDrag = null;
    let cropSaved = false;
    let cropMode = 'fit';
    const cropObjectUrls = new WeakMap();
    const cropUrlFor = file => {
        if (!cropObjectUrls.has(file)) cropObjectUrls.set(file, URL.createObjectURL(file));
        return cropObjectUrls.get(file);
    };
    const drawCrop = () => {
        if (!cropImage) return;
        const width = Math.max(100, Math.min(4000, Number(cropWidth.value) || 1600));
        const height = Math.max(100, Math.min(4000, Number(cropHeight.value) || 1200));
        cropCanvas.width = width;
        cropCanvas.height = height;
        const previewScale = Math.min(900 / width, (window.innerHeight * .58) / height, (window.innerWidth - 48) / width);
        cropCanvas.style.width = `${width * previewScale}px`;
        cropCanvas.style.height = `${height * previewScale}px`;
        cropStage.style.width = `${width * previewScale}px`;
        cropStage.style.height = `${height * previewScale}px`;
        if (!cropImageRect) {
            const fitScale = Math.min(width / cropImage.naturalWidth, height / cropImage.naturalHeight);
            const coverScale = Math.max(width / cropImage.naturalWidth, height / cropImage.naturalHeight);
            const scale = cropMode === 'crop' ? coverScale * (Number(cropZoom.value) || 1) : fitScale;
            const imageWidth = cropImage.naturalWidth * scale;
            const imageHeight = cropImage.naturalHeight * scale;
            cropImageRect = { x: (width - imageWidth) / 2, y: (height - imageHeight) / 2, width: imageWidth, height: imageHeight };
        }
        cropContext.clearRect(0, 0, width, height);
        cropContext.fillStyle = '#f4f0e7';
        cropContext.fillRect(0, 0, width, height);
        cropContext.drawImage(cropImage, cropImageRect.x, cropImageRect.y, cropImageRect.width, cropImageRect.height);
        const resizeBox = cropStage.querySelector('[data-image-size-box]');
        cropStage.classList.toggle('is-cropping', cropMode === 'crop');
        resizeBox.hidden = cropMode === 'crop';
        resizeBox.style.left = `${cropImageRect.x / width * 100}%`;
        resizeBox.style.top = `${cropImageRect.y / height * 100}%`;
        resizeBox.style.width = `${cropImageRect.width / width * 100}%`;
        resizeBox.style.height = `${cropImageRect.height / height * 100}%`;
    };
    function openCropEditor(input, fileOrUrl) {
        activeCropInput = input;
        cropSaved = false;
        cropMode = 'fit';
        cropZoom.value = '1';
        cropZoomControl.hidden = true;
        cropModeButtons.forEach(button => button.setAttribute('aria-pressed', String(button.dataset.imageMode === cropMode)));
        cropImageRect = null;
        const image = new Image();
        cropImage = image;
        image.onload = () => { drawCrop(); cropDialog.showModal(); };
        image.src = typeof fileOrUrl === 'string' ? fileOrUrl : cropUrlFor(fileOrUrl);
    }
    document.querySelector('#closeCatalogCrop').addEventListener('click', () => cropDialog.close());
    document.querySelector('#saveCatalogCrop').addEventListener('click', () => {
        if (!activeCropInput || !cropImage) return;
        cropCanvas.toBlob(blob => {
            if (!blob) return;
            const originalName = activeCropInput.files[0]?.name || 'imagen.jpg';
            const croppedFile = new File([blob], `ajustada-${originalName.replace(/\.[^.]+$/, '')}.jpg`, { type: 'image/jpeg' });
            const transfer = new DataTransfer();
            transfer.items.add(croppedFile);
            activeCropInput.files = transfer.files;
            const row = activeCropInput.closest('.catalog-proposal-row');
            const preview = row?.querySelector('.catalog-proposal-preview') || document.querySelector('.catalog-quote-preview');
            const adjustButton = row?.querySelector('[data-adjust-row-image]') || document.querySelector('[data-adjust-image="cover_file"]');
            preview.src = URL.createObjectURL(croppedFile);
            preview.hidden = false;
            adjustButton.hidden = false;
            cropSaved = true;
            cropDialog.close();
            if (dialog?.open) renderPreview();
        }, 'image/jpeg', 0.9);
    });
    cropModeButtons.forEach(button => button.addEventListener('click', () => {
        cropMode = button.dataset.imageMode;
        cropZoom.value = '1';
        cropZoomControl.hidden = cropMode !== 'crop';
        cropModeButtons.forEach(option => option.setAttribute('aria-pressed', String(option === button)));
        cropImageRect = null;
        drawCrop();
    }));
    cropZoom.addEventListener('input', () => { cropImageRect = null; drawCrop(); });
    [cropWidth, cropHeight].forEach(input => input.addEventListener('input', () => { cropImageRect = null; drawCrop(); }));
    cropStage.addEventListener('pointerdown', event => {
        if (cropMode === 'crop') {
            const bounds = cropCanvas.getBoundingClientRect();
            cropDrag = { edge: 'move', x: event.clientX, y: event.clientY,
                unitX: cropCanvas.width / bounds.width, unitY: cropCanvas.height / bounds.height, rect: { ...cropImageRect } };
            cropStage.setPointerCapture(event.pointerId);
            return;
        }
        const box = event.target.closest('[data-image-size-box]');
        if (!box) return;
        const handle = event.target.closest('[data-image-size-handle]');
        const bounds = cropCanvas.getBoundingClientRect();
        cropDrag = { edge: handle?.dataset.imageSizeHandle || 'move', x: event.clientX, y: event.clientY,
            unitX: cropCanvas.width / bounds.width, unitY: cropCanvas.height / bounds.height, rect: { ...cropImageRect } };
        cropStage.setPointerCapture(event.pointerId);
    });
    cropStage.addEventListener('pointermove', event => {
        if (!cropDrag) return;
        const dx = (event.clientX - cropDrag.x) * cropDrag.unitX;
        const dy = (event.clientY - cropDrag.y) * cropDrag.unitY;
        const start = cropDrag.rect, edge = cropDrag.edge, width = cropCanvas.width, height = cropCanvas.height, min = 20;
        if (cropMode === 'crop') {
            cropImageRect = { ...start, x: Math.max(width - start.width, Math.min(0, start.x + dx)), y: Math.max(height - start.height, Math.min(0, start.y + dy)) };
            drawCrop();
            return;
        }
        let left = start.x, right = start.x + start.width, top = start.y, bottom = start.y + start.height;
        if (edge === 'move') {
            cropImageRect = { ...start, x: Math.max(0, Math.min(width - start.width, start.x + dx)), y: Math.max(0, Math.min(height - start.height, start.y + dy)) };
        } else {
            if (edge.includes('w')) left = Math.max(0, Math.min(right - min, left + dx));
            if (edge.includes('e')) right = Math.min(width, Math.max(left + min, right + dx));
            if (edge.includes('n')) top = Math.max(0, Math.min(bottom - min, top + dy));
            if (edge.includes('s')) bottom = Math.min(height, Math.max(top + min, bottom + dy));
            cropImageRect = { x: left, y: top, width: right - left, height: bottom - top };
        }
        drawCrop();
    });
    cropStage.addEventListener('pointerup', () => { cropDrag = null; });
    cropStage.addEventListener('pointercancel', () => { cropDrag = null; });
    cropDialog.addEventListener('close', () => {
        if (cropSaved || !activeCropInput?.files[0]) return;
        const row = activeCropInput.closest('.catalog-proposal-row');
        const preview = row?.querySelector('.catalog-proposal-preview') || document.querySelector('.catalog-quote-preview');
        const adjustButton = row?.querySelector('[data-adjust-row-image]') || document.querySelector('[data-adjust-image="cover_file"]');
        preview.src = cropUrlFor(activeCropInput.files[0]);
        preview.hidden = false;
        adjustButton.hidden = false;
    });
    form?.addEventListener('change', event => {
        if (event.target.matches('[name="cover_file"]') && event.target.files[0]) openCropEditor(event.target, event.target.files[0]);
        if (event.target.matches('[name="proposal_file[]"]') && event.target.files[0]) openCropEditor(event.target, event.target.files[0]);
    });
    form?.addEventListener('click', event => {
        const button = event.target.closest('[data-adjust-image], [data-adjust-row-image]');
        if (!button) return;
        const row = button.closest('.catalog-proposal-row');
        const input = row?.querySelector('[name="proposal_file[]"]') || form.querySelector('[name="cover_file"]');
        const imageUrl = row?.querySelector('.catalog-proposal-preview')?.src || form.querySelector('.catalog-quote-preview')?.src;
        const file = input.files[0];
        if (file) openCropEditor(input, file);
        else if (imageUrl) openCropEditor(input, imageUrl);
    });
    update();

    const dialog = document.querySelector('#catalogQuotePreviewDialog');
    const previewButton = document.querySelector('#previewCatalogQuote');
    const closePreview = document.querySelector('#closeCatalogQuotePreview');
    const previewObjectUrls = new WeakMap();
    const urlForFile = file => {
        if (!previewObjectUrls.has(file)) previewObjectUrls.set(file, URL.createObjectURL(file));
        return previewObjectUrls.get(file);
    };
    const renderPreview = () => {
        const title = document.querySelector('#catalogQuotePreviewTitle');
        const cards = document.querySelector('#catalogQuotePreviewImages');
        if (!form || !title || !cards) return;
        title.textContent = form.elements.title.value.trim() || 'Nombre del proyecto';
        document.querySelector('.catalog-quote-preview-description').textContent = form.elements.short_description.value.trim();
        document.querySelector('.catalog-quote-preview-reference').textContent = form.elements.quote_reference.value.trim();
        cards.replaceChildren();
        const coverFile = form.querySelector('[name="cover_file"]').files[0];
        const coverExisting = document.querySelector('.catalog-quote-preview');
        const removeCover = form.querySelector('[name="remove_cover"]')?.checked;
        const coverUrl = coverFile ? urlForFile(coverFile) : (removeCover ? '' : (coverExisting?.src || ''));
        if (coverUrl) cards.append(makePreviewCard('PORTADA', coverUrl, ''));
        list.querySelectorAll('.catalog-proposal-row').forEach((row, index) => {
            const file = row.querySelector('[name="proposal_file[]"]').files[0];
            const savedPreview = row.querySelector('.catalog-proposal-preview');
            const url = file ? urlForFile(file) : (savedPreview && !savedPreview.hidden ? savedPreview.src : '');
            if (!url) return;
            cards.append(makePreviewCard(`PROPUESTA ${String(index + 1).padStart(2, '0')}`, url, row.querySelector('[name="proposal_price[]"]').value));
        });
    };
    const makePreviewCard = (label, src, price) => {
        const card = document.createElement('article');
        card.className = 'catalog-quote-preview-card';
        const image = document.createElement('img');
        image.src = src;
        image.alt = label;
        const caption = document.createElement('strong');
        caption.textContent = label;
        const priceLabel = document.createElement('span');
        priceLabel.textContent = price ? `${price} Bs` : (label === 'PORTADA' ? '' : 'Consultar');
        card.append(image, caption, priceLabel);
        return card;
    };
    previewButton?.addEventListener('click', () => { renderPreview(); dialog?.showModal(); });
    closePreview?.addEventListener('click', () => dialog?.close());
    form?.addEventListener('input', () => { if (dialog?.open) renderPreview(); });
    form?.addEventListener('change', () => { if (dialog?.open) renderPreview(); });
    list.addEventListener('click', () => { if (dialog?.open) requestAnimationFrame(renderPreview); });
    dialog?.addEventListener('click', event => { if (event.target === dialog) dialog.close(); });
});
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
