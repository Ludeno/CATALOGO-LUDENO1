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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    try {
        $action = (string)($_POST['action'] ?? '');
        if ($action === 'save_identity') {
            $palettes = ludeno_color_palettes();
            $palette = (string)($_POST['color_palette'] ?? 'ludeno');
            if (!isset($palettes[$palette])) throw new RuntimeException('Selecciona una gama de colores disponible.');
            $logo = ludeno_site_settings()['logo_image'];
            if (($_FILES['logo_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                ensure_service_logo_storage();
                $logo = save_service_logo($_FILES['logo_file']);
            }
            save_service_setting('color_palette', $palette);
            save_service_setting('logo_image', $logo);
            flash('success', 'La imagen del logo y la gama de colores se actualizaron.');
        } elseif ($action === 'add_category') {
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
            db()->prepare('INSERT INTO categories (name,slug) VALUES (?,?)')->execute([$name, $slug]);
            flash('success', 'Categoría agregada. Ya aparece en el catálogo y en cotizaciones mixtas.');
        } elseif ($action === 'delete_category') {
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
    redirect('service_settings.php');
}

$settings = ludeno_site_settings();
$palettes = ludeno_color_palettes();
$categories = db()->query('SELECT c.id,c.name,c.slug,(SELECT COUNT(*) FROM projects p WHERE p.category_id=c.id) AS project_count FROM categories c ORDER BY c.name')->fetchAll();
$logoSrc = str_starts_with((string)$settings['logo_image'], 'image.php?') || str_starts_with((string)$settings['logo_image'], 'assets/') ? '../' . $settings['logo_image'] : $settings['logo_image'];
$title = 'Actualización de datos de servicios';
$base = '../';
$activeAdminMenu = 'service-updates';
include __DIR__ . '/../includes/header.php';
?>
<div class="admin-layout">
    <?php include __DIR__ . '/partials/sidebar.php'; ?>
    <main class="admin-content service-settings-page">
        <a class="back" href="module.php?seccion=service-updates">← Módulo de servicios</a>
        <p class="eyebrow">IDENTIDAD Y CATÁLOGO · LÚDENO</p>
        <h1 class="catalog-quote-page-title">Actualización de datos de servicios</h1>
        <section class="service-settings-card">
            <h2>Logo y gama de colores</h2>
            <p>La gama elegida se aplica en todo el sitio. Lúdeno es la opción predeterminada.</p>
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save_identity">
                <div class="service-logo-editor"><div><label>Nuevo logo<input type="file" name="logo_file" accept="image/jpeg,image/png,image/webp,image/gif"></label><small>JPG, PNG, WEBP o GIF · máximo 8 MB</small></div><div class="service-logo-preview"><span>Logo actual</span><img src="<?= e($logoSrc) ?>" alt="Logo actual de Lúdeno"></div></div>
                <fieldset class="palette-picker"><legend>Elegir gama de colores</legend><div class="palette-grid">
                    <?php foreach ($palettes as $key => $palette): ?>
                        <label class="palette-option<?= $settings['color_palette'] === $key ? ' selected' : '' ?>">
                            <input type="radio" name="color_palette" value="<?= e($key) ?>" <?= $settings['color_palette'] === $key ? 'checked' : '' ?>>
                            <span class="palette-option-name"><?= e($palette['name']) ?><?= $key === 'ludeno' ? ' · Predeterminada' : '' ?></span>
                            <span class="palette-swatches"><?php foreach ($palette['colors'] as $color): ?><i style="background-color:<?= e($color) ?>"></i><?php endforeach; ?></span>
                        </label>
                    <?php endforeach; ?>
                </div></fieldset>
                <button class="button" type="submit">Guardar identidad</button>
            </form>
        </section>
        <section class="service-settings-card">
            <h2>Categorías del catálogo</h2>
            <p>Las categorías nuevas estarán disponibles en el catálogo y al preparar cotizaciones mixtas.</p>
            <form class="service-category-add" method="post">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="add_category">
                <label>Nueva categoría<input name="category_name" maxlength="80" required placeholder="Ej.: Dormitorios"></label>
                <button class="button" type="submit">＋ Añadir categoría</button>
            </form>
            <?php if ($categories): ?><div class="table-wrap"><table><thead><tr><th>Categoría</th><th>Proyectos asociados</th><th>Acción</th></tr></thead><tbody>
                <?php foreach ($categories as $category): ?><tr><td><?= e($category['name']) ?><small><?= e($category['slug']) ?></small></td><td><?= (int)$category['project_count'] ?></td><td><form method="post" onsubmit="return confirm('¿Eliminar <?= e($category['name']) ?>? Los proyectos se conservarán, pero quedarán sin categoría.')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete_category"><input type="hidden" name="category_id" value="<?= (int)$category['id'] ?>"><button class="service-category-delete" type="submit">Eliminar</button></form></td></tr><?php endforeach; ?>
            </tbody></table></div><?php endif; ?>
        </section>
    </main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
