<?php
require_once __DIR__.'/config/config.php';
$id = $_GET['id'] ?? '';
if (DB_DRIVER !== 'pgsql' || !is_string($id) || !preg_match('/^[a-f0-9]{32}$/D',$id)) { http_response_code(404); exit; }
$q=db()->prepare('SELECT mime,content_base64 FROM project_images WHERE id=?'); $q->execute([$id]); $r=$q->fetch();
if (!$r || !in_array($r['mime'],['image/jpeg','image/png','image/webp','image/gif'],true)) { http_response_code(404); exit; }
header('Content-Type: '.$r['mime']); header('X-Content-Type-Options: nosniff'); header('Cache-Control: public, max-age=86400'); echo base64_decode($r['content_base64'],true);
