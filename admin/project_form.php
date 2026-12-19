<?php
$admin = true;
require_once __DIR__ . '/../includes/auth.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
$returnSection = $_POST['return_section'] ?? $_GET['seccion'] ?? '';
$returnCategory = $_POST['return_category'] ?? $_GET['categoria'] ?? '';
$returnToCatalogQuotes = $returnSection === 'catalog-quotes';
$returnToServiceSettings = ($_POST['return_to'] ?? $_GET['return_to'] ?? '') === 'service-settings';
$returnServiceCategoryId = max(0, (int)($_POST['service_category_id'] ?? $_GET['categoria_id'] ?? 0));

function save_project_form_setting(string $key, string $value): void
{
    $sql = DB_DRIVER === 'pgsql'
        ? 'INSERT INTO site_settings (setting_key,setting_value) VALUES (?,?) ON CONFLICT (setting_key) DO UPDATE SET setting_value=EXCLUDED.setting_value'
        : 'INSERT INTO site_settings (setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)';
    db()->prepare($sql)->execute([$key, $value]);
}

$project = [
    'title' => '', 'slug' => '', 'room' => 'Cocina', 'short_description' => '',
    'description' => '', 'image_url' => '', 'proposal_one_url' => '',
    'proposal_two_url' => '', 'price_current' => null,
    'price_proposal_one' => '', 'price_proposal_two' => '', 'quote_reference' => '',
    'technologies' => '', 'price' => '',
    'currency' => 'Bs', 'category_id' => '', 'featured' => 0
];

if (!$id && $returnToCatalogQuotes && is_string($returnCategory) && $returnCategory !== '') {
    $categoryQuery = db()->prepare('SELECT id FROM categories WHERE slug = ? LIMIT 1');
    $categoryQuery->execute([$returnCategory]);
    $project['category_id'] = $categoryQuery->fetchColumn() ?: '';
}

if (!$id && $returnToServiceSettings && $returnServiceCategoryId > 0) {
    $categoryQuery = db()->prepare('SELECT id,name FROM categories WHERE id=? LIMIT 1');
    $categoryQuery->execute([$returnServiceCategoryId]);
    if ($serviceCategory = $categoryQuery->fetch()) {
        $project['category_id'] = $serviceCategory['id'];
        $project['room'] = $serviceCategory['name'];
    }
}

if ($id) {
    $query = db()->prepare('SELECT * FROM projects WHERE id = ?');
    $query->execute([$id]);
    $project = $query->fetch() ?: $project;
}

function upload_project_image(string $field, ?string $current = ''): string
{
    if (empty($_FILES[$field]['name'])) {
        return $current ?? '';
    }

    if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('No se pudo subir la imagen: ' . $field);
    }

    if ($_FILES[$field]['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('Cada imagen debe pesar menos de 5 MB.');
    }

    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES[$field]['tmp_name']);
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Solo se permiten imágenes JPG, PNG, WEBP o GIF.');
    }

    $id = bin2hex(random_bytes(16));
    $bytes = file_get_contents($_FILES[$field]['tmp_name']);
    if ($bytes === false) throw new RuntimeException('No se pudo leer la imagen.');

    if (DB_DRIVER === 'pgsql') {
        db()->prepare('INSERT INTO project_images (id,mime,content_base64) VALUES (?,?,?)')->execute([$id,$mime,base64_encode($bytes)]);
        return 'image.php?id=' . $id;
    }

    $statement = db()->prepare('INSERT INTO project_images (id,mime,content) VALUES (?,?,?)');
    $statement->bindValue(1, $id, PDO::PARAM_STR);
    $statement->bindValue(2, $mime, PDO::PARAM_STR);
    $statement->bindValue(3, $bytes, PDO::PARAM_LOB);
    $statement->execute();
    return 'image.php?id=' . $id;
}

