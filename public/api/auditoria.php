<?php
declare(strict_types=1);
require_once dirname(__DIR__,2).'/app/bootstrap.php';require_once dirname(__DIR__,2).'/app/day5.php';
header('Content-Type: application/json; charset=utf-8');
$token=$config['n8n_token']??'';$headers=function_exists('getallheaders')?getallheaders():[];$authorization=$_SERVER['HTTP_AUTHORIZATION']??($headers['Authorization']??'');
if(!is_string($token)||strlen($token)<24||!hash_equals('Bearer '.$token,$authorization)){http_response_code(401);echo json_encode(['error'=>'Configura el Bearer token local de n8n.']);exit;}
try{echo json_encode(d5_audit(database()),JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);}catch(Throwable $e){http_response_code(503);echo json_encode(['error'=>'Auditoría no disponible. Verifique base y migración.']);}
