<?php
$admin = true;
require_once __DIR__ . '/../includes/auth.php';
require_login();

$id = max(0, (int)($_GET['id'] ?? 0));
$quote = null;
$items = [];
$media = [];
if ($id) {
    $quoteQuery = db()->prepare('SELECT * FROM mixed_quotes WHERE id = ? LIMIT 1');
    $quoteQuery->execute([$id]);
    $quote = $quoteQuery->fetch();
    if (!$quote) { http_response_code(404); exit('Cotización mixta no encontrada.'); }
    $itemQuery = db()->prepare('SELECT * FROM mixed_quote_items WHERE mixed_quote_id = ? ORDER BY sort_order, id');
    $itemQuery->execute([$id]);
    $items = $itemQuery->fetchAll();
    $mediaQuery = db()->prepare('SELECT * FROM mixed_quote_media WHERE mixed_quote_id = ? ORDER BY sort_order, id');
    $mediaQuery->execute([$id]);
    $media = $mediaQuery->fetchAll();
}
if (!$items) $items[] = ['category_id' => '', 'project_id' => '', 'product_name' => '', 'description' => '', 'quantity' => 1, 'unit_price' => ''];
$categories = db()->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
$products = db()->query('SELECT p.id, p.category_id, p.title, p.short_description, p.image_url, p.price, c.name AS category_name FROM projects p LEFT JOIN categories c ON c.id = p.category_id ORDER BY c.name, p.title')->fetchAll();
$productsById = [];
foreach ($products as $product) $productsById[(int)$product['id']] = $product;

