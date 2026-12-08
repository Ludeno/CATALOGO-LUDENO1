<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__.'/../config/config.php';
if (DB_DRIVER !== 'pgsql') exit("Se requiere DB_DRIVER=pgsql\n");
$p=db(); $p->beginTransaction();
try {
 $p->exec(file_get_contents(__DIR__.'/../database/postgresql.sql'));
 if (!(int)$p->query('SELECT COUNT(*) FROM users')->fetchColumn()) {
  $pass=env_value('ADMIN_PASSWORD'); if(strlen($pass)<12) throw new RuntimeException('Configura ADMIN_PASSWORD con al menos 12 caracteres.');
  $p->prepare('INSERT INTO users(username,password,full_name) VALUES (?,?,?)')->execute([env_value('ADMIN_USER','ludeno'),password_hash($pass,PASSWORD_DEFAULT),'Ludeno']);
 }
 $p->commit(); echo "Base lista\n";
} catch(Throwable $e){$p->rollBack(); fwrite(STDERR,"Error inicializando: ".$e->getMessage()."\n"); exit(1);}
