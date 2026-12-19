<?php
$admin = true;
require_once __DIR__ . '/../includes/auth.php';
require_login();

$id = max(0, (int)($_GET['id'] ?? 0));
$quote = null;
$items = [];
$categories = db()->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
if ($id) {
    $q = db()->prepare('SELECT * FROM mixed_quotes WHERE id = ? LIMIT 1');
    $q->execute([$id]);
    $quote = $q->fetch();
    if (!$quote) { http_response_code(404); exit('Cotización mixta no encontrada.'); }
    $q = db()->prepare('SELECT i.*, c.name AS category_name, p.image_url AS legacy_cover FROM mixed_quote_items i LEFT JOIN categories c ON c.id=i.category_id LEFT JOIN projects p ON p.id=i.project_id WHERE i.mixed_quote_id=? ORDER BY i.sort_order,i.id');
    $q->execute([$id]);
    $items = $q->fetchAll();
    foreach ($items as &$item) {
        $p = db()->prepare('SELECT image_url, price FROM mixed_quote_item_proposals WHERE mixed_quote_item_id=? ORDER BY sort_order,id');
        $p->execute([(int)$item['id']]);
        $item['proposals'] = $p->fetchAll();
        if (!$item['proposals'] && !empty($item['project_id'])) {
            $p = db()->prepare('SELECT image_url,price FROM project_proposals WHERE project_id=? ORDER BY sort_order,id');
            $p->execute([(int)$item['project_id']]);
            $item['proposals'] = $p->fetchAll();
        }
        if (!$item['proposals'] && !empty($item['legacy_cover'])) $item['proposals'] = [['image_url'=>$item['legacy_cover'],'price'=>$item['unit_price']]];
        $item['cover_image_url'] = $item['cover_image_url'] ?: ($item['legacy_cover'] ?? '');
    }
    unset($item);
}
if (!$items) $items[] = ['category_id'=>'','product_name'=>'','description'=>'','quote_reference'=>'','cover_image_url'=>'','proposals'=>[['image_url'=>'','price'=>''],['image_url'=>'','price'=>'']]];