function ensure_mixed_quote_image_storage(): void
{
    if (DB_DRIVER !== 'mysql') return;
    db()->exec("CREATE TABLE IF NOT EXISTS project_images (
      id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
      mime VARCHAR(32) NOT NULL, content LONGBLOB NOT NULL,
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function save_mixed_quote_image(array $file, string $existing = ''): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return $existing;
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) throw new RuntimeException('No se pudo subir una imagen de la cotización.');
    if (($file['size'] ?? 0) > 8 * 1024 * 1024) throw new RuntimeException('Cada imagen debe pesar como máximo 8 MB.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) throw new RuntimeException('Usa imágenes JPG, PNG, WEBP o GIF.');
    $dimensions = getimagesize($file['tmp_name']);
    if (!$dimensions || $dimensions[0] < 100 || $dimensions[1] < 100 || $dimensions[0] > 8000 || $dimensions[1] > 8000) throw new RuntimeException('Las imágenes deben medir entre 100 y 8000 px por lado.');
    $imageId = bin2hex(random_bytes(16));
    $bytes = file_get_contents($file['tmp_name']);
    if ($bytes === false) throw new RuntimeException('No se pudo leer una imagen.');
    if (DB_DRIVER === 'pgsql') {
        db()->prepare('INSERT INTO project_images (id,mime,content_base64) VALUES (?,?,?)')->execute([$imageId, $mime, base64_encode($bytes)]);
    } else {
        $statement = db()->prepare('INSERT INTO project_images (id,mime,content) VALUES (?,?,?)');
        $statement->bindValue(1, $imageId, PDO::PARAM_STR);
        $statement->bindValue(2, $mime, PDO::PARAM_STR);
        $statement->bindValue(3, $bytes, PDO::PARAM_LOB);
        $statement->execute();
    }
    return 'image.php?id=' . $imageId;
}

$errorMessage = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    try {
        $clientName = trim((string)($_POST['client_name'] ?? ''));
        $clientPhone = trim((string)($_POST['client_phone'] ?? ''));
        $notes = trim((string)($_POST['notes'] ?? ''));
        if ($clientName === '' || mb_strlen($clientName, 'UTF-8') > 160) throw new RuntimeException('Escribe el nombre del cliente (máximo 160 caracteres).');
        if ($clientPhone === '' || mb_strlen($clientPhone, 'UTF-8') > 40) throw new RuntimeException('Escribe un celular válido (máximo 40 caracteres).');
        if (mb_strlen($notes, 'UTF-8') > 5000) throw new RuntimeException('Las notas admiten hasta 5000 caracteres.');

        $categoryIds = is_array($_POST['item_category'] ?? null) ? $_POST['item_category'] : [];
        $projectIds = is_array($_POST['item_project'] ?? null) ? $_POST['item_project'] : [];
        $quantities = is_array($_POST['item_quantity'] ?? null) ? $_POST['item_quantity'] : [];
        $prices = is_array($_POST['item_price'] ?? null) ? $_POST['item_price'] : [];
        $rowCount = max(count($categoryIds), count($projectIds), count($quantities), count($prices));
        if ($rowCount < 1 || $rowCount > 30) throw new RuntimeException('Agrega entre 1 y 30 productos a la cotización.');

        $validCategories = array_fill_keys(array_map(static fn($category) => (int)$category['id'], $categories), true);
        $cleanItems = [];
        $total = 0.0;
        for ($index = 0; $index < $rowCount; $index++) {
            $categoryId = (int)($categoryIds[$index] ?? 0);
            $productId = (int)($projectIds[$index] ?? 0);
            if (!$categoryId && !$productId) continue;
            if (!isset($validCategories[$categoryId], $productsById[$productId])) throw new RuntimeException('Selecciona una categoría y un producto válidos en cada fila.');
            $product = $productsById[$productId];
            if ((int)$product['category_id'] !== $categoryId) throw new RuntimeException('El producto elegido no pertenece a la categoría seleccionada.');
            $quantity = (float)($quantities[$index] ?? 0);
            $unitPriceRaw = trim((string)($prices[$index] ?? ''));
            if ($quantity <= 0 || $quantity > 100000) throw new RuntimeException('La cantidad debe ser mayor que cero.');
            if ($unitPriceRaw === '' || !is_numeric($unitPriceRaw) || (float)$unitPriceRaw < 0) throw new RuntimeException('Escribe un precio válido para cada producto.');
            $unitPrice = (float)$unitPriceRaw;
            $lineTotal = $quantity * $unitPrice;
            $total += $lineTotal;
            $cleanItems[] = [
                'category_id' => $categoryId, 'project_id' => $productId,
                'product_name' => $product['title'], 'description' => $product['short_description'],
                'quantity' => $quantity, 'unit_price' => $unitPrice, 'sort_order' => count($cleanItems) + 1,
            ];
        }
        if (!$cleanItems) throw new RuntimeException('Añade al menos un producto de catálogo.');

        $mediaKinds = is_array($_POST['mixed_media_kind'] ?? null) ? $_POST['mixed_media_kind'] : [];
        $mediaExisting = is_array($_POST['mixed_media_existing'] ?? null) ? $_POST['mixed_media_existing'] : [];
        $mediaPrices = is_array($_POST['mixed_media_price'] ?? null) ? $_POST['mixed_media_price'] : [];
        $mediaFiles = $_FILES['mixed_media_file'] ?? ['name' => [], 'tmp_name' => [], 'error' => [], 'size' => []];
        $mediaCount = max(count($mediaKinds), count($mediaExisting), count($mediaPrices), count($mediaFiles['name'] ?? []));
        if ($mediaCount > 30) throw new RuntimeException('Puedes agregar hasta 30 imágenes y propuestas por cotización.');

        ensure_mixed_quote_image_storage();
        db()->beginTransaction();
        $cleanMedia = [];
        for ($index = 0; $index < $mediaCount; $index++) {
            $kind = (string)($mediaKinds[$index] ?? 'image');
            if (!in_array($kind, ['image', 'proposal'], true)) throw new RuntimeException('Elige si el archivo es una imagen o una propuesta.');
            $file = [
                'name' => $mediaFiles['name'][$index] ?? '', 'tmp_name' => $mediaFiles['tmp_name'][$index] ?? '',
                'error' => $mediaFiles['error'][$index] ?? UPLOAD_ERR_NO_FILE, 'size' => $mediaFiles['size'][$index] ?? 0,
            ];
            $url = save_mixed_quote_image($file, trim((string)($mediaExisting[$index] ?? '')));
            $rawMediaPrice = trim((string)($mediaPrices[$index] ?? ''));
            if ($kind === 'proposal' && $rawMediaPrice !== '' && (!is_numeric($rawMediaPrice) || (float)$rawMediaPrice < 0)) throw new RuntimeException('El precio de cada propuesta debe ser válido o quedar vacío.');
            if ($url === '') {
                if ($kind === 'proposal' && $rawMediaPrice !== '') throw new RuntimeException('Sube la imagen de la propuesta que tiene precio.');
                continue;
            }
            $cleanMedia[] = ['kind' => $kind, 'url' => $url, 'price' => $kind === 'proposal' && $rawMediaPrice !== '' ? (float)$rawMediaPrice : null];
        }
        if ($id) {
            db()->prepare('UPDATE mixed_quotes SET client_name=?, client_phone=?, notes=?, total=?, updated_at=CURRENT_TIMESTAMP WHERE id=?')
                ->execute([$clientName, $clientPhone, $notes, $total, $id]);
            db()->prepare('DELETE FROM mixed_quote_items WHERE mixed_quote_id=?')->execute([$id]);
            db()->prepare('DELETE FROM mixed_quote_media WHERE mixed_quote_id=?')->execute([$id]);
        } elseif (DB_DRIVER === 'pgsql') {
            $insertQuote = db()->prepare("INSERT INTO mixed_quotes (client_name, client_phone, notes, total) VALUES (?,?,?,?) RETURNING id");
            $insertQuote->execute([$clientName, $clientPhone, $notes, $total]);
            $id = (int)$insertQuote->fetchColumn();
        } else {
            db()->prepare('INSERT INTO mixed_quotes (client_name, client_phone, notes, total) VALUES (?,?,?,?)')
                ->execute([$clientName, $clientPhone, $notes, $total]);
            $id = (int)db()->lastInsertId();
        }
        $insertItem = db()->prepare('INSERT INTO mixed_quote_items (mixed_quote_id, category_id, project_id, product_name, description, quantity, unit_price, sort_order) VALUES (?,?,?,?,?,?,?,?)');
        foreach ($cleanItems as $item) $insertItem->execute([$id, $item['category_id'], $item['project_id'], $item['product_name'], $item['description'], $item['quantity'], $item['unit_price'], $item['sort_order']]);
        $insertMedia = db()->prepare('INSERT INTO mixed_quote_media (mixed_quote_id,kind,image_url,price,sort_order) VALUES (?,?,?,?,?)');
        foreach ($cleanMedia as $index => $attachment) $insertMedia->execute([$id, $attachment['kind'], $attachment['url'], $attachment['price'], $index + 1]);
        db()->commit();
        flash('success', 'Cotización mixta guardada con ' . count($cleanItems) . ' productos.');
        redirect('module.php?seccion=mixed-quotes');
    } catch (Throwable $error) {
        if (db()->inTransaction()) db()->rollBack();
        $errorMessage = $error instanceof RuntimeException && !($error instanceof PDOException) ? $error->getMessage() : 'No se pudo guardar la cotización mixta.';
        error_log($error->getMessage());
    }
}

