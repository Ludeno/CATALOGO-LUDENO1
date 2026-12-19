<?php
$admin = true;
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../includes/mixed_quote_links.php';

function catalog_client_whatsapp_url(string $phone, int $projectId): ?string
{
    $digits = preg_replace('/\D+/', '', trim($phone)) ?? '';
    if (str_starts_with($digits, '00')) $digits = substr($digits, 2);
    if (strlen($digits) === 9 && str_starts_with($digits, '0')) $digits = substr($digits, 1);
    if (strlen($digits) === 8) $digits = '591' . $digits;
    if (strlen($digits) < 10 || strlen($digits) > 15) return null;

    $siteRoot = APP_URL;
    if ($siteRoot === '') {
        $siteRoot = rtrim((string)public_url(''), '/');
        $siteRoot = preg_replace('~/admin$~i', '', $siteRoot) ?? $siteRoot;
    }
    $proposalUrl = rtrim($siteRoot, '/') . '/p/' . $projectId . '#proposalIntro';
    return 'https://wa.me/' . $digits . '?text=' . rawurlencode($proposalUrl);
}

function mixed_quote_public_token(int $quoteId): string
{
    $query = db()->prepare('SELECT public_token FROM mixed_quotes WHERE id = ? LIMIT 1');
    $query->execute([$quoteId]);
    $token = (string)$query->fetchColumn();
    if ($token !== '') return $token;

    $token = rtrim(strtr(base64_encode(random_bytes(12)), '+/', '-_'), '=');
    $save = db()->prepare("UPDATE mixed_quotes SET public_token = ? WHERE id = ? AND (public_token IS NULL OR public_token = '')");
    $save->execute([$token, $quoteId]);
    $query->execute([$quoteId]);
    return (string)$query->fetchColumn();
}