function ensure_mixed_quote_image_storage(): void
{
    if (DB_DRIVER === 'pgsql') {
        db()->exec("CREATE TABLE IF NOT EXISTS project_images (id CHAR(32) PRIMARY KEY,mime VARCHAR(32) NOT NULL,content_base64 TEXT NOT NULL,created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP)");
    } elseif (DB_DRIVER === 'mysql') {
        db()->exec("CREATE TABLE IF NOT EXISTS project_images (id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,mime VARCHAR(32) NOT NULL,content LONGBLOB NOT NULL,created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
}
function mixed_quote_save_image(array $file, string $existing = ''): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return $existing;
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) throw new RuntimeException('No se pudo subir una imagen.');
    if (($file['size'] ?? 0) > 8 * 1024 * 1024) throw new RuntimeException('Cada imagen debe pesar como máximo 8 MB.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!in_array($mime, ['image/jpeg','image/png','image/webp','image/gif'], true)) throw new RuntimeException('Usa imágenes JPG, PNG, WEBP o GIF.');
    $dims = getimagesize($file['tmp_name']);
    if (!$dims || $dims[0] < 100 || $dims[1] < 100 || $dims[0] > 8000 || $dims[1] > 8000) throw new RuntimeException('Las imágenes deben medir entre 100 y 8000 px por lado.');
    $imageId = bin2hex(random_bytes(16));
    $bytes = file_get_contents($file['tmp_name']);
    if ($bytes === false) throw new RuntimeException('No se pudo leer una imagen.');
    if (DB_DRIVER === 'pgsql') db()->prepare('INSERT INTO project_images (id,mime,content_base64) VALUES (?,?,?)')->execute([$imageId,$mime,base64_encode($bytes)]);
    else { $s=db()->prepare('INSERT INTO project_images (id,mime,content) VALUES (?,?,?)'); $s->bindValue(1,$imageId); $s->bindValue(2,$mime); $s->bindValue(3,$bytes,PDO::PARAM_LOB); $s->execute(); }
    return 'image.php?id='.$imageId;
}
function mixed_quote_nested_file(string $key, int $row, ?int $proposal = null): array
{
    $f = $_FILES[$key] ?? null;
    if (!$f) return ['error'=>UPLOAD_ERR_NO_FILE];
    $path = $proposal === null ? [$row] : [$row,$proposal];
    $out=[];
    foreach (['name','tmp_name','error','size'] as $part) { $value=$f[$part] ?? null; foreach ($path as $index) $value=is_array($value)?($value[$index] ?? null):null; $out[$part]=$value; }
    return $out;
}

$errorMessage = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    try {
        $clientName=trim((string)($_POST['client_name']??'')); $clientPhone=trim((string)($_POST['client_phone']??'')); $notes=trim((string)($_POST['notes']??''));
        if ($clientName==='' || mb_strlen($clientName,'UTF-8')>160) throw new RuntimeException('Escribe el nombre del cliente (máximo 160 caracteres).');
        if ($clientPhone==='' || mb_strlen($clientPhone,'UTF-8')>40) throw new RuntimeException('Escribe un celular válido (máximo 40 caracteres).');
        if (mb_strlen($notes,'UTF-8')>5000) throw new RuntimeException('Las notas admiten hasta 5000 caracteres.');
        $titles=$_POST['item_title']??[]; if (!is_array($titles) || count($titles)<1 || count($titles)>20) throw new RuntimeException('Agrega entre 1 y 20 servicios.');
        $validCats=array_fill_keys(array_map(static fn($c)=>(int)$c['id'],$categories),true); $clean=[]; $total=0.0;
        ensure_mixed_quote_image_storage(); db()->beginTransaction();
        foreach ($titles as $i=>$rawTitle) {
            $title=mb_strtoupper(trim((string)$rawTitle), 'UTF-8'); $cat=(int)($_POST['item_category'][$i]??0); $desc=trim((string)($_POST['item_description'][$i]??'')); $ref=trim((string)($_POST['item_reference'][$i]??''));
            if (!isset($validCats[$cat])) throw new RuntimeException('Selecciona una categoría válida en cada servicio.');
            if ($title==='' || mb_strlen($title,'UTF-8')>150) throw new RuntimeException('Cada servicio necesita un nombre de proyecto (máximo 150 caracteres).');
            if ($desc==='' || mb_strlen($desc,'UTF-8')>255) throw new RuntimeException('Completa la descripción breve de cada servicio (máximo 255 caracteres).');
            if (mb_strlen($ref,'UTF-8')>160) throw new RuntimeException('La referencia admite hasta 160 caracteres.');
            $coverFile = mixed_quote_nested_file('service_cover_file', $i);
            $coverExisting = trim((string)($_POST['service_cover_existing'][$i] ?? ''));
            $cover = mixed_quote_save_image($coverFile, !empty($_POST['service_cover_remove'][$i]) ? '' : $coverExisting);
            $prices=$_POST['service_proposal_price'][$i]??[]; $existing=$_POST['service_proposal_existing'][$i]??[];
            if (!is_array($prices) || count($prices)<2 || count($prices)>12) throw new RuntimeException('Cada servicio necesita entre 2 y 12 propuestas.');
            $proposals=[];
            foreach ($prices as $j=>$rawPrice) {
                $price=trim((string)$rawPrice); if ($price!=='' && (!is_numeric($price)||(float)$price<0)) throw new RuntimeException('Revisa los precios de las propuestas.');
                $url=mixed_quote_save_image(mixed_quote_nested_file('service_proposal_file',$i,$j),trim((string)($existing[$j]??'')));
                if ($url==='') { if ($price!=='') throw new RuntimeException('Sube la imagen de cada propuesta que tenga precio.'); continue; }
                $proposals[]=['url'=>$url,'price'=>$price===''?null:(float)$price];
            }
            if (count($proposals)<2) throw new RuntimeException('Cada servicio debe tener al menos dos propuestas con imagen.');
            $firstPrice=(float)($proposals[0]['price']??0); $total+=$firstPrice;
            $clean[]=['category_id'=>$cat,'title'=>$title,'description'=>$desc,'reference'=>$ref,'cover'=>$cover,'proposals'=>$proposals,'price'=>$firstPrice];
        }
        if ($id) {
            db()->prepare('UPDATE mixed_quotes SET client_name=?,client_phone=?,notes=?,total=?,updated_at=CURRENT_TIMESTAMP WHERE id=?')->execute([$clientName,$clientPhone,$notes,$total,$id]);
            db()->prepare('DELETE FROM mixed_quote_items WHERE mixed_quote_id=?')->execute([$id]);
        } elseif (DB_DRIVER==='pgsql') {
            $s=db()->prepare('INSERT INTO mixed_quotes (client_name,client_phone,notes,total) VALUES (?,?,?,?) RETURNING id'); $s->execute([$clientName,$clientPhone,$notes,$total]); $id=(int)$s->fetchColumn();
        } else { db()->prepare('INSERT INTO mixed_quotes (client_name,client_phone,notes,total) VALUES (?,?,?,?)')->execute([$clientName,$clientPhone,$notes,$total]); $id=(int)db()->lastInsertId(); }
        $ins=db()->prepare('INSERT INTO mixed_quote_items (mixed_quote_id,category_id,project_id,product_name,description,quote_reference,cover_image_url,quantity,unit_price,sort_order) VALUES (?,?,NULL,?,?,?,?,1,?,?)');
        foreach ($clean as $n=>$service) {
            if (DB_DRIVER==='pgsql') { $s=db()->prepare('INSERT INTO mixed_quote_items (mixed_quote_id,category_id,project_id,product_name,description,quote_reference,cover_image_url,quantity,unit_price,sort_order) VALUES (?,?,NULL,?,?,?,?,1,?,?) RETURNING id'); $s->execute([$id,$service['category_id'],$service['title'],$service['description'],$service['reference'],$service['cover'],$service['price'],$n+1]); $itemId=(int)$s->fetchColumn(); }
            else { $ins->execute([$id,$service['category_id'],$service['title'],$service['description'],$service['reference'],$service['cover'],$service['price'],$n+1]); $itemId=(int)db()->lastInsertId(); }
            $pi=db()->prepare('INSERT INTO mixed_quote_item_proposals (mixed_quote_item_id,image_url,price,sort_order) VALUES (?,?,?,?)');
            foreach ($service['proposals'] as $j=>$proposal) $pi->execute([$itemId,$proposal['url'],$proposal['price'],$j+1]);
        }
        db()->commit(); flash('success','Cotización mixta guardada con '.count($clean).' servicios.'); redirect('module.php?seccion=mixed-quotes');
    } catch (Throwable $error) { if (db()->inTransaction()) db()->rollBack(); $errorMessage=$error instanceof RuntimeException && !($error instanceof PDOException)?$error->getMessage():'No se pudo guardar la cotización mixta. Aplica la migración de propuestas mixtas.'; error_log($error->getMessage()); }
}

