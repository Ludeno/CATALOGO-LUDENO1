<?php
$admin = true;
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../includes/site_settings.php';

function save_service_setting(string $key, string $value): void
{
    if (DB_DRIVER === 'pgsql') {
        db()->prepare('INSERT INTO site_settings (setting_key,setting_value) VALUES (?,?) ON CONFLICT (setting_key) DO UPDATE SET setting_value=EXCLUDED.setting_value')->execute([$key, $value]);
    } else {
        db()->prepare('INSERT INTO site_settings (setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)')->execute([$key, $value]);
    }
}

function ensure_service_logo_storage(): void
{
    if (DB_DRIVER === 'pgsql') {
        db()->exec("CREATE TABLE IF NOT EXISTS project_images (
          id CHAR(32) PRIMARY KEY,
          mime VARCHAR(32) NOT NULL, content_base64 TEXT NOT NULL,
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

function save_service_logo(array $file): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) throw new RuntimeException('Selecciona un logo válido.');
    if (($file['size'] ?? 0) > 8 * 1024 * 1024) throw new RuntimeException('El logo debe pesar como máximo 8 MB.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) throw new RuntimeException('Usa un logo JPG, PNG, WEBP o GIF.');
    $id = bin2hex(random_bytes(16));
    $bytes = file_get_contents($file['tmp_name']);
    if ($bytes === false) throw new RuntimeException('No se pudo leer el logo.');
    if (DB_DRIVER === 'pgsql') {
        db()->prepare('INSERT INTO project_images (id,mime,content_base64) VALUES (?,?,?)')->execute([$id, $mime, base64_encode($bytes)]);
    } else {
        $statement = db()->prepare('INSERT INTO project_images (id,mime,content) VALUES (?,?,?)');
        $statement->bindValue(1, $id, PDO::PARAM_STR);
        $statement->bindValue(2, $mime, PDO::PARAM_STR);
        $statement->bindValue(3, $bytes, PDO::PARAM_LOB);
        $statement->execute();
    }
    return 'image.php?id=' . $id;
}

function save_service_app_icon(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('No se pudo cargar el ícono de la app. Intenta seleccionar la imagen nuevamente.');
    }

    $imageSize = getimagesize((string)($file['tmp_name'] ?? ''));
    if (!is_array($imageSize) || $imageSize[0] !== 512 || $imageSize[1] !== 512) {
        throw new RuntimeException('No se pudo preparar el ícono cuadrado de la app. Vuelve a elegir la imagen.');
    }

    return [$imageSize[0] . 'x' . $imageSize[1], save_service_logo($file)];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $returnPanel = '';
    $returnFocusCategoryId = max(0, (int)($_POST['focus_category_id'] ?? 0));
    try {
        $action = (string)($_POST['action'] ?? '');
        if ($action === 'save_identity') {
            $returnPanel = 'identity';
            $palettes = ludeno_color_palettes();
            $palette = (string)($_POST['color_palette'] ?? 'ludeno');
            if (!isset($palettes[$palette])) throw new RuntimeException('Selecciona una gama de colores disponible.');
            $logoScale = max(50, min(160, (int)($_POST['logo_scale'] ?? 100)));
            $logo = ludeno_site_settings()['logo_image'];
            if (($_FILES['logo_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                ensure_service_logo_storage();
                $logo = save_service_logo($_FILES['logo_file']);
            }
            $appIcon = ludeno_site_settings()['app_icon_image'];
            $appIconSize = ludeno_site_settings()['app_icon_size'];
            if (($_FILES['app_icon_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                ensure_service_logo_storage();
                [$appIconSize, $appIcon] = save_service_app_icon($_FILES['app_icon_file']);
            }
            save_service_setting('color_palette', $palette);
            save_service_setting('logo_image', $logo);
            save_service_setting('logo_scale', (string)$logoScale);
            save_service_setting('app_icon_image', $appIcon);
            save_service_setting('app_icon_size', $appIconSize);
            flash('success', 'Se guardaron los cambios del logo, el ícono de la app y la gama de colores.');
        } elseif ($action === 'add_category') {
            $returnPanel = 'categories';
            $name = trim((string)($_POST['category_name'] ?? ''));
            if ($name === '' || mb_strlen($name, 'UTF-8') > 80) throw new RuntimeException('Escribe el nombre de la categoría (máximo 80 caracteres).');
            $transliterated = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name);
            $slugBase = strtolower((string)preg_replace('/[^a-z0-9]+/', '-', $transliterated === false ? $name : $transliterated));
            $slugBase = trim($slugBase, '-') ?: 'categoria';
            $slug = substr($slugBase, 0, 90);
            for ($suffix = 2; ; $suffix++) {
                $check = db()->prepare('SELECT COUNT(*) FROM categories WHERE slug = ?');
                $check->execute([$slug]);
                if (!(int)$check->fetchColumn()) break;
                $end = '-' . $suffix;
                $slug = substr($slugBase, 0, 90 - strlen($end)) . $end;
            }
            $position = (int)db()->query('SELECT COALESCE(MAX(sort_order),0)+1 FROM categories')->fetchColumn();
            db()->prepare('INSERT INTO categories (name,slug,sort_order,display_row,display_column) VALUES (?,?,?,?,?)')->execute([$name, $slug, $position, (int)ceil($position / 3), (($position - 1) % 3) + 1]);
            flash('success', 'Categoría agregada. Ya aparece en el catálogo y en cotizaciones mixtas.');
        } elseif ($action === 'save_business_data') {
            $returnPanel = 'business';
            $address = trim((string)($_POST['business_address'] ?? ''));
            $contract = trim((string)($_POST['business_contract'] ?? ''));
            if (mb_strlen($address, 'UTF-8') > 255 || mb_strlen($contract, 'UTF-8') > 5000) throw new RuntimeException('Revisa los límites de dirección y condiciones del servicio.');
            $socialValues = [];
            foreach (['whatsapp_url', 'facebook_url', 'tiktok_url', 'instagram_url', 'youtube_url', 'website_url'] as $key) {
                $url = trim((string)($_POST[$key] ?? ''));
                if ($url !== '' && (!filter_var($url, FILTER_VALIDATE_URL) || !in_array(strtolower((string)parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true))) {
                    throw new RuntimeException('Cada enlace social debe ser una URL completa que empiece con https://.');
                }
                $socialValues[$key] = $url;
            }
            save_service_setting('business_address', $address);
            save_service_setting('business_contract', $contract);
            foreach ($socialValues as $key => $url) save_service_setting($key, $url);
            flash('success', 'Dirección, condiciones y enlaces sociales guardados.');
        } elseif ($action === 'update_service_price') {
            $returnPanel = 'prices';
            $projectId = max(0, (int)($_POST['project_id'] ?? 0));
            $categoryId = max(0, (int)($_POST['category_id'] ?? 0));
            $price = trim((string)($_POST['service_price'] ?? ''));
            if ($projectId < 1 || $price === '' || !is_numeric($price) || (float)$price < 0) {
                throw new RuntimeException('Escribe un precio válido, igual o mayor que cero.');
            }
            $updatePrice = db()->prepare('UPDATE projects SET price=?, updated_at=CURRENT_TIMESTAMP WHERE id=? AND category_id=?');
            $updatePrice->execute([(float)$price, $projectId, $categoryId]);
            if (!$updatePrice->rowCount()) {
                $exists = db()->prepare('SELECT COUNT(*) FROM projects WHERE id=? AND category_id=?');
                $exists->execute([$projectId, $categoryId]);
                if (!(int)$exists->fetchColumn()) throw new RuntimeException('No se encontró el servicio seleccionado.');
            }
            $returnFocusCategoryId = $categoryId;
            flash('success', 'Precio actualizado correctamente.');
        } elseif ($action === 'update_service_specs') {
            $returnPanel = 'specs';
            $projectId = max(0, (int)($_POST['project_id'] ?? 0));
            $categoryId = max(0, (int)($_POST['category_id'] ?? 0));
            $description = trim((string)($_POST['service_description'] ?? ''));
            if ($projectId < 1 || mb_strlen($description, 'UTF-8') > 10000) {
                throw new RuntimeException('Revisa la especificación técnica (máximo 10.000 caracteres).');
            }
            $updateSpecs = db()->prepare('UPDATE projects SET description=?, updated_at=CURRENT_TIMESTAMP WHERE id=? AND category_id=?');
            $updateSpecs->execute([$description, $projectId, $categoryId]);
            $exists = db()->prepare('SELECT COUNT(*) FROM projects WHERE id=? AND category_id=?');
            $exists->execute([$projectId, $categoryId]);
            if (!(int)$exists->fetchColumn()) throw new RuntimeException('No se encontró el servicio seleccionado.');
            $returnFocusCategoryId = $categoryId;
            flash('success', 'Especificación técnica actualizada correctamente.');
        } elseif ($action === 'save_service_order') {
            $returnPanel = 'services-order';
            $categoryOrders = is_array($_POST['category_order'] ?? null) ? $_POST['category_order'] : [];
            $orders = is_array($_POST['service_order'] ?? null) ? $_POST['service_order'] : [];
            $serviceCategories = is_array($_POST['service_category'] ?? null) ? $_POST['service_category'] : [];
            $saveCategoryOrder = db()->prepare('UPDATE categories SET sort_order=?,display_row=?,display_column=? WHERE id=?');
            foreach ($categoryOrders as $categoryId => $position) {
                $categoryId = (int)$categoryId;
                $position = max(1, min(9999, (int)$position));
                $saveCategoryOrder->execute([$position, (int)ceil($position / 3), (($position - 1) % 3) + 1, $categoryId]);
            }
            $saveInCategory = db()->prepare('UPDATE projects SET sort_order=? WHERE id=? AND category_id=?');
            $saveUncategorized = db()->prepare('UPDATE projects SET sort_order=? WHERE id=? AND category_id IS NULL');
            foreach ($orders as $projectId => $position) {
                $projectId = (int)$projectId;
                $position = max(1, min(9999, (int)$position));
                $categoryId = (int)($serviceCategories[$projectId] ?? 0);
                if ($categoryId > 0) $saveInCategory->execute([$position, $projectId, $categoryId]);
                else $saveUncategorized->execute([$position, $projectId]);
            }
            flash('success', 'Orden de categorías y muebles actualizado.');
        } elseif ($action === 'delete_category') {
            $returnPanel = 'categories';
            $categoryId = max(0, (int)($_POST['category_id'] ?? 0));
            if (!$categoryId) throw new RuntimeException('Selecciona una categoría válida.');
            $delete = db()->prepare('DELETE FROM categories WHERE id = ?');
            $delete->execute([$categoryId]);
            flash('success', $delete->rowCount() ? 'Categoría eliminada. Los proyectos asociados se conservaron sin categoría.' : 'No se encontró esa categoría.');
        } else {
            throw new RuntimeException('Acción no reconocida.');
        }
    } catch (Throwable $error) {
        error_log($error->getMessage());
        flash('error', $error instanceof RuntimeException && !($error instanceof PDOException) ? $error->getMessage() : 'No se pudieron guardar los cambios. Revisa que la migración de ajustes esté aplicada.');
    }
    $returnUrl = 'service_settings.php' . ($returnPanel !== '' ? '?panel=' . rawurlencode($returnPanel) : '');
    if (in_array($returnPanel, ['services-order', 'prices', 'specs'], true) && $returnFocusCategoryId > 0) $returnUrl .= '&categoria_id=' . $returnFocusCategoryId . '#service-category-' . $returnFocusCategoryId;
    redirect($returnUrl);
}

$settings = ludeno_site_settings();
$palettes = ludeno_color_palettes();
$categories = db()->query('SELECT c.id,c.name,c.slug,c.sort_order,c.display_row,c.display_column,(SELECT COUNT(*) FROM projects p WHERE p.category_id=c.id) AS project_count FROM categories c ORDER BY c.sort_order,c.name')->fetchAll();
$services = db()->query('SELECT p.id,p.category_id,p.title,p.short_description,p.sort_order,c.name AS category_name FROM projects p LEFT JOIN categories c ON c.id=p.category_id ORDER BY CASE WHEN p.category_id IS NULL THEN 1 ELSE 0 END,c.sort_order,c.name,CASE WHEN p.sort_order=0 THEN 99999 ELSE p.sort_order END,p.created_at DESC')->fetchAll();
$servicesByCategory = [];
foreach ($categories as $category) $servicesByCategory[(int)$category['id']] = ['category' => $category, 'services' => []];
$uncategorizedServices = [];
foreach ($services as $service) {
    $categoryId = (int)($service['category_id'] ?? 0);
    if ($categoryId > 0 && isset($servicesByCategory[$categoryId])) $servicesByCategory[$categoryId]['services'][] = $service;
    else $uncategorizedServices[] = $service;
}
$priceServices = db()->query('SELECT p.id,p.category_id,p.title,p.price,p.currency,c.name AS category_name FROM projects p LEFT JOIN categories c ON c.id=p.category_id ORDER BY CASE WHEN p.category_id IS NULL THEN 1 ELSE 0 END,c.sort_order,c.name,CASE WHEN p.sort_order=0 THEN 99999 ELSE p.sort_order END,p.created_at DESC')->fetchAll();
$priceServicesByCategory = [];
foreach ($categories as $category) $priceServicesByCategory[(int)$category['id']] = ['category' => $category, 'services' => []];
foreach ($priceServices as $priceService) {
    $categoryId = (int)($priceService['category_id'] ?? 0);
    if ($categoryId > 0 && isset($priceServicesByCategory[$categoryId])) $priceServicesByCategory[$categoryId]['services'][] = $priceService;
}
$specServices = db()->query('SELECT p.id,p.category_id,p.title,p.description,c.name AS category_name FROM projects p LEFT JOIN categories c ON c.id=p.category_id ORDER BY CASE WHEN p.category_id IS NULL THEN 1 ELSE 0 END,c.sort_order,c.name,CASE WHEN p.sort_order=0 THEN 99999 ELSE p.sort_order END,p.created_at DESC')->fetchAll();
$specServicesByCategory = [];
foreach ($categories as $category) $specServicesByCategory[(int)$category['id']] = ['category' => $category, 'services' => []];
foreach ($specServices as $specService) {
    $categoryId = (int)($specService['category_id'] ?? 0);
    if ($categoryId > 0 && isset($specServicesByCategory[$categoryId])) $specServicesByCategory[$categoryId]['services'][] = $specService;
}
$availablePanels = ['identity', 'categories', 'business', 'services-order', 'prices', 'specs'];
$selectedPanel = $_GET['panel'] ?? '';
if (!is_string($selectedPanel) || !in_array($selectedPanel, $availablePanels, true)) $selectedPanel = '';
$focusCategoryId = max(0, (int)($_GET['categoria_id'] ?? 0));
$panelTitles = ['identity' => 'Cambiar logo y colores', 'categories' => 'Actualizar categorías', 'business' => 'Editar dirección, condiciones y redes', 'services-order' => 'Editar servicios y su orden', 'prices' => 'Actualización de precios de los servicios', 'specs' => 'Actualización de especificaciones técnicas'];
$logoSrc = str_starts_with((string)$settings['logo_image'], 'image.php?') || str_starts_with((string)$settings['logo_image'], 'assets/') ? '../' . $settings['logo_image'] : $settings['logo_image'];
$appIconSrc = str_starts_with((string)$settings['app_icon_image'], 'image.php?') || str_starts_with((string)$settings['app_icon_image'], 'assets/') ? '../' . $settings['app_icon_image'] : $settings['app_icon_image'];
$title = 'Actualización de datos de servicios';
$base = '../';
$activeAdminMenu = 'service-updates';
include __DIR__ . '/../includes/header.php';
?>
<div class="admin-layout">
    <?php include __DIR__ . '/partials/sidebar.php'; ?>
    <main class="admin-content service-settings-page">
        <?php if ($selectedPanel !== ''): ?><a class="back" href="service_settings.php">← Volver a opciones</a><?php else: ?><a class="back" href="module.php?seccion=service-updates">← Módulo de servicios</a><?php endif; ?>
        <p class="eyebrow">IDENTIDAD Y CATÁLOGO · LÚDENO</p>
        <h1 class="catalog-quote-page-title"><?= e($selectedPanel !== '' ? $panelTitles[$selectedPanel] : 'Actualización de datos de servicios') ?></h1>
        <?php if ($selectedPanel === ''): ?>
        <nav class="service-settings-dashboard" aria-label="Opciones de actualización de servicios">
            <a class="service-settings-tile tile-prices" href="service_settings.php?panel=prices"><span aria-hidden="true">▤</span><strong>Actualización de precios</strong></a>
            <a class="service-settings-tile tile-specs" href="service_settings.php?panel=specs"><span aria-hidden="true">●</span><strong>Actualizar especificaciones técnicas</strong></a>
            <a class="service-settings-tile tile-add" href="project_form.php?return_to=service-settings"><span aria-hidden="true">＋</span><strong>Agregar servicio</strong></a>
            <a class="service-settings-tile tile-business" href="service_settings.php?panel=business"><span aria-hidden="true">✎</span><strong>Editar dirección, condiciones y redes</strong></a>
            <a class="service-settings-tile tile-services" href="service_settings.php?panel=categories"><span aria-hidden="true">▣</span><strong>Actualizar categorías</strong></a>
            <a class="service-settings-tile tile-order" href="service_settings.php?panel=services-order"><span aria-hidden="true">↕</span><strong>Editar servicios y su orden</strong></a>
            <a class="service-settings-tile tile-logo" href="service_settings.php?panel=identity"><span aria-hidden="true">▧</span><strong>Cambiar logo y colores</strong></a>
        </nav>
        <?php endif; ?>
        <?php if ($selectedPanel === 'prices'): ?>
        <section class="service-settings-card service-prices-panel" id="prices">
            <div class="service-prices-heading">
                <div>
                    <h2>Actualización de precios de los servicios</h2>
                    <p>Abre una categoría para revisar sus servicios y actualizar el precio.</p>
                </div>
                <a class="button" href="service_settings.php">← Volver al inicio</a>
            </div>
            <div class="service-prices-categories">
                <?php foreach ($priceServicesByCategory as $categoryId => $group): ?>
                    <details class="service-prices-category" id="service-category-<?= (int)$categoryId ?>" <?= $focusCategoryId === (int)$categoryId ? 'open' : '' ?>>
                        <summary><span class="service-prices-chevron" aria-hidden="true">›</span><?= e($group['category']['name']) ?></summary>
                        <?php if ($group['services']): ?>
                            <div class="service-prices-list">
                                <?php foreach ($group['services'] as $priceService): ?>
                                    <article class="service-price-row">
                                        <div class="service-price-name"><?= e($priceService['title']) ?></div>
                                        <strong class="service-price-badge">Bs. <?= number_format((float)$priceService['price'], 2, '.', ',') ?></strong>
                                        <button class="service-price-edit" type="button" aria-expanded="false" aria-controls="service-price-form-<?= (int)$priceService['id'] ?>">✎ Editar</button>
                                        <form class="service-price-edit-form" id="service-price-form-<?= (int)$priceService['id'] ?>" method="post" hidden>
                                            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="action" value="update_service_price">
                                            <input type="hidden" name="project_id" value="<?= (int)$priceService['id'] ?>">
                                            <input type="hidden" name="category_id" value="<?= (int)$categoryId ?>">
                                            <label>Nuevo precio<input type="number" name="service_price" min="0" step="0.01" value="<?= e((string)$priceService['price']) ?>" required></label>
                                            <button class="service-price-save" type="submit">Guardar</button>
                                            <button class="service-price-cancel" type="button">Cancelar</button>
                                        </form>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="service-category-empty">Todavía no hay servicios en esta categoría.</p>
                        <?php endif; ?>
                    </details>
                <?php endforeach; ?>
            </div>
        </section>
        <script>
        document.querySelectorAll('.service-price-edit').forEach(button => {
            button.addEventListener('click', () => {
                const form = document.getElementById(button.getAttribute('aria-controls'));
                form.hidden = !form.hidden;
                button.setAttribute('aria-expanded', String(!form.hidden));
                if (!form.hidden) form.querySelector('input[name="service_price"]').focus();
            });
        });
        document.querySelectorAll('.service-price-cancel').forEach(button => {
            button.addEventListener('click', () => {
                const form = button.closest('.service-price-edit-form');
                form.hidden = true;
                const editButton = document.querySelector('[aria-controls="' + form.id + '"]');
                if (editButton) editButton.setAttribute('aria-expanded', 'false');
            });
        });
        </script>
        <?php endif; ?>
        <?php if ($selectedPanel === 'specs'): ?>
        <section class="service-settings-card service-prices-panel service-specs-panel" id="specs">
            <div class="service-prices-heading">
                <div>
                    <h2>Actualización de especificaciones técnicas de los servicios</h2>
                    <p>Abre una categoría y edita el detalle técnico del servicio que necesites.</p>
                </div>
                <a class="button" href="service_settings.php">← Volver al inicio</a>
            </div>
            <div class="service-prices-categories">
                <?php foreach ($specServicesByCategory as $categoryId => $group): ?>
                    <details class="service-prices-category" id="service-category-<?= (int)$categoryId ?>" <?= $focusCategoryId === (int)$categoryId ? 'open' : '' ?>>
                        <summary><span class="service-prices-chevron" aria-hidden="true">›</span><?= e($group['category']['name']) ?></summary>
                        <?php if ($group['services']): ?>
                            <div class="service-prices-list">
                                <?php foreach ($group['services'] as $specService): ?>
                                    <article class="service-price-row service-spec-row">
                                        <div class="service-price-name"><?= e($specService['title']) ?></div>
                                        <button class="service-price-edit service-spec-edit" type="button" aria-expanded="false" aria-controls="service-spec-form-<?= (int)$specService['id'] ?>">✎ Editar</button>
                                        <form class="service-price-edit-form service-spec-edit-form" id="service-spec-form-<?= (int)$specService['id'] ?>" method="post" hidden>
                                            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="action" value="update_service_specs">
                                            <input type="hidden" name="project_id" value="<?= (int)$specService['id'] ?>">
                                            <input type="hidden" name="category_id" value="<?= (int)$categoryId ?>">
                                            <label>Detalle del servicio<textarea name="service_description" rows="7" maxlength="10000"><?= e((string)$specService['description']) ?></textarea></label>
                                            <div class="service-spec-form-actions"><button class="service-price-save" type="submit">Guardar cambios</button><button class="service-price-cancel" type="button">Cancelar</button></div>
                                        </form>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="service-category-empty">Todavía no hay servicios en esta categoría.</p>
                        <?php endif; ?>
                    </details>
                <?php endforeach; ?>
            </div>
        </section>
        <script>
        document.querySelectorAll('.service-spec-edit').forEach(button => {
            button.addEventListener('click', () => {
                const form = document.getElementById(button.getAttribute('aria-controls'));
                form.hidden = !form.hidden;
                button.setAttribute('aria-expanded', String(!form.hidden));
                if (!form.hidden) form.querySelector('textarea').focus();
            });
        });
        document.querySelectorAll('.service-spec-edit-form .service-price-cancel').forEach(button => {
            button.addEventListener('click', () => {
                const form = button.closest('.service-spec-edit-form');
                form.hidden = true;
                const editButton = document.querySelector('[aria-controls="' + form.id + '"]');
                if (editButton) editButton.setAttribute('aria-expanded', 'false');
            });
        });
        </script>
        <?php endif; ?>
        <?php if ($selectedPanel === 'identity'): ?><section class="service-settings-card" id="identity">
            <h2>Logo y gama de colores</h2>
            <p>La gama elegida se aplica en todo el sitio. Lúdeno es la opción predeterminada.</p>
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save_identity">
                <div class="service-logo-editor"><div><label>Nuevo logo<input id="serviceLogoFile" type="file" name="logo_file" accept="image/jpeg,image/png,image/webp,image/gif"></label><small>JPG, PNG, WEBP o GIF · máximo 8 MB</small>
                    <label class="service-logo-scale-control" for="serviceLogoScale">Tamaño del logo <output id="serviceLogoScaleValue"><?= (int)$settings['logo_scale'] ?>%</output>
                        <input id="serviceLogoScale" type="range" name="logo_scale" min="50" max="160" step="5" value="<?= (int)$settings['logo_scale'] ?>">
                        <span><small>Más pequeño</small><small>Más grande</small></span>
                    </label>
                </div><div class="service-logo-preview"><span>Vista del tamaño en todo el sitio</span><img class="logo-image" id="serviceLogoPreview" src="<?= e($logoSrc) ?>" alt="Logo actual de Lúdeno"></div></div>
                <div class="service-app-icon-editor">
                    <div>
                        <label for="serviceAppIconFile">Ícono de la app y del acceso directo
                            <input id="serviceAppIconFile" type="file" name="app_icon_file" accept="image/jpeg,image/png,image/webp,image/gif">
                        </label>
                        <button class="catalog-image-adjust" id="adjustServiceAppIcon" type="button">Ajustar y recortar imagen</button>
                        <small>Selecciona una imagen, ajústala o recórtala y pulsa «Guardar cambios». Esto cambia el ícono de la app y del acceso directo, sin modificar el logo visible del sitio.</small>
                    </div>
                    <div class="service-app-icon-preview">
                        <span>Vista del ícono de la app</span>
                        <img id="serviceAppIconPreview" src="<?= e($appIconSrc) ?>" alt="Ícono actual de la aplicación Lúdeno">
                    </div>
                </div>
                <fieldset class="palette-picker"><legend>Elegir gama de colores</legend><div class="palette-grid">
                    <?php foreach ($palettes as $key => $palette): ?>
                        <label class="palette-option<?= $settings['color_palette'] === $key ? ' selected' : '' ?>">
                            <input type="radio" name="color_palette" value="<?= e($key) ?>" <?= $settings['color_palette'] === $key ? 'checked' : '' ?>>
                            <span class="palette-option-name"><?= e($palette['name']) ?><?= $key === 'ludeno' ? ' · Predeterminada' : '' ?></span>
                            <span class="palette-swatches"><?php foreach ($palette['colors'] as $color): ?><i style="background-color:<?= e($color) ?>"></i><?php endforeach; ?></span>
                        </label>
                    <?php endforeach; ?>
                </div></fieldset>
                <button class="button" type="submit">Guardar cambios</button>
            </form>
        </section><?php endif; ?>
        <?php if ($selectedPanel === 'identity'): ?>
        <dialog class="catalog-image-crop-dialog" id="appIconCropDialog" aria-labelledby="appIconCropTitle">
            <div class="catalog-quote-preview-toolbar">
                <strong id="appIconCropTitle">Ajustar ícono de la app</strong>
                <button type="button" id="closeAppIconCrop" aria-label="Cerrar editor">×</button>
            </div>
            <div class="catalog-image-crop-content">
                <p>Conserva el logo completo o recórtalo. En modo recorte puedes acercarlo y arrastrarlo.</p>
                <div class="catalog-image-mode-switch" role="group" aria-label="Modo de ajuste del ícono">
                    <button type="button" data-app-icon-mode="fit" aria-pressed="true">Foto completa</button>
                    <button type="button" data-app-icon-mode="crop" aria-pressed="false">Recortar imagen</button>
                </div>
                <label class="catalog-image-zoom" id="appIconZoomControl" hidden>Acercar imagen
                    <input type="range" id="appIconZoom" min="1" max="3" value="1" step="0.01">
                </label>
                <div class="mixed-crop-stage app-icon-crop-stage" id="appIconCropStage">
                    <canvas id="appIconCropCanvas" width="512" height="512" aria-label="Vista previa cuadrada del ícono"></canvas>
                </div>
                <div class="catalog-image-crop-actions">
                    <button class="button secondary" type="button" id="cancelAppIconCrop">Cancelar</button>
                    <button class="button" type="button" id="saveAppIconCrop">Usar esta imagen</button>
                </div>
            </div>
        </dialog>
        <?php endif; ?>
        <?php if ($selectedPanel === 'categories'): ?><section class="service-settings-card" id="categories">
            <h2>Categorías del catálogo</h2>
            <p>Las categorías nuevas estarán disponibles en el catálogo y al preparar cotizaciones mixtas.</p>
            <form class="service-category-add" method="post">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="add_category">
                <label>Nueva categoría<input name="category_name" maxlength="80" required placeholder="Ej.: Dormitorios"></label>
                <button class="button" type="submit">＋ Añadir categoría</button>
            </form>
            <?php if ($categories): ?><div class="category-management-list">
                <?php foreach ($categories as $category): ?><div class="category-management-item"><div><strong><?= e($category['name']) ?></strong><small><?= (int)$category['project_count'] ?> muebles</small></div><button class="button secondary category-delete-toggle" type="button" data-category-delete="<?= (int)$category['id'] ?>">Eliminar categoría</button></div><?php endforeach; ?>
            </div><?php foreach ($categories as $category): ?><form id="delete-category-<?= (int)$category['id'] ?>" class="hidden" method="post" onsubmit="return confirm('¿Eliminar <?= e($category['name']) ?>? Sus muebles quedarán sin categoría.')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete_category"><input type="hidden" name="category_id" value="<?= (int)$category['id'] ?>"></form><?php endforeach; ?><?php else: ?><p>Aún no hay categorías. Añade la primera para poder guardar muebles en ella.</p><?php endif; ?>
        </section><?php endif; ?>
        <?php if ($selectedPanel === 'business'): ?><section class="service-settings-card" id="business-data">
            <h2>Dirección, condiciones y redes sociales</h2>
            <p>Los enlaces guardados se usarán en los accesos sociales de las cotizaciones públicas.</p>
            <form method="post" class="service-business-form">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save_business_data">
                <label>Dirección del negocio<input name="business_address" maxlength="255" value="<?= e((string)$settings['business_address']) ?>" placeholder="Dirección o enlace de Google Maps"><small class="field-hint">Aparecerá el acceso “Cómo llegar” junto a YouTube. Puedes escribir la dirección o pegar un enlace de Google Maps.</small></label>
                <label>Condiciones del servicio / contrato<textarea name="business_contract" rows="5" maxlength="5000" placeholder="Escribe condiciones generales, tiempos o términos que quieras guardar"><?= e((string)$settings['business_contract']) ?></textarea></label>
                <div class="service-social-settings">
                    <?php foreach (['whatsapp_url' => 'WhatsApp', 'facebook_url' => 'Facebook', 'tiktok_url' => 'TikTok', 'instagram_url' => 'Instagram', 'youtube_url' => 'YouTube', 'website_url' => 'Página web'] as $key => $label): ?>
                        <label><?= e($label) ?><input type="url" name="<?= e($key) ?>" value="<?= e((string)$settings[$key]) ?>" placeholder="https://..."></label>
                    <?php endforeach; ?>
                </div>
                <button class="button" type="submit">Guardar información</button>
            </form>
        </section><?php endif; ?>
        <?php if ($selectedPanel === 'services-order'): ?><section class="service-settings-card" id="services-order">
            <h2>Editar servicios y su orden</h2>
            <p>Arrastra las categor&#xED;as con sus seis puntos. Abre una con la flecha para ordenar sus muebles.</p>
            <?php if ($categories || $uncategorizedServices): ?><form method="post" id="serviceOrderForm"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save_service_order"><input type="hidden" name="focus_category_id" value="<?= $focusCategoryId ?>">
                <div class="service-category-order-list" data-category-list>
                <?php foreach ($servicesByCategory as $categoryId => $group): $category = $group['category']; $categoryExpanded = $focusCategoryId === (int)$categoryId; ?><section class="service-category-order-group service-category-order-item" id="service-category-<?= (int)$categoryId ?>" data-category-item>
                    <header><span class="service-category-drag-handle" draggable="true" data-category-drag-handle aria-label="Arrastrar categor&#xED;a" title="Arrastrar para reordenar">&#x283F;</span><button class="service-category-toggle" type="button" data-category-toggle aria-expanded="<?= $categoryExpanded ? 'true' : 'false' ?>" aria-controls="category-content-<?= (int)$categoryId ?>"><span class="service-category-chevron" aria-hidden="true">&#x203A;</span><span class="service-category-toggle-copy"><strong><?= e($category['name']) ?></strong><small><?= count($group['services']) ?> servicios</small></span></button><input type="hidden" name="category_order[<?= (int)$categoryId ?>]" value="<?= (int)$category['sort_order'] ?>"></header>
                    <div class="service-category-order-content" id="category-content-<?= (int)$categoryId ?>" data-category-content <?= $categoryExpanded ? '' : 'hidden' ?>>
                    <?php if ($group['services']): ?><div class="service-sort-list" data-service-list>
                        <?php foreach ($group['services'] as $index => $service): ?><article class="service-sort-item" data-service-item><span class="service-drag-handle" data-service-drag-handle aria-label="Arrastrar mueble" title="Arrastrar para reordenar">&#x283F;</span><div class="service-sort-copy"><strong><?= e($service['title']) ?></strong><small><?= e($service['short_description']) ?></small></div><a class="button secondary" href="project_form.php?id=<?= (int)$service['id'] ?>&amp;return_to=service-settings&amp;categoria_id=<?= (int)$categoryId ?>">Editar</a><button class="button secondary service-delete-toggle" type="button" data-service-delete="<?= (int)$service['id'] ?>">Eliminar</button><input type="hidden" name="service_order[<?= (int)$service['id'] ?>]" value="<?= $index + 1 ?>"><input type="hidden" name="service_category[<?= (int)$service['id'] ?>]" value="<?= (int)$categoryId ?>"></article><?php endforeach; ?>
                    </div><?php else: ?><p class="service-category-empty">A&#xFA;n no hay muebles en esta categor&#xED;a.</p><?php endif; ?>
                    </div>
                </section><?php endforeach; ?>
                </div>
                <?php if ($uncategorizedServices): ?><section class="service-category-order-group"><header><button class="service-category-toggle" type="button" data-category-toggle aria-expanded="false" aria-controls="category-content-uncategorized"><span class="service-category-chevron" aria-hidden="true">&#x203A;</span><span class="service-category-toggle-copy"><strong>Sin categor&#xED;a</strong><small><?= count($uncategorizedServices) ?> muebles</small></span></button></header><div class="service-category-order-content" id="category-content-uncategorized" data-category-content hidden><div class="service-sort-list" data-service-list>
                    <?php foreach ($uncategorizedServices as $index => $service): ?><article class="service-sort-item" data-service-item><span class="service-drag-handle" data-service-drag-handle aria-label="Arrastrar mueble" title="Arrastrar para reordenar">&#x283F;</span><div class="service-sort-copy"><strong><?= e($service['title']) ?></strong><small><?= e($service['short_description']) ?></small></div><a class="button secondary" href="project_form.php?id=<?= (int)$service['id'] ?>&amp;return_to=service-settings">Editar</a><button class="button secondary service-delete-toggle" type="button" data-service-delete="<?= (int)$service['id'] ?>">Eliminar</button><input type="hidden" name="service_order[<?= (int)$service['id'] ?>]" value="<?= $index + 1 ?>"><input type="hidden" name="service_category[<?= (int)$service['id'] ?>]" value="0"></article><?php endforeach; ?>
                </div></div></section><?php endif; ?>
                <button class="button" type="submit">Guardar orden</button><p id="serviceOrderStatus" class="service-order-status" role="status" aria-live="polite"></p>
            </form><?php foreach ($services as $service): ?><form id="delete-service-<?= (int)$service['id'] ?>" class="hidden" method="post" action="project_delete.php?return_to=service-settings&amp;categoria_id=<?= (int)($service['category_id'] ?? 0) ?>" onsubmit="return confirm('Eliminar <?= e($service['title']) ?>?')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$service['id'] ?>"></form><?php endforeach; ?><?php else: ?><p>A&#xFA;n no hay categor&#xED;as. <a href="service_settings.php?panel=categories">Agrega una categor&#xED;a</a> y luego podr&#xE1;s a&#xntilde;adirle muebles.</p><?php endif; ?>
        </section><?php endif; ?>    </main>
</div>
<script>
document.querySelectorAll('[data-category-delete]').forEach(button => button.addEventListener('click', () => {
    const form = document.querySelector(`#delete-category-${button.dataset.categoryDelete}`);
    if (form) form.requestSubmit();
}));
document.querySelectorAll('[data-service-delete]').forEach(button => button.addEventListener('click', () => {
    const form = document.querySelector(`#delete-service-${button.dataset.serviceDelete}`);
    if (form) form.requestSubmit();
}));
document.querySelectorAll('[data-category-toggle]').forEach(button => button.addEventListener('click', () => {
    const content = document.getElementById(button.getAttribute('aria-controls'));
    if (!content) return;
    const expanded = button.getAttribute('aria-expanded') === 'true';
    button.setAttribute('aria-expanded', expanded ? 'false' : 'true');
    content.hidden = expanded;
}));
const serviceOrderForm = document.querySelector('#serviceOrderForm');
const categoryList = document.querySelector('[data-category-list]');
if (categoryList) {
    let draggedCategory = null;
    let originalCategoryOrder = [];
    const categoryItems = () => Array.from(categoryList.querySelectorAll('[data-category-item]'));
    const updateCategoryPositions = () => categoryItems().forEach((item, index) => {
        const order = item.querySelector('input[name^="category_order"]');
        if (order) order.value = String(index + 1);
    });
    categoryItems().forEach(item => {
        item.addEventListener('dragstart', event => {
            if (!event.target.closest('[data-category-drag-handle]')) { event.preventDefault(); return; }
            draggedCategory = item;
            originalCategoryOrder = categoryItems().map(row => row.querySelector('input[name^="category_order"]')?.name ?? '');
            item.classList.add('is-dragging');
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', item.id);
        });
        item.addEventListener('dragover', event => {
            event.preventDefault();
            if (!draggedCategory || draggedCategory === item) return;
            const bounds = item.getBoundingClientRect();
            const insertAfter = event.clientY > bounds.top + bounds.height / 2;
            categoryItems().forEach(row => row.classList.remove('drop-before'));
            item.classList.toggle('drop-before', !insertAfter);
            categoryList.insertBefore(draggedCategory, insertAfter ? item.nextSibling : item);
        });
        item.addEventListener('dragend', () => {
            item.classList.remove('is-dragging');
            categoryItems().forEach(row => row.classList.remove('drop-before'));
            const nextCategoryOrder = categoryItems().map(row => row.querySelector('input[name^="category_order"]')?.name ?? '');
            const changed = originalCategoryOrder.join('|') !== nextCategoryOrder.join('|');
            const categoryId = Number(draggedCategory?.id.replace('service-category-', '') || 0);
            draggedCategory = null;
            updateCategoryPositions();
            if (changed) {
                const focusInput = serviceOrderForm?.querySelector('[name="focus_category_id"]');
                if (focusInput) focusInput.value = String(categoryId);
                window.setTimeout(() => serviceOrderForm?.requestSubmit(), 0);
            }
        });
    });
}
const serviceLists = Array.from(document.querySelectorAll('[data-service-list]'));
const updateServicePositions = list => list.querySelectorAll('[data-service-item]').forEach((item, index) => {
    const order = item.querySelector('input[name^="service_order"]');
    if (order) order.value = String(index + 1);
});
const serviceOrderStatus = document.querySelector('#serviceOrderStatus');
let serviceOrderSaveTimer = 0;
let serviceOrderSaving = false;
let serviceOrderSaveAgain = false;
const saveServiceOrderInBackground = () => {
    window.clearTimeout(serviceOrderSaveTimer);
    serviceOrderStatus.textContent = 'Guardando orden…';
    serviceOrderSaveTimer = window.setTimeout(async () => {
        if (serviceOrderSaving) {
            serviceOrderSaveAgain = true;
            return;
        }
        serviceOrderSaving = true;
        try {
            const response = await fetch(serviceOrderForm.action || window.location.href, {
                method: 'POST',
                body: new FormData(serviceOrderForm),
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!response.ok) throw new Error('No se pudo guardar el orden.');
            serviceOrderStatus.textContent = 'Orden guardado.';
        } catch (error) {
            serviceOrderStatus.textContent = 'No se pudo guardar. Usa “Guardar orden” para intentarlo de nuevo.';
        } finally {
            serviceOrderSaving = false;
            if (serviceOrderSaveAgain) {
                serviceOrderSaveAgain = false;
                saveServiceOrderInBackground();
            }
        }
    }, 180);
};
serviceLists.forEach(list => {
    let dragState = null;
    const serviceItems = () => Array.from(list.querySelectorAll('[data-service-item]'));
    const serviceOrder = () => serviceItems().map(row => row.querySelector('input[name^="service_order"]')?.name ?? '');
    const placeDraggedService = () => {
        if (!dragState) return;
        const target = document.elementFromPoint(dragState.clientX, dragState.clientY)?.closest('[data-service-item]');
        if (!target || target.closest('[data-service-list]') !== list) return;
        if (target === dragState.item) {
            dragState.lastTarget?.classList.remove('drop-before', 'drop-after');
            dragState.lastTarget = null;
            return;
        }
        const midpoint = dragState.lastTarget === target
            ? dragState.lastMidpoint
            : (() => { const bounds = target.getBoundingClientRect(); return bounds.top + bounds.height / 2; })();
        const insertAfter = dragState.clientY > midpoint;
        if (dragState.lastTarget === target && dragState.lastInsertAfter === insertAfter) return;
        dragState.lastTarget?.classList.remove('drop-before', 'drop-after');
        dragState.lastTarget = target;
        dragState.lastMidpoint = midpoint;
        dragState.lastInsertAfter = insertAfter;
        target.classList.add(insertAfter ? 'drop-after' : 'drop-before');
        // Reorder visually as the pointer crosses rows, but only move once per
        // crossed position so the list does not repeatedly reflow.
        if (insertAfter && dragState.item.previousElementSibling !== target) list.insertBefore(dragState.item, target.nextSibling);
        else if (!insertAfter && dragState.item.nextElementSibling !== target) list.insertBefore(dragState.item, target);
    };
    const finishServiceDrag = () => {
        if (!dragState) return;
        if (dragState.frame) cancelAnimationFrame(dragState.frame);
        placeDraggedService();
        const { item, originalOrder, lastTarget, lastInsertAfter } = dragState;
        if (lastTarget && lastTarget !== item && lastTarget.closest('[data-service-list]') === list) {
            if (lastInsertAfter && item.nextElementSibling !== lastTarget) list.insertBefore(item, lastTarget.nextSibling);
            else if (!lastInsertAfter && item.previousElementSibling !== lastTarget) list.insertBefore(item, lastTarget);
        }
        dragState = null;
        item.classList.remove('is-dragging');
        list.querySelectorAll('[data-service-item]').forEach(row => row.classList.remove('drop-before', 'drop-after'));
        updateServicePositions(list);
        if (originalOrder.join('|') !== serviceOrder().join('|')) {
            const categorySection = list.closest('.service-category-order-group');
            const focusInput = serviceOrderForm?.querySelector('[name="focus_category_id"]');
            const focusedId = Number(categorySection?.id.replace('service-category-', '') || 0);
            if (focusInput) focusInput.value = String(focusedId);
            saveServiceOrderInBackground();
        }
    };

    list.querySelectorAll('[data-service-drag-handle]').forEach(handle => {
        handle.addEventListener('pointerdown', event => {
            if (event.pointerType === 'mouse' && event.button !== 0) return;
            const item = handle.closest('[data-service-item]');
            if (!item) return;
            event.preventDefault();
            dragState = { item, originalOrder: serviceOrder(), pointerId: event.pointerId, frame: 0, clientX: event.clientX, clientY: event.clientY };
            item.classList.add('is-dragging');
            handle.setPointerCapture(event.pointerId);
        });
        handle.addEventListener('pointermove', event => {
            if (!dragState || dragState.pointerId !== event.pointerId) return;
            dragState.clientX = event.clientX;
            dragState.clientY = event.clientY;
            if (!dragState.frame) dragState.frame = requestAnimationFrame(() => {
                if (!dragState) return;
                dragState.frame = 0;
                placeDraggedService();
            });
        });
        handle.addEventListener('pointerup', event => {
            if (dragState?.pointerId === event.pointerId) finishServiceDrag();
        });
        handle.addEventListener('pointercancel', event => {
            if (dragState?.pointerId === event.pointerId) finishServiceDrag();
        });
    });
});
serviceOrderForm?.addEventListener('submit', () => serviceLists.forEach(updateServicePositions));

// El tamaño visual del logo se controla de forma global y se previsualiza antes de guardar.
const serviceLogoFile = document.getElementById('serviceLogoFile');
const serviceLogoPreview = document.getElementById('serviceLogoPreview');
const serviceLogoScale = document.getElementById('serviceLogoScale');
const serviceLogoScaleValue = document.getElementById('serviceLogoScaleValue');
serviceLogoScale?.addEventListener('input', () => {
    const scale = Number(serviceLogoScale.value) || 100;
    document.body.style.setProperty('--ludeno-logo-scale', String(scale / 100));
    serviceLogoScaleValue.value = `${scale}%`;
    serviceLogoScaleValue.textContent = `${scale}%`;
});
serviceLogoFile?.addEventListener('change', () => {
    const file = serviceLogoFile.files?.[0];
    if (file && serviceLogoPreview) serviceLogoPreview.src = URL.createObjectURL(file);
});
const serviceAppIconFile = document.getElementById('serviceAppIconFile');
const serviceAppIconPreview = document.getElementById('serviceAppIconPreview');
const identityForm = serviceAppIconFile?.closest('form');
const appIconCropDialog = document.getElementById('appIconCropDialog');
const appIconCropCanvas = document.getElementById('appIconCropCanvas');
const appIconCropStage = document.getElementById('appIconCropStage');
const appIconCropContext = appIconCropCanvas?.getContext('2d');
const appIconCropZoom = document.getElementById('appIconZoom');
const appIconZoomControl = document.getElementById('appIconZoomControl');
const appIconModeButtons = [...(appIconCropDialog?.querySelectorAll('[data-app-icon-mode]') || [])];
const appIconAdjustButton = document.getElementById('adjustServiceAppIcon');
let appIconSource = null;
let appIconImage = null;
let appIconImageRect = null;
let appIconPointer = null;
let appIconMode = 'fit';
let appIconSaved = false;
let appIconFileReady = false;
let appIconOriginalPreview = serviceAppIconPreview?.src || '';
const appIconObjectUrls = new WeakMap();

function appIconUrlFor(file) {
    if (!appIconObjectUrls.has(file)) appIconObjectUrls.set(file, URL.createObjectURL(file));
    return appIconObjectUrls.get(file);
}

function drawAppIconCrop() {
    if (!appIconImage || !appIconCropCanvas || !appIconCropContext || !appIconCropStage) return;
    const size = appIconCropCanvas.width = appIconCropCanvas.height = 512;
    const fit = Math.min(size / appIconImage.naturalWidth, size / appIconImage.naturalHeight);
    const cover = Math.max(size / appIconImage.naturalWidth, size / appIconImage.naturalHeight);
    const scale = appIconMode === 'crop' ? cover * (Number(appIconCropZoom.value) || 1) : fit;
    const imageWidth = appIconImage.naturalWidth * scale;
    const imageHeight = appIconImage.naturalHeight * scale;

    if (!appIconImageRect || appIconMode === 'fit') {
        appIconImageRect = { x: (size - imageWidth) / 2, y: (size - imageHeight) / 2, width: imageWidth, height: imageHeight };
    } else {
        appIconImageRect.width = imageWidth;
        appIconImageRect.height = imageHeight;
        appIconImageRect.x = Math.max(size - imageWidth, Math.min(0, appIconImageRect.x));
        appIconImageRect.y = Math.max(size - imageHeight, Math.min(0, appIconImageRect.y));
    }

    appIconCropContext.clearRect(0, 0, size, size);
    appIconCropContext.fillStyle = '#f7f4ec';
    appIconCropContext.fillRect(0, 0, size, size);
    appIconCropContext.drawImage(appIconImage, appIconImageRect.x, appIconImageRect.y, imageWidth, imageHeight);
    appIconCropStage.classList.toggle('is-cropping', appIconMode === 'crop');
}

function openAppIconCrop(source) {
    if (!source || !appIconCropDialog) return;
    appIconSource = source;
    appIconSaved = false;
    appIconMode = 'fit';
    appIconCropZoom.value = '1';
    appIconZoomControl.hidden = true;
    appIconImageRect = null;
    appIconModeButtons.forEach(button => button.setAttribute('aria-pressed', String(button.dataset.appIconMode === appIconMode)));

    const image = new Image();
    appIconImage = image;
    image.onload = () => {
        drawAppIconCrop();
        appIconCropDialog.showModal();
    };
    image.onerror = () => alert('No se pudo abrir esa imagen. Prueba con JPG, PNG o WEBP.');
    image.src = typeof source === 'string' ? source : appIconUrlFor(source);
}

serviceAppIconFile?.addEventListener('change', () => {
    const file = serviceAppIconFile.files?.[0];
    if (!file) return;
    appIconFileReady = false;
    openAppIconCrop(file);
});

appIconAdjustButton?.addEventListener('click', () => {
    openAppIconCrop(serviceAppIconFile.files?.[0] || serviceAppIconPreview?.src);
});

appIconModeButtons.forEach(button => button.addEventListener('click', () => {
    appIconMode = button.dataset.appIconMode;
    appIconCropZoom.value = '1';
    appIconZoomControl.hidden = appIconMode !== 'crop';
    appIconModeButtons.forEach(option => option.setAttribute('aria-pressed', String(option === button)));
    appIconImageRect = null;
    drawAppIconCrop();
}));

appIconCropZoom?.addEventListener('input', () => {
    appIconImageRect = null;
    drawAppIconCrop();
});

appIconCropStage?.addEventListener('pointerdown', event => {
    if (appIconMode !== 'crop' || !appIconImageRect) return;
    const bounds = appIconCropCanvas.getBoundingClientRect();
    appIconPointer = {
        x: event.clientX,
        y: event.clientY,
        scaleX: 512 / bounds.width,
        scaleY: 512 / bounds.height,
        rect: { ...appIconImageRect },
    };
    appIconCropStage.setPointerCapture(event.pointerId);
});

appIconCropStage?.addEventListener('pointermove', event => {
    if (!appIconPointer) return;
    const dx = (event.clientX - appIconPointer.x) * appIconPointer.scaleX;
    const dy = (event.clientY - appIconPointer.y) * appIconPointer.scaleY;
    appIconImageRect = {
        ...appIconPointer.rect,
        x: Math.max(512 - appIconPointer.rect.width, Math.min(0, appIconPointer.rect.x + dx)),
        y: Math.max(512 - appIconPointer.rect.height, Math.min(0, appIconPointer.rect.y + dy)),
    };
    drawAppIconCrop();
});

appIconCropStage?.addEventListener('pointerup', () => { appIconPointer = null; });
appIconCropStage?.addEventListener('pointercancel', () => { appIconPointer = null; });

document.getElementById('closeAppIconCrop')?.addEventListener('click', () => appIconCropDialog.close());
document.getElementById('cancelAppIconCrop')?.addEventListener('click', () => appIconCropDialog.close());
document.getElementById('saveAppIconCrop')?.addEventListener('click', () => {
    if (!appIconImage || !serviceAppIconFile) return;
    appIconCropCanvas.toBlob(blob => {
        if (!blob) return;
        const file = new File([blob], 'ludeno-app-icon.png', { type: 'image/png' });
        const transfer = new DataTransfer();
        transfer.items.add(file);
        serviceAppIconFile.files = transfer.files;
        appIconFileReady = true;
        appIconOriginalPreview = URL.createObjectURL(file);
        serviceAppIconPreview.src = appIconOriginalPreview;
        appIconSaved = true;
        appIconCropDialog.close();
    }, 'image/png');
});

appIconCropDialog?.addEventListener('close', () => {
    if (appIconSaved) return;
    if (serviceAppIconFile.files?.[0] && !appIconFileReady) {
        serviceAppIconFile.value = '';
        serviceAppIconPreview.src = appIconOriginalPreview;
    }
});

identityForm?.addEventListener('submit', event => {
    if (serviceAppIconFile.files?.[0] && !appIconFileReady) {
        event.preventDefault();
        alert('Primero usa el editor para ajustar o recortar el ícono.');
    }
});
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