function mixed_client_whatsapp_url(string $phone, int $quoteId): ?string
{
    $digits = preg_replace('/\\D+/', '', trim($phone)) ?? '';
    if (str_starts_with($digits, '00')) $digits = substr($digits, 2);
    if (strlen($digits) === 9 && str_starts_with($digits, '0')) $digits = substr($digits, 1);
    if (strlen($digits) === 8) $digits = '591' . $digits;
    if (strlen($digits) < 10 || strlen($digits) > 15) return null;

    $token = mixed_quote_public_token($quoteId);
    if ($token === '') return null;
    $siteRoot = APP_URL !== '' ? APP_URL : rtrim((string)preg_replace('~/admin$~i', '', public_url('')), '/');
    $shareToken = mixed_quote_share_token($quoteId, $token);
    $proposalUrl = rtrim($siteRoot, '/') . '/q/' . rawurlencode($shareToken);
    return 'https://wa.me/' . $digits . '?text=' . rawurlencode($proposalUrl);
}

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
$catalogItemsByCategory = [];
$selectedGroup = null;
$projects = [];
$mixedQuotes = [];
$completedQuotes = [];
if ($section === 'catalog-quotes') {
    $catalogGroups = db()->query('SELECT id,name,slug FROM categories ORDER BY CASE WHEN display_row=0 THEN 9999 ELSE display_row END, CASE WHEN display_column=0 THEN sort_order ELSE display_column END, sort_order,name')->fetchAll();

    $catalogItems = db()->query("SELECT p.id,p.category_id,p.title,p.currency,
        COALESCE((SELECT proposal.price FROM project_proposals proposal WHERE proposal.project_id=p.id ORDER BY proposal.sort_order,proposal.id LIMIT 1),p.price_proposal_one,p.price) AS first_proposal_price
        FROM projects p WHERE p.category_id IS NOT NULL
        ORDER BY CASE WHEN p.sort_order=0 THEN 99999 ELSE p.sort_order END,p.created_at DESC")->fetchAll();
    foreach ($catalogItems as $catalogItem) {
        $catalogItemsByCategory[(int)$catalogItem['category_id']][] = $catalogItem;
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

        $projectsQuery = db()->prepare('SELECT * FROM projects WHERE category_id = ? ORDER BY CASE WHEN sort_order=0 THEN 99999 ELSE sort_order END,created_at DESC');
        $projectsQuery->execute([(int)$selectedGroup['id']]);
        $projects = $projectsQuery->fetchAll();
    }
}
if ($section === 'mixed-quotes') {
    $mixedQuotes = db()->query('SELECT q.*, (SELECT COUNT(*) FROM mixed_quote_items i WHERE i.mixed_quote_id = q.id) AS item_count FROM mixed_quotes q ORDER BY q.updated_at DESC, q.id DESC')->fetchAll();
}
if ($section === 'completed-quotes') {
    $catalogRows = db()->query("SELECT p.id, p.client_name, p.client_phone, p.title, p.price_proposal_one, p.price, p.currency, p.created_at FROM projects p WHERE (p.client_name IS NOT NULL AND p.client_name <> '') OR (p.client_phone IS NOT NULL AND p.client_phone <> '') ORDER BY p.created_at DESC")->fetchAll();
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
        <?php if ($section === 'catalog-quotes'): ?>
            <?php if (!$selectedGroup): ?>
                <div class="catalog-category-picker-heading"><h1>SELECCIONE UNA CUENTA PARA<br>COTIZACION</h1><a class="button catalog-menu-button" href="index.php">Ir al menú</a></div>
                <div class="catalog-quote-groups">
                    <?php foreach ($catalogGroups as $group): ?>
                        <?php $groupItems = $catalogItemsByCategory[(int)$group['id']] ?? []; ?>
                        <details class="catalog-quote-category">
                            <summary class="catalog-quote-group">
                                <span><?= e(mb_strtoupper($group['name'], 'UTF-8')) ?></span>
                                <span class="catalog-quote-group-chevron" aria-hidden="true">⌄</span>
                            </summary>
                            <div class="catalog-quote-subaccounts">
                                <?php if ($groupItems): ?>
                                    <?php foreach ($groupItems as $catalogItem): ?>
                                        <a class="catalog-quote-subaccount" href="catalog_quote_form.php?categoria=<?= e($group['slug']) ?>">
                                            <span><?= e($catalogItem['title']) ?></span>
                                            <strong><?= $catalogItem['first_proposal_price'] !== null ? 'Bs. ' . number_format((float)$catalogItem['first_proposal_price'], 2, ',', '.') : 'Consultar' ?></strong>
                                        </a>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p class="catalog-quote-empty-category">Todavía no hay muebles en esta categoría.</p>
                                <?php endif; ?>
                            </div>
                        </details>
                    <?php endforeach; ?>
                </div>
                <?php if (!$catalogGroups): ?><div class="admin-module-placeholder admin-module-empty"><h2>Aún no tienes categorías de catálogo.</h2><p>Agrega tus categorías desde Actualización de datos de servicios para que aparezcan aquí.</p></div><?php endif; ?>
            <?php else: ?>
                <p class="eyebrow">MÓDULO DE ADMINISTRACIÓN</p>
                <h1><?= e($modules[$section]['title']) ?></h1>
                <div class="admin-module-list-header">
                    <a class="back" href="module.php?seccion=catalog-quotes">← Volver a categorías</a>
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
                                    <?php $clientWhatsappUrl = catalog_client_whatsapp_url((string)($project['client_phone'] ?? ''), (int)$project['id']); ?>
                                    <tr>
                                        <td class="project-cell">
                                            <?php $projectCardImage = (string)($project['image_url'] ?: $project['proposal_one_url']); ?>
                                            <a href="catalog_quote_form.php?id=<?= (int)$project['id'] ?>&amp;categoria=<?= e($selectedGroup['slug']) ?>"><?php if ($projectCardImage !== ''): ?><img src="<?= e((str_starts_with($projectCardImage, 'assets/') || str_starts_with($projectCardImage, 'image.php?')) ? '../' . $projectCardImage : $projectCardImage) ?>" alt="Editar <?= e($project['title']) ?>"><?php else: ?><span class="project-empty-thumbnail" aria-hidden="true"></span><?php endif; ?></a>
                                            <span><a class="catalog-project-edit-link" href="catalog_quote_form.php?id=<?= (int)$project['id'] ?>&amp;categoria=<?= e($selectedGroup['slug']) ?>"><?= e($project['title']) ?></a><small><?= e($project['short_description']) ?><?php if (!empty($project['client_name']) || !empty($project['client_phone'])): ?><br>Cliente: <?= e($project['client_name']) ?> · <?= e($project['client_phone']) ?><?php endif; ?></small></span>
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
                                        <td class="catalog-client-action">
                                            <?php if ($clientWhatsappUrl): ?><a class="button catalog-send-client-button" href="<?= e($clientWhatsappUrl) ?>" target="_blank" rel="noopener noreferrer">Enviar al cliente</a><?php else: ?><button class="button catalog-send-client-button" type="button" disabled title="Edita la cotización y agrega un celular válido.">Enviar al cliente</button><small>Agrega el celular del cliente para enviar.</small><?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="admin-module-placeholder admin-module-empty">
                        <span class="admin-module-placeholder-icon" aria-hidden="true">âœ¦</span>
                        <h2>Aún no hay proyectos en <?= e(lcfirst($selectedGroup['name'])) ?>.</h2>
                        <p>Crea la primera cotización para este grupo.</p>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        <?php elseif ($section === 'mixed-quotes'): ?>
            <p class="eyebrow">MÓDULO DE ADMINISTRACIÓN</p>
            <h1><?= e($modules[$section]['title']) ?></h1>
            <div class="admin-module-list-header">
                <p class="admin-module-intro">Combina productos de diferentes categorías y prepara una sola cotización.</p>
                <a class="button" href="mixed_quote_form.php">+ Nueva cotización mixta</a>
            </div>
            <?php if ($mixedQuotes): ?>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Cliente</th><th>Productos</th><th>Total</th><th>Última actualización</th><th>Acciones</th></tr></thead>
                        <tbody>
                            <?php foreach ($mixedQuotes as $mixedQuote): ?>
                                <?php $mixedWhatsappUrl = mixed_client_whatsapp_url((string)($mixedQuote['client_phone'] ?? ''), (int)$mixedQuote['id']); ?>
                                <tr>
                                    <td><?= e($mixedQuote['client_name']) ?><small><?= e($mixedQuote['client_phone']) ?></small></td>
                                    <td><?= (int)$mixedQuote['item_count'] ?> productos</td>
                                    <td><?= number_format((float)$mixedQuote['total'], 2, ',', '.') ?> Bs</td>
                                    <td><?= e(date('d/m/Y H:i', strtotime((string)$mixedQuote['updated_at']))) ?></td>
                                    <td class="actions mixed-quote-admin-actions"><a href="mixed_quote_form.php?id=<?= (int)$mixedQuote['id'] ?>">Editar</a><?php if ($mixedWhatsappUrl): ?><a class="button catalog-send-client-button" href="<?= e($mixedWhatsappUrl) ?>" target="_blank" rel="noopener noreferrer">Enviar al cliente</a><?php else: ?><button class="button catalog-send-client-button" type="button" disabled title="Edita la cotización y agrega un celular válido.">Enviar al cliente</button><?php endif; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <section class="admin-module-placeholder admin-module-empty">
                    <span class="admin-module-placeholder-icon" aria-hidden="true">âœ¦</span>
                    <h2>Aún no hay cotizaciones mixtas.</h2>
                    <p>Crea una y añade productos de distintas categorías en la misma cotización.</p>
                </section>
            <?php endif; ?>
        <?php elseif ($section === 'completed-quotes'): ?>
            <p class="eyebrow">MÓDULO DE ADMINISTRACIÓN</p>
            <h1><?= e($modules[$section]['title']) ?></h1>
            <p class="admin-module-intro">Cotizaciones de catálogo y mixtas, ordenadas por fecha de creación.</p>
            <?php if ($completedQuotes): ?>
                <div class="table-wrap">
                    <table class="completed-quotes-table">
                        <thead><tr><th>Nombre</th><th>Celular</th><th>Servicio / productos</th><th>Precio</th><th>Portafolio</th><th>Fecha y hora</th><th>Acción</th></tr></thead>
                        <tbody>
                            <?php foreach ($completedQuotes as $completedQuote): ?>
                                <tr>
                                    <td><?= e($completedQuote['client_name'] ?: 'Sin nombre') ?><small><?= $completedQuote['type'] === 'mixed' ? 'Cotización mixta' : 'Cotización de catálogo' ?></small></td>
                                    <td><?= e($completedQuote['client_phone'] ?: 'â€”') ?></td>
                                    <td class="completed-quote-services">
                                        <?php if ($completedQuote['services']): ?><ul><?php foreach ($completedQuote['services'] as $service): ?><li><?= e($service) ?></li><?php endforeach; ?></ul><?php else: ?>â€”<?php endif; ?>
                                    </td>
                                    <td><?= $completedQuote['price'] !== null ? number_format((float)$completedQuote['price'], 2, ',', '.') . ' ' . e($completedQuote['currency']) : 'Consultar' ?></td>
                                    <td><a class="completed-portfolio-link" href="<?= e($completedQuote['portfolio_url']) ?>" target="_blank" rel="noopener">Ver portafolio ↗</a></td>
                                    <td><?= e(date('d/m/Y H:i', strtotime((string)$completedQuote['created_at']))) ?></td>
                                    <td>
                                        <form method="post" action="completed_quote_delete.php" onsubmit="return confirm('¿Eliminar los datos de este cliente y quitar su cotización de esta lista?')">
                                            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="type" value="<?= e($completedQuote['type']) ?>">
                                            <input type="hidden" name="id" value="<?= (int)$completedQuote['id'] ?>">
                                            <button class="button secondary completed-quote-delete" type="submit">Eliminar</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <section class="admin-module-placeholder admin-module-empty">
                    <span class="admin-module-placeholder-icon" aria-hidden="true">âœ¦</span>
                    <h2>Aún no hay cotizaciones registradas.</h2>
                    <p>Aquí aparecerán las cotizaciones de catálogo y las cotizaciones mixtas.</p>
                </section>
            <?php endif; ?>
        <?php else: ?>
            <p class="eyebrow">MÓDULO DE ADMINISTRACIÓN</p>
            <h1><?= e($modules[$section]['title']) ?></h1>
            <section class="admin-module-placeholder" aria-labelledby="modulePlaceholderTitle">
                <span class="admin-module-placeholder-icon" aria-hidden="true">âœ¦</span>
                <p class="eyebrow">ESPACIO CREADO</p>
                <h2 id="modulePlaceholderTitle">Este módulo está listo para organizarse.</h2>
                <p><?= e($modules[$section]['description']) ?></p>
                <span class="admin-module-status">En preparación</span>
            </section>
        <?php endif; ?>
    </main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