function mixed_quote_src(string $url): string { return $url!=='' && (str_starts_with($url,'assets/')||str_starts_with($url,'image.php?')) ? '../'.$url : $url; }
$title=$id?'Editar cotización mixta':'Nueva cotización mixta'; $base='../'; $activeAdminMenu='mixed-quotes'; include __DIR__.'/../includes/header.php';
?>
<div class="admin-layout"><?php include __DIR__.'/partials/sidebar.php'; ?><main class="admin-content">
    <a class="back" href="module.php?seccion=mixed-quotes">← Volver a cotizaciones mixtas</a><p class="eyebrow">COTIZACIÓN MIXTA · LÚDEÑO</p><h1 class="catalog-quote-page-title"><?= $id?'Editar cotización mixta':'Nueva cotización mixta' ?></h1>
    <?php if($errorMessage!==''): ?><div class="notice error"><?=e($errorMessage)?></div><?php endif; ?>
    <form class="admin-form mixed-quote-form" method="post" enctype="multipart/form-data" id="mixedQuoteForm"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
        <section class="quote-client-data"><h2>Datos del cliente</h2><div><label>Nombre del cliente *<input name="client_name" maxlength="160" value="<?=e((string)($quote['client_name']??''))?>" required></label><label>Celular *<input name="client_phone" maxlength="40" value="<?=e((string)($quote['client_phone']??''))?>" required></label></div></section>
        <section class="mixed-quote-items-section"><div class="catalog-proposals-heading"><div><h2>Servicios de la cotización</h2><p>Agrega cada mueble por separado, con sus imágenes y precios.</p></div><button class="button" type="button" id="addMixedQuoteItem">＋ Agregar otra cotizacion</button></div>
            <div class="mixed-quote-items" id="mixedQuoteItems">
            <?php foreach($items as $index=>$item): $proposals=$item['proposals']??[]; while(count($proposals)<2)$proposals[]=['image_url'=>'','price'=>'']; ?>
                <article class="mixed-quote-item mixed-service-card"><header><strong class="mixed-quote-item-number">Servicio <?= $index+1 ?></strong><button class="mixed-quote-remove" type="button">Quitar servicio</button></header>
                    <div class="mixed-service-fields"><label>Categoría *<select name="item_category[]" required><option value="">Seleccionar</option><?php foreach($categories as $category): ?><option value="<?=(int)$category['id']?>" <?=(int)($item['category_id']??0)===(int)$category['id']?'selected':''?>><?=e($category['name'])?></option><?php endforeach; ?></select></label><label>Nombre del proyecto *<input name="item_title[]" maxlength="150" value="<?=e((string)($item['product_name']??''))?>" required></label><label>Descripción breve *<input name="item_description[]" maxlength="255" value="<?=e((string)($item['description']??''))?>" required></label><label>Referencia corta<input name="item_reference[]" maxlength="160" value="<?=e((string)($item['quote_reference']??''))?>"></label></div>
                    <?php if(!empty($item['cover_image_url'])): ?><label class="mixed-remove-cover-control"><input type="checkbox" name="service_cover_remove[<?=$index?>]" value="1"> Quitar foto de estado actual</label><?php endif; ?><label class="mixed-service-cover">Estado actual (opcional)<input type="file" name="service_cover_file[<?=$index?>]" accept="image/jpeg,image/png,image/webp,image/gif"><input type="hidden" name="service_cover_existing[]" value="<?=e((string)($item['cover_image_url']??''))?>"><small class="mixed-cover-status" data-cover-status <?=empty($item['cover_image_url'])?'hidden':''?>>Foto guardada; el cliente la verá antes de las propuestas.</small><?php if(!empty($item['cover_image_url'])):?><img src="<?=e(mixed_quote_src((string)$item['cover_image_url']))?>" alt="Foto guardada del estado actual"><?php else:?><img alt="Vista previa" hidden><?php endif;?><button class="catalog-image-adjust mixed-image-adjust" type="button" data-mixed-adjust <?=empty($item['cover_image_url'])?'hidden':''?>>Ajustar tamaño de imagen</button><small>Opcional; sin foto se mostrará primero Propuesta 01. Recomendada: 1600 × 1200 px</small></label>
                    <div class="mixed-service-proposals-heading"><h3>Propuestas e imágenes</h3><button type="button" class="button secondary mixed-add-proposal">＋ Agregar propuesta</button></div><div class="mixed-service-proposals">
                    <?php foreach($proposals as $j=>$proposal): ?><article class="mixed-service-proposal"><header><strong>Propuesta <?=sprintf('%02d',$j+1)?></strong><button type="button" class="mixed-remove-proposal">Quitar</button></header><input type="hidden" name="service_proposal_existing[<?=$index?>][]" value="<?=e((string)$proposal['image_url'])?>"><label>Imagen *<input type="file" name="service_proposal_file[<?=$index?>][<?=$j?>]" accept="image/jpeg,image/png,image/webp,image/gif" <?=empty($proposal['image_url'])?'required':''?>></label><?php if(!empty($proposal['image_url'])):?><img class="mixed-proposal-preview" src="<?=e(mixed_quote_src((string)$proposal['image_url']))?>" alt="Propuesta actual"><?php else:?><img class="mixed-proposal-preview" alt="Vista previa" hidden><?php endif;?><button class="catalog-image-adjust mixed-image-adjust" type="button" data-mixed-adjust <?=empty($proposal['image_url'])?'hidden':''?>>Ajustar tamaño de imagen</button><label>Precio (Bs)<span class="catalog-price-input-wrap"><input type="number" name="service_proposal_price[<?=$index?>][]" min="0" step="0.01" value="<?=e((string)($proposal['price']??''))?>" placeholder="Ej.: 2450"><span>Bs</span></span></label></article><?php endforeach; ?>
                    <template class="mixedProposalTemplate"><article class="mixed-service-proposal"><header><strong></strong><button type="button" class="mixed-remove-proposal">Quitar</button></header><input type="hidden" name="service_proposal_existing[<?=$index?>][]" value=""><label>Imagen *<input type="file" name="service_proposal_file[<?=$index?>][99]" accept="image/jpeg,image/png,image/webp,image/gif" required></label><img class="mixed-proposal-preview" alt="Vista previa" hidden><button class="catalog-image-adjust mixed-image-adjust" type="button" data-mixed-adjust hidden>Ajustar tamaño de imagen</button><label>Precio (Bs)<span class="catalog-price-input-wrap"><input type="number" name="service_proposal_price[<?=$index?>][]" min="0" step="0.01" placeholder="Ej.: 2450"><span>Bs</span></span></label></article></template>
                    </div><p class="mixed-quote-line-total">Precio de referencia (Propuesta 01): <strong><?=e((string)($proposals[0]['price']??'0'))?> Bs</strong></p>
                </article>
            <?php endforeach; ?></div><div class="mixed-quote-total">Total de referencia <strong id="mixedQuoteTotal">0 Bs</strong></div></section>
        <label>Notas generales<textarea name="notes" rows="3" maxlength="5000"><?=e((string)($quote['notes']??''))?></textarea></label><div class="form-actions"><button type="submit" class="button">Guardar cotización mixta</button><a class="back" href="module.php?seccion=mixed-quotes">Cancelar</a></div>
    </form>