function ensure_mysql_image_table(): void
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
        mime VARCHAR(32) NOT NULL,
        content LONGBLOB NOT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function project_slug_from_title(string $title): string
{
    $transliterated = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $title);
    $slug = strtolower($transliterated === false ? $title : $transliterated);
    $slug = trim((string)preg_replace('/[^a-z0-9]+/', '-', $slug), '-');

    return substr($slug !== '' ? $slug : 'propuesta', 0, 180);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    try {
        if (in_array(DB_DRIVER, ['mysql', 'pgsql'], true) && (
            !empty($_FILES['image_file']['name']) ||
            !empty($_FILES['proposal_one_file']['name']) ||
            !empty($_FILES['proposal_two_file']['name'])
        )) {
            ensure_mysql_image_table();
        }
        db()->beginTransaction();
        $image = upload_project_image('image_file', trim($_POST['image_url'] ?? $project['image_url']));
        $proposalOne = upload_project_image('proposal_one_file', trim($_POST['proposal_one_url'] ?? $project['proposal_one_url'] ?? ''));
        $proposalTwo = upload_project_image('proposal_two_file', trim($_POST['proposal_two_url'] ?? $project['proposal_two_url'] ?? ''));
        $proposalOnePrice = trim((string)($_POST['price_proposal_one'] ?? ''));
        $proposalTwoPrice = trim((string)($_POST['price_proposal_two'] ?? ''));
        foreach ([$proposalOnePrice, $proposalTwoPrice] as $proposalPrice) {
            if ($proposalPrice !== '' && (!is_numeric($proposalPrice) || (float)$proposalPrice < 0)) {
                throw new RuntimeException('Los precios de las propuestas deben ser montos válidos o quedar vacíos.');
            }
        }
        $quoteReference = trim((string)($_POST['quote_reference'] ?? ''));
        if (mb_strlen($quoteReference, 'UTF-8') > 160) {
            throw new RuntimeException('La referencia del mueble debe tener como máximo 160 caracteres.');
        }
        $projectTitle = mb_strtoupper(trim((string)($_POST['title'] ?? '')), 'UTF-8');
        $slugBase = project_slug_from_title($projectTitle);
        $slug = $slugBase;
        $suffix = 2;
        do {
            if ($id) {
                $slugQuery = db()->prepare('SELECT COUNT(*) FROM projects WHERE slug = ? AND id <> ?');
                $slugQuery->execute([$slug, $id]);
            } else {
                $slugQuery = db()->prepare('SELECT COUNT(*) FROM projects WHERE slug = ?');
                $slugQuery->execute([$slug]);
            }

            if ((int)$slugQuery->fetchColumn() === 0) break;

            $ending = '-' . $suffix++;
            $slug = substr($slugBase, 0, 180 - strlen($ending)) . $ending;
        } while (true);

        $shortDescription = trim((string)($_POST['short_description'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        if ($returnToServiceSettings) {
            $description = $shortDescription !== '' ? $shortDescription : $projectTitle;
        }

        $data = [
            $projectTitle, $slug, trim($_POST['room'] ?? 'Cocina'),
            $shortDescription, $description, $image,
            $proposalOne, $proposalTwo, null,
            $proposalOnePrice === '' ? null : (float)$proposalOnePrice,
            $proposalTwoPrice === '' ? null : (float)$proposalTwoPrice,
            $quoteReference, trim($_POST['technologies'] ?? ''),
            (float)($_POST['price'] ?? 0), trim($_POST['currency'] ?? 'Bs'),
            (int)($_POST['category_id'] ?? 0) ?: null, isset($_POST['featured']) ? 1 : 0
        ];

        if (!$data[0] || !$data[1] || !$data[3] || !$data[4] || (!$returnToServiceSettings && !$data[5]) || ($returnToServiceSettings && !$data[15])) {
            throw new RuntimeException($returnToServiceSettings ? 'Completa el nombre, la categoría, la descripción corta y la referencia corta del servicio.' : 'Completa los campos obligatorios y agrega la imagen principal.');
        }

        if ($id) {
            $query = db()->prepare('UPDATE projects SET title=?, slug=?, room=?, short_description=?, description=?, image_url=?, proposal_one_url=?, proposal_two_url=?, price_current=?, price_proposal_one=?, price_proposal_two=?, quote_reference=?, technologies=?, price=?, currency=?, category_id=?, featured=?, updated_at=CURRENT_TIMESTAMP WHERE id=?');
            $query->execute([...$data, $id]);
            flash('success', 'Propuesta actualizada correctamente.');
        } else {
            $query = db()->prepare('INSERT INTO projects (title, slug, room, short_description, description, image_url, proposal_one_url, proposal_two_url, price_current, price_proposal_one, price_proposal_two, quote_reference, technologies, price, currency, category_id, featured) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
            $query->execute($data);
            if ($returnToCatalogQuotes) {
                flash('success', 'Cotización de catálogo creada correctamente.');
            } elseif ($returnToServiceSettings) {
                flash('success', 'Servicio agregado correctamente.');
            } else {
                flash('success', 'Propuesta agregada con éxito.', '../index.php#catalogo', 'Ver catálogo público');
            }
        }
        if ($returnToServiceSettings) {
            save_project_form_setting('service_default_short_description', $shortDescription);
            save_project_form_setting('service_default_reference', $quoteReference);
            $defaultPrice = trim((string)($_POST['price'] ?? ''));
            if ($defaultPrice !== '') save_project_form_setting('service_default_price', $defaultPrice);
        }
        db()->commit();
        if ($returnToCatalogQuotes) {
            $savedCategoryQuery = db()->prepare('SELECT slug FROM categories WHERE id = ? LIMIT 1');
            $savedCategoryQuery->execute([$data[15]]);
            $savedCategorySlug = $savedCategoryQuery->fetchColumn();
            $returnUrl = 'module.php?seccion=catalog-quotes';
            if (is_string($savedCategorySlug) && $savedCategorySlug !== '') {
                $returnUrl .= '&categoria=' . rawurlencode($savedCategorySlug);
            }
            redirect($returnUrl);
        }
        if ($returnToServiceSettings) redirect('service_settings.php?panel=services-order' . (!empty($data[15]) ? '&categoria_id=' . (int)$data[15] . '#service-category-' . (int)$data[15] : ''));
        redirect('index.php');
    } catch (Throwable $error) {
        if (db()->inTransaction()) db()->rollBack();
        error_log($error->getMessage());
        flash('error', $error instanceof RuntimeException && !($error instanceof PDOException) ? $error->getMessage() : 'No se pudo guardar la propuesta.');
    }
}

$categories = db()->query('SELECT * FROM categories ORDER BY name')->fetchAll();
$serviceDefaults = ['reference' => '', 'price' => ''];
if ($returnToServiceSettings) {
    try {
        $defaultQuery = db()->prepare('SELECT setting_key, setting_value FROM site_settings WHERE setting_key IN (?, ?)');
        $defaultQuery->execute(['service_default_reference', 'service_default_price']);
        foreach ($defaultQuery->fetchAll() as $defaultSetting) {
            if ($defaultSetting['setting_key'] === 'service_default_reference') $serviceDefaults['reference'] = (string)$defaultSetting['setting_value'];
            if ($defaultSetting['setting_key'] === 'service_default_price') $serviceDefaults['price'] = (string)$defaultSetting['setting_value'];
        }
    } catch (PDOException $error) {
        error_log($error->getMessage());
    }
    if ($serviceDefaults['reference'] === '' || $serviceDefaults['price'] === '') {
        try {
            $lastServiceDefaults = db()->query("SELECT quote_reference, price FROM projects WHERE COALESCE(quote_reference, '') <> '' OR price > 0 ORDER BY created_at DESC, id DESC LIMIT 1")->fetch();
            if ($lastServiceDefaults) {
                if ($serviceDefaults['reference'] === '') $serviceDefaults['reference'] = (string)$lastServiceDefaults['quote_reference'];
                if ($serviceDefaults['price'] === '' && (float)$lastServiceDefaults['price'] > 0) $serviceDefaults['price'] = (string)$lastServiceDefaults['price'];
            }
        } catch (PDOException $error) {
            error_log($error->getMessage());
        }
    }
}
$serviceReferenceDefault = $returnToServiceSettings && !$id
    ? ''
    : (string)($project['quote_reference'] ?: ($serviceDefaults['reference'] ?: ($project['short_description'] ?: 'Diseño personalizado')));
$serviceShortDefault = $returnToServiceSettings && !$id
    ? ''
    : (string)($project['short_description'] ?: ($serviceDefaults['reference'] ?: 'Diseño personalizado'));
$servicePriceDefault = $project['price'] !== '' && $project['price'] !== null ? (string)$project['price'] : $serviceDefaults['price'];
$title = $returnToServiceSettings ? ($id ? 'Editar servicio' : 'Agregar servicio') : ($id ? 'Editar propuesta' : 'Nueva propuesta');
$base = '../';
$activeAdminMenu = $returnToServiceSettings ? 'service-updates' : ($returnToCatalogQuotes ? 'catalog-quotes' : 'projects');
include __DIR__ . '/../includes/header.php';
?>
<div class="admin-layout">
    <?php include __DIR__ . '/partials/sidebar.php'; ?>
    <section class="admin-content<?= $returnToServiceSettings ? ' service-add-page' : '' ?>">
        <?php if (!$returnToServiceSettings): ?><div class="public-links">
            <div>
                <strong>Vista para el cliente</strong>
                <span>Comparte solamente el catálogo público, no el panel administrativo.</span>
            </div>
            <a href="../index.php#catalogo" target="_blank">Ver catálogo público ↗</a>
            <?php if ($id): ?><a href="../detail.php?id=<?= $id ?>#proposalIntro" target="_blank">Ver esta propuesta ↗</a><?php endif; ?>
        </div><?php endif; ?>
        <a class="back" href="<?= $returnToServiceSettings ? 'service_settings.php?panel=services-order' . ($returnServiceCategoryId > 0 ? '&amp;categoria_id=' . $returnServiceCategoryId . '#service-category-' . $returnServiceCategoryId : '') : 'index.php' ?>">← <?= $returnToServiceSettings ? 'Volver a servicios' : 'Volver al catálogo' ?></a>
        <?php if ($returnToServiceSettings): ?><div class="service-add-heading"><h1>AGREGAR NUEVO SERVICIO</h1><div class="service-add-toolbar"><a class="button secondary" href="service_settings.php?panel=categories">＋ Agregar categoría</a><a class="button" href="service_settings.php?panel=services-order">← Volver al inicio</a></div></div><?php else: ?><h1><?= e($title) ?></h1><?php endif; ?>
        <form class="<?= $returnToServiceSettings ? 'service-add-form' : 'admin-form' ?>" method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <?php if ($returnToServiceSettings): ?><input type="hidden" name="return_to" value="service-settings"><?php endif; ?>
            <?php if ($returnToServiceSettings): ?><input type="hidden" name="service_category_id" value="<?= $returnServiceCategoryId ?>"><?php endif; ?>
            <?php if ($returnToCatalogQuotes): ?>
                <input type="hidden" name="return_section" value="catalog-quotes">
                <input type="hidden" name="return_category" value="<?= e(is_string($returnCategory) ? $returnCategory : '') ?>">
            <?php endif; ?>
            <?php if ($returnToServiceSettings): ?>
            <label>Seleccionar categoría:
                <select name="category_id" required>
                    <option value="">Seleccione una categoría</option>
                    <?php foreach ($categories as $category): ?><option value="<?= (int)$category['id'] ?>" <?= (int)$project['category_id'] === (int)$category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option><?php endforeach; ?>
                </select>
            </label>
            <label>Nombre del servicio:
                <input name="title" value="<?= e($project['title']) ?>" placeholder="Ej.: Cocina moderna" required>
            </label>
            <label>Descripción corta:
                <input id="serviceShortDescription" name="short_description" maxlength="255" value="<?= e($serviceShortDefault) ?>" placeholder="Ej.: Diseño personalizado" required>
            </label>
            <label>Referencia corta:
                <textarea id="serviceQuoteReference" name="quote_reference" rows="3" maxlength="160" placeholder="Ej.: Melamina de alta resistencia, acabado nogal" required><?= e($serviceReferenceDefault) ?></textarea>
            </label>
            <label>Precio estimado:
                <input id="serviceEstimatedPrice" type="number" min="0" step="0.01" name="price" value="<?= e($servicePriceDefault) ?>" data-service-default="<?= e($serviceDefaults['price']) ?>" placeholder="Ej.: 2450">
            </label>
            <?php else: ?>
            <div class="form-grid">
                <label>Título *
                    <input id="projectTitle" name="title" value="<?= e($project['title']) ?>" placeholder="Ej.: Cocina moderna con isla" required>
                    <small class="field-hint">Escribe un nombre breve y fácil de reconocer.</small>
                </label>
                <label>Slug *
                    <input id="projectSlug" name="slug" value="<?= e($project['slug']) ?>" placeholder="Se genera automáticamente" readonly required>
                    <small class="field-hint">Se genera desde el título; si ya existe, se añade un número automáticamente.</small>
                </label>
                <label>Ambiente
                    <input name="room" list="projectRoomSuggestions" value="<?= e($project['room']) ?>" placeholder="Ej.: Cocina">
                    <datalist id="projectRoomSuggestions">
                        <option value="Cocina">
                        <option value="Sala">
                        <option value="Dormitorio">
                        <option value="Área de bar">
                    </datalist>
                    <small class="field-hint">Escribe para ver sugerencias o selecciona un ambiente.</small>
                </label>
                <label>Categoría
                    <select name="category_id">
                        <option value="">Sin categoría</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= (int)$category['id'] ?>" <?= $project['category_id'] == $category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small class="field-hint">Elige la categoría que mejor describe el diseño.</small>
                </label>
                <label>Precio base del catálogo
                    <input type="number" step="0.01" name="price" value="<?= e((string)$project['price']) ?>" placeholder="Ej.: 2350">
                    <small class="field-hint">Precio de referencia para las tarjetas del catálogo. La cotización usa los precios de cada propuesta.</small>
                </label>
                <label>Moneda
                    <input name="currency" value="<?= e($project['currency']) ?>" placeholder="Ej.: Bs">
                    <small class="field-hint">Ejemplos: Bs o USD.</small>
                </label>
            </div>
            <label>Descripción corta *
                <input name="short_description" value="<?= e($project['short_description']) ?>" placeholder="Ej.: Cocina a medida en tonos madera con almacenamiento integrado." required>
                <small class="field-hint">Una frase breve que aparecerá en el catálogo.</small>
            </label>
            <label>Referencia para la cotización
                <textarea name="quote_reference" rows="2" maxlength="160" placeholder="Ej.: Melamina de alta resistencia, herrajes suaves y acabado en tono nogal."><?= e($project['quote_reference'] ?? '') ?></textarea>
                <small class="field-hint">Aparece bajo el precio. Máximo 160 caracteres; se muestra en hasta dos líneas.</small>
            </label>
            <label>Descripción completa *
                <textarea name="description" rows="4" placeholder="Ej.: Diseñamos una cocina funcional con muebles a medida, acabados cálidos y espacios de almacenamiento organizados." required><?= e($project['description']) ?></textarea>
                <small class="field-hint">Describe la distribución, los acabados y los detalles importantes.</small>
            </label>
            <p class="image-storage-note">Las imágenes que subas desde ahora se guardarán dentro de la base de datos. Actualizar o refrescar la página no las borra.</p>
            <div class="image-upload-grid">
                <label>Estado actual *
                    <input type="file" name="image_file" accept="image/jpeg,image/png,image/webp,image/gif" <?= !$project['image_url'] ? 'required' : '' ?>>
                    <small class="field-hint">Foto actual del espacio, sin precio. JPG, PNG, WEBP o GIF; máximo 5 MB.</small>
                    <?php if ($project['image_url']): ?>
                        <img class="upload-preview" src="<?= e((str_starts_with((string)$project['image_url'], 'assets/') || str_starts_with((string)$project['image_url'], 'image.php?')) ? '../' . $project['image_url'] : $project['image_url']) ?>" alt="Estado actual">
                        <input type="hidden" name="image_url" value="<?= e($project['image_url']) ?>">
                    <?php endif; ?>
                </label>
                <div class="proposal-upload-field">
                    <label>Propuesta 01
                        <input type="file" name="proposal_one_file" accept="image/jpeg,image/png,image/webp,image/gif">
                        <small class="field-hint">Primera alternativa de diseño (opcional).</small>
                        <?php if ($project['proposal_one_url']): ?>
                            <img class="upload-preview" src="<?= e((str_starts_with((string)$project['proposal_one_url'], 'assets/') || str_starts_with((string)$project['proposal_one_url'], 'image.php?')) ? '../' . $project['proposal_one_url'] : $project['proposal_one_url']) ?>" alt="Propuesta 01">
                            <input type="hidden" name="proposal_one_url" value="<?= e($project['proposal_one_url']) ?>">
                        <?php endif; ?>
                    </label>
                    <label class="proposal-price-input">Precio de Propuesta 01
                        <input type="number" min="0" step="0.01" name="price_proposal_one" value="<?= e((string)($project['price_proposal_one'] ?? '')) ?>" placeholder="Ej.: 2450">
                    </label>
                </div>
                <div class="proposal-upload-field">
                    <label>Propuesta 02
                        <input type="file" name="proposal_two_file" accept="image/jpeg,image/png,image/webp,image/gif">
                        <small class="field-hint">Segunda alternativa de diseño (opcional).</small>
                        <?php if ($project['proposal_two_url']): ?>
                            <img class="upload-preview" src="<?= e((str_starts_with((string)$project['proposal_two_url'], 'assets/') || str_starts_with((string)$project['proposal_two_url'], 'image.php?')) ? '../' . $project['proposal_two_url'] : $project['proposal_two_url']) ?>" alt="Propuesta 02">
                            <input type="hidden" name="proposal_two_url" value="<?= e($project['proposal_two_url']) ?>">
                        <?php endif; ?>
                    </label>
                    <label class="proposal-price-input">Precio de Propuesta 02
                        <input type="number" min="0" step="0.01" name="price_proposal_two" value="<?= e((string)($project['price_proposal_two'] ?? '')) ?>" placeholder="Ej.: 2780">
                    </label>
                </div>
            </div>
            <label>Materiales / tecnologías
                <input name="technologies" value="<?= e($project['technologies']) ?>" placeholder="Ej.: Melamina RH, bisagras suaves e iluminación LED">
                <small class="field-hint">Enumera materiales, herrajes o tecnologías del proyecto.</small>
            </label>
            <label class="check">
                <input type="checkbox" name="featured" <?= $project['featured'] ? 'checked' : '' ?>>
                Mostrar como destacado
            </label>
            <?php endif; ?>
            <?php if ($returnToServiceSettings): ?><div class="service-add-actions"><button class="catalog-button" type="submit">AGREGAR SERVICIO ↗</button><a class="button secondary" href="service_settings.php?panel=services-order">Volver</a></div><?php else: ?><button class="catalog-button" type="submit">GUARDAR PROPUESTA ↗</button><?php endif; ?>
        </form>
    </section>
</div>
<?php if ($returnToServiceSettings): ?>
<script>
const serviceCategory = document.querySelector('select[name="category_id"]');
if (serviceCategory) {
    serviceCategory.addEventListener('change', () => {
        document.querySelectorAll('#serviceEstimatedPrice[data-service-default]').forEach(field => {
            if (!field.value.trim() && field.dataset.serviceDefault) {
                field.value = field.dataset.serviceDefault;
            }
        });
    });
}
</script>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
