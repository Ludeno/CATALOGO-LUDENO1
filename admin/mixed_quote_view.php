<?php
$admin = true;
require_once __DIR__ . '/../includes/auth.php';
require_login();

$id = max(0, (int)($_GET['id'] ?? 0));
$quoteQuery = db()->prepare('SELECT * FROM mixed_quotes WHERE id = ? LIMIT 1');
$quoteQuery->execute([$id]);
$quote = $quoteQuery->fetch();
if (!$quote) { http_response_code(404); exit('Cotización mixta no encontrada.'); }
$itemQuery = db()->prepare('SELECT i.*, c.name AS category_name FROM mixed_quote_items i LEFT JOIN categories c ON c.id = i.category_id WHERE i.mixed_quote_id = ? ORDER BY i.sort_order, i.id');
$itemQuery->execute([$id]);
$items = $itemQuery->fetchAll();
$mediaQuery = db()->prepare('SELECT * FROM mixed_quote_media WHERE mixed_quote_id = ? ORDER BY sort_order, id');
$mediaQuery->execute([$id]);
$media = $mediaQuery->fetchAll();
$title = 'Portafolio de cotización mixta';
$base = '../';
$activeAdminMenu = 'completed-quotes';
include __DIR__ . '/../includes/header.php';
?>
<div class="admin-layout">
    <?php include __DIR__ . '/partials/sidebar.php'; ?>
    <main class="admin-content mixed-quote-portfolio">
        <a class="back" href="module.php?seccion=completed-quotes">← Volver a cotizaciones realizadas</a>
        <p class="eyebrow">PORTAFOLIO · COTIZACIÓN MIXTA</p>
        <h1 class="catalog-quote-page-title"><?= e($quote['client_name']) ?></h1>
        <section class="quote-client-data"><h2>Datos del cliente</h2><div><p><strong>Nombre:</strong> <?= e($quote['client_name']) ?></p><p><strong>Celular:</strong> <?= e($quote['client_phone'] ?: '—') ?></p></div></section>
        <section class="mixed-quote-items-section">
            <h2>Productos y servicios</h2>
            <div class="table-wrap"><table><thead><tr><th>Categoría</th><th>Producto</th><th>Cantidad</th><th>Precio unitario</th><th>Subtotal</th><th>Portafolio</th></tr></thead><tbody>
                <?php foreach ($items as $item): ?>
                    <tr><td><?= e($item['category_name'] ?: '—') ?></td><td><?= e($item['product_name']) ?><small><?= e($item['description']) ?></small></td><td><?= number_format((float)$item['quantity'], 2, ',', '.') ?></td><td><?= number_format((float)$item['unit_price'], 2, ',', '.') ?> Bs</td><td><?= number_format((float)$item['quantity'] * (float)$item['unit_price'], 2, ',', '.') ?> Bs</td><td><?php if ($item['project_id']): ?><a href="../detail.php?id=<?= (int)$item['project_id'] ?>#proposalIntro" target="_blank" rel="noopener">Ver producto ↗</a><?php else: ?>—<?php endif; ?></td></tr>
                <?php endforeach; ?>
            </tbody></table></div>
            <div class="mixed-quote-total">Total de la cotización <strong><?= number_format((float)$quote['total'], 2, ',', '.') ?> Bs</strong></div>
        </section>
        <?php if ($media): ?>
            <section class="mixed-quote-media-section"><h2>Imágenes y propuestas</h2><div class="mixed-quote-media-list">
                <?php foreach ($media as $attachment): ?>
                    <?php $src = str_starts_with((string)$attachment['image_url'], 'assets/') || str_starts_with((string)$attachment['image_url'], 'image.php?') ? '../' . $attachment['image_url'] : $attachment['image_url']; ?>
                    <article class="mixed-quote-media-row"><strong><?= $attachment['kind'] === 'proposal' ? 'Propuesta' : 'Imagen' ?></strong><img class="mixed-media-preview" src="<?= e($src) ?>" alt="<?= $attachment['kind'] === 'proposal' ? 'Propuesta adjunta' : 'Imagen adjunta' ?>"><?php if ($attachment['kind'] === 'proposal'): ?><span><?= $attachment['price'] !== null ? number_format((float)$attachment['price'], 2, ',', '.') . ' Bs' : 'Consultar' ?></span><?php endif; ?></article>
                <?php endforeach; ?>
            </div></section>
        <?php endif; ?>
        <?php if (trim((string)$quote['notes']) !== ''): ?><section class="mixed-quote-items-section"><h2>Notas</h2><p><?= nl2br(e($quote['notes'])) ?></p></section><?php endif; ?>
    </main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
