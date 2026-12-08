<?php
// Ejecutar en XAMPP, nunca desde el navegador.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__.'/../config/config.php';
if (DB_DRIVER !== 'mysql') exit("Configura primero la conexion local MySQL.\n");
if (!in_array('--import', $argv, true)) exit("Uso: php scripts/migrate.php --import\n");
$url = parse_url(getenv('TARGET_DATABASE_URL') ?: '');
if (!$url || !isset($url['host'],$url['user'],$url['pass'],$url['path'])) exit("Falta TARGET_DATABASE_URL (External Database URL).\n");
$source=db();
$target=new PDO('pgsql:host='.$url['host'].';port='.($url['port']??5432).';dbname='.ltrim($url['path'],'/').';sslmode=require',rawurldecode($url['user']),rawurldecode($url['pass']),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$target->beginTransaction();
try {
 $target->exec(file_get_contents(__DIR__.'/../database/postgresql.sql'));
 foreach (['projects','messages','project_images'] as $t) if ((int)$target->query("SELECT COUNT(*) FROM $t")->fetchColumn()) throw new RuntimeException('Destino no vacio; importacion cancelada.');
 // Solo reemplaza las categorias y cuenta inicial en una base nueva.
 $target->exec('DELETE FROM categories');
 foreach (['categories','projects','messages'] as $t) {
  $n=0;
  foreach ($source->query("SELECT * FROM $t") as $r) {
   $allowed = match($t) {
    'categories'=>['id','name','slug'],
    'projects'=>['id','category_id','title','slug','room','short_description','description','image_url','proposal_one_url','proposal_two_url','project_url','technologies','price','currency','featured','created_at','updated_at'],
    'messages'=>['id','name','email','subject','message','is_read','created_at']};
   $r=array_intersect_key($r,array_flip($allowed)); $cols=array_keys($r);
   if ($t==='projects') foreach (['image_url','proposal_one_url','proposal_two_url'] as $f) if (!empty($r[$f]) && str_starts_with($r[$f],'assets/uploads/')) {
    $file=__DIR__.'/../assets/uploads/'.basename($r[$f]);
    if (!is_file($file)) throw new RuntimeException('Falta imagen local: '.basename($file));
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file);
    if (!in_array($mime,['image/jpeg','image/png','image/webp','image/gif'],true)) throw new RuntimeException('Imagen incompatible.');
    $id=bin2hex(random_bytes(16)); $target->prepare('INSERT INTO project_images VALUES (?,?,?)')->execute([$id,$mime,base64_encode(file_get_contents($file))]); $r[$f]='image.php?id='.$id;
   }
   $target->prepare("INSERT INTO $t (".implode(',',$cols).') VALUES ('.implode(',',array_fill(0,count($cols),'?')).')')->execute(array_values($r)); $n++;
  }
  $target->exec("SELECT setval(pg_get_serial_sequence('$t','id'), COALESCE(MAX(id),1), COUNT(*)>0) FROM $t"); echo "$t: $n\n";
 }
 $target->commit(); echo "Importacion completada. Los usuarios locales no se copiaron: usa ADMIN_USER y ADMIN_PASSWORD.\n";
} catch(Throwable $e){$target->rollBack(); fwrite(STDERR,"Importacion cancelada: ".$e->getMessage()."\n"); exit(1);}