$productJson = json_encode(array_map(static fn($product) => [
    'id' => (int)$product['id'], 'category_id' => (int)$product['category_id'],
    'title' => $product['title'], 'description' => $product['short_description'], 'price' => (float)$product['price'],
], $products), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
$title = $id ? 'Editar cotización mixta' : 'Nueva cotización mixta';
$base = '../';
$activeAdminMenu = 'mixed-quotes';
include __DIR__ . '/../includes/header.php';
?>
<div class="admin-layout">
    <?php include __DIR__ . '/partials/sidebar.php'; ?>
    <main class="admin-content">
        <a class="back" href="module.php?seccion=mixed-quotes">← Volver a cotizaciones mixtas</a>
        <p class="eyebrow">COTIZACIÓN MIXTA · LÚDENO</p>
        <h1 class="catalog-quote-page-title"><?= $id ? 'Editar cotización mixta' : 'Nueva cotización mixta' ?></h1>
        <?php if ($errorMessage !== ''): ?><div class="notice error"><?= e($errorMessage) ?></div><?php endif; ?>
        <form class="admin-form mixed-quote-form" method="post" enctype="multipart/form-data" id="mixedQuoteForm">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <section class="quote-client-data">
                <h2>Datos del cliente</h2>
                <div>
                    <label>Nombre del cliente *<input name="client_name" maxlength="160" value="<?= e((string)($quote['client_name'] ?? '')) ?>" required placeholder="Nombre y apellido"></label>
                    <label>Celular *<input name="client_phone" maxlength="40" value="<?= e((string)($quote['client_phone'] ?? '')) ?>" required placeholder="Ej.: 70546730"></label>
                </div>
            </section>
            <div class="form-grid">
                <p class="mixed-quote-client-summary">Arma una sola cotización con productos de diferentes categorías.</p>
            </div>
            <section class="mixed-quote-items-section">
                <div class="catalog-proposals-heading"><div><h2>Productos de la cotización</h2><p>Combina productos de las categorías que necesites. El precio sugerido se puede editar.</p></div><button class="button" type="button" id="addMixedQuoteItem">＋ Añadir otro producto</button></div>
                <div class="mixed-quote-items" id="mixedQuoteItems">
                    <?php foreach ($items as $index => $item): ?>
                        <article class="mixed-quote-item">
                            <header><strong class="mixed-quote-item-number">Producto <?= $index + 1 ?></strong><button class="mixed-quote-remove" type="button" aria-label="Quitar producto">Quitar</button></header>
                            <div class="mixed-quote-item-fields">
                                <label>Categoría
                                    <select name="item_category[]" class="mixed-item-category" required>
                                        <option value="">Seleccionar categoría</option>
                                        <?php foreach ($categories as $category): ?><option value="<?= (int)$category['id'] ?>" <?= (int)($item['category_id'] ?? 0) === (int)$category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option><?php endforeach; ?>
                                    </select>
                                </label>
                                <label>Producto
                                    <select name="item_project[]" class="mixed-item-project" required>
                                        <option value="">Selecciona una categoría primero</option>
                                        <?php foreach ($products as $product): if ((int)($item['category_id'] ?? 0) !== (int)$product['category_id']) continue; ?>
                                            <option value="<?= (int)$product['id'] ?>" <?= (int)($item['project_id'] ?? 0) === (int)$product['id'] ? 'selected' : '' ?>><?= e($product['title']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </label>
                                <label>Cantidad<input type="number" name="item_quantity[]" min="0.01" step="0.01" value="<?= e((string)($item['quantity'] ?? 1)) ?>" required></label>
                                <label>Precio unitario (Bs)<span class="catalog-price-input-wrap"><input type="number" name="item_price[]" min="0" step="0.01" value="<?= e((string)($item['unit_price'] ?? '')) ?>" required placeholder="0"><span>Bs</span></span></label>
                            </div>
                            <p class="mixed-quote-line-total">Subtotal: <strong>0 Bs</strong></p>
                        </article>
                    <?php endforeach; ?>
                </div>
                <div class="mixed-quote-total">Total de la cotización <strong id="mixedQuoteTotal">0 Bs</strong></div>
            </section>
            <section class="mixed-quote-media-section">
                <div class="catalog-proposals-heading"><div><h2>Imágenes y propuestas</h2><p>Agrega fotos de referencia o propuestas visuales para esta cotización. Cada propuesta puede tener su precio.</p></div><div><button class="button secondary" type="button" id="addMixedImage">＋ Añadir imagen</button> <button class="button" type="button" id="addMixedProposal">＋ Añadir propuesta</button></div></div>
                <div class="mixed-quote-media-list" id="mixedQuoteMediaList">
                    <?php foreach ($media as $index => $attachment): ?>
                        <?php $mediaSrc = str_starts_with((string)$attachment['image_url'], 'assets/') || str_starts_with((string)$attachment['image_url'], 'image.php?') ? '../' . $attachment['image_url'] : $attachment['image_url']; ?>
                        <article class="mixed-quote-media-row">
                            <header><strong>Archivo <?= $index + 1 ?></strong><button type="button" class="mixed-media-remove">Quitar</button></header>
                            <input type="hidden" name="mixed_media_existing[]" value="<?= e($attachment['image_url']) ?>">
                            <label>Tipo
                                <select name="mixed_media_kind[]" class="mixed-media-kind"><option value="image" <?= $attachment['kind'] === 'image' ? 'selected' : '' ?>>Imagen</option><option value="proposal" <?= $attachment['kind'] === 'proposal' ? 'selected' : '' ?>>Propuesta</option></select>
                            </label>
                            <label>Foto<input type="file" name="mixed_media_file[]" accept="image/jpeg,image/png,image/webp,image/gif"></label>
                            <label class="mixed-media-price" <?= $attachment['kind'] !== 'proposal' ? 'hidden' : '' ?>>Precio de la propuesta (Bs)<span class="catalog-price-input-wrap"><input type="number" name="mixed_media_price[]" min="0" step="0.01" value="<?= e((string)($attachment['price'] ?? '')) ?>" placeholder="Opcional"><span>Bs</span></span></label>
                            <img class="mixed-media-preview" src="<?= e($mediaSrc) ?>" alt="Imagen adjunta <?= $index + 1 ?>">
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
            <label>Notas<textarea name="notes" rows="3" maxlength="5000" placeholder="Detalles adicionales para esta cotización"><?= e((string)($quote['notes'] ?? '')) ?></textarea></label>
            <div class="form-actions"><button type="submit" class="button">Guardar cotización mixta</button><a class="back" href="module.php?seccion=mixed-quotes">Cancelar</a></div>
        </form>
    </main>
</div>
<template id="mixedQuoteItemTemplate">
    <article class="mixed-quote-item">
        <header><strong class="mixed-quote-item-number"></strong><button class="mixed-quote-remove" type="button" aria-label="Quitar producto">Quitar</button></header>
        <div class="mixed-quote-item-fields">
            <label>Categoría<select name="item_category[]" class="mixed-item-category" required><option value="">Seleccionar categoría</option><?php foreach ($categories as $category): ?><option value="<?= (int)$category['id'] ?>"><?= e($category['name']) ?></option><?php endforeach; ?></select></label>
            <label>Producto<select name="item_project[]" class="mixed-item-project" required><option value="">Selecciona una categoría primero</option></select></label>
            <label>Cantidad<input type="number" name="item_quantity[]" min="0.01" step="0.01" value="1" required></label>
            <label>Precio unitario (Bs)<span class="catalog-price-input-wrap"><input type="number" name="item_price[]" min="0" step="0.01" required placeholder="0"><span>Bs</span></span></label>
        </div>
        <p class="mixed-quote-line-total">Subtotal: <strong>0 Bs</strong></p>
    </article>
</template>
<template id="mixedQuoteMediaTemplate">
    <article class="mixed-quote-media-row">
        <header><strong>Archivo</strong><button type="button" class="mixed-media-remove">Quitar</button></header>
        <input type="hidden" name="mixed_media_existing[]" value="">
        <label>Tipo<select name="mixed_media_kind[]" class="mixed-media-kind"><option value="image">Imagen</option><option value="proposal">Propuesta</option></select></label>
        <label>Foto<input type="file" name="mixed_media_file[]" accept="image/jpeg,image/png,image/webp,image/gif"></label>
        <label class="mixed-media-price" hidden>Precio de la propuesta (Bs)<span class="catalog-price-input-wrap"><input type="number" name="mixed_media_price[]" min="0" step="0.01" placeholder="Opcional"><span>Bs</span></span></label>
        <img class="mixed-media-preview" alt="Vista previa" hidden>
    </article>
</template>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const list = document.querySelector('#mixedQuoteItems');
    const template = document.querySelector('#mixedQuoteItemTemplate');
    const addButton = document.querySelector('#addMixedQuoteItem');
    const mediaList = document.querySelector('#mixedQuoteMediaList');
    const mediaTemplate = document.querySelector('#mixedQuoteMediaTemplate');
    const form = document.querySelector('#mixedQuoteForm');
    const products = <?= $productJson ?: '[]' ?>;
    const formatMoney = value => `${Number(value || 0).toLocaleString('es-BO', { maximumFractionDigits: 2 })} Bs`;
    const refreshTotals = () => {
        let total = 0;
        [...list.querySelectorAll('.mixed-quote-item')].forEach((row, index) => {
            row.querySelector('.mixed-quote-item-number').textContent = `Producto ${index + 1}`;
            const subtotal = (Number(row.querySelector('[name="item_quantity[]"]').value) || 0) * (Number(row.querySelector('[name="item_price[]"]').value) || 0);
            total += subtotal;
            row.querySelector('.mixed-quote-line-total strong').textContent = formatMoney(subtotal);
            row.querySelector('.mixed-quote-remove').disabled = list.children.length === 1;
        });
        document.querySelector('#mixedQuoteTotal').textContent = formatMoney(total);
        addButton.disabled = list.children.length >= 30;
    };
    const refreshMedia = () => {
        [...mediaList.querySelectorAll('.mixed-quote-media-row')].forEach((row, index) => {
            row.querySelector('header strong').textContent = `Archivo ${index + 1}`;
            row.querySelector('.mixed-media-price').hidden = row.querySelector('.mixed-media-kind').value !== 'proposal';
        });
    };
    const fillProducts = row => {
        const categoryId = Number(row.querySelector('.mixed-item-category').value);
        const select = row.querySelector('.mixed-item-project');
        const selectedValue = select.value;
        select.replaceChildren(new Option(categoryId ? 'Seleccionar producto' : 'Selecciona una categoría primero', ''));
        products.filter(product => product.category_id === categoryId).forEach(product => select.add(new Option(product.title, String(product.id))));
        if ([...select.options].some(option => option.value === selectedValue)) select.value = selectedValue;
        else select.value = '';
    };
    const applyProductPrice = row => {
        const product = products.find(item => item.id === Number(row.querySelector('.mixed-item-project').value));
        const priceInput = row.querySelector('[name="item_price[]"]');
        if (product) priceInput.value = product.price > 0 ? product.price : '';
        refreshTotals();
    };
    addButton.addEventListener('click', () => {
        if (list.children.length >= 30) return;
        list.append(template.content.cloneNode(true));
        refreshTotals();
    });
    list.addEventListener('click', event => {
        const remove = event.target.closest('.mixed-quote-remove');
        if (remove && list.children.length > 1) { remove.closest('.mixed-quote-item').remove(); refreshTotals(); }
    });
    list.addEventListener('change', event => {
        const row = event.target.closest('.mixed-quote-item');
        if (!row) return;
        if (event.target.matches('.mixed-item-category')) { fillProducts(row); row.querySelector('[name="item_price[]"]').value = ''; }
        if (event.target.matches('.mixed-item-project')) applyProductPrice(row);
        refreshTotals();
    });
    list.addEventListener('input', refreshTotals);
    document.querySelector('#addMixedImage').addEventListener('click', () => { mediaList.append(mediaTemplate.content.cloneNode(true)); refreshMedia(); });
    document.querySelector('#addMixedProposal').addEventListener('click', () => {
        mediaList.append(mediaTemplate.content.cloneNode(true));
        const row = mediaList.lastElementChild;
        row.querySelector('.mixed-media-kind').value = 'proposal';
        refreshMedia();
    });
    mediaList.addEventListener('click', event => {
        const remove = event.target.closest('.mixed-media-remove');
        if (remove) { remove.closest('.mixed-quote-media-row').remove(); refreshMedia(); }
    });
    mediaList.addEventListener('change', event => {
        const row = event.target.closest('.mixed-quote-media-row');
        if (!row) return;
        if (event.target.matches('.mixed-media-kind')) refreshMedia();
        if (event.target.matches('[type="file"]') && event.target.files[0]) {
            const preview = row.querySelector('.mixed-media-preview');
            preview.src = URL.createObjectURL(event.target.files[0]);
            preview.hidden = false;
        }
    });
    list.querySelectorAll('.mixed-quote-item').forEach(row => {
        if (!row.querySelector('.mixed-item-project').value) fillProducts(row);
    });
    form.addEventListener('submit', event => {
        const hasProduct = [...list.querySelectorAll('.mixed-item-project')].some(select => select.value);
        if (!hasProduct) { event.preventDefault(); alert('Añade al menos un producto a la cotización.'); }
    });
    refreshTotals();
    refreshMedia();
});
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
