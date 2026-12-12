<?php
$admin = true;
require_once __DIR__ . '/../includes/auth.php';
require_login();

$modules = [
    'catalog-quotes' => ['title' => 'Cotizaciones de catálogo', 'description' => 'Aquí organizaremos las cotizaciones creadas desde los proyectos del catálogo.'],
    'mixed-quotes' => ['title' => 'Cotizaciones de catálogo mixtas', 'description' => 'Aquí reuniremos las cotizaciones que combinan distintos servicios o propuestas.'],
    'completed-quotes' => ['title' => 'Cotizaciones realizadas', 'description' => 'Aquí podrás consultar las cotizaciones que ya fueron realizadas.'],
    'service-updates' => ['title' => 'Actualización de datos de servicios', 'description' => 'Aquí administraremos la información general de los servicios de Lúdeno.'],
];

$section = $_GET['seccion'] ?? '';
if (!is_string($section) || !isset($modules[$section])) {
    http_response_code(404);
    exit('Sección no encontrada.');
}

$activeAdminMenu = $section;
$catalogGroups = [];
$selectedGroup = null;
$projects = [];
$mixedQuotes = [];
$completedQuotes = [];
if ($section === 'catalog-quotes') {
    $groupSlugs = ['cocinas', 'salas'];
    $categoryQuery = db()->prepare('SELECT id, name, slug FROM categories WHERE slug IN (?, ?)');
    $categoryQuery->execute($groupSlugs);
    $availableCategories = [];
    foreach ($categoryQuery->fetchAll() as $category) {
        $availableCategories[$category['slug']] = $category;
    }
    foreach ($groupSlugs as $slug) {
        if (isset($availableCategories[$slug])) $catalogGroups[] = $availableCategories[$slug];
    }

    $requestedGroup = $_GET['categoria'] ?? '';
    if (is_string($requestedGroup) && $requestedGroup !== '') {
        foreach ($catalogGroups as $group) {
            if ($group['slug'] === $requestedGroup) {
                $selectedGroup = $group;
                break;
            }
        }
        if (!$selectedGroup) {
            http_response_code(404);
            exit('Grupo de catálogo no encontrado.');
        }

        $projectsQuery = db()->prepare('SELECT * FROM projects WHERE category_id = ? ORDER BY created_at DESC');
        $projectsQuery->execute([(int)$selectedGroup['id']]);
        $projects = $projectsQuery->fetchAll();
    }
}
if ($section === 'mixed-quotes') {
    $mixedQuotes = db()->query('SELECT q.*, (SELECT COUNT(*) FROM mixed_quote_items i WHERE i.mixed_quote_id = q.id) AS item_count FROM mixed_quotes q ORDER BY q.updated_at DESC, q.id DESC')->fetchAll();
}
if ($section === 'completed-quotes') {
    $catalogRows = db()->query('SELECT p.id, p.client_name, p.client_phone, p.title, p.price_proposal_one, p.price, p.currency, p.created_at FROM projects p ORDER BY p.created_at DESC')->fetchAll();
    foreach ($catalogRows as $row) {
        $completedQuotes[] = [
            'type' => 'catalog', 'id' => (int)$row['id'], 'client_name' => $row['client_name'], 'client_phone' => $row['client_phone'],
            'services' => [$row['title']], 'price' => $row['price_proposal_one'] ?? $row['price'], 'currency' => $row['currency'] ?: 'Bs',
            'created_at' => $row['created_at'], 'portfolio_url' => '../detail.php?id=' . (int)$row['id'] . '#proposalIntro',
        ];
    }
    $mixedRows = db()->query('SELECT id, client_name, client_phone, total, created_at FROM mixed_quotes ORDER BY created_at DESC, id DESC')->fetchAll();
    $serviceQuery = db()->prepare('SELECT i.product_name, c.name AS category_name FROM mixed_quote_items i LEFT JOIN categories c ON c.id = i.category_id WHERE i.mixed_quote_id = ? ORDER BY i.sort_order, i.id');
    foreach ($mixedRows as $row) {
        $serviceQuery->execute([(int)$row['id']]);
        $services = array_map(static fn($item) => trim(($item['category_name'] ? $item['category_name'] . ': ' : '') . $item['product_name']), $serviceQuery->fetchAll());
        $completedQuotes[] = [
            'type' => 'mixed', 'id' => (int)$row['id'], 'client_name' => $row['client_name'], 'client_phone' => $row['client_phone'],
            'services' => $services, 'price' => $row['total'], 'currency' => 'Bs', 'created_at' => $row['created_at'],
            'portfolio_url' => 'mixed_quote_view.php?id=' . (int)$row['id'],
        ];
    }
    usort($completedQuotes, static fn($left, $right) => strtotime((string)$right['created_at']) <=> strtotime((string)$left['created_at']));
}

