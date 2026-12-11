<?php
declare(strict_types=1);
require_once dirname(__DIR__,2).'/app/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
if (($_SERVER['REQUEST_METHOD']??'GET')!=='POST'){http_response_code(405);header('Allow: POST');echo json_encode(['error'=>'POST requerido.']);exit;}
$cfg=$config['n8n_token']??'';$headers=function_exists('getallheaders')?getallheaders():[];$authorization=$_SERVER['HTTP_AUTHORIZATION']??($headers['Authorization']??'');
if(!is_string($cfg)||strlen($cfg)<24||!hash_equals('Bearer '.$cfg,$authorization)){http_response_code(401);echo json_encode(['error'=>'Token de integración ausente o inválido.']);exit;}
$body=file_get_contents('php://input');$data=json_decode($body?:'',true);
if(!is_array($data)||array_diff(array_keys($data),['expediente_id','contenido'])||!isset($data['expediente_id'],$data['contenido'])||!is_int($data['expediente_id'])||$data['expediente_id']<1||!is_string($data['contenido'])||trim($data['contenido'])===''||mb_strlen($data['contenido'])>1000){http_response_code(422);echo json_encode(['error'=>'JSON inválido; contenido de 1 a 1000 caracteres y expediente_id entero.']);exit;}
try{$stmt=database()->prepare('INSERT INTO REPORTE_AUTOMATIZADO (expediente_id,contenido) VALUES (?,?)');$stmt->execute([$data['expediente_id'],trim($data['contenido'])]);http_response_code(201);echo json_encode(['ok'=>true,'reporte_id'=>(int)database()->lastInsertId()]);}catch(Throwable $e){http_response_code(503);echo json_encode(['error'=>'No se pudo guardar el informe. Ejecute database/day5-migration.sql y revise el servicio local.']);}
