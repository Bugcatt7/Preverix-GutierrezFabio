<?php
declare(strict_types=1);

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'bootstrap.php';

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');

try {
    database()->query('SELECT 1')->fetchColumn();
    http_response_code(200);
    echo "ok\n";
} catch (Throwable $exception) {
    error_log('PREVERIX health check: ' . $exception->getMessage());
    http_response_code(503);
    echo "unavailable\n";
}