$title = $modules[$section]['title'] . ' · Admin';
$base = '../';
include __DIR__ . '/../includes/header.php';
?>
<div class="admin-layout">
    <?php include __DIR__ . '/partials/sidebar.php'; ?>
    <main class="admin-content admin-module-content">
        <p class="eyebrow">MÓDULO DE ADMINISTRACIÓN</p>
        <h1><?= e($modules[$section]['title']) ?></h1>
        <?php if ($section === 'catalog-quotes'): ?>
            <?php if (!$selectedGroup): ?>
                <p class="admin-module-intro">Selecciona el grupo de catálogo que quieres administrar.</p>
                <div class="catalog-quote-groups">
                    <?php foreach ($catalogGroups as $group): ?>
                        <?php
                        $countQuery = db()->prepare('SELECT COUNT(*) FROM projects WHERE category_id = ?');
                        $countQuery->execute([(int)$group['id']]);
                        $projectCount = (int)$countQuery->fetchColumn();
                        ?>
                        <a class="catalog-quote-group" href="module.php?seccion=catalog-quotes&amp;categoria=<?= e($group['slug']) ?>">
                            <span class="catalog-quote-group-icon" aria-hidden="true"><?= $group['slug'] === 'cocinas' ? '⌂' : '▤' ?></span>
                            <span><strong><?= e($group['name']) ?></strong><small><?= $projectCount ?> proyectos</small></span>
                            <span class="catalog-quote-group-arrow" aria-hidden="true">↗</span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="admin-module-list-header">
                    <a class="back" href="module.php?seccion=catalog-quotes">← Volver a grupos</a>
                    <a class="button" href="catalog_quote_form.php?categoria=<?= e($selectedGroup['slug']) ?>">+ Nueva cotización</a>
                </div>
                <div class="admin-module-list-title">
                    <h2><?= e($selectedGroup['name']) ?></h2>
                    <span><?= count($projects) ?> proyectos</span>
                </div>
                <?php if ($projects): ?>
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>Proyecto</th><th>Precios de propuestas</th><th>Acciones</th></tr></thead>
                            <tbody>
                                <?php foreach ($projects as $project): ?>
                                    <tr>
                                        <td class="project-cell">
                                            <img src="<?= e((str_starts_with((string)$project['image_url'], 'assets/') || str_starts_with((string)$project['image_url'], 'image.php?')) ? '../' . $project['image_url'] : $project['image_url']) ?>" alt="<?= e($project['title']) ?>">
                                            <span><?= e($project['title']) ?><small><?= e($project['short_description']) ?><?php if (!empty($project['client_name']) || !empty($project['client_phone'])): ?><br>Cliente: <?= e($project['client_name']) ?> · <?= e($project['client_phone']) ?><?php endif; ?></small></span>
                                        </td>
                                        <td class="quote-price-list">
                                            <?php
                                            $proposalPriceQuery = db()->prepare('SELECT sort_order, price FROM project_proposals WHERE project_id = ? ORDER BY sort_order, id');
                                            $proposalPriceQuery->execute([(int)$project['id']]);
                                            $proposalPrices = $proposalPriceQuery->fetchAll();
                                            if (!$proposalPrices) $proposalPrices = [
                                                ['sort_order' => 1, 'price' => $project['price_proposal_one']],
                                                ['sort_order' => 2, 'price' => $project['price_proposal_two']],
                                            ];
                                            foreach ($proposalPrices as $proposalPrice): ?>
                                                <span>Propuesta <?= sprintf('%02d', (int)$proposalPrice['sort_order']) ?>: <?= $proposalPrice['price'] !== null ? number_format((float)$proposalPrice['price'], 0, ',', '.') . ' ' . e($project['currency']) : 'Sin precio' ?></span>
                                            <?php endforeach; ?>
                                        </td>
                                        <td class="actions">
                                            <a href="catalog_quote_form.php?id=<?= (int)$project['id'] ?>&amp;categoria=<?= e($selectedGroup['slug']) ?>">Editar</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="admin-module-placeholder admin-module-empty">
                        <span class="admin-module-placeholder-icon" aria-hidden="true">✦</span>
                        <h2>Aún no hay proyectos en <?= e(lcfirst($selectedGroup['name'])) ?>.</h2>
                        <p>Crea la primera cotización para este grupo.</p>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        <?php elseif ($section === 'mixed-quotes'): ?>
            <div class="admin-module-list-header">
                <p class="admin-module-intro">Combina productos de diferentes categorías y prepara una sola cotización.</p>
                <a class="button" href="mixed_quote_form.php">＋ Nueva cotización mixta</a>
            </div>
            <?php if ($mixedQuotes): ?>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Cliente</th><th>Productos</th><th>Total</th><th>Última actualización</th><th>Acciones</th></tr></thead>
                        <tbody>
                            <?php foreach ($mixedQuotes as $mixedQuote): ?>
                                <tr>
                                    <td><?= e($mixedQuote['client_name']) ?><small><?= e($mixedQuote['client_phone']) ?></small></td>
                                    <td><?= (int)$mixedQuote['item_count'] ?> productos</td>
                                    <td><?= number_format((float)$mixedQuote['total'], 2, ',', '.') ?> Bs</td>
                                    <td><?= e(date('d/m/Y H:i', strtotime((string)$mixedQuote['updated_at']))) ?></td>
                                    <td class="actions"><a href="mixed_quote_form.php?id=<?= (int)$mixedQuote['id'] ?>">Editar</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <section class="admin-module-placeholder admin-module-empty">
                    <span class="admin-module-placeholder-icon" aria-hidden="true">✦</span>
                    <h2>Aún no hay cotizaciones mixtas.</h2>
                    <p>Crea una y añade productos de distintas categorías en la misma cotización.</p>
                </section>
            <?php endif; ?>
        <?php elseif ($section === 'completed-quotes'): ?>
            <p class="admin-module-intro">Cotizaciones de catálogo y mixtas, ordenadas por fecha de creación.</p>
            <?php if ($completedQuotes): ?>
                <div class="table-wrap">
                    <table class="completed-quotes-table">
                        <thead><tr><th>Nombre</th><th>Celular</th><th>Servicio / productos</th><th>Precio</th><th>Portafolio</th><th>Fecha y hora</th><th>Eliminar</th></tr></thead>
                        <tbody>
                            <?php foreach ($completedQuotes as $completedQuote): ?>
                                <tr>
                                    <td><?= e($completedQuote['client_name'] ?: 'Sin nombre') ?><small><?= $completedQuote['type'] === 'mixed' ? 'Cotización mixta' : 'Cotización de catálogo' ?></small></td>
                                    <td><?= e($completedQuote['client_phone'] ?: '—') ?></td>
                                    <td class="completed-quote-services">
                                        <?php if ($completedQuote['services']): ?><ul><?php foreach ($completedQuote['services'] as $service): ?><li><?= e($service) ?></li><?php endforeach; ?></ul><?php else: ?>—<?php endif; ?>
                                    </td>
                                    <td><?= $completedQuote['price'] !== null ? number_format((float)$completedQuote['price'], 2, ',', '.') . ' ' . e($completedQuote['currency']) : 'Consultar' ?></td>
                                    <td><a class="completed-portfolio-link" href="<?= e($completedQuote['portfolio_url']) ?>" target="_blank" rel="noopener">Ver portafolio ↗</a></td>
                                    <td><?= e(date('d/m/Y H:i', strtotime((string)$completedQuote['created_at']))) ?></td>
                                    <td>
                                        <form class="completed-quote-delete" method="post" action="completed_quote_delete.php" onsubmit="return confirm('¿Eliminar esta cotización y sus detalles?')">
                                            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="type" value="<?= e($completedQuote['type']) ?>">
                                            <input type="hidden" name="id" value="<?= (int)$completedQuote['id'] ?>">
                                            <button type="submit" aria-label="Eliminar cotización">Eliminar</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <section class="admin-module-placeholder admin-module-empty">
                    <span class="admin-module-placeholder-icon" aria-hidden="true">✦</span>
                    <h2>Aún no hay cotizaciones registradas.</h2>
                    <p>Aquí aparecerán las cotizaciones de catálogo y las cotizaciones mixtas.</p>
                </section>
            <?php endif; ?>
        <?php else: ?>
            <section class="admin-module-placeholder" aria-labelledby="modulePlaceholderTitle">
                <span class="admin-module-placeholder-icon" aria-hidden="true">✦</span>
                <p class="eyebrow">ESPACIO CREADO</p>
                <h2 id="modulePlaceholderTitle">Este módulo está listo para organizarse.</h2>
                <p><?= e($modules[$section]['description']) ?></p>
                <span class="admin-module-status">En preparación</span>
            </section>
        <?php endif; ?>
    </main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
