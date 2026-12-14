<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$title = 'Proyectos · Admin';
$base = '../';
$activeAdminMenu = 'projects';
$projects = db()->query('SELECT p.*, c.name category_name FROM projects p LEFT JOIN categories c ON c.id=p.category_id ORDER BY CASE WHEN p.sort_order=0 THEN 99999 ELSE p.sort_order END,p.created_at DESC')->fetchAll();
include __DIR__ . '/../includes/header.php';
?>
<div class="admin-layout">
    <?php include __DIR__ . '/partials/sidebar.php'; ?>
    <section class="admin-content">
        <div class="admin-top">
            <div>
                <p class="eyebrow">PANEL DE CONTROL</p>
                <h1>Hola, <?= e($_SESSION['user']['name']) ?>.</h1>
            </div>
            <a class="button" href="project_form.php">+ Nuevo proyecto</a>
        </div>
        <div class="stats">
            <div><strong><?= count($projects) ?></strong><span>Proyectos publicados</span></div>
            <div><strong><?= count(array_filter($projects, fn($p) => $p['featured'])) ?></strong><span>Destacados</span></div>
        </div>
        <div class="table-wrap" id="projects">
            <table>
                <thead>
                    <tr><th>Proyecto</th><th>Categoría</th><th>Estado</th><th>Acciones</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($projects as $p): ?>
                        <tr>
                            <td class="project-cell">
                                <img src="<?= e((str_starts_with((string)$p['image_url'], 'assets/') || str_starts_with((string)$p['image_url'], 'image.php?')) ? '../' . $p['image_url'] : $p['image_url']) ?>" alt="<?= e($p['title']) ?>">
                                <span><?= e($p['title']) ?><small><?= e($p['short_description']) ?></small></span>
                            </td>
                            <td><?= e($p['category_name'] ?? 'Sin categoría') ?></td>
                            <td><span class="status <?= $p['featured'] ? 'featured' : '' ?>"><?= $p['featured'] ? 'Destacado' : 'Publicado' ?></span></td>
                            <td class="actions">
                                <a href="project_form.php?id=<?= (int)$p['id'] ?>">Editar</a>
                                <form method="post" action="project_delete.php" onsubmit="return confirm('¿Eliminar este proyecto?')">
                                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                    <button>Eliminar</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
