<?php
$admin = true;
require_once __DIR__ . '/../includes/auth.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
$project = [
    'title' => '', 'slug' => '', 'room' => 'Cocina', 'short_description' => '',
    'description' => '', 'image_url' => '', 'proposal_one_url' => '',
    'proposal_two_url' => '', 'technologies' => '', 'price' => '',
    'currency' => 'Bs', 'category_id' => '', 'featured' => 0
];

if ($id) {
    $query = db()->prepare('SELECT * FROM projects WHERE id = ?');
    $query->execute([$id]);
    $project = $query->fetch() ?: $project;
}

function upload_project_image(string $field, string $current = ''): string
{
    if (empty($_FILES[$field]['name'])) {
        return $current;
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

    $uploadDir = __DIR__ . '/../assets/uploads/';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        throw new RuntimeException('No se pudo crear la carpeta de imágenes.');
    }

    $filename = 'proyecto_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($_FILES[$field]['tmp_name'], $uploadDir . $filename)) {
        throw new RuntimeException('No se pudo guardar la imagen.');
    }

    return 'assets/uploads/' . $filename;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    try {
        $image = upload_project_image('image_file', trim($_POST['image_url'] ?? $project['image_url']));
        $proposalOne = upload_project_image('proposal_one_file', trim($_POST['proposal_one_url'] ?? $project['proposal_one_url']));
        $proposalTwo = upload_project_image('proposal_two_file', trim($_POST['proposal_two_url'] ?? $project['proposal_two_url']));

        $data = [
            trim($_POST['title'] ?? ''), trim($_POST['slug'] ?? ''), trim($_POST['room'] ?? 'Cocina'),
            trim($_POST['short_description'] ?? ''), trim($_POST['description'] ?? ''), $image,
            $proposalOne, $proposalTwo, trim($_POST['technologies'] ?? ''),
            (float)($_POST['price'] ?? 0), trim($_POST['currency'] ?? 'Bs'),
            (int)($_POST['category_id'] ?? 0) ?: null, isset($_POST['featured']) ? 1 : 0
        ];

        if (!$data[0] || !$data[1] || !$data[3] || !$data[4] || !$data[5]) {
            throw new RuntimeException('Completa los campos obligatorios y agrega la imagen principal.');
        }

        if ($id) {
            $query = db()->prepare('UPDATE projects SET title=?, slug=?, room=?, short_description=?, description=?, image_url=?, proposal_one_url=?, proposal_two_url=?, technologies=?, price=?, currency=?, category_id=?, featured=? WHERE id=?');
            $query->execute([...$data, $id]);
            flash('success', 'Propuesta actualizada correctamente.');
        } else {
            $query = db()->prepare('INSERT INTO projects (title, slug, room, short_description, description, image_url, proposal_one_url, proposal_two_url, technologies, price, currency, category_id, featured) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)');
            $query->execute($data);
            flash('success', 'Propuesta agregada con éxito.', '../index.php#catalogo', 'Ver catálogo público');
        }
        redirect('index.php');
    } catch (Throwable $error) {
        flash('error', $error->getMessage());
    }
}

$categories = db()->query('SELECT * FROM categories ORDER BY name')->fetchAll();
$title = $id ? 'Editar propuesta' : 'Nueva propuesta';
$base = '../';
include __DIR__ . '/../includes/header.php';
?>
<div class="public-links"><div><strong>Vista para el cliente</strong><span>Comparte solamente el catálogo público, no el panel administrativo.</span></div><a href="../index.php#catalogo" target="_blank">Ver catálogo público ↗</a><?php if ($id): ?><a href="../detail.php?id=<?= $id ?>" target="_blank">Ver esta propuesta ↗</a><?php endif; ?></div>
<div class="admin-layout"><aside><a class="brand" href="../index.php">Lúdeno<span class="dot">.</span></a><p class="eyebrow">ADMINISTRACIÓN</p><a class="side-link active" href="index.php">▦ Propuestas</a><a class="side-link" href="logout.php">↪ Cerrar sesión</a></aside><section class="admin-content"><a class="back" href="index.php">← Volver al catálogo</a><h1><?= $id ? 'Editar propuesta' : 'Nueva propuesta' ?></h1><form class="admin-form" method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><div class="form-grid"><label>Título *<input name="title" value="<?= e($project['title']) ?>" required></label><label>Slug *<input name="slug" value="<?= e($project['slug']) ?>" required></label><label>Ambiente<input name="room" value="<?= e($project['room']) ?>"></label><label>Categoría<select name="category_id"><option value="">Sin categoría</option><?php foreach ($categories as $category): ?><option value="<?= (int)$category['id'] ?>" <?= $project['category_id'] == $category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option><?php endforeach; ?></select></label><label>Precio en Bs<input type="number" step="0.01" name="price" value="<?= e((string)$project['price']) ?>"></label><label>Moneda<input name="currency" value="<?= e($project['currency']) ?>"></label></div><label>Descripción corta *<input name="short_description" value="<?= e($project['short_description']) ?>" required></label><label>Descripción completa *<textarea name="description" rows="4" required><?= e($project['description']) ?></textarea></label><div class="image-upload-grid"><label>Estado actual *<input type="file" name="image_file" accept="image/jpeg,image/png,image/webp,image/gif" <?= !$project['image_url'] ? 'required' : '' ?>><?php if ($project['image_url']): ?><img class="upload-preview" src="<?= e($project['image_url']) ?>" alt="Estado actual"><input type="hidden" name="image_url" value="<?= e($project['image_url']) ?>"><?php endif; ?></label><label>Propuesta 01<input type="file" name="proposal_one_file" accept="image/jpeg,image/png,image/webp,image/gif"><?php if ($project['proposal_one_url']): ?><img class="upload-preview" src="<?= e($project['proposal_one_url']) ?>" alt="Propuesta 01"><input type="hidden" name="proposal_one_url" value="<?= e($project['proposal_one_url']) ?>"><?php endif; ?></label><label>Propuesta 02<input type="file" name="proposal_two_file" accept="image/jpeg,image/png,image/webp,image/gif"><?php if ($project['proposal_two_url']): ?><img class="upload-preview" src="<?= e($project['proposal_two_url']) ?>" alt="Propuesta 02"><input type="hidden" name="proposal_two_url" value="<?= e($project['proposal_two_url']) ?>"><?php endif; ?></label></div><label>Materiales / tecnologías<input name="technologies" value="<?= e($project['technologies']) ?>"></label><label class="check"><input type="checkbox" name="featured" <?= $project['featured'] ? 'checked' : '' ?>> Mostrar como destacado</label><button class="catalog-button" type="submit">GUARDAR PROPUESTA ↗</button></form></section></div><?php include __DIR__ . '/../includes/footer.php'; ?>