</main></div>
<template id="mixedQuoteItemTemplate"><article class="mixed-quote-item mixed-service-card"><header><strong class="mixed-quote-item-number"></strong><button class="mixed-quote-remove" type="button">Quitar servicio</button></header><div class="mixed-service-fields"><label>Categoría *<select name="item_category[]" required><option value="">Seleccionar</option><?php foreach($categories as $category):?><option value="<?=(int)$category['id']?>"><?=e($category['name'])?></option><?php endforeach;?></select></label><label>Nombre del proyecto *<input name="item_title[]" maxlength="150" required></label><label>Descripción breve *<input name="item_description[]" maxlength="255" required></label><label>Referencia corta<input name="item_reference[]" maxlength="160"></label></div><label class="mixed-service-cover">Estado actual (opcional)<input type="file" name="service_cover_file[__IDX__]" accept="image/jpeg,image/png,image/webp,image/gif"><input type="hidden" name="service_cover_existing[]" value=""><img alt="Vista previa" hidden><button class="catalog-image-adjust mixed-image-adjust" type="button" data-mixed-adjust hidden>Ajustar tamaño de imagen</button><small>Opcional; sin foto se mostrará primero Propuesta 01. Recomendada: 1600 × 1200 px</small></label><div class="mixed-service-proposals-heading"><h3>Propuestas e imágenes</h3><button type="button" class="button secondary mixed-add-proposal">＋ Agregar propuesta</button></div><div class="mixed-service-proposals"><template class="mixedProposalTemplate"><article class="mixed-service-proposal"><header><strong></strong><button type="button" class="mixed-remove-proposal">Quitar</button></header><input type="hidden" name="service_proposal_existing[__IDX__][]" value=""><label>Imagen *<input type="file" name="service_proposal_file[__IDX__][__P__]" accept="image/jpeg,image/png,image/webp,image/gif" required></label><img class="mixed-proposal-preview" alt="Vista previa" hidden><button class="catalog-image-adjust mixed-image-adjust" type="button" data-mixed-adjust hidden>Ajustar tamaño de imagen</button><label>Precio (Bs)<span class="catalog-price-input-wrap"><input type="number" name="service_proposal_price[__IDX__][]" min="0" step="0.01" placeholder="Ej.: 2450"><span>Bs</span></span></label></article></template></div><p class="mixed-quote-line-total">Precio de referencia (Propuesta 01): <strong>0 Bs</strong></p></article></template>
<dialog class="catalog-image-crop-dialog" id="mixedImageCropDialog" aria-labelledby="mixedCropTitle"><div class="catalog-quote-preview-toolbar"><strong id="mixedCropTitle">Ajustar tamaño de imagen</strong><button type="button" id="closeMixedCrop" aria-label="Cerrar editor">×</button></div><div class="catalog-image-crop-content"><p>Elige conservar la foto completa o recortarla. En modo recorte puedes arrastrarla y acercarla para elegir qué parte mostrar.</p><div class="catalog-image-mode-switch" role="group" aria-label="Modo de ajuste de imagen"><button type="button" data-image-mode="fit" aria-pressed="true">Foto completa</button><button type="button" data-image-mode="crop" aria-pressed="false">Recortar imagen</button></div><div class="catalog-image-size-controls"><label>Ancho general (px)<input type="number" id="mixedCropWidth" min="100" max="4000" value="1600"></label><label>Alto general (px)<input type="number" id="mixedCropHeight" min="100" max="4000" value="1200"></label></div><label class="catalog-image-zoom" id="mixedImageZoomControl" hidden>Acercar imagen<input type="range" id="mixedImageZoom" min="1" max="3" value="1" step="0.01"></label><div class="mixed-crop-stage" data-image-size-stage><canvas id="mixedCropCanvas" aria-label="Ajusta la foto completa estirando sus lados o esquinas"></canvas><div class="image-size-box" data-image-size-box><span data-image-size-handle="n"></span><span data-image-size-handle="ne"></span><span data-image-size-handle="e"></span><span data-image-size-handle="se"></span><span data-image-size-handle="s"></span><span data-image-size-handle="sw"></span><span data-image-size-handle="w"></span><span data-image-size-handle="nw"></span></div></div><div class="catalog-image-crop-actions"><button class="button" id="saveMixedCrop" type="button">Usar esta imagen</button></div></div></dialog>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const list=document.querySelector('#mixedQuoteItems'), template=document.querySelector('#mixedQuoteItemTemplate'), add=document.querySelector('#addMixedQuoteItem');
    const cropDialog=document.querySelector('#mixedImageCropDialog'), canvas=document.querySelector('#mixedCropCanvas'), cropStage=document.querySelector('.mixed-crop-stage'), ctx=canvas.getContext('2d');
    const widthInput=document.querySelector('#mixedCropWidth'), heightInput=document.querySelector('#mixedCropHeight'), zoomInput=document.querySelector('#mixedImageZoom'), zoomControl=document.querySelector('#mixedImageZoomControl'), modeButtons=[...cropDialog.querySelectorAll('[data-image-mode]')];
    let cropImage=null, activeInput=null, activePreview=null, imageRect=null, dragState=null, saved=false, editMode='fit';
    const objectUrls=new WeakMap(), urlFor=file=>{if(!objectUrls.has(file))objectUrls.set(file,URL.createObjectURL(file));return objectUrls.get(file);};
    const money=n=>`${Number(n||0).toLocaleString('es-BO',{maximumFractionDigits:2})} Bs`;
    function renumber(){[...list.children].forEach((card,i)=>{card.querySelector('.mixed-quote-item-number').textContent=`Servicio ${i+1}`;card.querySelectorAll('.mixed-service-proposal').forEach((p,j)=>p.querySelector('header strong').textContent=`Propuesta ${String(j+1).padStart(2,'0')}`);const first=card.querySelector('[name^="service_proposal_price"]');card.querySelector('.mixed-quote-line-total strong').textContent=money(first?.value);card.querySelector('.mixed-quote-remove').disabled=list.children.length===1;});document.querySelector('#mixedQuoteTotal').textContent=money([...list.querySelectorAll('.mixed-service-proposals')].reduce((s,box)=>s+(Number(box.querySelector('[name^="service_proposal_price"]')?.value)||0),0));add.disabled=list.children.length>=20;}
    function reindexFiles(){[...list.children].forEach((card,i)=>{card.querySelectorAll('[name^="service_cover_file"]').forEach(x=>x.name=`service_cover_file[${i}]`);card.querySelectorAll('[name^="service_cover_remove"]').forEach(x=>x.name=`service_cover_remove[${i}]`);card.querySelectorAll('[name^="service_proposal_file"]').forEach((x,j)=>x.name=`service_proposal_file[${i}][${j}]`);card.querySelectorAll('[name^="service_proposal_existing"]').forEach(x=>x.name=`service_proposal_existing[${i}][]`);card.querySelectorAll('[name^="service_proposal_price"]').forEach(x=>x.name=`service_proposal_price[${i}][]`);});}
    function addProposal(card){const box=card.querySelector('.mixed-service-proposals'),proposalTemplate=card.querySelector('.mixedProposalTemplate');if(box.querySelectorAll('.mixed-service-proposal').length>=12)return;box.append(proposalTemplate.content.cloneNode(true));reindexFiles();renumber();}
    add.addEventListener('click',()=>{if(list.children.length>=20)return;list.append(template.content.cloneNode(true));const card=list.lastElementChild;card.querySelectorAll('[name]').forEach(x=>x.name=x.name.replaceAll('__IDX__',String(list.children.length-1)));for(let j=0;j<2;j++)addProposal(card);reindexFiles();renumber();});
    list.addEventListener('click',e=>{const card=e.target.closest('.mixed-service-card');if(!card)return;if(e.target.closest('.mixed-quote-remove')&&list.children.length>1){card.remove();reindexFiles();renumber();}if(e.target.closest('.mixed-add-proposal'))addProposal(card);if(e.target.closest('.mixed-remove-proposal')){const box=card.querySelector('.mixed-service-proposals');if(box.querySelectorAll('.mixed-service-proposal').length>2)e.target.closest('.mixed-service-proposal').remove();reindexFiles();renumber();}if(e.target.closest('[data-mixed-adjust]')){e.preventDefault();e.stopPropagation();const group=e.target.closest('.mixed-service-cover, .mixed-service-proposal'),input=group.querySelector('input[type="file"]'),preview=group.querySelector('img'),source=input.files[0]||preview?.src;if(source)openEditor(input,preview,source);}});
    function draw(){if(!cropImage)return;const w=Math.max(100,Math.min(4000,Number(widthInput.value)||1600)),h=Math.max(100,Math.min(4000,Number(heightInput.value)||1200));canvas.width=w;canvas.height=h;const previewScale=Math.min(900/w,(window.innerHeight*.58)/h,(window.innerWidth-48)/w);canvas.style.width=`${w*previewScale}px`;canvas.style.height=`${h*previewScale}px`;cropStage.style.width=`${w*previewScale}px`;cropStage.style.height=`${h*previewScale}px`;if(!imageRect){const fit=Math.min(w/cropImage.naturalWidth,h/cropImage.naturalHeight),cover=Math.max(w/cropImage.naturalWidth,h/cropImage.naturalHeight),scale=editMode==='crop'?cover*(Number(zoomInput.value)||1):fit,rw=cropImage.naturalWidth*scale,rh=cropImage.naturalHeight*scale;imageRect={x:(w-rw)/2,y:(h-rh)/2,width:rw,height:rh};}ctx.clearRect(0,0,w,h);ctx.fillStyle='#f4f0e7';ctx.fillRect(0,0,w,h);ctx.drawImage(cropImage,imageRect.x,imageRect.y,imageRect.width,imageRect.height);const box=cropStage.querySelector('[data-image-size-box]');cropStage.classList.toggle('is-cropping',editMode==='crop');box.hidden=editMode==='crop';box.style.left=`${imageRect.x/w*100}%`;box.style.top=`${imageRect.y/h*100}%`;box.style.width=`${imageRect.width/w*100}%`;box.style.height=`${imageRect.height/h*100}%`;}
    function openEditor(input,preview,source){activeInput=input;activePreview=preview;saved=false;imageRect=null;editMode='fit';zoomInput.value='1';zoomControl.hidden=true;modeButtons.forEach(button=>button.setAttribute('aria-pressed',String(button.dataset.imageMode===editMode)));const image=new Image();cropImage=image;image.onload=()=>{draw();cropDialog.showModal();};image.src=typeof source==='string'?source:urlFor(source);}
    list.addEventListener('change',e=>{if(e.target.type==='file'&&e.target.files[0]){const group=e.target.closest('.mixed-service-cover, .mixed-service-proposal'),preview=group.querySelector('img'),file=e.target.files[0],status=group.querySelector('[data-cover-status]');preview.src=urlFor(file);preview.hidden=false;group.querySelector('[data-mixed-adjust]').hidden=false;if(status){status.textContent='Foto seleccionada; se mostrará como Estado actual para el cliente.';status.hidden=false;}openEditor(e.target,preview,file);}renumber();});
    modeButtons.forEach(button=>button.addEventListener('click',()=>{editMode=button.dataset.imageMode;zoomInput.value='1';zoomControl.hidden=editMode!=='crop';modeButtons.forEach(option=>option.setAttribute('aria-pressed',String(option===button)));imageRect=null;draw();}));
    zoomInput.addEventListener('input',()=>{imageRect=null;draw();});
    [widthInput,heightInput].forEach(input=>input.addEventListener('input',()=>{imageRect=null;draw();}));
    cropStage.addEventListener('pointerdown',e=>{const bounds=canvas.getBoundingClientRect();if(editMode==='crop'){dragState={edge:'move',x:e.clientX,y:e.clientY,unitX:canvas.width/bounds.width,unitY:canvas.height/bounds.height,rect:{...imageRect}};cropStage.setPointerCapture(e.pointerId);return;}const box=e.target.closest('[data-image-size-box]');if(!box)return;const handle=e.target.closest('[data-image-size-handle]');dragState={edge:handle?.dataset.imageSizeHandle||'move',x:e.clientX,y:e.clientY,unitX:canvas.width/bounds.width,unitY:canvas.height/bounds.height,rect:{...imageRect}};cropStage.setPointerCapture(e.pointerId);});
    cropStage.addEventListener('pointermove',e=>{if(!dragState)return;const dx=(e.clientX-dragState.x)*dragState.unitX,dy=(e.clientY-dragState.y)*dragState.unitY,start=dragState.rect,edge=dragState.edge,w=canvas.width,h=canvas.height,min=20;if(editMode==='crop'){imageRect={...start,x:Math.max(w-start.width,Math.min(0,start.x+dx)),y:Math.max(h-start.height,Math.min(0,start.y+dy))};draw();return;}let left=start.x,right=start.x+start.width,top=start.y,bottom=start.y+start.height;if(edge==='move'){imageRect={...start,x:Math.max(0,Math.min(w-start.width,start.x+dx)),y:Math.max(0,Math.min(h-start.height,start.y+dy))};}else{if(edge.includes('w'))left=Math.max(0,Math.min(right-min,left+dx));if(edge.includes('e'))right=Math.min(w,Math.max(left+min,right+dx));if(edge.includes('n'))top=Math.max(0,Math.min(bottom-min,top+dy));if(edge.includes('s'))bottom=Math.min(h,Math.max(top+min,bottom+dy));imageRect={x:left,y:top,width:right-left,height:bottom-top};}draw();});
    cropStage.addEventListener('pointerup',()=>dragState=null);cropStage.addEventListener('pointercancel',()=>dragState=null);
    document.querySelector('#closeMixedCrop').addEventListener('click',()=>cropDialog.close());
    document.querySelector('#saveMixedCrop').addEventListener('click',()=>{if(!activeInput||!cropImage)return;canvas.toBlob(blob=>{if(!blob)return;const original=activeInput.files[0]?.name||'imagen.jpg',file=new File([blob],`ajustada-${original.replace(/\.[^.]+$/,'')}.jpg`,{type:'image/jpeg'}),transfer=new DataTransfer();transfer.items.add(file);activeInput.files=transfer.files;activePreview.src=URL.createObjectURL(file);activePreview.hidden=false;saved=true;cropDialog.close();},'image/jpeg',.9);});
    cropDialog.addEventListener('close',()=>{if(!saved&&activeInput?.files[0]&&activePreview){activePreview.src=urlFor(activeInput.files[0]);activePreview.hidden=false;}});
    document.querySelector('#mixedQuoteForm').addEventListener('submit',e=>{reindexFiles();if(!list.children.length){e.preventDefault();alert('Agrega al menos un servicio.');}});renumber();
});
</script>
<?php include __DIR__.'/../includes/footer.php'; ?>
